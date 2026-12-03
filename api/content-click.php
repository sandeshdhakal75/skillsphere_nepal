<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/content-clicks.php';
header('Content-Type: application/json; charset=utf-8');

function content_click_response(array $payload, int $status = 200): void {
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    content_click_response(['error' => 'Method not allowed.'], 405);
}
if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    content_click_response(['error' => tr('Session expired. Refresh the page.')], 419);
}
$body = json_decode(file_get_contents('php://input'), true);
if (!is_array($body) || !is_string($body['action'] ?? null)) {
    content_click_response(['error' => tr('Invalid request body.')], 400);
}

$pdo = db();
if ($body['action'] === 'forget') {
    $visitorId = $_COOKIE['ss_visitor_id'] ?? '';
    if (is_string($visitorId) && preg_match('/^[a-f0-9]{32}$/i', $visitorId)) {
        $forgetVisitor = $pdo->prepare('DELETE FROM content_click_events WHERE visitor_key=?');
        $forgetVisitor->execute([hash('sha256', 'guest:' . strtolower($visitorId))]);
    }
    if (logged_in() && current_session_valid()) {
        $forgetUser = $pdo->prepare('DELETE FROM content_click_events WHERE user_id=?');
        $forgetUser->execute([(int)current_user()['id']]);
    }
    content_click_response(['forgotten' => true]);
}

if ($body['action'] !== 'record') content_click_response(['error' => tr('Unsupported action.')], 422);
if (($_COOKIE['ss_personalization'] ?? '') !== 'accepted') {
    content_click_response(['tracked' => false]);
}
$identity = content_click_identity();
if (!$identity) content_click_response(['error' => tr('Personalization settings need to be refreshed.')], 400);
$type = $body['type'] ?? null;
$contentId = filter_var($body['id'] ?? null, FILTER_VALIDATE_INT);
$typeTables = [
    'course' => ['courses', "status='published'"],
    'learning_area' => ['categories', 'is_active=1'],
    'article' => ['articles', "status='published'"],
    'mentor' => ['mentors', "status='published'"],
];
if (!is_string($type) || !isset($typeTables[$type]) || !$contentId || $contentId < 1) {
    content_click_response(['error' => tr('Invalid content selection.')], 422);
}
[$table, $condition] = $typeTables[$type];
$exists = $pdo->prepare("SELECT 1 FROM {$table} WHERE id=? AND {$condition} LIMIT 1");
$exists->execute([$contentId]);
if (!$exists->fetchColumn()) content_click_response(['error' => tr('Content is no longer available.')], 404);

$pdo->exec('DELETE FROM content_click_events WHERE clicked_on<DATE_SUB(CURRENT_DATE,INTERVAL 30 DAY)');
$save = $pdo->prepare(
    'INSERT INTO content_click_events(visitor_key,user_id,content_type,content_id,clicked_on,click_count)
     VALUES(?,?,?,?,CURRENT_DATE,1)
     ON DUPLICATE KEY UPDATE click_count=LEAST(click_count+1,50),user_id=COALESCE(VALUES(user_id),user_id)'
);
$save->execute([$identity['visitor_key'], $identity['user_id'], $type, $contentId]);
content_click_response(['tracked' => true]);
