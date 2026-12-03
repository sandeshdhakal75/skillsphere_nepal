<?php
require_once __DIR__ . '/../config/config.php';

function read_aloud_error(string $message, int $status): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, private');
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    read_aloud_error(tr('Method not allowed.'), 405);
}
if (!hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '')) {
    read_aloud_error(tr('Session expired. Refresh the page.'), 419);
}

$requestBody = file_get_contents('php://input');
if (!is_string($requestBody) || strlen($requestBody) > 16000) {
    read_aloud_error(tr('Invalid speech request.'), 413);
}
$body = json_decode($requestBody, true);
if (!is_array($body)) {
    read_aloud_error(tr('Invalid speech request.'), 400);
}

$text = $body['text'] ?? null;
$language = $body['language'] ?? null;
if (!is_string($text) || !is_string($language) || !in_array($language, ['en', 'ne'], true)) {
    read_aloud_error(tr('Invalid speech request.'), 422);
}
$text = trim($text);
if ($text === '' || mb_strlen($text, 'UTF-8') > 1800) {
    read_aloud_error(tr('Invalid speech request.'), 422);
}
if (($language === 'ne' && !LOCAL_NEPALI_TTS_CONFIGURED) || ($language === 'en' && !LOCAL_ENGLISH_TTS_CONFIGURED)) {
    read_aloud_error(tr('The free website voice is not installed yet. Ask the site administrator to finish the one-time setup.'), 503);
}

$recentRequests = $_SESSION['read_aloud_requests'] ?? [];
if (!is_array($recentRequests)) $recentRequests = [];
$recentRequests = array_values(array_filter(
    $recentRequests,
    static fn($requestTime) => is_int($requestTime) && $requestTime > time() - 60
));
if (count($recentRequests) >= 30) {
    read_aloud_error(tr('Too many read-aloud requests. Please wait a minute and try again.'), 429);
}
$recentRequests[] = time();
$_SESSION['read_aloud_requests'] = $recentRequests;

$modelPath = $language === 'ne' ? PIPER_NEPALI_MODEL_PATH : PIPER_ENGLISH_MODEL_PATH;
$script = __DIR__ . '/../scripts/synthesize_nepali.py';
$process = @proc_open(
    [PIPER_PYTHON, $script, $modelPath],
    [
        0 => ['pipe', 'r'],
        1 => ['pipe', 'w'],
        2 => ['pipe', 'w'],
    ],
    $pipes,
    dirname(__DIR__),
    null,
    ['bypass_shell' => true]
);
if (!is_resource($process)) {
    error_log('Could not start the local speech synthesis process.');
    read_aloud_error(tr('Speech service is unavailable. Please try again later.'), 503);
}

fwrite($pipes[0], json_encode(['text' => $text], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
fclose($pipes[0]);
stream_set_timeout($pipes[1], 90);
$audio = stream_get_contents($pipes[1]);
$audioTimedOut = (bool)(stream_get_meta_data($pipes[1])['timed_out'] ?? false);
if ($audioTimedOut) {
    proc_terminate($process);
}
fclose($pipes[1]);
$processError = stream_get_contents($pipes[2]);
fclose($pipes[2]);
$exitCode = proc_close($process);

if ($audioTimedOut) {
    error_log('Local speech generation timed out.');
    read_aloud_error(tr('Speech service is unavailable. Please try again later.'), 504);
}
if ($exitCode !== 0 || !is_string($audio) || strlen($audio) < 44 || substr($audio, 0, 4) !== 'RIFF') {
    error_log('Local speech generation failed (' . $exitCode . '): ' . substr((string)$processError, 0, 1000));
    read_aloud_error(tr('Speech service could not create audio. Check its local setup and try again.'), 502);
}

header('Content-Type: audio/wav');
header('Content-Length: ' . strlen($audio));
header('Cache-Control: no-store, private');
header('X-Content-Type-Options: nosniff');
echo $audio;
