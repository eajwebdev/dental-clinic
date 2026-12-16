# Alipan Dental Clinic

Booking website and admin panel for Alipan Dental Clinic in Mabinay, Negros Oriental. Patients see
open days and book online or through Messenger. Staff manage every booking, the schedule and the
daily limits in one place.

Built with Laravel 12, Inertia, React, TypeScript and Tailwind CSS.

## Run it on your computer

You need PHP 8.2 or newer (with `gd`, `exif`, `mbstring`, `pdo_mysql`), Composer, Node 20.19
or newer, and MySQL 8 or MariaDB 10.4 or newer.

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Create the database named in `DB_DATABASE`, then fill in `.env`:

| Setting | What to enter |
|---|---|
| `DB_*` | Your MySQL login |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | The first admin account |

```bash
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Open http://localhost:8000. The admin panel is at `/admin`. With `APP_ENV=local`, the seeder also adds
bookings marked "(demo)". Emails go to `storage/logs/laravel.log` until you set up a mail server.

Emails are sent by a queue worker and reminders by the scheduler. Run each in its own window:

```bash
php artisan queue:work
php artisan schedule:work
```

### Demo data

```bash
php artisan db:seed --class=DemoDecemberSeeder
```

This fills December 1 to 14, 2026 with about 130 made-up bookings and payments (the amounts are made up too) and replaces the "(demo)" ones. It sends
no emails, stops if you already have bookings on those dates, and refuses to run on the live site.

## Time clock, expenses and inventory

- **Time clock** (`/admin/clock`): put a tablet or phone at the front desk, logged in to any account. Staff tap
  *Scan my face* to clock in, and again to clock out. Add people and register their faces under **Employees**.
- **Attendance**: the monthly time sheet with hours, late arrivals and a photo of each scan. Admins can add a
  forgotten time or void a wrong one.
- **Settings > Attendance**: require staff to be at the clinic (uses the device's location), the allowed distance,
  start time, grace period and how strict face matching is.
- **Expenses**: what the clinic spends, with receipts. Sales shows the month's total after expenses.
- **Inventory**: supplies on hand. Staff record what was used or received; the dashboard lists items running low.

The camera and location only work over `https` (or on `localhost`).

## Put it online

The host needs PHP 8.2 or newer, MySQL or MariaDB, and cron. These steps work for both a VPS and
shared hosting with SSH. Without SSH, run the first two commands on your computer and upload the
result, including `vendor` and `public/build`.

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan db:seed --force       # first time only
php artisan storage:link
php artisan optimize              # again after every change to .env
```

**Run the seeder only once.** Running it again brings back services or special days you have removed.

Point the domain at the `public` folder, never at the project folder, which holds `.env`.

Use these values in `.env`:

| Setting | Value |
|---|---|
| `APP_ENV` | `production` (no demo bookings) |
| `APP_DEBUG` | `false` (error pages would otherwise show private data) |
| `APP_URL` | The full address with `https://`. Links in emails use it |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_LEVEL` | `warning` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` | Your mail provider's SMTP details |
| `MAIL_FROM_ADDRESS` | An address on your own domain, so emails do not land in spam |
| `ADMIN_EMAIL`, `ADMIN_PASSWORD` | A strong password. Remove it from `.env` after seeding |

### Emails and reminders

Without these, bookings still work but nobody gets an email.

**Shared hosting**: add two cron jobs that run every minute.

```cron
* * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /path/to/app && php artisan queue:work --stop-when-empty --max-time=50 >> /dev/null 2>&1
```

**VPS**: keep the first cron job, and run `php artisan queue:work --tries=3 --max-time=3600` under
Supervisor or systemd. After each deployment, run `php artisan queue:restart`.

### Web server

On Apache, `public/.htaccess` turns on compression and caching if `mod_deflate` and `mod_headers` are
enabled. On Nginx, turn on `gzip` for CSS, JavaScript, JSON and SVG, and send
`Cache-Control: public, max-age=31536000, immutable` for `/build/assets/`. The mobile speed score
depends on this.

Behind Cloudflare or a load balancer, set `trustProxies` in `bootstrap/app.php` to its addresses.
Otherwise all visitors look like one connection and share the limit of 5 online bookings an hour.

Back up the database and `storage/app/public` (photos) every day.

## Before opening to patients

In the admin panel:

- **Settings**: Messenger page name, Facebook link, the map link, and who gets booking emails
- **Doctors**: names, bios, credentials and photos
- **Services**: prices. A service with no price shows none
- **Gallery**: photos. The section stays hidden until you add one
- **Schedule**: closed days after December 2026, starting with January 1

## How booking limits work

- A day accepts 15 bookings and each one-hour slot accepts 2. Both can be changed in Settings, and the
  daily limit can differ by date.
- Every booking counts except cancelled ones, including those from Messenger, walk-ins and calls.
- The server locks the date, counts again, then saves. Two patients cannot get the same last spot.
- Staff can go over a limit after a warning. Patients cannot.
- All times are Philippine time, wherever the visitor or server is.

The reasons behind these rules are in [docs/DECISIONS.md](docs/DECISIONS.md). Logo files and colors
are in [docs/BRANDING.md](docs/BRANDING.md).

## Checks

```bash
php artisan test --exclude-testsuite=Concurrency
php artisan test --testsuite=Concurrency   # needs MySQL; wipes the database in DB_TEST_DATABASE
vendor/bin/pint --test
vendor/bin/phpstan analyse
npm run types && npm run lint
npm run e2e                                # run "npx playwright install chromium" once first
```

If `php` on your computer is older than 8.2, set `PHP_BINARY` to the newer one before `npm run e2e`.

## Text messages

None are sent yet. To add a provider, write a class that implements `App\Services\Sms\SmsChannel`,
list it in `config/clinic.php`, and set `SMS_DRIVER`.
