<?php
require_once __DIR__ . '/../includes/helpers.php';
api_guard();
$id = (int)($_GET['id'] ?? 0);
?><!DOCTYPE html>
<html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Chek #<?= $id ?> — SmartDo‘kon</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
  body{min-height:100vh;background:#eef3f8;font-family:Arial,sans-serif}
  .receipt-wrap{max-width:620px;margin:34px auto;padding:0 16px}
  .receipt-card{background:#fff;border-radius:18px;box-shadow:0 12px 35px #17324d1c;padding:20px}
  #receiptCanvas{display:block;width:min(100%,420px);height:auto;margin:12px auto 0;border:1px solid #e5e7eb;border-radius:8px;background:#fff}
</style></head><body>
<main class="receipt-wrap">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <a class="btn btn-outline-secondary" href="sales.php">← Savdoga qaytish</a>
    <button id="download" class="btn btn-primary" disabled>Rasmni yuklash</button>
  </div>
  <section class="receipt-card"><h4 class="text-center mb-1">Chek #<?= $id ?></h4><p id="status" class="text-center text-muted mb-2">Chek tayyorlanmoqda...</p><canvas id="receiptCanvas"></canvas></section>
</main>
<script>
const id = <?= json_encode($id) ?>, canvas = document.getElementById('receiptCanvas'), ctx = canvas.getContext('2d'), download = document.getElementById('download');
const money = n => Number(n || 0).toLocaleString('uz-UZ') + ' so‘m';
const text = (value, x, y, size = 15, align = 'left', bold = false) => { ctx.font = `${bold ? '700' : '400'} ${size}px Arial`; ctx.textAlign = align; ctx.fillStyle = '#111827'; ctx.fillText(String(value ?? ''), x, y); };
async function renderReceipt() {
  const r = await (await fetch('../api/sales.php?action=receipt&id=' + encodeURIComponent(id))).json();
  if (!r.ok) throw new Error(r.error || 'Chek topilmadi');
  const rows = r.items || [], height = 310 + rows.length * 42;
  canvas.width = 840; canvas.height = height * 2; canvas.style.aspectRatio = `840 / ${height * 2}`;
  ctx.scale(2, 2); const w = 420; ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, w, height);
  text(r.shop.name || 'SmartDo‘kon', w / 2, 34, 24, 'center', true); text(r.shop.address || '', w / 2, 57, 13, 'center'); text(r.shop.phone || '', w / 2, 77, 13, 'center');
  ctx.setLineDash([5, 5]); ctx.beginPath(); ctx.moveTo(20, 94); ctx.lineTo(400, 94); ctx.stroke(); ctx.setLineDash([]);
  text('Chek #' + id, 20, 119, 14, 'left', true); text(r.sale.created_at, 400, 119, 13, 'right'); text('Kassir: ' + (r.sale.cashier || ''), 20, 140, 13);
  let y = 172; rows.forEach(item => { text(item.name, 20, y, 14, 'left', true); text(`${item.quantity} x ${money(item.sell_price)}`, 20, y + 21, 12); text(money(item.subtotal), 400, y + 21, 13, 'right', true); y += 42; });
  ctx.beginPath(); ctx.moveTo(20, y); ctx.lineTo(400, y); ctx.stroke(); y += 29;
  text('JAMI:', 20, y, 17, 'left', true); text(money(r.sale.total), 400, y, 17, 'right', true); y += 27;
  text('Naqd:', 20, y, 13); text(money(r.sale.paid_cash), 400, y, 13, 'right'); y += 22;
  text('Karta:', 20, y, 13); text(money(r.sale.paid_card), 400, y, 13, 'right'); y += 36;
  text('Xaridingiz uchun rahmat!', w / 2, y, 14, 'center', true); document.getElementById('status').textContent = 'Chek rasmi tayyor'; download.disabled = false;
  download.onclick = () => { const a = document.createElement('a'); a.download = `chek-${id}.png`; a.href = canvas.toDataURL('image/png'); a.click(); };
}
renderReceipt().catch(e => document.getElementById('status').textContent = e.message);
</script></body></html>
