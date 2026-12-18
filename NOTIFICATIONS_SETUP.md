# DARNA Reservation Notification System — Setup

Reservation submissions are handled by `api/reservations.php`.

Workflow:

1. The reservation form posts JSON to `api/reservations.php` with a CSRF token.
2. PHP validates and sanitizes all fields, checks rate limiting/honeypot/duplicates.
3. The reservation is saved in MySQL with status `Pending`.
4. Notifications are attempted independently:
   - Admin email (PHPMailer/SMTP)
   - Customer confirmation email (PHPMailer/SMTP)
   - Admin WhatsApp (Meta Cloud API approved template)
   - Customer WhatsApp (only if consent checkbox is checked and an approved template exists)
5. Results are written to `notification_logs`.
6. The reservation is returned to the frontend even if a notification fails.

Notification failures never delete or cancel a saved reservation.

---

## 1. Requirements

- PHP 8.1+ with `pdo_mysql`, `curl`, `mbstring`, `openssl`, `json`.
- MySQL 8.0+ or MariaDB 10.5+.
- Composer.
- Web server pointed at this project folder (Apache/Nginx/PHP built-in server for local testing).

Install dependencies:

```bash
cd /path/to/darna
composer install
```

Composer installs PHPMailer. `.env` loading is built into `backend/config/Env.php` (no extra dependency).

---

## 2. MySQL setup

Create a database, then import the schema:

```bash
mysql -u root -p -e "CREATE DATABASE darna_restaurant CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p darna_restaurant < database/schema.sql
```

Tables created:

- `reservations` — booking data and status.
- `notification_logs` — notification attempts/results (unique `dedupe_key` prevents duplicates).
- `rate_limit_hits` — basic spam protection.

---

## 3. Environment configuration

Copy `.env.example` to `.env` and fill in real values:

```bash
cp .env.example .env
chmod 600 .env
```

Never commit `.env`.

Important variables:

```env
APP_TIMEZONE=Africa/Casablanca
APP_URL=http://localhost:8000

DB_HOST=127.0.0.1
DB_PORT=3306
DB_NAME=darna_restaurant
DB_USER=darna_user
DB_PASSWORD=...

SMTP_HOST=smtp.gmail.com
SMTP_PORT=587
SMTP_USERNAME=your@gmail.com
SMTP_PASSWORD=your_gmail_app_password
SMTP_ENCRYPTION=tls
MAIL_FROM=your@gmail.com
MAIL_FROM_NAME=DARNA Restaurant
ADMIN_EMAIL=reservations@your-domain.com

RESTAURANT_PHONE=+212 6 51 36 03 73
RESTAURANT_ADDRESS=Your restaurant address, Marrakech, Morocco

WHATSAPP_ACCESS_TOKEN=...
WHATSAPP_PHONE_NUMBER_ID=...
WHATSAPP_BUSINESS_NUMBER=212651360373
WHATSAPP_API_VERSION=v22.0

WHATSAPP_ADMIN_TEMPLATE_NAME=darna_reservation_alert
WHATSAPP_ADMIN_TEMPLATE_LANG=en
WHATSAPP_CUSTOMER_TEMPLATE_NAME_EN=darna_reservation_received_en
WHATSAPP_CUSTOMER_TEMPLATE_NAME_FR=darna_reservation_received_fr

CSRF_SECRET=a-long-random-string
ADMIN_DASHBOARD_URL=
```

Use a strong `CSRF_SECRET`.

---

## 4. Gmail SMTP / App Password

If using Gmail:

1. Enable 2-Step Verification on the Google account.
2. Go to Google Account → Security → 2-Step Verification → App passwords.
3. Create an app password for “Mail”.
4. Paste the 16-character password into `SMTP_PASSWORD` (not the normal Gmail password).
5. Use `SMTP_HOST=smtp.gmail.com`, `SMTP_PORT=587`, `SMTP_ENCRYPTION=tls`.

If `ADMIN_EMAIL` is different from `MAIL_FROM`, configure your mail provider to allow sending from that address, or set both to the same mailbox.

---

## 5. WhatsApp Business Cloud API (Meta)

1. Create a Meta Developer app: https://developers.facebook.com/apps/
2. Add the **WhatsApp** product.
3. In WhatsApp API Setup, copy:
   - **Phone number ID** → `WHATSAPP_PHONE_NUMBER_ID`
   - Temporary/test access token → `WHATSAPP_ACCESS_TOKEN` for initial testing
   - Test recipient/business number → `WHATSAPP_BUSINESS_NUMBER`
4. Use an API version you have access to, e.g. `WHATSAPP_API_VERSION=v22.0`.
5. For production, generate a permanent System User token with WhatsApp messaging permissions.

### Approved templates

Meta requires approved templates for business-initiated messages outside a 24-hour customer service window.

Admin template example (`WHATSAPP_ADMIN_TEMPLATE_NAME`):

```text
NEW DARNA RESERVATION
Reference: {{1}}
Customer: {{2}}
Date: {{3}}
Time: {{4}}
Guests: {{5}}
Phone: {{6}}
Email: {{7}}
Status: {{8}}
```

Customer templates (English/French) example:

```text
Hello {{1}}, we received your DARNA reservation {{2}} for {{3}} at {{4}}, {{5}} guests. Pending confirmation.
```

Create both EN and FR templates in Meta Business Manager and set their names in `.env`.

### Customer opt-in

Customer WhatsApp messages are sent **only** when the customer checks the optional consent box in the reservation form. No promotional messages are sent.

---

## 6. Deployment

- Upload the whole project including `vendor/`, `backend/`, `database/`, `api/`, `.env`, and `.htaccess` (Apache).
- Ensure the web server user can read `.env` and write nothing inside `backend/`.
- Deny direct web access to `.env`, `/backend/`, and `/database/` (`.htaccess` is included for Apache; configure equivalent rules for Nginx).
- Set `APP_URL` to the public site URL.

Nginx example:

```nginx
location ~ /\.(env) { deny all; }
location ^~ /backend/ { deny all; }
location ^~ /database/ { deny all; }
```

---

## 7. Testing

Start a local PHP server from the project root:

```bash
php -S localhost:8000
```

Open:

```text
http://localhost:8000/index.html
```

Submit a reservation from the website. Then verify:

```sql
SELECT * FROM reservations ORDER BY id DESC LIMIT 1;
SELECT * FROM notification_logs ORDER BY id DESC LIMIT 10;
```

Check:

- The website shows a success message and reservation ticket.
- Admin email arrived.
- Customer email arrived.
- Admin WhatsApp arrived (if credentials/template configured).
- Customer WhatsApp arrived only if consent was checked (if configured).
- `notification_logs` shows `success` or `failed` with sanitized error messages.

### Re-test notifications for an existing reservation

```bash
php api/test-notifications.php 1
php api/test-notifications.php 1 --whatsapp
```

This does not create a new reservation. Unique `dedupe_key` values prevent duplicate successful notifications for the same reservation.

### Missing credentials

If SMTP/WhatsApp variables are empty, notification logs will show failures such as `SMTP is not configured` or `WhatsApp Cloud API is not configured`. The reservation will still be saved successfully.
