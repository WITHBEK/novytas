# Сервер дээр байршуулах (deploy)

## 1. Сервер бэлдэх

- PHP 8.3 (extensions: `pdo_mysql`, `mbstring`, `gd`, `intl`, `bcmath`, `curl`, `fileinfo`)
- MySQL 8, Composer 2, Node 20+
- HTTPS-тэй домэйн (жишээ нь `novytas.mn`). QPay callback болон Google нэвтрэлт HTTPS шаарддаг.
- Admin-аас зураг оруулахад (зураг тус бүр 10MB, нэг дор 10 хүртэл):
  - `php.ini`: `upload_max_filesize = 12M`, `post_max_size = 128M`, `memory_limit = 256M`, мөн `upload_tmp_dir` бичих эрхтэй хавтас байх.
  - Nginx: `client_max_body_size 128m;` (эсвэл Apache: `LimitRequestBody 134217728`).

## 2. Код суулгах

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env && php artisan key:generate
php artisan migrate --force
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan admin:create          # анхны админ хэрэглэгч
```

Cron (захиалгын хугацаа дуусгах, нэхэмжлэх цуцлах):

```
* * * * * cd /path/to/novytas && php artisan schedule:run >> /dev/null 2>&1
```

## 3. Production `.env`

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://novytas.mn
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
DB_DATABASE=...  DB_USERNAME=...  DB_PASSWORD=...
```

`.env`-ийг өөрчлөх бүрдээ `php artisan config:cache` ажиллуулна.

## 4. Deploy хийсний дараа холбох үйлчилгээнүүд

Эдгээр нь key оруулмагц ажиллана. Key оруулаагүй бол тухайн хэсэг сайтад нуугдмал хэвээр байна.

### Google-ээр нэвтрэх

1. [Google Cloud Console](https://console.cloud.google.com) → **APIs & Services → OAuth consent screen**
   - User type: **External**, App name: `Novytas`, support email.
   - App domain: `https://novytas.mn`, Authorized domain: `novytas.mn`.
   - Бүх зүйл бэлэн болмогц **Publish app** дарна. Үгүй бол зөвхөн "Test users"-т нэмсэн хүмүүс нэвтэрнэ.
2. **Credentials → Create credentials → OAuth client ID**
   - Application type: **Web application**
   - Authorized redirect URI: `https://novytas.mn/auth/google/callback`
3. Гарч ирсэн түлхүүрүүдийг `.env`-д бичнэ:
   ```dotenv
   GOOGLE_CLIENT_ID=....apps.googleusercontent.com
   GOOGLE_CLIENT_SECRET=GOCSPX-...
   ```
4. `php artisan config:cache` → `/login` хуудсанд "Google-ээр нэвтрэх" товч гарна.

`redirect_uri_mismatch` алдаа гарвал 2-р алхмын URI сайтын хаягтай яг таарч байгаа эсэхийг шалгана (`https`, `www` байгаа эсэх).

### Google Maps (холбоо барих хуудас)

Одоо хэрэглэж буй key-ийн **Website restrictions**-д production домэйнийг нэмнэ:
`https://novytas.mn/*`, `https://www.novytas.mn/*`.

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
