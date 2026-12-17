<?php
require_once __DIR__ . '/includes/helpers.php';
if (is_logged()) { header('Location: ' . BASE_URL . '/index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        $error = 'Xavfsizlik tokeni xato. Sahifani yangilang.';
    } else {
        $st = db()->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([trim($_POST['username'] ?? '')]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $u['id'];
            $_SESSION['user_name'] = $u['full_name'];
            $_SESSION['role'] = $u['role'];
            header('Location: ' . BASE_URL . '/index.php'); exit;
        }
        $error = 'Login yoki parol noto‘g‘ri';
    }
}
?><!DOCTYPE html>
<html lang="uz"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kirish — SmartDo‘kon</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>body{min-height:100vh;display:grid;place-items:center;background:linear-gradient(135deg,#0a2540,#1d4ed8)}
.box{width:100%;max-width:380px;border-radius:18px}</style></head>
<body><div class="card box shadow-lg p-4 m-3">
<h3 class="text-center fw-bold" style="color:#0a2540">SmartDo‘kon</h3>
<p class="text-center text-muted">Tizimga kirish</p>
<?php if ($error): ?><div class="alert alert-danger py-2"><?= e($error) ?></div><?php endif; ?>
<form method="post">
<input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
<div class="mb-3"><label class="form-label">Login</label><input name="username" class="form-control" required autofocus></div>
<div class="mb-3"><label class="form-label">Parol</label><input type="password" name="password" class="form-control" required></div>
<button class="btn btn-primary w-100">Kirish</button>
</form></div></body></html>
