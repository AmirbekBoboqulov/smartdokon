<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db(); $in = body(); $a = $_GET['action'] ?? 'list';
try {
    if ($a === 'list') {
        $r = $pdo->query('SELECT id, name, barcode, quantity, min_quantity, cost_price, quantity*cost_price AS value FROM products ORDER BY (quantity<=min_quantity) DESC, name')->fetchAll();
        json_out(['ok' => true, 'data' => $r, 'total_value' => array_sum(array_column($r, 'value'))]);
    }
    if ($a === 'history') {
        json_out(['ok' => true, 'data' => $pdo->query('SELECT h.type, h.quantity, h.note, h.created_at, p.name FROM stock_history h JOIN products p ON p.id=h.product_id ORDER BY h.id DESC LIMIT 100')->fetchAll()]);
    }
    if ($a === 'move') {
        $pid = (int)($in['product_id'] ?? 0); $qty = (int)($in['quantity'] ?? 0); $type = $in['type'] ?? '';
        if (!in_array($type, ['kirim', 'chiqim'], true) || $qty <= 0) throw new RuntimeException('Turi yoki miqdor noto‘g‘ri');
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT quantity FROM products WHERE id=? FOR UPDATE'); $st->execute([$pid]);
        $cur = $st->fetchColumn();
        if ($cur === false) throw new RuntimeException('Mahsulot topilmadi');
        if ($type === 'chiqim' && $cur < $qty) throw new RuntimeException("Omborda faqat $cur dona bor");
        $pdo->prepare('UPDATE products SET quantity = quantity ' . ($type === 'kirim' ? '+' : '-') . ' ? WHERE id=?')->execute([$qty, $pid]);
        $pdo->prepare('INSERT INTO stock_history (product_id,type,quantity,note,user_id) VALUES (?,?,?,?,?)')
            ->execute([$pid, $type, $qty, mb_substr(trim($in['note'] ?? ''), 0, 250), $_SESSION['user_id']]);
        $pdo->commit();
        json_out(['ok' => true]);
    }
    json_out(['ok' => false, 'error' => 'Noma’lum amal'], 400);
} catch (RuntimeException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); json_out(['ok' => false, 'error' => $e->getMessage()], 422); }
catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log($e->getMessage()); json_out(['ok' => false, 'error' => 'Server xatosi'], 500); }
