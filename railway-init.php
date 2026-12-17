<?php
function envValue(string $key, string $default = ''): string {
    $value = getenv($key);
    return $value === false || $value === '' ? $default : $value;
}

$mysqlUrl = envValue('MYSQL_PUBLIC_URL') ?: envValue('MYSQL_URL');
if ($mysqlUrl) {
    $parts = parse_url($mysqlUrl);
    $host = $parts['host'] ?? '127.0.0.1';
    $port = (int)($parts['port'] ?? 3306);
    $dbName = ltrim($parts['path'] ?? '/smartdokon', '/');
    $user = $parts['user'] ?? 'root';
    $pass = $parts['pass'] ?? '';
} else {
    $host = envValue('MYSQLHOST', '127.127.126.26');
    $port = (int)envValue('MYSQLPORT', '3306');
    $dbName = envValue('MYSQLDATABASE', 'smartdokon');
    $user = envValue('MYSQLUSER', 'root');
    $pass = envValue('MYSQLPASSWORD');
}

for ($attempt = 1; $attempt <= 30; $attempt++) {
    try {
        $server = new PDO("mysql:host=$host;port=$port;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        break;
    } catch (Throwable $e) {
        if ($attempt === 30) {
            fwrite(STDERR, 'MySQL ulanmadi: ' . $e->getMessage() . PHP_EOL);
            exit(1);
        }
        sleep(2);
    }
}

try {
    $server->exec('CREATE DATABASE IF NOT EXISTS `' . str_replace('`', '``', $dbName) . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $pdo = new PDO("mysql:host=$host;port=$port;dbname=$dbName;charset=utf8mb4", $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $table = $pdo->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = " . $pdo->quote($dbName) . " AND table_name = 'users'")->fetchColumn();
    if (!$table) {
        $sql = file_get_contents(__DIR__ . '/database.sql');
        $sql = str_replace('smartdokon', $dbName, $sql);
        foreach (array_filter(array_map('trim', explode(';', $sql))) as $statement) {
            if ($statement !== '') $pdo->exec($statement);
        }
    }

    $adminUser = envValue('ADMIN_USERNAME', 'admin');
    $adminPass = envValue('ADMIN_PASSWORD', 'admin123');
    $adminName = envValue('ADMIN_NAME', 'Administrator');
    $check = $pdo->prepare('SELECT id FROM users WHERE username = ?');
    $check->execute([$adminUser]);
    if (!$check->fetch()) {
        $insert = $pdo->prepare('INSERT INTO users (full_name, username, password_hash, role) VALUES (?, ?, ?, ?)');
        $insert->execute([$adminName, $adminUser, password_hash($adminPass, PASSWORD_DEFAULT), 'admin']);
    }

    echo "Database ready.\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Database setup failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
