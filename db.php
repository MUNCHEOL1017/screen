<?php
require_once __DIR__ . '/config.php';

set_exception_handler(function(Throwable $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => '서버 오류: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
    exit;
});

set_error_handler(function(int $errno, string $errstr) {
    throw new \ErrorException($errstr, $errno);
});

function getDB(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;

    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
    return $pdo;
}

function jsonOut(mixed $data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonErr(string $msg, int $code = 400): never {
    jsonOut(['ok' => false, 'error' => $msg], $code);
}

function requireLogin(): array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user'])) jsonErr('로그인이 필요합니다.', 401);
    return $_SESSION['user'];
}

function requireAdmin(): array {
    $user = requireLogin();
    if (empty($user['isAdmin'])) jsonErr('관리자 권한이 필요합니다.', 403);
    return $user;
}

function body(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}
