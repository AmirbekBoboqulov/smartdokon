const CSRF = document.querySelector('meta[name=csrf]').content;
async function api(url, data) {
  const o = data !== undefined ? { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF }, body: JSON.stringify(data) } : {};
  const r = await fetch(BASE + '/api/' + url, o);
  let j; try { j = await r.json(); } catch { throw new Error('Server javob bermadi'); }
  if (!j.ok) throw new Error(j.error || 'Xatolik');
  return j;
}
const fmt = n => Number(n || 0).toLocaleString('ru-RU') + ' so‘m';
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
function toast(msg, ok = true) {
  const d = document.createElement('div');
  d.className = 'alert alert-' + (ok ? 'success' : 'danger') + ' shadow';
  d.textContent = msg;
  document.getElementById('toasts').appendChild(d);
  setTimeout(() => d.remove(), 3500);
}
const $ = id => document.getElementById(id);
const today = () => new Date().toISOString().slice(0, 10);
