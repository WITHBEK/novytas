# Сервер дээр байршуулах (deploy)

## Хамгийн хялбар арга: нэг скрипт

Шинэ Ubuntu 22.04/24.04 VPS дээр root-ээр:

```bash
git clone https://github.com/WITHBEK/novytas.git /var/www/novytas
bash /var/www/novytas/scripts/server-setup.sh
cd /var/www/novytas && sudo -u www-data php artisan admin:create
```

Скрипт PHP, MySQL, Nginx, Node суулгаж, өгөгдлийн сан болон `.env`-ийг үүсгэн, сайтыг build хийж, HTTPS болон cron-ийг тохируулна. Өмнө нь домэйны DNS-д `@` болон `www` A record-оор серверийн IP-г заасан байх ёстой. Доорх гарын авлагын алхмууд нь скрипт юу хийдгийг тайлбарлана.

## 1. Сервер бэлдэх

- PHP 8.3 (extensions: `pdo_mysql`, `mbstring`, `gd`, `intl`, `bcmath`, `curl`, `fileinfo`)
- MySQL 8, Composer 2, Node 20+
- HTTPS-тэй домэйн (жишээ нь `novytasllc.com`). QPay callback болон Google нэвтрэлт HTTPS шаарддаг.
- Admin-аас зураг оруулахад (зураг тус бүр 10MB, нэг дор 10 хүртэл):
  - `php.ini`: `upload_max_filesize = 12M`, `post_max_size = 128M`, `memory_limit = 256M`, мөн `upload_tmp_dir` бичих эрхтэй хавтас байх.
  - Nginx: `client_max_body_size 128m;` (эсвэл Apache: `LimitRequestBody 134217728`).

### VPS (Ubuntu 24.04) дээр анх удаа

```bash
sudo apt update && sudo apt install -y nginx mysql-server git unzip certbot python3-certbot-nginx \
  php8.3-fpm php8.3-mysql php8.3-mbstring php8.3-gd php8.3-intl php8.3-bcmath php8.3-curl php8.3-xml php8.3-zip
# Composer: https://getcomposer.org/download/   Node 20: https://github.com/nodesource/distributions

sudo mysql -e "CREATE DATABASE novytas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER 'novytas'@'localhost' IDENTIFIED BY 'ӨӨРИЙН-ХҮЧТЭЙ-НУУЦ-ҮГ';
  GRANT ALL ON novytas.* TO 'novytas'@'localhost';"

sudo mkdir -p /var/www && sudo chown $USER /var/www
git clone https://github.com/WITHBEK/novytas.git /var/www/novytas
```

`/etc/php/8.3/fpm/php.ini` дээр 1-р хэсгийн хэмжээнүүдийг тохируулаад `sudo systemctl restart php8.3-fpm`.

Nginx (`/etc/nginx/sites-available/novytas`, дараа нь `sudo ln -s` хийж `sites-enabled`-д холбоно):

```nginx
server {
    listen 80;
    server_name novytasllc.com www.novytasllc.com;
    root /var/www/novytas/public;
    index index.php;
    client_max_body_size 128m;

    location / { try_files $uri $uri/ /index.php?$query_string; }
    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
```

```bash
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d novytasllc.com -d www.novytasllc.com   # HTTPS
```

## 2. Код суулгах

```bash
cd /var/www/novytas
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate   # дараа нь .env-ийг 3-р хэсгийн дагуу засна
php artisan migrate --force
php artisan db:seed --force        # Happy Noz бүтээгдэхүүнүүд (далд, үнэ 0), demo бараа орохгүй
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan admin:create          # анхны админ хэрэглэгч
sudo chown -R www-data:$USER storage bootstrap/cache && sudo chmod -R 775 storage bootstrap/cache
```

Seed хийсний дараа admin-аас бүтээгдэхүүн бүрийн үнэ, нөөцийг оруулж идэвхжүүлнэ. Локал компьютер дээрх үнэ, захиалга, upload хийсэн зургууд сервер рүү автоматаар шилжихгүй.

### Дараагийн шинэчлэлүүд

GitHub руу push хийсний дараа сервер дээр:

```bash
cd /var/www/novytas && bash scripts/deploy.sh
```

Cron (захиалгын хугацаа дуусгах, нэхэмжлэх цуцлах):

```
* * * * * cd /path/to/novytas && php artisan schedule:run >> /dev/null 2>&1
```

## 3. Production `.env`

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://novytasllc.com
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=novytas
DB_USERNAME=novytas
DB_PASSWORD=...
PAYMENT_DRIVER=disabled          # QPay key бэлэн болмогц qpay болгоно (docs/qpay-go-live.md)
QPAY_CALLBACK_URL=https://novytasllc.com/payments/qpay/callback
```

`.env`-ийг өөрчлөх бүрдээ `php artisan config:cache` ажиллуулна.

## 4. Deploy хийсний дараа холбох үйлчилгээнүүд

Эдгээр нь key оруулмагц ажиллана. Key оруулаагүй бол тухайн хэсэг сайтад нуугдмал хэвээр байна.

### Google-ээр нэвтрэх

1. [Google Cloud Console](https://console.cloud.google.com) → **APIs & Services → OAuth consent screen**
   - User type: **External**, App name: `Novytas`, support email.
   - App domain: `https://novytasllc.com`, Authorized domain: `novytasllc.com`.
   - Бүх зүйл бэлэн болмогц **Publish app** дарна. Үгүй бол зөвхөн "Test users"-т нэмсэн хүмүүс нэвтэрнэ.
2. **Credentials → Create credentials → OAuth client ID**
   - Application type: **Web application**
   - Authorized redirect URI: `https://novytasllc.com/auth/google/callback`
3. Гарч ирсэн түлхүүрүүдийг `.env`-д бичнэ:
   ```dotenv
   GOOGLE_CLIENT_ID=....apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=GOCSPX-...
   ```
4. `php artisan config:cache` → `/login` хуудсанд "Google-ээр нэвтрэх" товч гарна.

`redirect_uri_mismatch` алдаа гарвал 2-р алхмын URI сайтын хаягтай яг таарч байгаа эсэхийг шалгана (`https`, `www` байгаа эсэх).

### Google Maps (холбоо барих хуудас)

Одоо хэрэглэж буй key-ийн **Website restrictions**-д production домэйнийг нэмнэ:
`https://novytasllc.com/*`, `https://www.novytasllc.com/*`.

### QPay төлбөр

[qpay-go-live.md](qpay-go-live.md)-г үзнэ үү.

### Утас + 6 оронтой кодоор нэвтрэх

Нэмэлт тохиргоо шаардлагагүй. SMS ашигладаггүй тул хэрэглэгч кодоо мартвал **Админ → Хэрэглэгчид → хэрэглэгч → "Түр код үүсгэх"** дарж, гарсан 6 оронтой кодыг хэрэглэгчид утсаар хэлнэ.

## 5. Шалгах

- [ ] Нүүр, бүтээгдэхүүн, холбоо барих хуудас нээгдэж байна (газрын зураг харагдаж байна)
- [ ] `/admin` руу нэвтэрч чадаж байна
- [ ] Google-ээр нэвтэрч, "Миний бүртгэл" нээгдэж байна
- [ ] Туршилтын захиалга өгөхөд QPay нэхэмжлэх үүсч байна
- [ ] `storage/logs/laravel.log` дотор алдаа (`ERROR`) байхгүй байна
