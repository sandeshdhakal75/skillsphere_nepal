<?php
if (!defined('APP_ROUTER_ACTIVE')) {
    define('APP_ROUTER_ACTIVE', true);
}

$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (!is_string($requestPath)) {
    http_response_code(400);
    exit;
}

$decodedPath = rawurldecode($requestPath);
$routePath = rtrim($decodedPath, '/');
$root = realpath(__DIR__);
$candidate = realpath($root . DIRECTORY_SEPARATOR . ltrim($routePath, '/\\'));
$insideRoot = $candidate !== false
    && strncmp($candidate, $root . DIRECTORY_SEPARATOR, strlen($root . DIRECTORY_SEPARATOR)) === 0;

$privateTtsDirectory = realpath($root . DIRECTORY_SEPARATOR . 'private' . DIRECTORY_SEPARATOR . 'tts');
if ($candidate !== false
    && $privateTtsDirectory !== false
    && ($candidate === $privateTtsDirectory
        || strncmp($candidate, $privateTtsDirectory . DIRECTORY_SEPARATOR, strlen($privateTtsDirectory . DIRECTORY_SEPARATOR)) === 0)) {
    http_response_code(404);
    exit;
}

if ($insideRoot && is_file($candidate)) {
    if (strtolower(pathinfo($candidate, PATHINFO_EXTENSION)) === 'php'
        && strtolower(basename($candidate)) !== 'router.php'
        && in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
        $canonicalPath = substr($requestPath, 0, -4);
        $query = $_SERVER['QUERY_STRING'] ?? '';
        header('Location: ' . $canonicalPath . ($query !== '' ? '?' . $query : ''), true, 301);
        exit;
    }

    return false;
}

$script = realpath($root . DIRECTORY_SEPARATOR . ltrim($routePath, '/\\') . '.php');
if ($script !== false
    && is_file($script)
    && strncmp($script, $root . DIRECTORY_SEPARATOR, strlen($root . DIRECTORY_SEPARATOR)) === 0) {
    $scriptPath = rtrim($requestPath, '/') . '.php';
    $_SERVER['SCRIPT_NAME'] = $scriptPath;
    $_SERVER['PHP_SELF'] = $scriptPath;
    $_SERVER['SCRIPT_FILENAME'] = $script;
    require $script;
    return true;
}

return false;
