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
