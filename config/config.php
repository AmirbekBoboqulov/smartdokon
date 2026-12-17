<?php
$mysqlPublicUrl = getenv('MYSQL_PUBLIC_URL') ?: getenv('MYSQL_URL') ?: '';
if ($mysqlPublicUrl) {
    $mysql = parse_url($mysqlPublicUrl);
    define('DB_HOST', $mysql['host'] ?? '127.0.0.1');
    define('DB_PORT', $mysql['port'] ?? 3306);
    define('DB_NAME', ltrim($mysql['path'] ?? '/smartdokon', '/'));
    define('DB_USER', $mysql['user'] ?? 'root');
    define('DB_PASS', $mysql['pass'] ?? '');
} else {
    define('DB_HOST', getenv('MYSQLHOST') ?: '127.127.126.26');
    define('DB_PORT', (int)(getenv('MYSQLPORT') ?: 3306));
    define('DB_NAME', getenv('MYSQLDATABASE') ?: 'smartdokon');
    define('DB_USER', getenv('MYSQLUSER') ?: 'root');
    define('DB_PASS', getenv('MYSQLPASSWORD') ?: '');
}
define('BASE_URL', getenv('BASE_URL') ?: '');

date_default_timezone_set('Asia/Tashkent');
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
