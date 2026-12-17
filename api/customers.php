<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$pdo = db(); $in = body(); $a = $_GET['action'] ?? 'list';
try {
    if ($a === 'list') {
        $q = '%' . trim($_GET['q'] ?? '') . '%';
        $st = $pdo->prepare('SELECT * FROM customers WHERE full_name LIKE ? OR phone LIKE ? ORDER BY full_name LIMIT 500');
        $st->execute([$q, $q]); json_out(['ok' => true, 'data' => $st->fetchAll()]);
    }
    if ($a === 'save') {
        $id = (int)($in['id'] ?? 0); $n = trim($in['full_name'] ?? ''); $ph = trim($in['phone'] ?? '');
        if ($n === '') throw new RuntimeException('Mijoz ismini kiriting');
        if ($id) $pdo->prepare('UPDATE customers SET full_name=?, phone=? WHERE id=?')->execute([$n, $ph, $id]);
        else $pdo->prepare('INSERT INTO customers (full_name, phone) VALUES (?,?)')->execute([$n, $ph]);
        json_out(['ok' => true]);
    }
    if ($a === 'delete') {
        $id = (int)($in['id'] ?? 0);
        $st = $pdo->prepare('SELECT debt FROM customers WHERE id=?'); $st->execute([$id]);
        if ((float)$st->fetchColumn() > 0) throw new RuntimeException('Qarzi bor mijozni o‘chirib bo‘lmaydi');
        $pdo->prepare('DELETE FROM customers WHERE id=?')->execute([$id]); json_out(['ok' => true]);
    }
    if ($a === 'pay') { // qarzni to'lash
        $id = (int)($in['id'] ?? 0); $amt = round((float)($in['amount'] ?? 0), 2);
        $pdo->beginTransaction();
        $st = $pdo->prepare('SELECT debt FROM customers WHERE id=? FOR UPDATE'); $st->execute([$id]);
        $debt = $st->fetchColumn();
        if ($debt === false) throw new RuntimeException('Mijoz topilmadi');
        if ($amt <= 0 || $amt > $debt) throw new RuntimeException('Summa 0 dan katta va qarzdan oshmasligi kerak');
        $pdo->prepare('UPDATE customers SET debt = debt - ? WHERE id=?')->execute([$amt, $id]);
        $pdo->commit(); json_out(['ok' => true]);
    }
    if ($a === 'history') {
        $st = $pdo->prepare('SELECT id, total, paid_cash, paid_card, debt_amount, created_at FROM sales WHERE customer_id=? ORDER BY id DESC LIMIT 100');
        $st->execute([(int)($_GET['id'] ?? 0)]); json_out(['ok' => true, 'data' => $st->fetchAll()]);
    }
    json_out(['ok' => false, 'error' => 'Noma’lum amal'], 400);
} catch (RuntimeException $e) { if ($pdo->inTransaction()) $pdo->rollBack(); json_out(['ok' => false, 'error' => $e->getMessage()], 422); }
catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); error_log($e->getMessage()); json_out(['ok' => false, 'error' => 'Server xatosi'], 500); }
