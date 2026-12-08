# Pegay: Penge at Bigay

A surplus-food redistribution platform that connects food vendors, verified charity partners, and nearby students or individuals, so good food doesn't get thrown away.

**Course:** ITELEC3C – Back-End Frameworks for Web Applications Development (Section 4ITE)
**SDGs:** SDG 2 (Zero Hunger) · SDG 12 (Responsible Consumption and Production)

## The Problem

Canteens, carinderias and bakeries often make more food than they sell. The leftovers are usually thrown away, not because they are spoiled, but because there is no fast way to get them to people who need them before closing time.

## How Pegay Works

1. A **vendor** posts a surplus listing (food, quantity, pickup window).
2. The listing is offered first to the vendor's **verified charity partners** during a short priority window.
3. If no charity claims it in time, it opens to **nearby students and individuals**, who can claim it with one tap.
4. The claimer shows up, gets a 4-digit pickup code from the vendor, and confirms the pickup.

## Features

- **Surplus food listings** with quantity and pickup duration
- **Charity-priority claim cascade** (partners first, then the public)
- **Verified accounts**: users upload a valid ID, vendors and charities also upload a permit; an admin approves them
- **Standing pickup arrangements** so charities can set a recurring schedule with a vendor
- **One-tap claiming** with a pickup code to confirm collection
- **Email OTP login** for all roles
- **Dashboards** for admins and vendors to track listings and waste-reduction impact

## User Roles

| Role      | What they do                                                                 |
| --------- | ---------------------------------------------------------------------------- |
| Admin     | Verifies and manages users, vendors and charities; views global stats        |
| Vendor    | Posts surplus, links to charity partners, reviews requests and claim history |
| Charity   | Claims during the priority window, sets standing pickups                     |
| Recipient | Browses and claims available food nearby                                     |

## Tech Stack

- **Backend:** Laravel (REST API, Sanctum authentication)
- **Frontend:** React (Vite)
- **Database:** MySQL

## Getting Started

### Prerequisites

- PHP 8.3+ and Composer
- Node.js 20+ and npm
- MySQL

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Create a MySQL database named `pegay`, set your `DB_*` values in `.env`, then run:

```bash
php artisan migrate --seed
php artisan serve
```

The API runs at `http://localhost:8000`. In development, emails (including OTP codes) are written to `backend/storage/logs/laravel.log`.

### Frontend

```bash
cd frontend
npm install
npm run dev
```

The app runs at `http://localhost:5173`.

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

# Admin Panel Frontend

React Vite application for the admin panel with Bootstrap styling.

## Setup Instructions

1. Install dependencies:

```bash
npm install
```

2. Run development server:

```bash
npm run dev
```

3. Build for production:

```bash
npm run build
```

## Project Structure

```
frontend/
├── src/
│   ├── admin/
│   │   ├── components/
│   │   │   ├── Sidebar.jsx         # Navigation sidebar
│   │   │   ├── StatsCard.jsx       # Reusable statistics card
│   │   │   └── SearchBar.jsx       # Search input component
│   │   ├── Login.jsx               # Admin login page
│   │   ├── OTPVerification.jsx     # OTP verification page
│   │   ├── Dashboard.jsx           # Main dashboard
│   │   ├── CharityMgmt.jsx         # Charity management
│   │   ├── VendorMgmt.jsx          # Vendor management
│   │   └── UserMgmt.jsx            # User management
│   ├── App.jsx                     # Main app with routing
│   └── main.jsx                    # Entry point
```

## Routes

- `/admin/login` - Login page
- `/admin/otp` - OTP verification
- `/admin/dashboard` - Dashboard with charts and stats
- `/admin/charity` - Charity management
- `/admin/vendor` - Vendor management
- `/admin/user` - User management

## Customization

### Logo

Replace the logo placeholder in:

- Login page: `/path/to/logo.png`
- OTP page: `/path/to/logo.png`
- Sidebar: `/path/to/logo.png`

### Background Image

Replace cafeteria background in:

- Login page: `/path/to/cafeteria-background.jpg`
- OTP page: `/path/to/cafeteria-background.jpg`

Place your images in the `public` folder and update the paths accordingly.

### Charts

The Dashboard currently has placeholder charts. To add real charts:

1. Install a chart library: `npm install chart.js react-chartjs-2` or `npm install apexcharts react-apexcharts`
2. Update the chart sections in `Dashboard.jsx`

## Features

- ✅ Nunito font family
- ✅ Bootstrap integration
- ✅ Responsive design
- ✅ Reusable components
- ✅ React Router navigation
- ✅ Mock data for tables
- ✅ SVG icons (no emojis)
- ✅ Color scheme matching designs

## Color Scheme

- Primary Green: `#67B044`
- Orange: `#FFA726`
- Red: `#FF6B6B`
- Background: `#f5f5f5`
