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
App: `http://localhost:5173`

MAPTILER API - fPyhcYxvtD0egn0HxKS3

**Map (optional)**
The maps use MapTiler when `VITE_MAPTILER_KEY` is set in `frontend/.env`, and plain OpenStreetMap when it is empty. Get a free key (no card needed) at cloud.maptiler.com → API keys, and allow `localhost` under the key's allowed origins. Restart `npm run dev` after changing `.env`.

---

## Backend: Laravel Breeze (installed)

**Laravel Breeze** (API stack) is installed in `backend/`, together with **Laravel Sanctum** and **Laravel Boost** (dev helper for AI coding tools). Breeze gives the login part of the backend; everything else (listings, claims, charities, vendors, admin) still has to be built.

**What Breeze added**

| File / folder | What it is |
|---------------|------------|
| `backend/routes/auth.php` | The login routes below (loaded from `routes/web.php`) |
| `backend/app/Http/Controllers/Auth/` | `RegisteredUserController`, `AuthenticatedSessionController`, `PasswordResetLinkController`, `NewPasswordController`, `VerifyEmailController`, `EmailVerificationNotificationController` |
| `backend/app/Http/Requests/Auth/LoginRequest.php` | Checks email + password and limits failed tries |
| `backend/app/Http/Middleware/EnsureEmailIsVerified.php` | The `verified` middleware |
| `backend/routes/api.php` | Now only has `GET /api/user` (the logged-in user) |
| `personal_access_tokens` migration | Sanctum's token table |
| `backend/config/cors.php` | Lets the frontend call the backend with cookies |

**Routes Breeze gives (no `/api` in front)**

| Method | Route | What it does |
|--------|-------|--------------|
| POST | `/register` | Create an account (`name`, `email`, `password`, `password_confirmation`) |
| POST | `/login` | Log in (`email`, `password`) |
| POST | `/logout` | Log out |
| POST | `/forgot-password` | Email a password reset link |
| POST | `/reset-password` | Set a new password |
| GET | `/verify-email/{id}/{hash}` | Link in the verification email |
| POST | `/email/verification-notification` | Send the verification email again |
| GET | `/api/user` | The logged-in user |

**How the frontend logs in with it (cookies, not tokens)**

Breeze's API stack uses Sanctum **cookie sessions**:
1. `GET http://localhost:8000/sanctum/csrf-cookie` once, to get the `XSRF-TOKEN` cookie.
2. `POST http://localhost:8000/login` with the `X-XSRF-TOKEN` header (the cookie's value) and `credentials: 'include'`.
3. Every later request also sends `credentials: 'include'`; `GET /api/user` returns who is logged in.

**Still to do on top of Breeze**

- **Fix `FRONTEND_URL`** in `backend/.env`: it is `http://localhost:3000`, but the frontend runs on `http://localhost:5173`. Until it is changed, the browser blocks every request (CORS). Also add `SANCTUM_STATEFUL_DOMAINS=localhost:5173`.
- **OTP is not part of Breeze.** After `/login` succeeds, send a 6-digit code (save it in the `otps` table from the ERD) and add a `POST /verify-otp` route that finishes the login.
- **Match the ERD `users` table.** Breeze's migration has `name`; the ERD and the frontend use `full_name`, `role_id`, `phone_number`, `picture_with_id`, `avatar`, `is_verified`, `is_active`. Edit `0001_01_01_000000_create_users_table.php` and `RegisteredUserController` (register must also take the role and the ID / permit photo).
- **The old `GET /api/ping`** connection check was replaced when Breeze rewrote `routes/api.php`. Add it back if anything still uses it.
- **`GET /api/user`** should return the same fields as the frontend's `getMe()` (see `toUser()` in `frontend/src/api/rules.jsx`), including `role_name`, `restriction` and `charity`.

---

## Team guide: what is done and what is left

Based on the project proposal (ITELEC3C Group 1). Write your name in the **Owner** column when you take a task.

### Done (frontend, guest side)

- Recipient pages: Food Available Now (list + map), listing detail with the status tracker, claiming, cancelling, entering the pickup code, My Claims, Saved vendors, Profile (called **Account Settings** in the recipient menu), and Help & Policies (Policies, User Agreement, Rules, Help Center in `pages/recipient/Settings.jsx`; the text is written in the file, no API needed).
- Charity partner pages: Partners tab, Account Settings (Organization, Contact Person, Linked Vendors, Notifications, Danger Zone).
- Restricted / banned account page.
- All of it runs on a fake database in the browser (see the next section), using the same table and column names as the ERD.

### Left to do

| Area | Task | Owner |
|------|------|-------|
| Login | Login + OTP pages for recipient, charity, vendor and admin (mockup pages 5 and 8). The backend login already exists (Breeze); OTP still needs adding. Replace the demo Start screen when done. | |
| Login | Register page with ID / permit photo upload (`picture_with_id`) for the "Verified User, Vendor and Charity Account" feature. | |
| Backend | Migrations, models and seeders for every ERD table. Copy the demo data from "The whole fake database" below into the seeders so the frontend shows the same data. | |
| Backend | The API endpoints in the "Fake function → Laravel endpoint" table below, following the "Rules the fake API follows". | |
| Backend | Pickup code: create a random 4-digit `pickup_code` when someone claims, and restrict the account when the claim is never picked up. | |
| Vendor portal | Dashboard, Surplus Listing (add / list listings), Surplus Request (accept / decline charity requests), Claim History (mockup pages 9 to 11). The vendor must be able to **see the pickup code** of each claim to give it to the person who collects. | |
| Admin portal | Dashboard, Charity Mgmt, Vendor Mgmt, User Mgmt (mockup pages 6 and 7). Admin verifies IDs / permits, deactivates accounts and **lifts suspensions**. | |
| Connect | Replace each fake function in `frontend/src/api/` with a call to the real endpoint, then remove the demo shortcuts (table further down). | |
| Current location | Optional: filter listings by distance on the server (see "Current location" below). | |

### Current location

**Done (frontend):** `frontend/src/hooks/useUserLocation.jsx` starts at the **Frassati Building, UST** (`14.6087, 120.9922`, the UST Senior High School building on España Blvd.), so distances, walking times, the **Nearest** sort and the blue "you are here" pin are measured from there. Pressing **Use my location** on Food Available Now asks for the person's real location, flies the map to them and keeps following them as they walk. If they say no, it stays at Frassati.

**Left for the backend (optional):**
- Accept `?lat=&lng=` on `GET /api/listings` so the server can sort by distance and only return listings within a radius (for example the 1.5 km pickup radius shown on the profile).
- The browser only gives the location on `localhost` or an `https://` site, so the live site must use HTTPS.

### Columns to add to the ERD / migrations

The frontend needs these, but they are not in the ERD yet:

| Table | Extra columns |
|-------|---------------|
| Listing | `food_name`, `notes` |
| VendorProfile | `phone`, `address`, `description`, `lat`, `lng` (the map needs these) |
| CharityProfile | `registration_number`, `organization_type`, `service_area`, `contact_role` |
| User | `avatar` |
| PickUp | `days` (the weekdays a standing pickup runs) |
| **New table** `follows` | `follow_id`, `user_id` (FK), `vendor_id` (FK): vendors a recipient saved. User → follows: one-to-many |

### Ground rules so the parts fit together

- Return JSON with the **ERD column names** (`listing_id`, `food_description`, `pickup_end`, ...). The frontend already reads those names, so nothing needs renaming.
- Log in with Laravel Sanctum **cookie sessions** (what Breeze set up, see "Backend: Laravel Breeze" above). The frontend calls with `credentials: 'include'` and the `X-XSRF-TOKEN` header, not a Bearer token.
- Errors return `{ "message": "..." }` with a proper status code (401 not logged in, 403 not allowed, 404 not found, 409 already claimed, 422 invalid input).

---

## Frontend without the backend (fake database)

The Laravel API is not built yet, so the frontend runs on a **fake database** that lives in the browser (`localStorage`, key `pegay-fake-db-v2`). Everything works like the real app: claiming, pickup codes, restrictions and charity settings, and it is all saved after a page reload. Click **Reset demo data** at the bottom of any page to start over.

- `frontend/src/api/seed.jsx` is the starting data shown below.
- `frontend/src/api/fakeDb.jsx` loads and saves it.
- `frontend/src/api/rules.jsx` holds the business rules: who can see a listing, claim status and restrictions.
- `frontend/src/api/auth.jsx`, `listings.jsx`, `profile.jsx` and `charity.jsx` are the fake endpoints. When the Laravel API is ready, replace the body of each function with a `fetch` call to the endpoint in the table below. The pages do not need to change.
- `frontend/src/api/recipientApi.jsx` (Person 2) already calls the real endpoints when `VITE_USE_MOCK=false` is set in `frontend/.env`.

### What happens to these files when the backend is done

> **Heads up:** the files below only exist because there is no backend yet. Once the Laravel API is working, some of them will be **deleted** and the rest will be **changed**. Do not build new features on top of the fake database.

| File (`frontend/src/...`) | What happens | Why |
|---------------------------|--------------|-----|
| `api/seed.jsx` | **Deleted** | The demo data moves to Laravel seeders (`backend/database/seeders`) |
| `api/fakeDb.jsx` | **Deleted** | The real database (MySQL / SQLite) replaces the browser `localStorage` |
| `api/rules.jsx` | **Deleted** | The rules (priority window, who can see a listing, restrictions) must run on the server |
| `pages/Start.jsx` | **Deleted** | Replaced by the real login + OTP pages |
| `api/auth.jsx` | **Changed** | `loginAs()` and `liftRestriction()` are removed; `getMe()` and `logout()` call Breeze's `/api/user` and `/logout` |
| `api/listings.jsx` | **Changed** | Each function calls its endpoint instead of the fake database |
| `api/profile.jsx` | **Changed** | Same as above |
| `api/charity.jsx` | **Changed** | Same as above |
| `api/follows.jsx` | **Changed** | Same as above |
| `api/recipientApi.jsx` | **Changed** | Only the fake (`USE_MOCK`) branch is removed; the real calls are already there |
| `App.jsx` | **Changed** | Shows the login page instead of `Start` when nobody is logged in |
| `pages/RestrictedAccount.jsx` | **Changed** | The **Lift restriction** button is removed |
| `pages/recipient/ListingDetail.jsx` | **Changed** | The pickup code is no longer shown in the toast after claiming |
| `components/layout/AppLayout.jsx` | **Changed** | The **Reset demo data** footer link is removed |

Everything else (the pages, components, hooks and styles) stays as it is, because the fake API already returns the same column names the real API will return.

### Demo accounts

The login and OTP screens are not part of this frontend yet (another teammate is building them). For now the start screen has three buttons, one per demo account:

| Button | Account |
|--------|---------|
| Recipient | `recipient@pegay.test` |
| Charity Partner | `charity@pegay.test` |
| Restricted Account (a recipient with a missed pickup) | `restricted@pegay.test` |

There is no vendor portal yet, so the 4-digit pickup code is shown in the toast after you claim.

### Remove the demo shortcuts once the real backend is ready

These are only here so each part of the app can be shown without a backend. When the Laravel API, login and OTP are done, delete them so real users cannot switch accounts or unlock themselves.

| Demo shortcut | Where | What to do |
|---------------|-------|------------|
| Start screen with the Recipient / Charity Partner / Restricted Account buttons | `frontend/src/pages/Start.jsx`, used in `frontend/src/App.jsx` | Delete the file and show the real login page instead. (If the saved fake data is broken, it resets the fake database and tries again.) |
| `loginAs(email)` (logs in without a password) | `frontend/src/api/auth.jsx` | Delete it; use the real login + OTP |
| **Lift restriction** button on the suspended page | `frontend/src/pages/RestrictedAccount.jsx` | Delete the button and its `liftRestriction` import. Only an admin or the vendor should lift a suspension |
| `liftRestriction()` | `frontend/src/api/auth.jsx` | Delete it. If needed, build it as an admin-only endpoint |
| Pickup code shown in the toast after claiming | `frontend/src/pages/recipient/ListingDetail.jsx` (`claim` function) | Remove the code from the message; the vendor gives the code in person |
| **Reset demo data** link in the footer | `frontend/src/components/layout/AppLayout.jsx` | Delete the link and the `resetDb` import |
| The fake database | `frontend/src/api/fakeDb.jsx`, `seed.jsx`, `rules.jsx` | Delete once every fake function calls the real endpoint |

### Rules the fake API follows

- A listing is **Partners only** for `charity_window` minutes after `created_at`. Only charities in `vendor_charity_links` with that vendor can see its details or claim it. Everyone else sees it as **Locked**: only `food_name`, `quantity`, the posted time and when it opens are sent (`is_locked: true`, `vendor: null`), and `GET /listings/{id}` returns 403 until it opens. Each listing also has `is_partner` (true when the user's charity is linked to that vendor).
- After that it is **Open** to everyone until `pickup_end`.
- Claiming creates a `claims` row with a random 4-digit `pickup_code`. Entering the right code sets `picked_up_at`.
- Cancelling sets `rejected: true`, and the listing opens again.
- A claim that is never picked up before `pickup_end` is a **no-show**. Each no-show restricts the account for 24 hours times the number of no-shows. Three no-shows is a permanent ban.

### Fake function → Laravel endpoint

| Fake function | Laravel endpoint |
|---------------|------------------|
| `loginAs(email)` | replaced by the real login + OTP (`POST /login` from Breeze, then `POST /verify-otp`) |
| `getMe()` | `GET /api/user` (from Breeze) |
| `logout()` | `POST /logout` (from Breeze) |
| `getListings()` | `GET /api/listings` |
| `getListing(id)` | `GET /api/listings/{id}` |
| `claimListing(id)` | `POST /api/listings/{id}/claim` |
| `cancelClaim(id)` | `POST /api/listings/{id}/cancel` |
| `submitPickupCode(id, code)` | `POST /api/listings/{id}/verify-code` |
| `getProfileSummary()` | `GET /api/me/summary` |
| `updateProfile(form)` | `PUT /api/me` |
| `deactivateAccount()` | `POST /api/me/deactivate` |
| `getCharitySettings()` | `GET /api/charity/settings` |
| `saveOrganization(form)` | `PUT /api/charity/organization` |
| `saveContact(form)` | `PUT /api/charity/contact` |
| `saveLinks(links)` | `PUT /api/charity/links` |
| `saveNotifications(list)` | `PUT /api/notification-preferences` |
| `getPartners()` | `GET /api/charity/partners` |
| `linkVendor(vendorId)` | `POST /api/charity/partners` |
| `unlinkVendor(vendorId)` | `DELETE /api/charity/partners/{vendor_id}` |
| `getFollows()` | `GET /api/follows` |
| `toggleFollow(vendorId)` | `POST /api/follows/{vendor_id}` (save) / `DELETE /api/follows/{vendor_id}` (remove) |
| `liftRestriction()` | demo only; becomes an admin action (see the table above) |

### The whole fake database

Table and column names follow the database design in the project proposal. Listing and claim times are created relative to the moment the app first loads, so the example times below will differ on your machine. `sessions` stands in for login tokens, and `passwords` are plain text only because this is fake data.

```js
const fakeDatabase = {
  roles: [
    { role_id: 1, role_name: "admin" },
    { role_id: 2, role_name: "vendor" },
    { role_id: 3, role_name: "charity" },
    { role_id: 4, role_name: "recipient" },
  ],
  users: [
    { user_id: 1, role_id: 4, full_name: "Donjan Cagurangan", email: "recipient@pegay.test", password: "password", phone_number: "+63 912 345 6789", picture_with_id: "student-id.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2020-05-12T08:00:00.000Z" },
    { user_id: 2, role_id: 3, full_name: "Lauryan Amigo", email: "charity@pegay.test", password: "password", phone_number: "+63 917 482 1356", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-06-01T08:00:00.000Z" },
    { user_id: 3, role_id: 4, full_name: "Guill Domingo", email: "restricted@pegay.test", password: "password", phone_number: "+63 918 654 7291", picture_with_id: "student-id.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-10T08:00:00.000Z" },
    { user_id: 10, role_id: 2, full_name: "Green Leaf Bakery", email: "vendor1@pegay.test", password: "password", phone_number: "+63 917 555 1001", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-01T08:00:00.000Z" },
    { user_id: 11, role_id: 2, full_name: "Corner Deli Market", email: "vendor2@pegay.test", password: "password", phone_number: "+63 917 555 1002", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-01T08:00:00.000Z" },
    { user_id: 12, role_id: 2, full_name: "Sunrise Grocery", email: "vendor3@pegay.test", password: "password", phone_number: "+63 917 555 1003", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-01T08:00:00.000Z" },
    { user_id: 13, role_id: 2, full_name: "Brats Cafeteria", email: "vendor4@pegay.test", password: "password", phone_number: "+63 917 555 1004", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-01T08:00:00.000Z" },
    { user_id: 14, role_id: 2, full_name: "Ilars Tapsilogan", email: "vendor5@pegay.test", password: "password", phone_number: "+63 935 764 9652", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-01T08:00:00.000Z" },
    { user_id: 15, role_id: 2, full_name: "Enrico's Eatery", email: "vendor6@pegay.test", password: "password", phone_number: "+63 917 555 1006", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-01T08:00:00.000Z" },
    { user_id: 16, role_id: 2, full_name: "Dorm ni Ate Ryujin", email: "vendor7@pegay.test", password: "password", phone_number: "+63 917 555 1007", picture_with_id: "permit.jpg", avatar: null, is_verified: true, is_active: true, created_at: "2026-01-01T08:00:00.000Z" },
  ],
  otps: [],
  sessions: [],
  vendor_profiles: [
    { vendor_id: 1, user_id: 10, vendor_name: "Green Leaf Bakery", phone: "+63 917 555 1001", address: "Lacson Street, Sampaloc, Manila", description: "Neighborhood bakery with fresh pandesal every morning and evening.", lat: 14.6104, lng: 120.9921, is_verified: true, is_active: true },
    { vendor_id: 2, user_id: 11, vendor_name: "Corner Deli Market", phone: "+63 917 555 1002", address: "Dapitan Street, Sampaloc, Manila", description: "Small grocery with deli meats and ready-to-eat meals.", lat: 14.6131, lng: 120.9876, is_verified: true, is_active: true },
    { vendor_id: 3, user_id: 12, vendor_name: "Sunrise Grocery", phone: "+63 917 555 1003", address: "España Boulevard, Sampaloc, Manila", description: "Fruits, vegetables and pantry goods.", lat: 14.6078, lng: 120.9902, is_verified: true, is_active: true },
    { vendor_id: 4, user_id: 13, vendor_name: "Brats Cafeteria", phone: "+63 917 555 1004", address: "P. Noval Street, Sampaloc, Manila", description: "Student cafeteria with ulam and rice meals all day.", lat: 14.6087, lng: 120.9855, is_verified: true, is_active: true },
    { vendor_id: 5, user_id: 14, vendor_name: "Ilars Tapsilogan", phone: "+63 935 764 9652", address: "Lacson Ave. corner Florentino St., Sampaloc, Manila", description: "One of the best tapsilogans in town. Known for our free extra rice pag student ka.", lat: 14.6112, lng: 120.9908, is_verified: true, is_active: true },
    { vendor_id: 6, user_id: 15, vendor_name: "Enrico's Eatery", phone: "+63 917 555 1006", address: "Maceda Street, Sampaloc, Manila", description: "Home-style Filipino carinderia.", lat: 14.6069, lng: 120.9884, is_verified: true, is_active: true },
    { vendor_id: 7, user_id: 16, vendor_name: "Dorm ni Ate Ryujin", phone: "+63 917 555 1007", address: "Earnshaw Street, Sampaloc, Manila", description: "Dorm kitchen that shares extra meals with students.", lat: 14.6123, lng: 120.9861, is_verified: true, is_active: true },
  ],
  charity_profiles: [
    { charity_id: 1, user_id: 2, charity_name: "Bayanihan Care Network", registration_number: "NGO-48213", organization_type: "Registered nonprofit", service_area: "Sampaloc, Manila", contact_role: "Operations Lead", is_verified: true, is_active: true },
  ],
  pick_ups: [
    { pick_up_id: 1, pick_up_mode: "standing", days: ["Mon","Tue","Wed","Thu","Fri","Sat","Sun"], standing_pickup_start: "19:00", standing_pickup_end: "19:30" },
    { pick_up_id: 2, pick_up_mode: "manual", days: [], standing_pickup_start: null, standing_pickup_end: null },
    { pick_up_id: 3, pick_up_mode: "standing", days: ["Mon","Tue","Wed","Thu","Fri"], standing_pickup_start: "17:30", standing_pickup_end: "18:00" },
  ],
  vendor_charity_links: [
    { id: 1, vendor_id: 1, charity_id: 1, pick_up_id: 1, priority_order: 1 },
    { id: 2, vendor_id: 2, charity_id: 1, pick_up_id: 2, priority_order: 1 },
    { id: 3, vendor_id: 3, charity_id: 1, pick_up_id: 3, priority_order: 1 },
  ],
  listings: [
    { listing_id: 1, vendor_id: 5, food_name: "Tapa and Fried Rice", food_description: "Tapa and Fried Rice. Bring your own container.", notes: "Magdala ka ng sarili mong baunan. Thank you!", quantity: 5, listing_photo_url: null, pickup_start: "2026-12-07T13:16:20.719Z", pickup_end: "2026-12-07T14:26:20.719Z", charity_window: 30, listing_status: "active", created_at: "2026-12-07T13:16:20.719Z" },
    { listing_id: 2, vendor_id: 6, food_name: "Rice, Dinuguan and Menudo", food_description: "Lots of rice available. Dinuguan and Menudo.", notes: "Good for around 10 people.", quantity: 10, listing_photo_url: null, pickup_start: "2026-12-07T13:56:20.719Z", pickup_end: "2026-12-07T17:16:20.719Z", charity_window: 15, listing_status: "active", created_at: "2026-12-07T13:56:20.719Z" },
    { listing_id: 3, vendor_id: 4, food_name: "Sisig, Bopis and Igado", food_description: "Lots of ulam left. Sisig, Bopis, Igado and more.", notes: "Ask for Kuya Ben at the counter.", quantity: 8, listing_photo_url: null, pickup_start: "2026-12-07T13:46:20.719Z", pickup_end: "2026-12-07T17:16:20.719Z", charity_window: 0, listing_status: "active", created_at: "2026-12-07T13:46:20.719Z" },
    { listing_id: 4, vendor_id: 1, food_name: "Pandesal and Ensaymada", food_description: "Pandesal and ensaymada, about 40 pieces.", notes: "Bring a bag.", quantity: 40, listing_photo_url: null, pickup_start: "2026-12-07T14:11:20.719Z", pickup_end: "2026-12-07T15:46:20.719Z", charity_window: 17, listing_status: "active", created_at: "2026-12-07T14:11:20.719Z" },
    { listing_id: 5, vendor_id: 3, food_name: "Vegetables and Bread", food_description: "Vegetables, bread and canned goods near their best-before date.", notes: "Use the side entrance.", quantity: 12, listing_photo_url: null, pickup_start: "2026-12-07T14:06:20.719Z", pickup_end: "2026-12-07T15:16:20.719Z", charity_window: 14, listing_status: "active", created_at: "2026-12-07T14:06:20.719Z" },
    { listing_id: 6, vendor_id: 7, food_name: "Chicken Adobo Meals", food_description: "Chicken adobo with rice, 6 packs.", notes: "Ring the bell at the gate.", quantity: 6, listing_photo_url: null, pickup_start: "2026-12-06T13:16:20.719Z", pickup_end: "2026-12-06T14:56:20.719Z", charity_window: 0, listing_status: "active", created_at: "2026-12-06T13:16:20.719Z" },
    { listing_id: 7, vendor_id: 1, food_name: "Wheat Bread Loaves", food_description: "12 loaves of wheat bread.", notes: "Pick up at the back door.", quantity: 12, listing_photo_url: null, pickup_start: "2026-12-05T13:56:20.719Z", pickup_end: "2026-12-05T15:36:20.719Z", charity_window: 0, listing_status: "active", created_at: "2026-12-05T13:56:20.719Z" },
    { listing_id: 8, vendor_id: 2, food_name: "Deli Sandwiches", food_description: "Ham and cheese sandwiches, 10 pieces.", notes: "Ask the cashier.", quantity: 10, listing_photo_url: null, pickup_start: "2026-12-07T09:16:20.719Z", pickup_end: "2026-12-07T13:16:20.719Z", charity_window: 0, listing_status: "active", created_at: "2026-12-07T09:16:20.719Z" },
  ],
  claims: [
    { claim_id: 1, user_id: 1, listing_id: 6, claimed_at: "2026-12-06T13:26:20.719Z", picked_up_at: "2026-12-06T14:06:20.719Z", rejected: false, pickup_code: "4821", pickup_code_expiration: 0 },
    { claim_id: 2, user_id: 2, listing_id: 7, claimed_at: "2026-12-05T14:06:20.719Z", picked_up_at: "2026-12-05T14:46:20.719Z", rejected: false, pickup_code: "7310", pickup_code_expiration: 0 },
    { claim_id: 3, user_id: 3, listing_id: 8, claimed_at: "2026-12-07T09:26:20.719Z", picked_up_at: null, rejected: false, pickup_code: "5532", pickup_code_expiration: 0 },
  ],
  notifications: [
    { notification_id: 1, notification_name: "New listings from linked vendors" },
    { notification_id: 2, notification_name: "Priority window closing soon" },
    { notification_id: 3, notification_name: "Pickup confirmation" },
    { notification_id: 4, notification_name: "Weekly redirected-meals summary" },
  ],
  notification_preferences: [
    { preference_id: 1, user_id: 2, notification_id: 1, is_subscribed: true },
    { preference_id: 2, user_id: 2, notification_id: 2, is_subscribed: true },
    { preference_id: 3, user_id: 2, notification_id: 3, is_subscribed: false },
    { preference_id: 4, user_id: 2, notification_id: 4, is_subscribed: true },
  ],
}
```

---

## Database

Uses **SQLite** by default. To use **MySQL** instead, create a `pegay` database in phpMyAdmin and change `backend/.env` to:
```env
DB_CONNECTION=mysql
DB_DATABASE=pegay
DB_USERNAME=root
DB_PASSWORD=
```
Then run `php artisan migrate --seed`.

---

## Folder layout

```
pegay/
├── backend/                     Laravel API
│   ├── app/Http/Controllers/Api/   API controllers
│   ├── app/Http/Requests/          form request validation
│   ├── app/Http/Resources/         JSON resources
│   ├── app/Models/                 Eloquent models
│   ├── database/migrations|factories|seeders
│   ├── app/Http/Controllers/Auth/  login controllers (Breeze)
│   ├── routes/auth.php             login routes (Breeze)
│   └── routes/api.php              API routes
└── frontend/                    React + Vite + Bootstrap
    └── src/
        ├── api/                    fake API + fake database (see above)
        ├── auth/                   login state (who is logged in)
        ├── components/
        │   ├── layout/             AppLayout, AppNavbar, ProfileDropdown
        │   ├── recipient/          ListingCard, ListingsMap, PickupCodeEntry, StatusTracker
        │   └── ui/                 Avatar, ConfirmModal, LoadingState, SaveBar, StatCard, toasts
        ├── hooks/
        │   ├── useLive.jsx         loads data from the API and reloads it every few seconds
        │   ├── useForm.jsx         form state, Save / Discard and the "Saved" toast
        │   ├── useNow.jsx          the current time, ticking every second (for countdowns)
        │   └── useUserLocation.jsx where the person is (Frassati, UST until they share their location)
        ├── pages/                  start screen, recipient pages, partners, charity settings, profile
        └── utils/format.jsx        time, countdown, distance, initials and pickup-schedule helpers
```

### How the frontend code is written

- Buttons are plain Bootstrap (`<button className="btn btn-success rounded-pill">`); there is no custom button component.
- Each page loads its data with `useLive(apiFunction, seconds)`, which gives `{ data, loading, error, reload, setData }`.
- Each settings tab uses `useForm(initial, saveFunction, message)` and puts `<SaveBar {...f} />` at the bottom.
- Every time, distance and name helper is in `utils/format.jsx`.
- Import each component from its own file, for example `import ConfirmModal from '../components/ui/ConfirmModal'`.

## API Endpoints

| Method | Endpoint | What it does |
|--------|----------|--------------|
| POST | `/register` | Create an account (Breeze) |
| POST | `/login` | Log in (Breeze) |
| POST | `/logout` | Log out (Breeze) |
| POST | `/forgot-password` | Email a reset link (Breeze) |
| POST | `/reset-password` | Set a new password (Breeze) |
| GET | `/verify-email/{id}/{hash}` | Verify email (Breeze) |
| POST | `/email/verification-notification` | Resend the verification email (Breeze) |
| GET | `/api/user` | The logged-in user (Breeze) |

The rest are still to be built; see "Fake function → Laravel endpoint".
