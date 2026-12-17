<?php $page = 'products'; require __DIR__ . '/../includes/header.php'; ?>
<div class="card p-3">
  <div class="d-flex gap-2 mb-3 flex-wrap">
    <input id="q" class="form-control" style="max-width:320px" placeholder="Nomi yoki shtrix-kod...">
    <button class="btn btn-primary ms-auto" onclick="openForm()"><i class="fa-solid fa-plus"></i> Mahsulot qo‘shish</button>
  </div>
  <div class="table-responsive"><table class="table align-middle">
    <thead><tr><th>Nomi</th><th>Shtrix-kod</th><th>Kategoriya</th><th>Olish</th><th>Sotish</th><th>Miqdor</th><th></th></tr></thead>
    <tbody id="rows"></tbody></table></div>
</div>
<div class="modal fade" id="m"><div class="modal-dialog"><div class="modal-content">
  <div class="modal-header"><h5 class="modal-title" id="mt"></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
  <div class="modal-body row g-3">
    <input type="hidden" id="id">
    <div class="col-12"><label class="form-label">Nomi</label><input id="name" class="form-control"></div>
    <div class="col-6"><label class="form-label">Shtrix-kod</label><input id="barcode" class="form-control"></div>
    <div class="col-6"><label class="form-label">Kategoriya</label><select id="category_id" class="form-select"></select></div>
    <div class="col-6"><label class="form-label">Sotib olish narxi</label><input id="cost_price" type="number" min="0" class="form-control"></div>
    <div class="col-6"><label class="form-label">Sotish narxi</label><input id="sell_price" type="number" min="0" class="form-control"></div>
    <div class="col-6"><label class="form-label">Miqdor</label><input id="quantity" type="number" min="0" class="form-control"><div class="form-text" id="qhint"></div></div>
    <div class="col-6"><label class="form-label">Minimal qoldiq</label><input id="min_quantity" type="number" min="0" value="5" class="form-control"></div>
  </div>
  <div class="modal-footer"><button class="btn btn-primary" onclick="save()">Saqlash</button></div>
</div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
let list = [], modal;
const F = ['id','name','barcode','category_id','cost_price','sell_price','quantity','min_quantity'];
async function load() {
  try { list = (await api('products.php?action=list&q=' + encodeURIComponent(q.value))).data; } catch (e) { return toast(e.message, false); }
  rows.innerHTML = list.map(p => `<tr><td>${esc(p.name)}</td><td>${esc(p.barcode || '—')}</td><td>${esc(p.category || '—')}</td><td>${fmt(p.cost_price)}</td><td>${fmt(p.sell_price)}</td>
  <td><span class="badge ${p.quantity <= p.min_quantity ? 'bg-danger' : 'bg-primary'}">${p.quantity}</span></td>
  <td class="text-end"><button class="btn btn-sm btn-outline-primary" onclick="openForm(${p.id})"><i class="fa-solid fa-pen"></i></button>
  <button class="btn btn-sm btn-outline-danger" onclick="del(${p.id})"><i class="fa-solid fa-trash"></i></button></td></tr>`).join('') || '<tr><td colspan="7" class="text-center text-muted">Mahsulot yo‘q</td></tr>';
}
async function openForm(pid) {
  const cats = (await api('products.php?action=categories')).data;
  category_id.innerHTML = '<option value="">—</option>' + cats.map(c => `<option value="${c.id}">${esc(c.name)}</option>`).join('');
  const p = list.find(x => x.id == pid) || { id: '', name: '', barcode: '', category_id: '', cost_price: '', sell_price: '', quantity: 0, min_quantity: 5 };
  F.forEach(f => document.getElementById(f).value = p[f] ?? '');
  quantity.disabled = !!pid; qhint.textContent = pid ? 'Miqdorni Ombor bo‘limida o‘zgartiring' : '';
  mt.textContent = pid ? 'Mahsulotni tahrirlash' : 'Yangi mahsulot';
  modal = bootstrap.Modal.getOrCreateInstance(document.getElementById('m')); modal.show();
}
async function save() {
  const d = {}; F.forEach(f => d[f] = document.getElementById(f).value);
  try { await api('products.php?action=save', d); modal.hide(); toast('Saqlandi'); load(); } catch (e) { toast(e.message, false); }
}
async function del(id) {
  if (!confirm('Mahsulot o‘chirilsinmi?')) return;
  try { await api('products.php?action=delete', { id }); toast('O‘chirildi'); load(); } catch (e) { toast(e.message, false); }
}
let t; q.oninput = () => { clearTimeout(t); t = setTimeout(load, 250); };
load();
</script></body></html>
