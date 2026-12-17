<?php $page = 'index'; require __DIR__ . '/includes/header.php'; ?>
<div class="row g-3 mb-3" id="cards"></div>
<div class="row g-3">
  <div class="col-lg-6"><div class="card p-3"><h6 class="fw-bold">Kunlik savdo (7 kun)</h6><canvas id="cDaily" height="140"></canvas></div></div>
  <div class="col-lg-6"><div class="card p-3"><h6 class="fw-bold">Oylik savdo (12 oy)</h6><canvas id="cMonthly" height="140"></canvas></div></div>
  <div class="col-12"><div class="card p-3"><h6 class="fw-bold text-danger"><i class="fa-solid fa-triangle-exclamation"></i> Kam qolgan mahsulotlar</h6><div id="low"></div></div></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
<script>
(async () => {
  try {
    const d = await api('dashboard.php');
    const c = [
      ['Bugungi savdo', fmt(d.sales_today), 'fa-sack-dollar'],
      ['Bugungi sof foyda', fmt(d.net_profit_today), 'fa-arrow-trend-up'],
      ['Jami xarajatlar (shu oy)', fmt(d.expenses_month), 'fa-wallet'],
      ['Ombordagi mahsulotlar', d.products + ' tur / ' + d.units + ' dona', 'fa-boxes-stacked']];
    document.getElementById('cards').innerHTML = c.map(x => `<div class="col-sm-6 col-xl-3"><div class="stat d-flex gap-3 align-items-center"><div class="ico"><i class="fa-solid ${x[2]}"></i></div><div><div class="text-muted small">${x[0]}</div><div class="val">${x[1]}</div></div></div></div>`).join('');
    const mk = (id, arr, type) => new Chart(document.getElementById(id), { type, data: { labels: arr.map(a => a.label), datasets: [{ label: 'Savdo (so‘m)', data: arr.map(a => a.total), backgroundColor: '#1d4ed8', borderColor: '#1d4ed8', tension: .35 }] }, options: { plugins: { legend: { display: false } } } });
    mk('cDaily', d.daily, 'line'); mk('cMonthly', d.monthly, 'bar');
    document.getElementById('low').innerHTML = d.low.length ? '<ul class="list-group list-group-flush">' + d.low.map(p => `<li class="list-group-item d-flex justify-content-between">${esc(p.name)}<span class="badge bg-danger">${p.quantity} dona</span></li>`).join('') + '</ul>' : '<span class="text-success">Hammasi yetarli ✔</span>';
  } catch (e) { toast(e.message, false); }
})();
</script></body></html>
