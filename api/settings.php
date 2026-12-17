<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db(); $in = body(); $a = $_GET['action'] ?? 'get';
try {
    if ($a === 'get') {
        $s = array_column($pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll(), 'setting_value', 'setting_key');
        $st = $pdo->prepare('SELECT full_name, username FROM users WHERE id=?'); $st->execute([$_SESSION['user_id']]);
        json_out(['ok' => true, 'settings' => $s, 'user' => $st->fetch()]);
    }
    if ($a === 'save_shop') {
        $up = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
        foreach (['shop_name', 'shop_address', 'shop_phone'] as $k) $up->execute([$k, mb_substr(trim($in[$k] ?? ''), 0, 200)]);
        json_out(['ok' => true]);
    }
    if ($a === 'save_profile') {
        $n = trim($in['full_name'] ?? ''); $new = $in['new_password'] ?? '';
        if ($n === '') throw new RuntimeException('Ismni kiriting');
        if ($new !== '') {
            if (strlen($new) < 6) throw new RuntimeException('Yangi parol kamida 6 belgi bo‘lsin');
            $st = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $st->execute([$_SESSION['user_id']]);
            if (!password_verify($in['current_password'] ?? '', $st->fetchColumn())) throw new RuntimeException('Joriy parol noto‘g‘ri');
            $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['user_id']]);
        }
        $pdo->prepare('UPDATE users SET full_name=? WHERE id=?')->execute([$n, $_SESSION['user_id']]);
        $_SESSION['user_name'] = $n; json_out(['ok' => true]);
    }
    json_out(['ok' => false, 'error' => 'Noma’lum amal'], 400);
} catch (RuntimeException $e) { json_out(['ok' => false, 'error' => $e->getMessage()], 422); }
catch (Throwable $e) { error_log($e->getMessage()); json_out(['ok' => false, 'error' => 'Server xatosi'], 500); }
