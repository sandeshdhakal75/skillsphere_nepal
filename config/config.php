<?php
declare(strict_types=1);

define('APP_NAME', 'SkillSphere Nepal');
define('DEFAULT_LANGUAGE', 'ne');

// Optional machine-local overrides. Create config/config.local.php (it is
// gitignored) when this machine needs database settings that differ from the
// defaults. Values there act as fallbacks when the matching environment
// variables are not set, and they take precedence over the defaults below.
$localConfig = [];
$localConfigFile = __DIR__ . '/config.local.php';
if (is_file($localConfigFile)) {
    $loadedConfig = require $localConfigFile;
    if (is_array($loadedConfig)) {
        $localConfig = $loadedConfig;
    }
}
$configValue = static function (string $name) use ($localConfig): string {
    $value = getenv($name);
    if (is_string($value) && $value !== '') {
        return $value;
    }
    return isset($localConfig[strtolower($name)]) ? (string)$localConfig[strtolower($name)] : '';
};
// BASE_URL is auto-detected when the project lives in a subfolder of the web
// server's document root (for example /skillsphere_nepal under htdocs). This
// keeps asset links correct whether the site is served from a subfolder
// (Apache) or from the domain root (PHP development server / public tunnel).
// Set the BASE_URL environment variable or a 'base_url' value in
// config/config.local.php to override the detection explicitly.
$baseUrl = $configValue('BASE_URL');
if ($baseUrl === '') {
    $documentRoot = str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $projectRootPath = str_replace('\\', '/', dirname(__DIR__));
    $normalizedDocumentRoot = rtrim($documentRoot, '/');
    $normalizedProjectPath = rtrim($projectRootPath, '/');
    if ($normalizedDocumentRoot !== ''
        && stripos($normalizedProjectPath . '/', $normalizedDocumentRoot . '/') === 0
        && strlen($normalizedProjectPath) > strlen($normalizedDocumentRoot)) {
        $baseUrl = substr($normalizedProjectPath, strlen($normalizedDocumentRoot));
    }
}
define('BASE_URL', $baseUrl);
define('DB_HOST', $configValue('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', $configValue('DB_PORT') ?: '3306');
define('DB_NAME', $configValue('DB_NAME') ?: 'skillsphere');
define('DB_USER', $configValue('DB_USER') ?: 'root');
define('DB_PASS', $configValue('DB_PASS') ?: '');
define('APP_URL', rtrim(getenv('APP_URL') ?: 'http://localhost/skillsphere_nepal', '/'));
define('MAIL_FROM', getenv('MAIL_FROM') ?: 'noreply@skillsphere.local');
$configuredAiApiUrl = getenv('AI_API_URL');
define('AI_API_URL_CONFIGURED', is_string($configuredAiApiUrl) && trim($configuredAiApiUrl) !== '');
define('AI_API_KEY', getenv('AI_API_KEY') ?: '');
define('AI_API_URL', AI_API_URL_CONFIGURED ? trim((string)$configuredAiApiUrl) : 'https://api.openai.com/v1/chat/completions');
define('AI_MODEL', getenv('AI_MODEL') ?: 'gpt-4.1-mini');
$piperNepaliModelPath = getenv('PIPER_NEPALI_MODEL_PATH') ?: __DIR__ . '/../private/tts/ne_NP-google-medium.onnx';
$piperEnglishModelPath = getenv('PIPER_ENGLISH_MODEL_PATH') ?: __DIR__ . '/../private/tts/en_GB-northern_english_male-medium.onnx';
$piperPythonPathFile = __DIR__ . '/../private/tts/python-path.txt';
$installedPiperPython = is_file($piperPythonPathFile) ? trim((string)file_get_contents($piperPythonPathFile)) : '';
$piperPythonOverride = trim((string)(getenv('PIPER_PYTHON') ?: ''));
$piperPython = $piperPythonOverride !== '' ? $piperPythonOverride : ($installedPiperPython ?: 'python');
define('PIPER_NEPALI_MODEL_PATH', $piperNepaliModelPath);
define('PIPER_ENGLISH_MODEL_PATH', $piperEnglishModelPath);
define('PIPER_PYTHON', $piperPython !== '' ? $piperPython : 'python');
$piperScriptExists = is_file(__DIR__ . '/../scripts/synthesize_nepali.py');
define('LOCAL_NEPALI_TTS_CONFIGURED', function_exists('proc_open') && $piperScriptExists
    && is_file(PIPER_NEPALI_MODEL_PATH) && is_file(PIPER_NEPALI_MODEL_PATH . '.json'));
define('LOCAL_ENGLISH_TTS_CONFIGURED', function_exists('proc_open') && $piperScriptExists
    && is_file(PIPER_ENGLISH_MODEL_PATH) && is_file(PIPER_ENGLISH_MODEL_PATH . '.json'));

if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => $secure,
        'samesite' => 'Lax'
    ]);
    session_start();
}

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    }
    return $pdo;
}

function e(?string $value): string {
    return htmlspecialchars($value ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
function url(string $path = ''): string {
    $path = ltrim($path, '/');
    $cleanUrlsAvailable = PHP_SAPI !== 'cli-server' || defined('APP_ROUTER_ACTIVE');
    if ($cleanUrlsAvailable) {
        $path = preg_replace('/\.php(?=([?#]|$))/i', '', $path) ?? $path;
    }
    return rtrim(BASE_URL, '/') . '/' . $path;
}
function logged_in(): bool { return isset($_SESSION['user']['id']); }
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function client_ip(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '';
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}
function start_user_session(array $user): void {
    $language = in_array($_SESSION['language'] ?? null, ['en', 'ne'], true) ? $_SESSION['language'] : DEFAULT_LANGUAGE;
    session_regenerate_id(true);
    $_SESSION = [];
    $_SESSION['language'] = $language;
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => (string)$user['name'],
        'email' => (string)$user['email'],
        'role' => (string)$user['role']
    ];
    $stmt = db()->prepare(
        'INSERT INTO user_sessions(user_id,session_token_hash,ip_address,user_agent) VALUES(?,?,?,?)'
    );
    $stmt->execute([
        (int)$user['id'],
        hash('sha256', session_id()),
        client_ip(),
        substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500)
    ]);
}
function end_user_session(): void {
    if (logged_in()) {
        $stmt = db()->prepare(
            'UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND session_token_hash=? AND revoked_at IS NULL'
        );
        $stmt->execute([(int)current_user()['id'], hash('sha256', session_id())]);
    }
}
function current_user_roles(): array {
    if (!logged_in()) return [];
    $stmt = db()->prepare(
        'SELECT r.slug FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? ORDER BY r.slug'
    );
    $stmt->execute([(int)current_user()['id']]);
    return array_column($stmt->fetchAll(), 'slug');
}
function user_has_permission(string $permission): bool {
    if (!logged_in()) return false;
    $userId = (int)current_user()['id'];
    $roles = current_user_roles();
    if (in_array('admin', $roles, true)) return true;
    if ($permission === 'roles.manage') return false;
    if (!$roles) return false;
    $stmt = db()->prepare(
        'SELECT 1 FROM user_roles ur
         JOIN role_permissions rp ON rp.role_id=ur.role_id
         JOIN permissions p ON p.id=rp.permission_id
         WHERE ur.user_id=? AND p.slug=? LIMIT 1'
    );
    $stmt->execute([$userId, $permission]);
    return (bool)$stmt->fetchColumn();
}
function current_session_valid(): bool {
    if (!logged_in()) return false;
    $stmt = db()->prepare(
        'SELECT s.last_seen_at FROM user_sessions s JOIN users u ON u.id=s.user_id
         WHERE s.user_id=? AND s.session_token_hash=? AND s.revoked_at IS NULL
         AND s.created_at>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 30 DAY) AND u.status=\'active\' LIMIT 1'
    );
    $stmt->execute([(int)current_user()['id'], hash('sha256', session_id())]);
    $lastSeen = $stmt->fetchColumn();
    if (!$lastSeen) return false;
    if (strtotime((string)$lastSeen) < time() - 300) {
        $touch = db()->prepare(
            'UPDATE user_sessions SET last_seen_at=CURRENT_TIMESTAMP WHERE user_id=? AND session_token_hash=? AND revoked_at IS NULL'
        );
        $touch->execute([(int)current_user()['id'], hash('sha256', session_id())]);
    }
    return true;
}
function require_login(): void {
    if (!logged_in()) {
        header('Location: ' . url('login.php'));
        exit;
    }
    if (!current_session_valid()) {
        $_SESSION = [];
        session_regenerate_id(true);
        header('Location: ' . url('login.php'));
        exit;
    }
}
function require_role(array $roles): void {
    require_login();
    if (!array_intersect($roles, current_user_roles())) {
        http_response_code(403);
        exit(e(tr('Access denied.')));
    }
}
function require_permission(string $permission): void {
    require_login();
    if (!user_has_permission($permission)) {
        http_response_code(403);
        exit(e(tr('Access denied.')));
    }
}
function audit_log(string $action, ?string $entityType = null, ?string $entityId = null): void {
    $stmt = db()->prepare(
        'INSERT INTO audit_logs(user_id,action,entity_type,entity_id,ip_address) VALUES(?,?,?,?,?)'
    );
    $stmt->execute([
        logged_in() ? (int)current_user()['id'] : null,
        $action,
        $entityType,
        $entityId,
        client_ip()
    ]);
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit(e(tr('Invalid or expired request token. Please refresh and try again.')));
    }
}
function flash(string $type, string $message): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}
function get_flash(): ?array {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
require_once __DIR__ . '/../includes/language.php';
current_language();
