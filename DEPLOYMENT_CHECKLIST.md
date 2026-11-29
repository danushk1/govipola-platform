# Govipola Bidding Platform — Production Deployment Checklist & Runbook

This runbook defines the complete operational procedure for deploying and maintaining the **Govipola Bidding Platform** in a production Linux environment (Ubuntu 22.04 / 24.04 LTS).

---

## 1. Prerequisites & System Stack

- **Operating System:** Ubuntu 22.04 LTS or 24.04 LTS
- **Web Server:** Nginx 1.24+ (HTTP/2 enabled, TLSv1.2 & TLSv1.3)
- **PHP Version:** PHP 8.4 CLI & PHP 8.4-FPM
  - Required Extensions: `php8.4-fpm`, `php8.4-cli`, `php8.4-common`, `php8.4-mysql`, `php8.4-sqlite3`, `php8.4-mbstring`, `php8.4-xml`, `php8.4-curl`, `php8.4-gd`, `php8.4-intl`, `php8.4-zip`, `php8.4-bcmath`, `php8.4-pcntl`
- **Database:** MySQL 8.0+ or MariaDB 10.11+ (InnoDB, `utf8mb4_unicode_ci`)
- **Node.js & NPM:** Node.js 20.x LTS & NPM (for Vite asset compilation)
- **Process Manager:** Supervisor 4.2+
- **SSL / TLS:** Let's Encrypt Certbot (`python3-certbot-nginx`)
- **Queue & Cache:** Database or Redis 7.x

---

## 2. Server Provisioning & Security Hardening

```bash
# 1. Update system packages
sudo apt update && sudo apt upgrade -y

# 2. Add Ondřej Surý PHP PPA and install PHP 8.4
sudo add-apt-repository ppa:ondrej/php -y
sudo apt update
sudo apt install -y php8.4-fpm php8.4-cli php8.4-common php8.4-mysql php8.4-sqlite3 \
    php8.4-mbstring php8.4-xml php8.4-curl php8.4-gd php8.4-intl php8.4-zip \
    php8.4-bcmath php8.4-pcntl nginx supervisor git unzip certbot python3-certbot-nginx

# 3. Configure UFW Firewall
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow 22/tcp
sudo ufw allow 80/tcp
sudo ufw allow 443/tcp
sudo ufw --force enable
```

---

## 3. Application Deployment & Directory Permissions

```bash
# 1. Clone repository to web root
sudo mkdir -p /var/www/govipola
sudo chown -R $USER:www-data /var/www/govipola
git clone <YOUR_REPOSITORY_URL> /var/www/govipola
cd /var/www/govipola

# 2. Set strict permissions for storage and bootstrap/cache
sudo chown -R www-data:www-data /var/www/govipola/storage /var/www/govipola/bootstrap/cache
sudo chmod -R 775 /var/www/govipola/storage /var/www/govipola/bootstrap/cache

# 3. Install PHP Dependencies (No Dev)
composer install --no-dev --optimize-autoloader --no-interaction

# 4. Install & Build Front-end Assets
npm ci
npm run build
```

---

## 4. Environment & Security Configuration (`.env`)

```bash
# 1. Copy production template
cp deploy/nginx.conf /etc/nginx/sites-available/govipola.conf
cp .env.example .env

# 2. Generate application cryptographic key
php artisan key:generate --force
```

### Critical Environment Variables to Verify in `.env`:
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://govipola.lk`
- `APP_TIMEZONE=Asia/Colombo`
- `DB_CONNECTION=mysql`
- `DB_HOST=127.0.0.1`
- `DB_DATABASE=govipola_prod`
- `DB_USERNAME=govipola_user`
- `DB_PASSWORD=<SECURE_STRONG_PASSWORD>`
- `SESSION_SECURE_COOKIE=true`
- `SESSION_ENCRYPT=true`
- `PAYHERE_MERCHANT_ID=<PAYHERE_ID>`
- `PAYHERE_MERCHANT_SECRET=<PAYHERE_SECRET>`
- `PAYHERE_BASE_URL=https://www.payhere.lk/pay/checkout`
- `PAYHERE_SANDBOX=false`
- `SMS_DRIVER=notify_lk` (or dialog/mobitel)
- `SMS_API_KEY=<NOTIFY_LK_KEY>`
- `WHATSAPP_TOKEN=<META_GRAPH_ACCESS_TOKEN>`

---

## 5. Database Migration & Seeding

```bash
# Run database migrations
php artisan migrate --force

# Seed reference data (Districts, Crops, Settings, Point Packs)
# DO NOT run full demo seeder in production; use specific reference seeders or run DatabaseSeeder on fresh instance
php artisan db:seed --force

# Symlink public storage for uploaded crop images & bank slips
php artisan storage:link
```

---

## 6. Production Optimization & Caching

Run before serving production traffic:
```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

*Note: Whenever `.env` or route files are modified, rerun `php artisan config:clear && php artisan config:cache`.*

---

## 7. Nginx & SSL Configuration

```bash
# 1. Symlink Nginx virtual host
sudo ln -sf /etc/nginx/sites-available/govipola.conf /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default

# 2. Test Nginx syntax
sudo nginx -t

# 3. Provision Let's Encrypt SSL
sudo certbot --nginx -d govipola.lk -d www.govipola.lk

# 4. Reload Nginx
sudo systemctl reload nginx
```

---

## 8. Supervisor Background Workers

```bash
# 1. Symlink supervisor configuration
sudo cp /var/www/govipola/deploy/supervisord.conf /etc/supervisor/conf.d/govipola.conf

# 2. Reread & Update Supervisor
sudo supervisorctl reread
sudo supervisorctl update

# 3. Start Govipola Queue Workers
sudo supervisorctl start govipola-worker:*

# 4. Check worker status
sudo supervisorctl status
```

---

## 9. Cron Scheduler Configuration

Add the minutely Laravel scheduler to the `www-data` crontab:
```bash
sudo crontab -u www-data -e
```
Add the following line:
```cron
* * * * * cd /var/www/govipola && php artisan schedule:run >> /dev/null 2>&1
```

This automates:
- `bidding:expire-deadlines` (Every minute) — Closes listings past deadline.
- `promotions:cleanup` (Every 10 minutes) — Demotes expired boosts/badges.
- `points:reconcile` (Daily at 00:00 midnight) — Verifies double-entry ledger integrity across all users.

---

## 10. Post-Deployment Verification Checklist

1. **HTTPS & Security Headers:**
   - [ ] SSL certificate is valid and redirects HTTP to HTTPS automatically.
   - [ ] Strict-Transport-Security, CSP, X-Frame-Options headers present.
2. **Authentication & Blind Index:**
   - [ ] Sri Lankan phone normalization handles `07X`, `7X`, and `+947X`.
   - [ ] NIC numbers stored encrypted; blind index `nic_hash` correctly indexed.
3. **Points Ledger Audit:**
   - [ ] Run `php artisan points:reconcile` manually; verify 0 drift reported.
4. **PayHere Webhook (IPN):**
   - [ ] Verify `POST /payments/payhere/notify` is excluded from CSRF verification.
   - [ ] PayHere signature generation strictly validates with `PAYHERE_MERCHANT_SECRET`.
5. **Semi-Blind Bidding:**
   - [ ] Competitors and guests see masked bids (`රු. *** 🔒`).
   - [ ] Winning bids reveal contact numbers only to farmer and accepted buyer.
6. **PWA Offline & Web Manifest:**
   - [ ] `/manifest.webmanifest` loads with 200 OK.
   - [ ] `/sw.js` is registered and caches assets with offline fallback `/offline.html`.
7. **Filament Governance Panel:**
   - [ ] `/admin` accessible only to SuperAdmin, Moderator, and Finance users.
   - [ ] Point transactions resource is strictly immutable (no edit/delete).
   - [ ] Audit logs resource is strictly read-only.

---

## 11. Rollback & Maintenance Mode

To put the platform in maintenance mode during updates:
```bash
php artisan down --secret="govipola-admin-bypass-key"
```

To bring the platform back online:
```bash
php artisan up
```
