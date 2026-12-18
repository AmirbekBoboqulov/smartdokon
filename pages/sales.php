<?php $page = 'sales'; require __DIR__ . '/../includes/header.php'; ?>
<div class="row g-3">
  <div class="col-lg-7"><div class="card p-3">
    <input id="q" class="form-control form-control-lg mb-3" placeholder="Mahsulot nomi yoki shtrix-kod (Enter)..." autofocus>
    <div class="row g-2" id="res"></div>
  </div></div>
  <div class="col-lg-5"><div class="card p-3">
    <h5 class="fw-bold"><i class="fa-solid fa-cart-shopping"></i> Savat</h5>
    <div id="cart" class="mb-2"></div>
    <div class="d-flex justify-content-between fs-4 fw-bold border-top pt-2"><span>Jami:</span><span id="total">0 so‘m</span></div>
    <div class="row g-2 my-2">
      <div class="col-6"><label class="small">Naqd</label><input id="cash" type="number" min="0" class="form-control" value="0"></div>
      <div class="col-6"><label class="small">Karta</label><input id="card" type="number" min="0" class="form-control" value="0"></div>
    </div>
    <label class="small">Mijoz (qarzga sotish uchun)</label><select id="cust" class="form-select mb-1"><option value="">— Mijozsiz —</option></select>
    <div class="small mb-2">Qarz: <b id="debt" class="text-danger">0 so‘m</b></div>
    <div class="d-flex gap-2 mb-2">
      <button class="btn btn-outline-primary flex-fill" onclick="payAll('cash')"><i class="fa-solid fa-money-bill"></i> Hammasi naqd</button>
      <button class="btn btn-outline-primary flex-fill" onclick="payAll('card')"><i class="fa-solid fa-credit-card"></i> Hammasi karta</button>
    </div>
    <!-- Separate actions: save without a receipt, or save and print a receipt. -->
    <div class="d-grid gap-2">
      <button class="btn btn-primary btn-lg w-100" onclick="checkout(false)"><i class="fa-solid fa-check"></i> Savdoni saqlash</button>
      <button class="btn btn-outline-primary btn-lg w-100" onclick="checkout(true)"><i class="fa-solid fa-receipt"></i> Chek bilan savdoni saqlash</button>
    </div>
  </div></div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
let prods = [], cart = [];
const total = () => cart.reduce((s, i) => s + i.price * i.qty, 0);
async function find() {
  try { prods = (await api('products.php?action=list&q=' + encodeURIComponent(q.value))).data; } catch (e) { return toast(e.message, false); }
  res.innerHTML = prods.slice(0, 24).map(p => `<div class="col-6 col-md-4"><div class="prod-tile border rounded p-2 h-100" onclick="add(${p.id})">
    <div class="fw-semibold small">${esc(p.name)}</div><div class="text-primary fw-bold">${fmt(p.sell_price)}</div><div class="small text-muted">Qoldiq: ${p.quantity}</div></div></div>`).join('');
}
function add(id) {
  const p = prods.find(x => x.id == id); if (!p) return;
  const i = cart.find(x => x.id == id);
  const have = i ? i.qty : 0;
  if (have + 1 > p.quantity) return toast('Omborda yetarli emas', false);
  i ? i.qty++ : cart.push({ id: p.id, name: p.name, price: +p.sell_price, qty: 1, max: p.quantity });
  draw();
}
function setQty(id, v) {
  const i = cart.find(x => x.id == id); v = parseInt(v) || 0;
  if (v > i.max) { toast('Omborda faqat ' + i.max + ' dona', false); v = i.max; }
  if (v <= 0) cart = cart.filter(x => x.id != id); else i.qty = v;
  draw();
}
const cart_ = document.getElementById('cart');
function draw() {
  cart_.innerHTML = cart.map(i => `<div class="d-flex align-items-center gap-2 mb-2"><div class="flex-grow-1 small">${esc(i.name)}<br><b>${fmt(i.price * i.qty)}</b></div>
    <input type="number" min="0" value="${i.qty}" class="form-control form-control-sm" style="width:70px" onchange="setQty(${i.id}, this.value)">
    <button class="btn btn-sm btn-outline-danger" onclick="setQty(${i.id},0)"><i class="fa-solid fa-xmark"></i></button></div>`).join('') || '<div class="text-muted">Savat bo‘sh</div>';
  document.getElementById('total').textContent = fmt(total()); showDebt();
}
function showDebt() { $('debt').textContent = fmt(Math.max(0, total() - (+cash.value || 0) - (+card.value || 0))); }
cash.oninput = card.oninput = showDebt;
api('customers.php?action=list').then(r => cust.innerHTML += r.data.map(c => `<option value="${c.id}">${esc(c.full_name)}${c.debt > 0 ? ' (qarz ' + fmt(c.debt) + ')' : ''}</option>`).join(''));
function payAll(t) { cash.value = t === 'cash' ? total() : 0; card.value = t === 'card' ? total() : 0; showDebt(); }
async function checkout(withReceipt = false) {
  if (!cart.length) return toast('Savat bo‘sh', false);
  let w = null;
  if (withReceipt) {
    w = window.open('', '_blank', 'width=360,height=600');
    if (!w) return toast('Chek oynasi brauzer tomonidan bloklandi', false);
  }
  try {
    const r = await api('sales.php?action=create', { items: cart.map(i => ({ product_id: i.id, qty: i.qty })), paid_cash: cash.value || 0, paid_card: card.value || 0, customer_id: cust.value || null });
    toast('Savdo saqlandi №' + r.sale_id);
    if (withReceipt) printReceipt(r.sale_id, w);
    cart = []; cash.value = card.value = 0; draw(); find();
  } catch (e) { if (w) w.close(); toast(e.message, false); }
}
async function printReceipt(id, w) {
  const r = await (await fetch(BASE + '/api/sales.php?action=receipt&id=' + id)).json();
  if (!r.ok) { w.close(); return; }
  w.document.write(`<html><head><title>Chek №${id}</title><style>body{font:13px monospace;width:300px;margin:8px}hr{border:0;border-top:1px dashed #000}.r{display:flex;justify-content:space-between}</style></head><body>
  <h3 style="text-align:center;margin:4px">${esc(r.shop.name)}</h3><div style="text-align:center">${esc(r.shop.address)}<br>${esc(r.shop.phone)}</div><hr>
  Chek №${id}<br>${r.sale.created_at}<br>Kassir: ${esc(r.sale.cashier)}<hr>
  ${r.items.map(i => `${esc(i.name)}<div class="r"><span>${i.quantity} x ${fmt(i.sell_price)}</span><b>${fmt(i.subtotal)}</b></div>`).join('')}<hr>
  <div class="r"><b>JAMI:</b><b>${fmt(r.sale.total)}</b></div><div class="r"><span>Naqd:</span><span>${fmt(r.sale.paid_cash)}</span></div><div class="r"><span>Karta:</span><span>${fmt(r.sale.paid_card)}</span></div>
  <hr><div style="text-align:center">Xaridingiz uchun rahmat!</div><script>window.onload=()=>window.print()<\/script></body></html>`);
  w.document.close();
}
let t; q.oninput = () => { clearTimeout(t); t = setTimeout(find, 250); };
q.onkeydown = e => { if (e.key === 'Enter') { const p = prods.find(x => x.barcode === q.value.trim()) || (prods.length === 1 && prods[0]); if (p) { add(p.id); q.value = ''; find(); } } };
find(); draw();
</script></body></html>
