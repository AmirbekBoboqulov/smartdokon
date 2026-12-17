# SmartDo'kon

## OSPanel bilan ishga tushirish
1. Papkani `C:\OSPanel\domains\smartdokon\` ga qo'ying (domen: smartdokon).
2. OSPanel: PHP 8.x + MySQL yoqing. phpMyAdmin orqali `database.sql` faylini import qiling.
3. `config/config.php` ichida bazaga ulanishni tekshiring.
4. `http://smartdokon/login.php` sahifasini oching.

## Railway bilan deploy qilish
1. Loyihani GitHub repositoryga yuklang.
2. Railway'da `New Project` → `Deploy from GitHub repo` tanlang.
3. Railway'da `New` → `Database` → `MySQL` qo'shing.
4. Loyihaning **Variables** bo'limiga quyidagini qo'shing:
   - `MYSQL_PUBLIC_URL` — MySQL servisining public yoki private connection URL'i
   - `ADMIN_USERNAME` — administrator logini (masalan `admin`)
   - `ADMIN_PASSWORD` — kuchli administrator paroli
   - `ADMIN_NAME` — administrator ismi
5. Deploy tugallangandan so'ng Railway domenini oching. Tizim `/login.php` sahifasi bilan ochiladi.

`railway-init.php` ishga tushganda baza tuzilmasini yaratadi va admin foydalanuvchini qo'shadi.
