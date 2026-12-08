# Deployment Checklist & Guide for api.solidschooldigitals.xyz

This guide explains how to deploy `vedit-api` to your live server on cPanel (`api.solidschooldigitals.xyz`).

---

## 1. Domain & Document Root Setup in cPanel

1. In cPanel, go to **Domains** (or **Subdomains**).
2. Set up `api.solidschooldigitals.xyz`.
3. **CRITICAL**: The **Document Root** must point to the `public/` directory of your Laravel app:
   - Example: `/home/yourusername/vedit-api/public` (NOT `/home/yourusername/vedit-api`).
   - This ensures `.env`, source code, and storage remain protected from direct web access.
4. Enable **HTTPS / SSL Certificate** for `api.solidschooldigitals.xyz` via cPanel **SSL/TLS Status** (AutoSSL or Let's Encrypt).

---

## 2. Uploading Files to Server

You can upload either via **Git Version Control** in cPanel or by zipping and uploading via **cPanel File Manager**:
- Exclude `vendor/`, `node_modules/`, and local `.env` from your zip file.
- Place the project files into `/home/yourusername/vedit-api/`.

---

## 3. Production Environment File (`.env`)

On the server, in `/home/yourusername/vedit-api/`, create your production `.env` file with:

```env
APP_NAME=Vedit
APP_ENV=production
APP_KEY=base64:your_generated_app_key
APP_DEBUG=false
APP_URL=https://api.solidschooldigitals.xyz

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_cpanel_db_name
DB_USERNAME=your_cpanel_db_user
DB_PASSWORD=your_cpanel_db_password

# Paystack Live / Test Keys
PAYSTACK_SECRET_KEY=sk_live_... (or sk_test_...)
PAYSTACK_CALLBACK_URL=https://yourwebsite.com/thanks
PAYSTACK_PLAN_MONTHLY=PLN_...
PAYSTACK_PLAN_YEARLY=PLN_...

# AI Provider Key & Settings
AI_API_KEY=sk-ant-api03-... (Anthropic Claude API Key)
AI_MODEL=claude-sonnet-5-5
TRIAL_CREDITS=3
MAX_STEPS_PER_JOB=20
MAX_REFUNDS_PER_DAY=3
STALE_JOB_MINUTES=60
```

---

## 4. Run `deploy.sh` in cPanel Terminal

Open **Terminal** in cPanel:

```bash
cd /home/yourusername/vedit-api
chmod +x deploy.sh
./deploy.sh
```

The script will automatically:
1. Install production Composer packages (`--no-dev --optimize-autoloader`).
2. Run database migrations (`migrate --force`).
3. Seed standard pricing plans (`PlanSeeder`).
4. Cache configuration and routes for high performance (`config:cache`, `route:cache`).
5. Set appropriate write permissions on `storage` and `bootstrap/cache`.

---

## 5. Paystack Webhook Configuration

In your **Paystack Dashboard** (`Settings > API Keys & Webhooks`):
- **Live Webhook URL**: `https://api.solidschooldigitals.xyz/api/paystack/webhook`
- Ensure your `PAYSTACK_SECRET_KEY` in `.env` matches the secret key in Paystack.

---

## 6. Configure cPanel Cron Job

In cPanel, go to **Cron Jobs** and add a job to run every minute:
```bash
* * * * * cd /home/yourusername/vedit-api && php artisan schedule:run >> /dev/null 2>&1
```
*(Replace `php` with the full path like `/usr/local/bin/ea-php83` if required by your cPanel environment).*
This handles closing and refunding crashed or stale jobs automatically.
