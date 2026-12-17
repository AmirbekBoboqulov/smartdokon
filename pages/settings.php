<?php $page = 'settings'; require __DIR__ . '/../includes/header.php'; ?>
<div class="row g-3">
<div class="col-lg-6"><div class="card p-3"><h6 class="fw-bold">Do‘kon ma’lumotlari</h6>
<label class="form-label">Do‘kon nomi</label><input id="shop_name" class="form-control mb-2">
<label class="form-label">Manzil</label><input id="shop_address" class="form-control mb-2">
<label class="form-label">Telefon</label><input id="shop_phone" class="form-control mb-2">
<label class="form-label">Valyuta</label><input class="form-control mb-3" value="so‘m" disabled>
<button class="btn btn-primary" onclick="saveShop()">Saqlash</button></div></div>
<div class="col-lg-6"><div class="card p-3"><h6 class="fw-bold">Foydalanuvchi profili</h6>
<label class="form-label">Login</label><input id="username" class="form-control mb-2" disabled>
<label class="form-label">To‘liq ism</label><input id="full_name" class="form-control mb-2">
<label class="form-label">Joriy parol</label><input id="current_password" type="password" class="form-control mb-2">
<label class="form-label">Yangi parol (o‘zgartirmoqchi bo‘lsangiz)</label><input id="new_password" type="password" class="form-control mb-3">
<button class="btn btn-primary" onclick="saveProfile()">Saqlash</button></div></div></div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
<script>
(async () => { try { const r = await api('settings.php?action=get'); ['shop_name', 'shop_address', 'shop_phone'].forEach(k => $(k).value = r.settings[k] || ''); $('username').value = r.user.username; $('full_name').value = r.user.full_name; } catch (e) { toast(e.message, false); } })();
async function saveShop() { try { await api('settings.php?action=save_shop', { shop_name: $('shop_name').value, shop_address: $('shop_address').value, shop_phone: $('shop_phone').value }); toast('Saqlandi'); } catch (e) { toast(e.message, false); } }
async function saveProfile() { try { await api('settings.php?action=save_profile', { full_name: $('full_name').value, current_password: $('current_password').value, new_password: $('new_password').value }); $('current_password').value = $('new_password').value = ''; toast('Saqlandi'); } catch (e) { toast(e.message, false); } }
</script></body></html>
