<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db();
try {
    $d = date('Y-m-d'); $next = date('Y-m-d', strtotime('+1 day')); $m1 = date('Y-m-01');
    $st = $pdo->prepare('SELECT COALESCE(SUM(total),0) t, COALESCE(SUM(total-total_cost),0) p FROM sales WHERE created_at >= ? AND created_at < ?');
    $st->execute([$d, $next]); $today = $st->fetch();
    $st = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date = ?');
    $st->execute([$d]); $expToday = (float)$st->fetchColumn();
    $st = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date >= ?');
    $st->execute([$m1]); $expMonth = (float)$st->fetchColumn();
    $pr = $pdo->query('SELECT COUNT(*) n, COALESCE(SUM(quantity),0) q FROM products')->fetch();
    $low = $pdo->query('SELECT name, quantity, min_quantity FROM products WHERE quantity <= min_quantity ORDER BY quantity LIMIT 10')->fetchAll();

    $st = $pdo->prepare('SELECT DATE(created_at) d, SUM(total) t FROM sales WHERE created_at >= ? GROUP BY DATE(created_at)');
    $st->execute([date('Y-m-d', strtotime('-6 days'))]);
    $map = array_column($st->fetchAll(), 't', 'd'); $daily = [];
    for ($i = 6; $i >= 0; $i--) { $k = date('Y-m-d', strtotime("-$i days")); $daily[] = ['label' => date('d.m', strtotime($k)), 'total' => (float)($map[$k] ?? 0)]; }

    $st = $pdo->prepare("SELECT DATE_FORMAT(created_at,'%Y-%m') m, SUM(total) t FROM sales WHERE created_at >= ? GROUP BY m");
    $st->execute([date('Y-m-01', strtotime('-11 months'))]);
    $map = array_column($st->fetchAll(), 't', 'm'); $monthly = [];
    for ($i = 11; $i >= 0; $i--) { $k = date('Y-m', strtotime(date('Y-m-01') . " -$i months")); $monthly[] = ['label' => $k, 'total' => (float)($map[$k] ?? 0)]; }

    json_out(['ok' => true,
        'sales_today' => (float)$today['t'],
        'net_profit_today' => (float)$today['p'] - $expToday, // yalpi foyda − bugungi xarajat
        'expenses_month' => $expMonth,
        'products' => (int)$pr['n'], 'units' => (int)$pr['q'],
        'low' => $low, 'daily' => $daily, 'monthly' => $monthly]);
} catch (Throwable $e) { error_log($e->getMessage()); json_out(['ok' => false, 'error' => 'Server xatosi'], 500); }
