<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db(); $a = $_GET['action'] ?? '';
try {
    if ($a === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $in = body();
        $items = $in['items'] ?? [];
        $cash = round((float)($in['paid_cash'] ?? 0), 2);
        $card = round((float)($in['paid_card'] ?? 0), 2);
        $custId = (int)($in['customer_id'] ?? 0) ?: null;
        if (!$items || $cash < 0 || $card < 0) json_out(['ok' => false, 'error' => 'Savat bo‘sh yoki to‘lov xato'], 422);

        $pdo->beginTransaction();
        $merged = [];
        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? 0); $qty = (int)($it['qty'] ?? 0);
            if ($pid <= 0 || $qty <= 0) throw new RuntimeException('Mahsulot soni noto‘g‘ri');
            $merged[$pid] = ($merged[$pid] ?? 0) + $qty;
        }

        $total = 0; $totalCost = 0; $rows = [];
        foreach ($merged as $pid => $qty) {
            // Narx va qoldiq faqat bazadan olinadi (mijoz yuborgan narxga ishonilmaydi)
            $st = $pdo->prepare('SELECT id, name, cost_price, sell_price, quantity FROM products WHERE id = ? FOR UPDATE');
            $st->execute([$pid]); $p = $st->fetch();
            if (!$p) throw new RuntimeException('Mahsulot topilmadi');
            if ($p['quantity'] < $qty) throw new RuntimeException("«{$p['name']}» omborda yetarli emas (qoldiq: {$p['quantity']})");
            $sub = round($p['sell_price'] * $qty, 2);
            $total += $sub; $totalCost += round($p['cost_price'] * $qty, 2);
            $rows[] = [$p, $qty, $sub];
        }
        $debt = round($total - $cash - $card, 2);
        if ($debt < 0) throw new RuntimeException('To‘lov summasi jami summadan ko‘p');
        if ($debt > 0 && !$custId) throw new RuntimeException('Qarzga savdo uchun mijozni tanlang');

        $pdo->prepare('INSERT INTO sales (user_id, customer_id, total, total_cost, paid_cash, paid_card, debt_amount) VALUES (?,?,?,?,?,?,?)')
            ->execute([$_SESSION['user_id'], $custId, $total, $totalCost, $cash, $card, $debt]);
        $saleId = (int)$pdo->lastInsertId();

        $insItem = $pdo->prepare('INSERT INTO sale_items (sale_id, product_id, quantity, cost_price, sell_price, subtotal) VALUES (?,?,?,?,?,?)');
        $upd = $pdo->prepare('UPDATE products SET quantity = quantity - ? WHERE id = ?');
        $hist = $pdo->prepare("INSERT INTO stock_history (product_id, type, quantity, note, user_id) VALUES (?, 'sotuv', ?, ?, ?)");
        foreach ($rows as [$p, $qty, $sub]) {
            $insItem->execute([$saleId, $p['id'], $qty, $p['cost_price'], $p['sell_price'], $sub]);
            $upd->execute([$qty, $p['id']]);
            $hist->execute([$p['id'], $qty, "Savdo #$saleId", $_SESSION['user_id']]);
        }
        if ($debt > 0) $pdo->prepare('UPDATE customers SET debt = debt + ? WHERE id = ?')->execute([$debt, $custId]);
        $pdo->commit();
        json_out(['ok' => true, 'sale_id' => $saleId, 'total' => $total, 'debt' => $debt]);
    }

    if ($a === 'receipt') { // chek uchun ma'lumot
        $id = (int)($_GET['id'] ?? 0);
        $st = $pdo->prepare('SELECT s.*, u.full_name AS cashier, c.full_name AS customer FROM sales s
            JOIN users u ON u.id = s.user_id LEFT JOIN customers c ON c.id = s.customer_id WHERE s.id = ?');
        $st->execute([$id]); $sale = $st->fetch();
        if (!$sale) json_out(['ok' => false, 'error' => 'Chek topilmadi'], 404);
        $st = $pdo->prepare('SELECT p.name, si.quantity, si.sell_price, si.subtotal FROM sale_items si JOIN products p ON p.id = si.product_id WHERE si.sale_id = ?');
        $st->execute([$id]);
        json_out(['ok' => true, 'sale' => $sale, 'items' => $st->fetchAll(),
            'shop' => ['name' => setting('shop_name'), 'address' => setting('shop_address'), 'phone' => setting('shop_phone')]]);
    }
    json_out(['ok' => false, 'error' => 'Noma’lum amal'], 400);
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    json_out(['ok' => false, 'error' => $ex->getMessage()], 422);
} catch (Throwable $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log($ex->getMessage());
    json_out(['ok' => false, 'error' => 'Server xatosi'], 500);
}
