<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db(); $in = body(); $a = $_GET['action'] ?? 'list';
function valid_date($d) { $x = DateTime::createFromFormat('Y-m-d', (string)$d); return $x && $x->format('Y-m-d') === $d; }
try {
    if ($a === 'list') {
        $from = $_GET['from'] ?? date('Y-m-01'); $to = $_GET['to'] ?? date('Y-m-d');
        if (!valid_date($from) || !valid_date($to)) throw new RuntimeException('Sana noto‘g‘ri');
        $st = $pdo->prepare('SELECT * FROM expenses WHERE expense_date BETWEEN ? AND ? ORDER BY expense_date DESC, id DESC');
        $st->execute([$from, $to]); $r = $st->fetchAll();
        json_out(['ok' => true, 'data' => $r, 'total' => array_sum(array_column($r, 'amount'))]);
    }
    if ($a === 'add') {
        $amount = (float)($in['amount'] ?? 0);
        if (!in_array($in['type'] ?? '', ['ijara', 'elektr', 'maosh', 'transport', 'boshqa'], true) || $amount <= 0 || !valid_date($in['expense_date'] ?? ''))
            throw new RuntimeException('Turi, summa yoki sana noto‘g‘ri');
        $pdo->prepare('INSERT INTO expenses (type,amount,note,expense_date,user_id) VALUES (?,?,?,?,?)')
            ->execute([$in['type'], $amount, mb_substr(trim($in['note'] ?? ''), 0, 250), $in['expense_date'], $_SESSION['user_id']]);
        json_out(['ok' => true]);
    }
    if ($a === 'delete') { $pdo->prepare('DELETE FROM expenses WHERE id=?')->execute([(int)($in['id'] ?? 0)]); json_out(['ok' => true]); }
    json_out(['ok' => false, 'error' => 'Noma’lum amal'], 400);
} catch (RuntimeException $e) { json_out(['ok' => false, 'error' => $e->getMessage()], 422); }
catch (Throwable $e) { error_log($e->getMessage()); json_out(['ok' => false, 'error' => 'Server xatosi'], 500); }
