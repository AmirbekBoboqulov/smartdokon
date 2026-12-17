<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db();
try {
    $p = $_GET['period'] ?? 'day'; $t = date('Y-m-d');
    if ($p === 'week') { $from = date('Y-m-d', strtotime('monday this week')); $to = $t; }
    elseif ($p === 'month') { $from = date('Y-m-01'); $to = $t; }
    elseif ($p === 'custom') { $from = $_GET['from'] ?? ''; $to = $_GET['to'] ?? ''; }
    else { $from = $to = $t; }
    foreach ([$from, $to] as $d) { $x = DateTime::createFromFormat('Y-m-d', $d); if (!$x || $x->format('Y-m-d') !== $d) throw new RuntimeException('Sana noto‘g‘ri'); }
    if ($from > $to) throw new RuntimeException('Boshlanish sanasi tugash sanasidan katta');
    $next = date('Y-m-d', strtotime("$to +1 day"));

    $st = $pdo->prepare('SELECT COUNT(*) n, COALESCE(SUM(total),0) rev, COALESCE(SUM(total_cost),0) cogs FROM sales WHERE created_at >= ? AND created_at < ?');
    $st->execute([$from, $next]); $s = $st->fetch();
    $st = $pdo->prepare('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE expense_date BETWEEN ? AND ?');
    $st->execute([$from, $to]); $exp = (float)$st->fetchColumn();
    $st = $pdo->prepare('SELECT p.name, SUM(si.quantity) qty, SUM(si.subtotal) sum FROM sale_items si JOIN sales s ON s.id=si.sale_id JOIN products p ON p.id=si.product_id WHERE s.created_at >= ? AND s.created_at < ? GROUP BY p.id, p.name ORDER BY qty DESC LIMIT 10');
    $st->execute([$from, $next]); $top = $st->fetchAll();
    $st = $pdo->prepare('SELECT DATE(created_at) d, COUNT(*) n, SUM(total) rev, SUM(total-total_cost) profit FROM sales WHERE created_at >= ? AND created_at < ? GROUP BY DATE(created_at) ORDER BY d');
    $st->execute([$from, $next]); $days = $st->fetchAll();
    $gross = (float)$s['rev'] - (float)$s['cogs'];
    $res = ['ok' => true, 'from' => $from, 'to' => $to, 'sales_count' => (int)$s['n'], 'revenue' => (float)$s['rev'],
            'cogs' => (float)$s['cogs'], 'gross_profit' => $gross, 'expenses' => $exp, 'net_profit' => $gross - $exp, 'top' => $top, 'days' => $days];

    if (($_GET['format'] ?? '') === 'csv') { // Excel ochadigan CSV (UTF-8 BOM, ';' ajratgich)
        header('Content-Type: text/csv; charset=utf-8');
        header("Content-Disposition: attachment; filename=hisobot_{$from}_{$to}.csv");
        echo "\xEF\xBB\xBF"; $o = fopen('php://output', 'w');
        fputcsv($o, ['SmartDo‘kon hisoboti', "$from — $to"], ';');
        foreach ([['Savdolar soni', $res['sales_count']], ['Jami daromad', $res['revenue']], ['Tannarx', $res['cogs']], ['Yalpi foyda', $gross], ['Jami xarajat', $exp], ['Sof foyda', $res['net_profit']]] as $r) fputcsv($o, $r, ';');
        fputcsv($o, [], ';'); fputcsv($o, ['Sana', 'Savdolar', 'Daromad', 'Foyda'], ';');
        foreach ($days as $r) fputcsv($o, [$r['d'], $r['n'], $r['rev'], $r['profit']], ';');
        fputcsv($o, [], ';'); fputcsv($o, ['Eng ko‘p sotilgan', 'Soni', 'Summa'], ';');
        foreach ($top as $r) fputcsv($o, [$r['name'], $r['qty'], $r['sum']], ';');
        exit;
    }
    json_out($res);
} catch (RuntimeException $e) { json_out(['ok' => false, 'error' => $e->getMessage()], 422); }
catch (Throwable $e) { error_log($e->getMessage()); json_out(['ok' => false, 'error' => 'Server xatosi'], 500); }
