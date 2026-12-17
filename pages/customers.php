<?php $page = 'customers'; require __DIR__ . '/../includes/header.php'; ?>
<div class="card p-3"><div class="d-flex gap-2 mb-3 flex-wrap"><input id="q" class="form-control" style="max-width:300px" placeholder="Ism yoki telefon...">
<button class="btn btn-primary ms-auto" onclick="openForm()"><i class="fa-solid fa-user-plus"></i> Mijoz qo‘shish</button></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Ism</th><th>Telefon</th><th>Qarz</th><th></th></tr></thead><tbody id="rows"></tbody></table></div></div>
<div class="modal fade" id="m"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Mijoz</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body"><input type="hidden" id="id"><label class="form-label">Ism</label><input id="full_name" class="form-control mb-2"><label class="form-label">Telefon</label><input id="phone" class="form-control"></div>
<div class="modal-footer"><button class="btn btn-primary" onclick="save()">Saqlash</button></div></div></div></div>
<div class="modal fade" id="h"><div class="modal-dialog modal-lg"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="ht"></h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
<div class="modal-body table-responsive"><table class="table table-sm"><thead><tr><th>№</th><th>Sana</th><th>Jami</th><th>To‘langan</th><th>Qarz</th></tr></thead><tbody id="hb"></tbody></table></div></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
let list = [], modal;
async function load() {
  try { list = (await api('customers.php?action=list&q=' + encodeURIComponent($('q').value))).data; } catch (e) { return toast(e.message, false); }
  $('rows').innerHTML = list.map(c => `<tr><td>${esc(c.full_name)}</td><td>${esc(c.phone || '—')}</td><td><span class="badge ${c.debt > 0 ? 'bg-danger' : 'bg-success'}">${fmt(c.debt)}</span></td>
  <td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-secondary" onclick="hist(${c.id})" title="Xaridlar tarixi"><i class="fa-solid fa-clock-rotate-left"></i></button>
  <button class="btn btn-sm btn-outline-success" onclick="pay(${c.id})" title="Qarzni to‘lash"><i class="fa-solid fa-hand-holding-dollar"></i></button>
  <button class="btn btn-sm btn-outline-primary" onclick="openForm(${c.id})"><i class="fa-solid fa-pen"></i></button>
  <button class="btn btn-sm btn-outline-danger" onclick="del(${c.id})"><i class="fa-solid fa-trash"></i></button></td></tr>`).join('') || '<tr><td colspan="4" class="text-center text-muted">Mijoz yo‘q</td></tr>';
}
function openForm(id) { const c = list.find(x => x.id == id) || { id: '', full_name: '', phone: '' }; $('id').value = c.id; $('full_name').value = c.full_name; $('phone').value = c.phone || ''; modal = bootstrap.Modal.getOrCreateInstance($('m')); modal.show(); }
async function save() { try { await api('customers.php?action=save', { id: $('id').value, full_name: $('full_name').value, phone: $('phone').value }); modal.hide(); toast('Saqlandi'); load(); } catch (e) { toast(e.message, false); } }
async function del(id) { if (!confirm('O‘chirilsinmi?')) return; try { await api('customers.php?action=delete', { id }); load(); } catch (e) { toast(e.message, false); } }
async function pay(id) {
  const c = list.find(x => x.id == id); const v = prompt('Qarz: ' + fmt(c.debt) + '\nTo‘lanayotgan summa:'); if (!v) return;
  try { await api('customers.php?action=pay', { id, amount: v }); toast('Qarz to‘landi'); load(); } catch (e) { toast(e.message, false); }
}
async function hist(id) {
  try { const r = await api('customers.php?action=history&id=' + id); $('ht').textContent = 'Xaridlar tarixi: ' + list.find(x => x.id == id).full_name;
    $('hb').innerHTML = r.data.map(s => `<tr><td>${s.id}</td><td>${s.created_at}</td><td>${fmt(s.total)}</td><td>${fmt(+s.paid_cash + +s.paid_card)}</td><td>${fmt(s.debt_amount)}</td></tr>`).join('') || '<tr><td colspan="5" class="text-muted text-center">Xarid yo‘q</td></tr>';
    bootstrap.Modal.getOrCreateInstance($('h')).show(); } catch (e) { toast(e.message, false); }
}
let t; $('q').oninput = () => { clearTimeout(t); t = setTimeout(load, 250); };
load();
</script></body></html>
