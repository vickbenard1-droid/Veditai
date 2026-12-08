# Vedit AI Video Editor — Portable Deployment & Migration Guide

## 1. Server Requirements (Recommended Production VPS)
- **OS:** Ubuntu 24.04 LTS (or Docker / Docker Compose)
- **Runtime:** PHP 8.3+, Composer 2, Nginx
- **Database:** MySQL 8.0+
- **Queue / Cache:** Redis 7+ (or Database queue fallback)
- **Media Engine:** Native `ffmpeg` & `ffprobe` (with `libx264`, `aac`, `libass`, `libmp3lame`)
- **Process Manager:** Supervisor (for persistent `RenderProjectExportJob` queue workers)
- **SSL:** Let's Encrypt / Certbot HTTPS

## 2. Fresh Server Deployment Steps
1. Upload `vedit-portable-production-package.zip` and extract to `/var/www/vedit`.
2. Run `bash deploy/install-ubuntu.sh` (or use `cd deploy && docker compose up -d --build`).
3. Install PHP dependencies:
   ```bash
   cd /var/www/vedit
   composer install --no-dev --optimize-autoloader
   ```
4. Configure `.env` from `.env.example` (set `APP_URL`, `DB_*`, `QUEUE_CONNECTION=redis`, `FFMPEG_BIN=/usr/bin/ffmpeg`, `FFPROBE_BIN=/usr/bin/ffprobe`, `CREDITS_PER_EDIT=3`).
5. Generate key, link storage, and run migrations:
   ```bash
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   ```
6. Install Nginx (`deploy/nginx-vedit.conf`), enable HTTPS (`certbot --nginx`), and install Supervisor (`deploy/supervisor-vedit-worker.conf` → `supervisorctl reread && supervisorctl update`).
7. Verify health: `curl https://your-domain/api/health` → `{"status":"ok","service":"vedit"}`.

## 3. Zero-Data-Loss Migration from Existing Production Server
To transfer all existing users, projects, payments, subscriptions, credits, and uploaded media:
1. **Export existing MySQL database** from your current hosting panel (phpMyAdmin / `mysqldump`):
   ```bash
   mysqldump -u OLD_USER -p OLD_DB > vedit_prod_backup.sql
   ```
2. **Import into the new MySQL 8 database** BEFORE running `php artisan migrate --force`:
   ```bash
   mysql -u NEW_USER -p vedit < vedit_prod_backup.sql
   php artisan migrate --force
   ```
3. **Transfer uploaded media & exports** via SFTP/rsync from `vedit-api/storage/app/public/` to `/var/www/vedit/storage/app/public/` and set ownership:
   ```bash
   chown -R www-data:www-data /var/www/vedit/storage /var/www/vedit/bootstrap/cache
   ```
4. **Verify AI & Paystack settings:** Log into `/developer` and run **⚡ Test Connection** for OpenAI/Anthropic and **⚡ Verify Connectivity** for Paystack.
