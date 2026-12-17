<?php $page = 'stock'; require __DIR__ . '/../includes/header.php'; ?>
<div class="row g-3 mb-3"><div class="col-md-6 col-xl-4"><div class="stat d-flex gap-3 align-items-center"><div class="ico"><i class="fa-solid fa-coins"></i></div><div><div class="text-muted small">Ombor qiymati (tannarx bo‘yicha)</div><div class="val" id="tv">—</div></div></div></div></div>
<div class="card p-3 mb-3"><div class="table-responsive"><table class="table align-middle">
<thead><tr><th>Mahsulot</th><th>Qoldiq</th><th>Qiymati</th><th></th></tr></thead><tbody id="rows"></tbody></table></div></div>
<div class="card p-3"><h6 class="fw-bold">Oxirgi harakatlar</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Sana</th><th>Mahsulot</th><th>Tur</th><th>Soni</th><th>Izoh</th></tr></thead><tbody id="hist"></tbody></table></div></div>
<div class="modal fade" id="m"><div class="modal-dialog"><div class="modal-content">
<div class="modal-header"><h5 class="modal-title" id="mt"></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><input type="hidden" id="pid"><input type="hidden" id="type">
<label class="form-label">Miqdor</label><input id="qty" type="number" min="1" class="form-control mb-2">
<label class="form-label">Izoh</label><input id="note" class="form-control"></div>
<div class="modal-footer"><button class="btn btn-primary" onclick="move()">Saqlash</button></div></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
let modal;
async function load() {
  try {
    const r = await api('stock.php?action=list'); $('tv').textContent = fmt(r.total_value);
    $('rows').innerHTML = r.data.map(p => `<tr class="${p.quantity <= p.min_quantity ? 'table-danger' : ''}"><td>${esc(p.name)}${p.quantity <= p.min_quantity ? ' <span class="badge bg-danger">Kam qolgan!</span>' : ''}</td><td>${p.quantity}</td><td>${fmt(p.value)}</td>
    <td class="text-end text-nowrap"><button class="btn btn-sm btn-success" onclick="openM(${p.id},'kirim','${esc(p.name).replace(/'/g, '')}')"><i class="fa-solid fa-plus"></i> Kirim</button>
    <button class="btn btn-sm btn-warning" onclick="openM(${p.id},'chiqim','${esc(p.name).replace(/'/g, '')}')"><i class="fa-solid fa-minus"></i> Chiqim</button></td></tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted">Mahsulot yo‘q</td></tr>';
    const h = await api('stock.php?action=history');
    $('hist').innerHTML = h.data.map(x => `<tr><td>${x.created_at}</td><td>${esc(x.name)}</td><td>${x.type}</td><td>${x.quantity}</td><td>${esc(x.note)}</td></tr>`).join('');
  } catch (e) { toast(e.message, false); }
}
function openM(id, type, n) { $('pid').value = id; $('type').value = type; $('qty').value = ''; $('note').value = ''; $('mt').textContent = n + ' — ' + type; modal = bootstrap.Modal.getOrCreateInstance($('m')); modal.show(); }
async function move() {
  try { await api('stock.php?action=move', { product_id: $('pid').value, type: $('type').value, quantity: $('qty').value, note: $('note').value }); modal.hide(); toast('Saqlandi'); load(); } catch (e) { toast(e.message, false); }
}
load();
</script></body></html>
