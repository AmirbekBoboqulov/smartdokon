<?php
require_once __DIR__ . '/helpers.php';
require_login();
$menu = [
 'index'=>['Bosh sahifa','fa-chart-pie','index.php'],
 'products'=>['Mahsulotlar','fa-box','pages/products.php'],
 'sales'=>['Savdo','fa-cash-register','pages/sales.php'],
 'stock'=>['Ombor','fa-warehouse','pages/stock.php'],
 'expenses'=>['Xarajatlar','fa-wallet','pages/expenses.php'],
 'reports'=>['Hisobotlar','fa-file-lines','pages/reports.php'],
 'customers'=>['Mijozlar','fa-users','pages/customers.php'],
 'settings'=>['Sozlamalar','fa-gear','pages/settings.php'],
];
?><!DOCTYPE html>
<html lang="uz"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<title><?= e($menu[$page][0]) ?> — SmartDo‘kon</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
<link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
</head><body>
<aside id="sidebar">
  <div class="brand"><i class="fa-solid fa-store"></i> SmartDo‘kon</div>
  <nav>
  <?php foreach ($menu as $k => [$t, $ic, $href]): ?>
    <a href="<?= BASE_URL . '/' . $href ?>" class="<?= $k === $page ? 'active' : '' ?>"><i class="fa-solid <?= $ic ?>"></i><?= $t ?></a>
  <?php endforeach; ?>
  </nav>
  <a class="logout" href="<?= BASE_URL ?>/logout.php"><i class="fa-solid fa-right-from-bracket"></i>Chiqish</a>
</aside>
<main>
  <header class="topbar">
    <button class="btn btn-light d-lg-none" onclick="document.body.classList.toggle('menu-open')"><i class="fa-solid fa-bars"></i></button>
    <h4 class="m-0 fw-bold"><?= e($menu[$page][0]) ?></h4>
    <span class="ms-auto text-muted"><i class="fa-solid fa-user-circle"></i> <?= e($_SESSION['user_name']) ?></span>
  </header>
  <div class="content">
