<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db(); $in = body(); $a = $_GET['action'] ?? 'list';
try {
    switch ($a) {
    case 'list':
        $q = '%' . trim($_GET['q'] ?? '') . '%';
        $st = $pdo->prepare('SELECT p.*, c.name AS category FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.name LIKE ? OR p.barcode LIKE ? ORDER BY p.name LIMIT 500');
        $st->execute([$q, $q]);
        json_out(['ok' => true, 'data' => $st->fetchAll()]);

    case 'save':
        $id = (int)($in['id'] ?? 0);
        $name = trim($in['name'] ?? '');
        $cost = (float)($in['cost_price'] ?? -1);
        $sell = (float)($in['sell_price'] ?? -1);
        $qty = (int)($in['quantity'] ?? 0);
        $min = (int)($in['min_quantity'] ?? 5);
        $cat = (int)($in['category_id'] ?? 0) ?: null;
        $bar = trim($in['barcode'] ?? '') ?: null;
        if ($name === '' || $cost < 0 || $sell < 0 || $qty < 0 || $min < 0)
            json_out(['ok' => false, 'error' => 'Maydonlarni to‘g‘ri to‘ldiring'], 422);
        if ($id) { // miqdor faqat Ombor (kirim/chiqim) orqali o‘zgaradi
            $pdo->prepare('UPDATE products SET name=?, barcode=?, cost_price=?, sell_price=?, min_quantity=?, category_id=? WHERE id=?')
                ->execute([$name, $bar, $cost, $sell, $min, $cat, $id]);
        } else {
            $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO products (name, barcode, cost_price, sell_price, quantity, min_quantity, category_id) VALUES (?,?,?,?,?,?,?)')
                ->execute([$name, $bar, $cost, $sell, $qty, $min, $cat]);
            $id = (int)$pdo->lastInsertId();
            if ($qty > 0) $pdo->prepare("INSERT INTO stock_history (product_id, type, quantity, note, user_id) VALUES (?, 'kirim', ?, 'Boshlang‘ich qoldiq', ?)")
                ->execute([$id, $qty, $_SESSION['user_id']]);
            $pdo->commit();
        }
        json_out(['ok' => true, 'id' => $id]);

    case 'delete':
        $pdo->prepare('DELETE FROM products WHERE id = ?')->execute([(int)($in['id'] ?? 0)]);
        json_out(['ok' => true]);

    case 'categories':
        json_out(['ok' => true, 'data' => $pdo->query('SELECT * FROM categories ORDER BY name')->fetchAll()]);

    case 'add_category':
        $n = trim($in['name'] ?? '');
        if ($n === '') json_out(['ok' => false, 'error' => 'Nom kiriting'], 422);
        $pdo->prepare('INSERT IGNORE INTO categories (name) VALUES (?)')->execute([$n]);
        json_out(['ok' => true]);

    default: json_out(['ok' => false, 'error' => 'Noma’lum amal'], 400);
    }
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    if ($ex->getCode() === '23000')
        json_out(['ok' => false, 'error' => 'Bu shtrix-kod band yoki mahsulot savdoda ishlatilgan, o‘chirib bo‘lmaydi'], 409);
    error_log($ex->getMessage());
    json_out(['ok' => false, 'error' => 'Server xatosi'], 500);
}
