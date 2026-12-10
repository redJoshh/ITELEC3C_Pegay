# Pegay

A client-server web app.
Backend: **Laravel** REST API (`backend`). Frontend: **React + Vite + Bootstrap** (`frontend`).

---

## Setup

**Backend**

```bash
cd backend
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API: `http://localhost:8000/api`

**Frontend**

```bash
cd frontend
npm install
npm run dev
```

The app runs at `http://localhost:5173`. The Admin panel is at `http://localhost:5173/admin/login` (served from `admin.html`).

### Running the Scheduler

Listings move from "partners only" to "public" automatically, so run the scheduler during development:

```bash
cd backend
php artisan schedule:work
```

### Running the Queue Worker

Notifications (new listings, closing windows, pickup confirmations, weekly summaries) are queued, so run a worker in another terminal or they are never sent:

```bash
cd backend
php artisan queue:work
```

### Email (OTP codes and notifications)

By default `MAIL_MAILER=log`: no email is sent and each OTP code is written to `backend/storage/logs/laravel.log`.

To send real email for free, use Gmail SMTP with an App Password (the Gmail account needs 2-Step Verification on; then Google Account > Security > App passwords). In `backend/.env`:

```
MAIL_MAILER=smtp
MAIL_SCHEME=null
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=your.address@gmail.com
MAIL_PASSWORD=your16charapppassword
MAIL_FROM_ADDRESS="your.address@gmail.com"
```

Google shows the app password in four groups (`abcd efgh ijkl mnop`): remove the spaces, or wrap it in double quotes, otherwise Laravel cannot read `.env` at all ("The environment file is invalid!"). Then run `php artisan config:clear`. For testing without real inboxes, a Mailtrap sandbox (free) catches every email instead.

### Demo Accounts

Created by `php artisan migrate --seed`. The password for every account is `password`.

| Email | Role | Notes |
|---|---|---|
| admin@pegay.test | admin | |
| recipient@pegay.test | recipient | follows Ilars Tapsilogan, 2 completed pickups |
| restricted@pegay.test | recipient | 1 no-show, restricted for about a day |
| charity@pegay.test | charity | Bayanihan Care Network, linked to vendor1–3 |
| helpinghands@pegay.test | charity | Helping Hands Philippines, pending link to vendor1, 1 pending claim |
| vendor1@pegay.test … vendor7@pegay.test | vendor | Green Leaf Bakery, Corner Deli Market, Sunrise Grocery, Brats Cafeteria, Ilars Tapsilogan, Enrico's Eatery, Dorm ni Ate Ryujin |
| pending-vendor@, pending-charity@, pending-recipient@pegay.test | various | waiting in the admin verification queue |

Every login needs a 6-digit code sent by email. The `@pegay.test` addresses cannot receive real mail, so when demoing with them set `MAIL_MAILER=log` in `backend/.env` (then `php artisan config:clear`) and read the code from `backend/storage/logs/laravel.log` ("Your login code is …"). With Gmail SMTP on, register a real address from the Sign up screen instead.

The web app runs on http://localhost:5173 (`cd frontend && npm run dev`); the admin panel is at http://localhost:5173/admin/login.

## Tests

```bash
cd backend
php artisan test
```

## Project Structure

```
backend/     Laravel API
frontend/    React + Vite app
CLAUDE.md    Project instructions for Claude Code
```

## Team

- Amigo, Lauryan C.
- Atienza, Karl Joseph D.
- Cabillo, Jarvey Gwyne B.
- Cagurangan, Donjan Gabriel R.
- Domingo, Guillana R.
