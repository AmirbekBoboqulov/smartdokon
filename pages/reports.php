<?php $page = 'reports'; require __DIR__ . '/../includes/header.php'; ?>
<div class="card p-3 mb-3 no-print"><div class="row g-2 align-items-end">
<div class="col-12 col-lg-4 btn-group"><button class="btn btn-outline-primary" onclick="run('day')">Kunlik</button><button class="btn btn-outline-primary" onclick="run('week')">Haftalik</button><button class="btn btn-outline-primary" onclick="run('month')">Oylik</button></div>
<div class="col-6 col-lg-2"><input id="from" type="date" class="form-control"></div><div class="col-6 col-lg-2"><input id="to" type="date" class="form-control"></div>
<div class="col-12 col-lg-4 d-flex gap-2"><button class="btn btn-primary" onclick="run('custom')">Ko‘rsatish</button>
<a id="xl" class="btn btn-success"><i class="fa-solid fa-file-excel"></i> Excel</a><button class="btn btn-danger" onclick="window.print()"><i class="fa-solid fa-file-pdf"></i> PDF</button></div></div></div>
<h5 id="per" class="mb-3"></h5>
<div class="row g-3 mb-3" id="cards"></div>
<div class="row g-3"><div class="col-lg-7"><div class="card p-3"><h6 class="fw-bold">Kunlar bo‘yicha</h6><div class="table-responsive"><table class="table table-sm"><thead><tr><th>Sana</th><th>Savdolar</th><th>Daromad</th><th>Foyda</th></tr></thead><tbody id="days"></tbody></table></div></div></div>
<div class="col-lg-5"><div class="card p-3"><h6 class="fw-bold">Eng ko‘p sotilgan mahsulotlar</h6><table class="table table-sm"><thead><tr><th>Mahsulot</th><th>Soni</th><th>Summa</th></tr></thead><tbody id="top"></tbody></table></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
$('from').value = $('to').value = today();
async function run(p) {
  let qs = 'period=' + p; if (p === 'custom') qs += '&from=' + $('from').value + '&to=' + $('to').value;
  try {
    const r = await api('reports.php?' + qs);
    $('xl').href = BASE + '/api/reports.php?format=csv&' + qs;
    $('per').textContent = 'Hisobot: ' + r.from + ' — ' + r.to;
    const c = [['Savdolar soni', r.sales_count, 'fa-receipt'], ['Jami daromad', fmt(r.revenue), 'fa-sack-dollar'], ['Yalpi foyda', fmt(r.gross_profit), 'fa-chart-line'], ['Jami xarajat', fmt(r.expenses), 'fa-wallet'], ['Sof foyda', fmt(r.net_profit), 'fa-trophy']];
    $('cards').innerHTML = c.map(x => `<div class="col-6 col-xl"><div class="stat"><div class="text-muted small"><i class="fa-solid ${x[2]}"></i> ${x[0]}</div><div class="val">${x[1]}</div></div></div>`).join('');
    $('days').innerHTML = r.days.map(d => `<tr><td>${d.d}</td><td>${d.n}</td><td>${fmt(d.rev)}</td><td>${fmt(d.profit)}</td></tr>`).join('') || '<tr><td colspan="4" class="text-muted text-center">Savdo yo‘q</td></tr>';
    $('top').innerHTML = r.top.map(t => `<tr><td>${esc(t.name)}</td><td>${t.qty}</td><td>${fmt(t.sum)}</td></tr>`).join('') || '<tr><td colspan="3" class="text-muted text-center">—</td></tr>';
  } catch (e) { toast(e.message, false); }
}
run('day');
</script></body></html>
