# DocPortal — Complete Setup & Deployment Guide

## Table of Contents
1. [Project Overview](#1-project-overview)
2. [What You Need](#2-what-you-need)
3. [Step 1 — Set Up MySQL Database](#3-step-1--set-up-mysql-database)
4. [Step 2 — Configure Firebase](#4-step-2--configure-firebase)
5. [Step 3 — Set Up Razorpay](#5-step-3--set-up-razorpay)
6. [Step 4 — Configure the .env File](#6-step-4--configure-the-env-file)
7. [Step 5 — Upload PAN Template Image](#7-step-5--upload-pan-template-image)
8. [Step 6 — Deploy to Shared Hosting](#8-step-6--deploy-to-shared-hosting)
9. [Step 7 — Deploy to VPS (Ubuntu)](#9-step-7--deploy-to-vps-ubuntu)
10. [Step 8 — Run Locally (XAMPP/MAMP)](#10-step-8--run-locally-xamppmamp)
11. [Step 9 — Set Up Admin Account](#11-step-9--set-up-admin-account)
12. [Step 10 — Configure Razorpay Webhook](#12-step-10--configure-razorpay-webhook)
13. [Step 11 — Deploy Firebase Rules](#13-step-11--deploy-firebase-rules)
14. [Testing Checklist](#14-testing-checklist)
15. [Troubleshooting](#15-troubleshooting)
16. [Future Versions Roadmap](#16-future-versions-roadmap)

---

## 1. Project Overview

DocPortal is a document generation SaaS where users:
- Sign up / log in with Firebase Authentication
- Add money to their wallet using Razorpay
- Use paid services (PAN card generator, etc.)
- Download high-quality PDFs of generated documents

**Architecture:**
```
Browser (HTML/CSS/JS + Firebase Auth)
    ↓
PHP API (authentication, wallet, services)
    ↓
MySQL Database (users, transactions, orders)
    ↓ (payment events)
Razorpay Webhook → webhook.php → credits wallet
```

---

## 2. What You Need

| Tool | Version | Purpose |
|------|---------|---------|
| PHP | 8.1+ | Backend API |
| MySQL | 5.7+ / 8.0+ | Database |
| Apache | 2.4+ | Web server (with mod_rewrite) |
| Firebase Project | Free tier OK | Authentication |
| Razorpay Account | Any plan | Payments |
| SSL Certificate | Required | HTTPS (free via Let's Encrypt) |

---

## 3. Step 1 — Set Up MySQL Database

### On cPanel (shared hosting):
1. Log in to cPanel → **MySQL Databases**
2. Create database: `doc_portal`
3. Create user: `portal_user` with a strong password
4. Grant **ALL PRIVILEGES** on `doc_portal` to `portal_user`
5. Open **phpMyAdmin** → select `doc_portal`
6. Click **Import** → choose `sql/schema.sql` → click **Go**

### On VPS (command line):
```bash
mysql -u root -p
CREATE DATABASE doc_portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'portal_user'@'localhost' IDENTIFIED BY 'StrongPassword123!';
GRANT ALL PRIVILEGES ON doc_portal.* TO 'portal_user'@'localhost';
FLUSH PRIVILEGES;
EXIT;

# Import schema
mysql -u portal_user -p doc_portal < /var/www/portal/sql/schema.sql
```

---

## 4. Step 2 — Configure Firebase

### A. Create a Firebase Project
1. Go to [console.firebase.google.com](https://console.firebase.google.com)
2. Click **Add project** → Name it (e.g. `docportal-prod`) → Continue
3. Disable Google Analytics (optional) → **Create project**

### B. Enable Authentication
1. In Firebase Console → **Authentication** → **Get Started**
2. Go to **Sign-in method** tab
3. Enable **Email/Password** → Save
4. Enable **Google** → add your support email → Save

### C. Get Web App Config
1. Firebase Console → Project Settings (⚙️) → **Your apps** → **Add app** → Web (`</>`)
2. Register app name (e.g. `docportal-web`)
3. Copy the config object — you'll need it in the next step

### D. Update `assets/js/firebase-config.js`
Open the file and replace the placeholder values:
```javascript
const FIREBASE_CONFIG = {
  apiKey:            "AIzaSy...",           // ← your actual key
  authDomain:        "docportal-prod.firebaseapp.com",
  projectId:         "docportal-prod",
  storageBucket:     "docportal-prod.appspot.com",
  messagingSenderId: "123456789",
  appId:             "1:123456789:web:abc..."
};
```

### E. Update `.env` — Firebase Project ID
```env
FIREBASE_PROJECT_ID=docportal-prod
```

> **Note:** This project uses pure PHP JWT verification — no Firebase Admin SDK needed. The server just needs the `FIREBASE_PROJECT_ID` value to verify tokens.

---

## 5. Step 3 — Set Up Razorpay

1. Create account at [razorpay.com](https://razorpay.com)
2. Complete KYC (required for live payments)
3. Go to **Settings** → **API Keys** → **Generate Key**
4. Note down your **Key ID** and **Key Secret**
5. For testing, use **Test Mode** keys (start with `rzp_test_`)

---

## 6. Step 4 — Configure the .env File

Copy the example file and fill in all values:
```bash
cp .env.example .env
nano .env
```

Fill in:
```env
# Database
DB_HOST=localhost
DB_PORT=3306
DB_NAME=doc_portal
DB_USER=portal_user
DB_PASS=StrongPassword123!

# Razorpay (use test keys first, switch to live after testing)
RZP_KEY_ID=rzp_test_XXXXXXXXXXXXXXXX
RZP_KEY_SECRET=XXXXXXXXXXXXXXXXXXXXXXXX
RZP_WEBHOOK_SECRET=your_webhook_secret_here   # set this BEFORE webhook setup

# Firebase
FIREBASE_PROJECT_ID=docportal-prod

# App
APP_ENV=production
APP_URL=https://yourdomain.com
ADMIN_SECRET_PATH=secureadmin7x              # CHANGE THIS to something random

# Session
SESSION_LIFETIME=3600
```

> ⚠️ **IMPORTANT:** Never commit `.env` to git. Add it to `.gitignore`.

---

## 7. Step 5 — Upload PAN Template Image

The PAN card generator overlays text on a background template.

1. Copy your `format.png` file (from the original ZIP) to:
   ```
   portal/services/pan/format.png
   ```
2. The image should be exactly **900px wide** for the overlay positions to align correctly.

> If your template is a different size, adjust the CSS percentages in `services/pan/pan.css`.

---

## 8. Step 6 — Deploy to Shared Hosting (cPanel)

### File Upload
1. Compress the `portal/` folder to a ZIP
2. In cPanel → **File Manager** → navigate to `public_html/`
3. Upload and extract the ZIP
4. Your files should be at `public_html/` (root) or `public_html/portal/`

### PHP Version
1. cPanel → **MultiPHP Manager** → set PHP to **8.1** or higher

### Required PHP Extensions
Ensure these are enabled in cPanel → **PHP Extensions**:
- `pdo_mysql`
- `openssl`
- `curl`
- `json`
- `mbstring`

### .env File Permissions
```
Set permission of .env to 600 (owner read/write only)
```
In File Manager: right-click `.env` → **Change Permissions** → set to `600`.

### Storage Directory
Create the storage directory and set permissions:
```
public_html/portal/storage/   (permission: 755)
```

---

## 9. Step 7 — Deploy to VPS (Ubuntu 22.04)

### Install Stack
```bash
# Update system
sudo apt update && sudo apt upgrade -y

# Install Apache + PHP 8.2
sudo apt install -y apache2 php8.2 php8.2-mysql php8.2-curl php8.2-mbstring php8.2-openssl libapache2-mod-php8.2

# Install MySQL
sudo apt install -y mysql-server
sudo mysql_secure_installation

# Enable Apache modules
sudo a2enmod rewrite headers deflate expires
sudo systemctl restart apache2
```

### Upload Files
```bash
# Clone or upload your project
sudo mkdir -p /var/www/portal
sudo chown -R $USER:$USER /var/www/portal

# Upload via SCP from your local machine:
scp -r ./portal/* user@your-server-ip:/var/www/portal/

# Set correct permissions
find /var/www/portal -type f -exec chmod 644 {} \;
find /var/www/portal -type d -exec chmod 755 {} \;
chmod 600 /var/www/portal/.env
chmod 755 /var/www/portal/storage
```

### Apache Virtual Host
```bash
sudo nano /etc/apache2/sites-available/portal.conf
```

Paste:
```apache
<VirtualHost *:80>
    ServerName yourdomain.com
    ServerAlias www.yourdomain.com
    DocumentRoot /var/www/portal

    <Directory /var/www/portal>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/portal_error.log
    CustomLog ${APACHE_LOG_DIR}/portal_access.log combined
</VirtualHost>
```

```bash
sudo a2ensite portal.conf
sudo a2dissite 000-default.conf
sudo systemctl reload apache2
```

### Free SSL with Let's Encrypt
```bash
sudo apt install -y certbot python3-certbot-apache
sudo certbot --apache -d yourdomain.com -d www.yourdomain.com
# Follow prompts — certbot auto-renews the cert
```

---

## 10. Step 8 — Run Locally (XAMPP)

1. Install [XAMPP](https://www.apachefriends.org/) (includes Apache + MySQL + PHP)
2. Copy the `portal/` folder to `C:\xampp\htdocs\portal\`
3. Start Apache and MySQL from XAMPP Control Panel
4. Open phpMyAdmin → create database `doc_portal` → import `sql/schema.sql`
5. Create `.env` from `.env.example` and fill in DB details:
   ```env
   DB_HOST=localhost
   DB_USER=root
   DB_PASS=          # blank by default in XAMPP
   DB_NAME=doc_portal
   APP_URL=http://localhost/portal
   APP_ENV=development
   ```
6. Visit: `http://localhost/portal/`

> **Note:** Firebase Auth requires HTTPS for Google login. For local testing with Google Sign-In, add `localhost` to your Firebase Console → Authentication → Authorized domains.

---

## 11. Step 9 — Set Up Admin Account

There is no self-registration for admin — you manually grant admin role in the database.

**Step 1:** Register normally via the app as a regular user.

**Step 2:** Note your Firebase UID. Find it in:
- Firebase Console → Authentication → Users → copy the UID column

**Step 3:** Update the database:
```sql
UPDATE users SET role = 'admin' WHERE firebase_uid = 'YOUR_FIREBASE_UID_HERE';
```

**Step 4:** Access the admin panel at:
```
https://yourdomain.com/admin/login.php
```

> The admin panel URL is at `/admin/login.php`. For extra security, rename the `admin/` folder to match your `ADMIN_SECRET_PATH` in `.env` (e.g. `/secureadmin7x/login.php`) and update your `.htaccess` accordingly.

---

## 12. Step 10 — Configure Razorpay Webhook

The webhook is the **sole mechanism** that credits wallets. It must be configured correctly.

### Generate a Webhook Secret
```bash
# Generate a random secret (Linux/Mac)
openssl rand -hex 32
```
Copy the output → paste it as `RZP_WEBHOOK_SECRET` in your `.env`.

### Set Up in Razorpay Dashboard
1. Razorpay Dashboard → **Settings** → **Webhooks** → **Add New Webhook**
2. Fill in:
   - **Webhook URL:** `https://yourdomain.com/webhook.php`
   - **Secret:** the same value as `RZP_WEBHOOK_SECRET` in your `.env`
   - **Active Events:** tick `payment.captured`
3. Click **Save**

### Test the Webhook
1. Make a test payment using Razorpay test cards
2. Check Razorpay Dashboard → Webhooks → view delivery logs
3. Check your MySQL `wallet_transactions` table — a credit row should appear

---

## 13. Step 11 — Deploy Firebase Rules

If you extend the app to use Firestore, deploy rules using the Firebase CLI.

### Install Firebase CLI
```bash
npm install -g firebase-tools
firebase login
```

### Deploy from the `firebase/` directory
```bash
cd portal/firebase/
firebase use --add    # select your project
firebase deploy --only firestore:rules
firebase deploy --only firestore:indexes
```

### Full deploy command reference
```bash
# Firestore rules only
firebase deploy --only firestore:rules

# Firestore indexes only
firebase deploy --only firestore:indexes

# Everything at once
firebase deploy
```

---

## 14. Testing Checklist

Work through this list after deployment:

### Authentication
- [ ] Sign up with email/password → redirects to dashboard
- [ ] Sign in with Google → works
- [ ] Logout → redirects to login page
- [ ] Unauthenticated user visiting dashboard → redirected to login

### Wallet & Payments
- [ ] Click "Add Money" → Razorpay checkout opens
- [ ] Complete test payment → order created in DB
- [ ] Webhook fires → wallet credited in DB
- [ ] Balance updates in UI within ~10 seconds
- [ ] Making payment twice with same order → wallet credited only once (idempotency)

### PAN Service
- [ ] Click PAN card → form opens
- [ ] Low balance → blocked with message
- [ ] Fill form → click Generate → ₹50 deducted
- [ ] Card preview renders correctly over template
- [ ] Download PDF → PDF downloads at full quality
- [ ] Clicking Generate again (same session) → NOT double-charged (idempotency key)

### Transactions
- [ ] Credits appear after wallet recharge
- [ ] Debits appear after service use
- [ ] Pagination works

### Admin Panel
- [ ] Admin login works
- [ ] Non-admin login to admin → rejected
- [ ] User list loads
- [ ] Wallet edit (add/subtract/set) works
- [ ] Block/unblock user works
- [ ] Service price update works
- [ ] Transaction history loads with stats

---

## 15. Troubleshooting

### "Invalid token" on API calls
- Check `FIREBASE_PROJECT_ID` in `.env` matches your Firebase project exactly
- Check server clock is accurate: `date` command on VPS
- Firebase tokens expire in 1 hour — the client auto-refreshes them

### Webhook not firing
- Verify webhook URL is publicly accessible (not localhost)
- Check Razorpay Dashboard → Webhooks → delivery logs for error details
- Verify `RZP_WEBHOOK_SECRET` matches exactly in both `.env` and Razorpay Dashboard
- Check Apache error log: `sudo tail -f /var/log/apache2/portal_error.log`

### "Class DB not found" PHP error
- Check `require_once` paths in API files — all use `__DIR__` relative paths
- Make sure all files in `config/` are uploaded

### Wallet not crediting after payment
- Check webhook is configured and active in Razorpay Dashboard
- Verify `webhook.php` is accessible: visit `https://yourdomain.com/webhook.php` in browser (you should see `Signature mismatch`, not a 404)
- Check MySQL for the order row: `SELECT * FROM razorpay_orders ORDER BY id DESC LIMIT 5;`

### PDF download is blurry
- Make sure `format.png` template is high resolution (recommended: 2700×1800px or higher)
- The export uses `scale: 4` which renders at 4× the display size

### PAN overlay positions are off
- The overlay positions in `pan.css` are calibrated for a 900px wide template
- If your `format.png` is a different aspect ratio, adjust the `top/left` percentages in `pan.css`

---

## 16. Future Versions Roadmap

The codebase is built modularly so each version can be added without breaking v1.

### v2 — Enhanced UI
- Animated dashboard cards
- Dark/light theme toggle
- Mobile-first redesign
- Profile page with photo upload

### v3 — More Services
- Add `services/aadhaar/index.php` following the same pattern as PAN
- Add `services/dl/index.php`
- Add `services/voter/index.php`
- Each service just needs: `index.php`, `service.css`, `config.json`, `format.png`
- Add service row to DB: `INSERT INTO services (slug, name, price, is_active) VALUES ('aadhaar', 'Aadhaar Card', 50, 1);`

### v4 — Analytics
- Admin dashboard charts (Chart.js)
- Revenue by service, daily active users
- Export reports as CSV
- Email reports via cron job

### v5 — Automation
- Bulk generation API
- Webhook for generation completion
- Email/SMS notification on wallet recharge (via Twilio or MSG91)
- Auto PDF email delivery

### v6 — Scaling
- Redis for session caching
- Queue system for PDF generation (jobs table)
- CDN for template images
- Horizontal scaling with load balancer

---

## File Structure Reference

```
portal/
├── .env                          ← Your secrets (never commit)
├── .env.example                  ← Template to copy
├── .htaccess                     ← Apache rules, security headers
├── index.php                     ← Login / signup page
├── dashboard.php                 ← User dashboard
├── webhook.php                   ← Razorpay webhook handler
│
├── config/
│   ├── env.php                   ← .env loader
│   ├── database.php              ← PDO singleton (DB::run)
│   ├── firebase.php              ← JWT token verifier
│   ├── helpers.php               ← requireAuth(), jsonOk(), jsonError()
│   └── admin-auth.php            ← Admin session middleware
│
├── api/
│   ├── auth/me.php               ← GET current user
│   ├── wallet/
│   │   ├── balance.php           ← GET wallet balance
│   │   ├── create-order.php      ← POST create Razorpay order
│   │   └── verify-payment.php    ← POST verify signature (pre-webhook)
│   ├── services/
│   │   ├── list.php              ← GET all services + prices
│   │   └── generate.php          ← POST deduct + record generation
│   ├── transactions/list.php     ← GET user transaction history
│   └── admin/
│       ├── login.php             ← POST admin Firebase login
│       ├── users.php             ← GET/search users
│       ├── wallet-edit.php       ← POST edit user wallet
│       ├── services.php          ← GET/POST service settings
│       ├── transactions.php      ← GET all transactions
│       └── user-status.php       ← POST block/unblock user
│
├── services/
│   ├── pan/
│   │   ├── index.php             ← PAN generator page
│   │   ├── pan.css               ← Card overlay positions
│   │   ├── config.json           ← Template field config
│   │   └── format.png            ← ← ← ADD THIS FILE (your template)
│   ├── aadhaar/index.php         ← Coming soon stub
│   ├── dl/index.php              ← Coming soon stub
│   └── voter/index.php           ← Coming soon stub
│
├── admin/
│   ├── .htaccess                 ← Admin dir protection
│   ├── login.php                 ← Admin login page
│   └── dashboard.php             ← Admin control panel
│
├── assets/
│   ├── css/
│   │   ├── main.css              ← Full dashboard UI stylesheet
│   │   └── admin.css             ← Admin-specific styles
│   └── js/
│       └── firebase-config.js    ← Firebase client config
│
├── firebase/
│   ├── firebase.json             ← Firebase CLI deploy config
│   ├── firestore.rules           ← Firestore security rules
│   └── firestore.indexes.json    ← Firestore indexes
│
├── sql/
│   └── schema.sql                ← Full DB schema + seed data
│
└── storage/
    ├── .htaccess                 ← Deny all web access
    └── firebase_certs.json       ← Auto-generated, cached Firebase keys
```
