<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function is_logged(): bool { return !empty($_SESSION['user_id']); }
function require_login(): void {
    if (!is_logged()) { header('Location: ' . BASE_URL . '/login.php'); exit; }
}
function json_out(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}
function api_guard(): void {
    if (!is_logged()) json_out(['ok' => false, 'error' => 'Tizimga kiring'], 401);
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $t = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (!hash_equals($_SESSION['csrf'] ?? '', $t)) json_out(['ok' => false, 'error' => 'Xavfsizlik tokeni xato'], 419);
    }
}
function body(): array {
    $j = json_decode(file_get_contents('php://input'), true);
    return is_array($j) ? $j : [];
}
function setting(string $key, string $def = ''): string {
    $st = db()->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
    $st->execute([$key]);
    $v = $st->fetchColumn();
    return $v === false ? $def : $v;
}
function money($n): string { return number_format((float)$n, 0, '.', ' ') . ' so‘m'; }
