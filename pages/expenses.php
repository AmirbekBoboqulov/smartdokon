<?php $page = 'expenses'; require __DIR__ . '/../includes/header.php'; ?>
<div class="card p-3 mb-3"><div class="row g-2 align-items-end">
<div class="col-6 col-md-2"><label class="small">Turi</label><select id="type" class="form-select"><option value="ijara">Ijara</option><option value="elektr">Elektr energiyasi</option><option value="maosh">Ishchilar maoshi</option><option value="transport">Transport</option><option value="boshqa">Boshqa</option></select></div>
<div class="col-6 col-md-2"><label class="small">Summa</label><input id="amount" type="number" min="1" class="form-control"></div>
<div class="col-6 col-md-2"><label class="small">Sana</label><input id="edate" type="date" class="form-control"></div>
<div class="col-6 col-md-4"><label class="small">Izoh</label><input id="note" class="form-control"></div>
<div class="col-12 col-md-2"><button class="btn btn-primary w-100" onclick="add()"><i class="fa-solid fa-plus"></i> Qo‘shish</button></div></div></div>
<div class="card p-3"><div class="row g-2 mb-3 align-items-end"><div class="col-6 col-md-3"><label class="small">Dan</label><input id="from" type="date" class="form-control"></div>
<div class="col-6 col-md-3"><label class="small">Gacha</label><input id="to" type="date" class="form-control"></div>
<div class="col-12 col-md-3"><button class="btn btn-outline-primary" onclick="load()">Ko‘rsatish</button></div>
<div class="col-12 col-md-3 text-md-end fw-bold fs-5">Jami: <span id="sum">0</span></div></div>
<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Sana</th><th>Turi</th><th>Summa</th><th>Izoh</th><th></th></tr></thead><tbody id="rows"></tbody></table></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
const L = { ijara: 'Ijara', elektr: 'Elektr energiyasi', maosh: 'Ishchilar maoshi', transport: 'Transport', boshqa: 'Boshqa' };
$('edate').value = today(); $('to').value = today(); $('from').value = today().slice(0, 8) + '01';
async function load() {
  try {
    const r = await api('expenses.php?action=list&from=' + $('from').value + '&to=' + $('to').value);
    $('sum').textContent = fmt(r.total);
    $('rows').innerHTML = r.data.map(x => `<tr><td>${x.expense_date}</td><td>${L[x.type]}</td><td>${fmt(x.amount)}</td><td>${esc(x.note)}</td><td class="text-end"><button class="btn btn-sm btn-outline-danger" onclick="del(${x.id})"><i class="fa-solid fa-trash"></i></button></td></tr>`).join('') || '<tr><td colspan="5" class="text-center text-muted">Xarajat yo‘q</td></tr>';
  } catch (e) { toast(e.message, false); }
}
async function add() {
  try { await api('expenses.php?action=add', { type: $('type').value, amount: $('amount').value, expense_date: $('edate').value, note: $('note').value }); $('amount').value = ''; $('note').value = ''; toast('Saqlandi'); load(); } catch (e) { toast(e.message, false); }
}
async function del(id) { if (!confirm('O‘chirilsinmi?')) return; try { await api('expenses.php?action=delete', { id }); load(); } catch (e) { toast(e.message, false); } }
load();
</script></body></html>
