#!/usr/bin/env bash
# One-time setup of a fresh Ubuntu 22.04/24.04 VPS for the Novytas site. Run as root:
#   git clone https://github.com/WITHBEK/novytas.git /var/www/novytas
#   bash /var/www/novytas/scripts/server-setup.sh
# Safe to run again: existing .env values and the database password are kept.
set -euo pipefail

APP_DIR=/var/www/novytas
REPO=https://github.com/WITHBEK/novytas.git
say() { printf '\n\033[1;32m==> %s\033[0m\n' "$1"; }
warn() { printf '\n\033[1;33m!! %s\033[0m\n' "$1"; }

[ "$(id -u)" -eq 0 ] || { echo "root эрхээр ажиллуулна уу (sudo -i)."; exit 1; }

read -rp "Домэйн (жишээ: novytasllc.com): " DOMAIN
DOMAIN=${DOMAIN#https://}; DOMAIN=${DOMAIN#http://}; DOMAIN=${DOMAIN#www.}; DOMAIN=${DOMAIN%/}
read -rp "Имэйл (SSL сертификатын мэдэгдэлд): " EMAIL
[ -n "$DOMAIN" ] && [ -n "$EMAIL" ] || { echo "Домэйн болон имэйл шаардлагатай."; exit 1; }

say "1/9 Программууд суулгаж байна"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y software-properties-common curl git unzip openssl nginx mysql-server certbot python3-certbot-nginx
if ! apt-cache show php8.3-fpm >/dev/null 2>&1; then
    add-apt-repository -y ppa:ondrej/php && apt-get update -y
fi
apt-get install -y php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-gd php8.3-intl php8.3-bcmath php8.3-curl php8.3-xml php8.3-zip
command -v composer >/dev/null || curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer
if ! command -v node >/dev/null || [ "$(node -p 'process.versions.node.split(".")[0]')" -lt 20 ]; then
    curl -fsSL https://deb.nodesource.com/setup_20.x | bash - && apt-get install -y nodejs
fi

say "2/9 PHP тохиргоо (зураг оруулах хэмжээ)"
INI=/etc/php/8.3/fpm/php.ini
sed -i 's/^upload_max_filesize = .*/upload_max_filesize = 12M/; s/^post_max_size = .*/post_max_size = 128M/; s/^memory_limit = .*/memory_limit = 256M/' "$INI"
systemctl restart php8.3-fpm

say "3/9 Код татаж байна"
git config --global --add safe.directory "$APP_DIR"
if [ -d "$APP_DIR/.git" ]; then git -C "$APP_DIR" pull --ff-only origin main; else git clone "$REPO" "$APP_DIR"; fi
cd "$APP_DIR"

set_env() { # KEY VALUE: replace an existing (or commented-out) line, otherwise append
    if grep -qE "^#? ?$1=" .env; then sed -i -E "s|^#? ?$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi
}
[ -f .env ] || cp .env.example .env
DB_PASS=$(grep -E '^DB_PASSWORD=' .env | cut -d= -f2- || true)
if [ -z "$DB_PASS" ]; then DB_PASS=$(openssl rand -hex 20); fi

say "4/9 Өгөгдлийн сан"
mysql -e "CREATE DATABASE IF NOT EXISTS novytas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
  CREATE USER IF NOT EXISTS 'novytas'@'localhost' IDENTIFIED BY '$DB_PASS';
  ALTER USER 'novytas'@'localhost' IDENTIFIED BY '$DB_PASS';
  GRANT ALL PRIVILEGES ON novytas.* TO 'novytas'@'localhost'; FLUSH PRIVILEGES;"

say "5/9 .env тохиргоо"
set_env APP_ENV production
set_env APP_DEBUG false
set_env APP_URL "https://$DOMAIN"
set_env DB_CONNECTION mysql
set_env DB_HOST 127.0.0.1
set_env DB_PORT 3306
set_env DB_DATABASE novytas
set_env DB_USERNAME novytas
set_env DB_PASSWORD "$DB_PASS"
set_env SESSION_ENCRYPT true
set_env SESSION_SECURE_COOKIE true
set_env QPAY_CALLBACK_URL "https://$DOMAIN/payments/qpay/callback"
grep -qE '^PAYMENT_DRIVER=qpay' .env || set_env PAYMENT_DRIVER disabled
# Signs callback URLs; generated once and never changed, or open invoices would stop confirming.
grep -qE '^QPAY_CALLBACK_SECRET=.+' .env || set_env QPAY_CALLBACK_SECRET "$(openssl rand -hex 32)"
chmod 640 .env

say "6/9 Сайт бэлдэж байна (composer, npm, migrate)"
export COMPOSER_ALLOW_SUPERUSER=1
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund && npm run build
grep -qE '^APP_KEY=base64:' .env || php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
php artisan storage:link || true
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache
chgrp www-data .env

say "7/9 Nginx"
cat > /etc/nginx/sites-available/novytas <<NGINX
server {
    listen 80;
    server_name $DOMAIN www.$DOMAIN;
    root $APP_DIR/public;
    index index.php;
    client_max_body_size 128m;
    charset utf-8;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }
    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\.(?!well-known) { deny all; }
}
NGINX
ln -sf /etc/nginx/sites-available/novytas /etc/nginx/sites-enabled/novytas
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx
if command -v ufw >/dev/null && ufw status | grep -q active; then ufw allow 'Nginx Full' && ufw allow OpenSSH; fi

say "8/9 HTTPS (Let's Encrypt)"
SERVER_IP=$(curl -s4 https://ifconfig.me || true)
DNS_IP=$(getent ahostsv4 "$DOMAIN" | awk 'NR==1{print $1}' || true)
if [ -n "$SERVER_IP" ] && [ "$SERVER_IP" = "$DNS_IP" ]; then
    certbot --nginx -d "$DOMAIN" -d "www.$DOMAIN" --non-interactive --agree-tos -m "$EMAIL" --redirect \
        || warn "HTTPS авч чадсангүй. www.$DOMAIN-ийн DNS-ийг шалгаад дараа нь: certbot --nginx -d $DOMAIN -d www.$DOMAIN"
else
    warn "$DOMAIN нь энэ сервер ($SERVER_IP) рүү заагаагүй байна (одоо: ${DNS_IP:-олдсонгүй}). DNS-д A record тохируулаад дараа нь: certbot --nginx -d $DOMAIN -d www.$DOMAIN"
fi

say "9/9 Cron (захиалгын хугацаа, нэхэмжлэх цуцлах)"
CRON="* * * * * cd $APP_DIR && php artisan schedule:run >> /dev/null 2>&1"
( crontab -u www-data -l 2>/dev/null | grep -vF "$APP_DIR && php artisan schedule:run"; echo "$CRON" ) | crontab -u www-data -

say "Бэлэн боллоо: https://$DOMAIN"
echo "Одоо админ хэрэглэгч үүсгэнэ үү:  cd $APP_DIR && sudo -u www-data php artisan admin:create"
echo "Дараагийн шинэчлэлүүд:            cd $APP_DIR && bash scripts/deploy.sh"
