# النشر على السيرفر: https://sherifashraf.inxhub.online

كل حاجة هنا بتتنفّذ **على السيرفر** (مش على جهازك). المسار: `/var/www/Portfolio` وجواه `front/` و`back/` و`deploy/`.

**القاعدة:** كل سكربت بيفحص الأول، وبيرفض يلمس أي حاجة موجودة (موقع nginx تاني، قاعدة بيانات، يوزر MySQL، برنامج supervisor)، ومفيش حاجة بتتشغّل على بورت جديد.

> لو الملفات اترفعت من ويندوز وطلع خطأ `bad interpreter` أو `\r`: شغّل `sed -i 's/\r$//' /var/www/Portfolio/deploy/*.sh /var/www/Portfolio/deploy/*/*.conf`.
> **ما ترفعش** `back/.env` بتاع جهازك ولا `vendor` ولا `node_modules` ولا `back/sherif`. الـ `.env` بتاع السيرفر بيتعمل من القالب في الخطوة 3.

## البورتات (ليه مش هنفتح حاجة جديدة)
| الخدمة | بورت | الحالة |
|---|---|---|
| nginx | 80 و443 | مستخدم أصلًا من مواقعك التانية، هنضيف server block بس |
| PHP-FPM | unix socket | مفيش بورت |
| MySQL | 3306 | الموجود عندك، بنضيف قاعدة ويوزر جواه |
| supervisor worker | لا يوجد | بيكلّم MySQL بس |

## الخطوات

### 1) فحص (قراءة فقط، ما بيغيّر حاجة)
```bash
sudo bash /var/www/Portfolio/deploy/preflight.sh
```
بيطبع: مين على البورتات، DNS الدومين، nginx وهل الدومين موجود قبل كده، نسخة PHP والإضافات (GD+WebP مهمة للصور) وsocket الـ php-fpm، composer وnode، MySQL، supervisor، وأداة الـ SSL اللي عندك. **أي `[FAIL]` لازم يتحل قبل ما تكمل.** ابعتلي الناتج لو في حاجة مش واضحة.

### 2) قاعدة البيانات واليوزر
```bash
sudo bash /var/www/Portfolio/deploy/mysql-setup.sh
```
بيعمل قاعدة `sherif_portfolio` ويوزر `sherif_portfolio@localhost` بصلاحيات على القاعدة دي بس، وباسورد عشوائي بيتولّد على السيرفر وبيتحفظ في `/root/.sherif_portfolio-db.txt` (root فقط). لو الاسم موجود بيقف ومش بيلمسه (غيّر بـ `DB_NAME=... DB_USER=... bash ...`).

### 3) ملفات الإعداد (.env)
```bash
cd /var/www/Portfolio
cp deploy/env/back.env.production.example  back/.env
cp deploy/env/front.env.production.example front/.env.production
nano back/.env      # الصق سطور DB من الخطوة 2، واملا MAIL_* وPORTFOLIO_OWNER_EMAIL وADMIN_EMAIL (وADMIN_PASSWORD لو عايز تحدده)
rm /root/.sherif_portfolio-db.txt
```
مهم في `back/.env`: `APP_ENV=production` و`APP_DEBUG=false` و`QUEUE_CONNECTION=database`. سكربت النشر بيرفض يكمل لو واحدة منهم غلط.

### 4) أول نشر
```bash
sudo bash /var/www/Portfolio/deploy/deploy.sh --first
```
بيعمل: `composer install --no-dev`، مفتاح التطبيق، الـ migrations، الـ seed (حساب الأدمن + الأنواع + مشاريعك)، الكاش، صلاحيات `storage`، وبناء الفرونت (`front/dist`).
**لو سبت `ADMIN_PASSWORD` فاضي هيطبع الباسورد مرة واحدة على الشاشة: احفظه.** النشرات اللي بعد كده من غير `--first`، ومش بتغيّر الأدمن ولا بياناتك.

### 5) nginx على بورت 80 (للشهادة)
```bash
sudo bash /var/www/Portfolio/deploy/install-configs.sh nginx-http
```
بيضيف الدومين على 80 بس عشان أداة الشهادات توصله (`/.well-known/acme-challenge/` من `/var/www/certbot`). بيعمل `nginx -t` وبيرفض لو فشل، ولو فشل بيشيل اللي ضافه وما بيعملش reload.

### 6) إصدار الشهادة
الأداة اللي عندك هي اللي تصدر الشهادة للدومين `sherifashraf.inxhub.online` بنمط webroot على `/var/www/certbot`. مثال لو كانت certbot:
```bash
sudo certbot certonly --webroot -w /var/www/certbot -d sherifashraf.inxhub.online --deploy-hook "systemctl reload nginx"
```
لو أداتك غير كده أو بتخزن الملفات في مكان تاني، مرّر المسارين: `CERT=/path/fullchain.pem KEY=/path/privkey.pem` في الخطوة 7.

### 7) الموقع الكامل (HTTPS)
```bash
sudo bash /var/www/Portfolio/deploy/install-configs.sh nginx-ssl
```
بيستبدل ملف الخطوة 5 (بس لو هو ملفنا) بالموقع الكامل: الفرونت على `/`، والداشبورد `/admin`، وLaravel على `/api`، والصور على `/storage`، وتحويل 80 إلى 443، وكاش للملفات، وهيدرز أمان، وحدود رفع الصور (10MB وmemory 384M لموقعك بس). بيحدد socket الـ php-fpm لوحده.

### 8) الـ queue worker (supervisor)
```bash
sudo bash /var/www/Portfolio/deploy/install-configs.sh supervisor
sudo supervisorctl status
```
بيشغّل `queue:work` اللي بيبعت إيميل "رسالة جديدة" في الخلفية، فالفورم بيرد فورًا. اللوج: `/var/log/supervisor/sherifashraf-portfolio-worker.log`.

### 9) تأكد
```bash
curl -sI https://sherifashraf.inxhub.online | head -5
curl -s  https://sherifashraf.inxhub.online/api/v1/projects | head -c 300
curl -s  https://sherifashraf.inxhub.online/robots.txt
```
وبعدين افتح `/admin`، سجّل دخول، وابعت رسالة من فورم التواصل وشوف إنها وصلت على `PORTFOLIO_OWNER_EMAIL`.

## التحديثات بعد كده
```bash
cd /var/www/Portfolio   # بعد ما الملفات الجديدة توصل
sudo bash deploy/deploy.sh               # كله
sudo bash deploy/deploy.sh --skip-front  # الباك بس
sudo bash deploy/deploy.sh --skip-back   # الفرونت بس
```
بيعمل reload للـ php-fpm وnginx وبيقول للـ worker يعيد التشغيل بعد آخر job.

## ملاحظات
- **الكاش:** بعد `deploy.sh` الإعدادات بتتخزّن (`config:cache`). أي تعديل في `back/.env` لازم يتبعه `deploy.sh --skip-front` (أو `php artisan optimize`) وإلا ما يتقراش.
- **لو الدومين وراء Cloudflare/بروكسي:** الـ rate limiter في Laravel هيشوف IP البروكسي. قولي وأظبط `trustProxies`.
- **HSTS:** من غير `includeSubDomains` عن قصد، لأن `inxhub.online` فيه مواقع تانية.
- **نسخ احتياطي:** `mysqldump sherif_portfolio` وصور المشاريع في `back/storage/app/public/projects`.
- **الإزالة:** `rm /etc/nginx/sites-enabled/sherifashraf.inxhub.online && nginx -t && systemctl reload nginx`، و`rm /etc/supervisor/conf.d/sherifashraf-portfolio-worker.conf && supervisorctl update`.
