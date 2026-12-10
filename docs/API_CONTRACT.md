# Pegay API contract (Sprint 0, S0-3)

This is the agreement between the backend and the frontend. Each frontend client in `frontend/src/api/*.jsx` is replaced by `fetch` calls to these endpoints, one client at a time. The response shapes copy what the fake DB returns today, so the pages do not change.

- **Base URL:** `http://localhost:8000/api`. The frontend uses `VITE_API_URL`. The team decided not to add a `/v1` prefix.
- **Auth:** send `Authorization: Bearer <token>` (a Sanctum token from `POST /auth/otp/verify`), `Accept: application/json` and `Content-Type: application/json`. File uploads use `multipart/form-data` instead.
- **IDs:** database tables use `id`. Responses use the frontend's names: `user_id`, `listing_id`, `claim_id`, `vendor_id`, `charity_id`.
- **Times:** always ISO-8601 in UTC, e.g. `2026-12-10T09:30:00.000000Z`. Clock times in pickup settings (`standing_pickup_start`) are `HH:MM`.

**Owners:** Dev A owns `routes/api/auth.php`, `me.php` and `admin.php`. Dev B owns `routes/api/listings.php`, `claims.php` and `partners.php`.

---

## 1. Conventions everyone uses

### Errors
```json
{ "message": "Someone else claimed this listing first.", "errors": { "field": ["Why it failed."] } }
```
`errors` appears only on `422` validation failures. The frontend shows `message`.

| Status | Meaning |
|---|---|
| 401 | Not logged in, or the token was revoked |
| 403 | Logged in, but this role, an unverified account, a deactivated account or a restriction blocks the action |
| 404 | Record not found, or not visible to this user (`"Record not found."`) |
| 409 | Lost a race. The main case is a claim on a listing someone else just claimed |
| 422 | Validation failed, or a business rule refused the action |
| 429 | Too many requests (login/OTP throttles, OTP resend cooldown) |

### Pagination
List endpoints that can grow use Laravel's resource paginator. The default is `per_page=15` and the maximum is `50`. The query string takes `?page=2&per_page=15`.
```json
{
  "data": [ ... ],
  "links": { "first": "...", "last": "...", "prev": null, "next": "..." },
  "meta": { "current_page": 1, "last_page": 3, "per_page": 15, "total": 41 },
  "server_time": "2026-12-10T09:30:00.000000Z"
}
```

### `server_time`
Every response about listings or claims includes a top-level `server_time`. Countdowns (priority window, hold expiry, pickup end) are calculated from `server_time`, not from the phone's clock. **Polling (B12):** the GET endpoints `useLive.jsx` polls (`/listings`, `/listings/{id}`, `/my-claims`, `/partners`, `/partners/pickup-settings`, `/vendor/partners`, `/follows`) send a weak `ETag` (a hash of the response without `server_time`) and `Cache-Control: private, no-cache`. The browser revalidates with `If-None-Match` by itself; when nothing changed the server answers `304` with an empty body and the browser serves its cached copy, so the frontend needs no change. Changes caused only by the clock (a partners-only window ending, expiring soon) also change the ETag. On a `304` the cached body's `server_time` is old: read the response `Date` header for the current server time. `updated_since` deltas were considered and not built: the frontend replaces its data on every poll.

### Polling intervals currently in the frontend (`useLive(load, seconds)`)
| Page | Interval |
|---|---|
| Listing detail | 5 s |
| Available Now, My Claims, Surplus Request | 10 s |
| App layout, Saved, vendor dashboard, listings, claim history | 15 s |
| Partners, vendor partners | 30 s |
| Profile, vendor profile | 60 s |

Keep these endpoints cheap: use indexed queries, return no unused relations, and use small payloads.

---

## 2. Decisions recorded (the open questions from the backlog)

1. **The vendor approves claims.** A claim starts as `pending`. The vendor accepts or declines it. The claimer can enter the pickup code only after the claim is accepted (`frontend/src/api/vendor.jsx` `acceptClaim`, `listings.jsx` `submitPickupCode`).
2. **The server generates the pickup code.** When a claim is made, the server creates a random 4-digit code. Only the vendor's endpoints return it; the claimer's endpoints never do. The claimer gets the code from the vendor at pickup and submits it.
3. **Standing pickups claim automatically (B9).** When a listing matches an approved partner's standing pickup (a ticked day whose time window, read in `pegay.standing_pickups.timezone` = Asia/Manila, overlaps the pickup window and has not ended), the server claims it for the highest-priority matching partner through the same B4 action, with `is_auto: true`. It tries right after `POST /vendor/listings` (so that 201 may already say `listing_status: "claimed"`) and again every minute (`php artisan pegay:auto-claim-standing`, scheduled in `routes/console.php`).
4. **The cascade runs on a schedule (B10), but the clock always wins.** Every minute (`php artisan schedule:work` locally): `pegay:expire-holds` ends claims whose `hold_expires_at` passed: `pending` → `expired` at once, `accepted` → `no_show` after a 30-minute grace (`pegay.claims.no_show_grace_minutes`) so the vendor can still confirm a late pickup; the listing becomes `expired` (or goes back on offer if its window is still open). `pegay:expire-listings` sets unclaimed `priority`/`public` listings past `pickup_end` to `expired`. `pegay:open-to-public` sets `priority` listings past `priority_ends_at` to `public` (`opened_to_public_at` = `priority_ends_at`). These only tidy stored statuses: every action and resource compares `priority_ends_at` / `pickup_end` with the clock itself, so a late tick never lets anyone break a rule.

---

## 3. Enums

| Field | Values |
|---|---|
| `role_name` | `admin`, `vendor`, `charity`, `recipient` |
| `verification_status` | `pending`, `verified`, `rejected` |
| `listing_status` | `priority`, `public`, `claimed`, `picked_up`, `expired`, `cancelled` |
| `claim.status` | `pending`, `accepted`, `picked_up`, `cancelled`, `declined`, `expired`, `no_show` |
| `link.status` | `pending`, `approved`, `declined` |
| `pick_up_mode` | `manual`, `standing` |

How the listing stage tracker (B3) maps to statuses:

| Stage | Status |
|---|---|
| Partners only | `priority` |
| Anyone can claim | `public` |
| Someone claims it | `claimed` |
| Picked up | `picked_up` |
| Nobody came (failure state) | `expired` |

The vendor screens' `status` field (`active`, `for_pickup`, `claimed`, `expired`, `cancelled`) is derived in the vendor resource:

| Vendor `status` | Listing status |
|---|---|
| `active` | `priority` or `public` |
| `for_pickup` | `claimed` |
| `claimed` | `picked_up` |
| `expired` | `expired` |
| `cancelled` | `cancelled` |

---

## 4. Shared response shapes

### User (`UserResource`, already built)
```json
{
  "id": 4, "user_id": 4, "full_name": "Lauryan Amigo", "email": "charity@pegay.test",
  "phone_number": "+63 917 482 1356", "avatar": null,
  "role": "charity", "role_name": "charity",
  "verification_status": "verified", "is_verified": true, "is_active": true,
  "no_show_count": 0, "restricted_until": null, "created_at": "...",
  "vendor": null,
  "charity": { "charity_id": 1, "charity_name": "Bayanihan Care Network", "contact_role": "Operations Lead", "is_verified": true }
}
```
`vendor` and `charity` are included only when the profile relation is loaded. `restriction` (B11) is `null` when the user may claim, otherwise `{ reason: "no_code", until, strikes, max_strikes, claim: { vendor_name, phone, food_name, claimed_at } | null }` (the `rules.jsx` `restrictionFor` shape). Each `no_show` is a strike: 1st → restricted until that listing's `pickup_end` + 24h, 2nd → + 48h, 3rd (`pegay.claims.max_strikes`) → permanent, with `until: null`. Strikes don't wear off; a vendor's excuse removes one. `claim` is the latest missed pickup. A restricted user gets `403` on claim.

### Listing, from the claimer's view (`rules.jsx` `toListing`)
```json
{
  "listing_id": 4, "vendor_id": 1, "food_name": "Pandesal and Ensaymada",
  "food_description": "...", "notes": "Bring a bag.", "quantity": 40,
  "listing_photo_url": null, "pickup_start": "...", "pickup_end": "...",
  "priority_ends_at": "...", "listing_status": "priority", "created_at": "...",
  "distance_km": 0.4, "is_expiring_soon": false,
  "is_locked": false, "is_partner": true, "is_followed": false,
  "vendor": { "vendor_id": 1, "vendor_name": "Green Leaf Bakery", "phone": "+63 917 555 1001", "address": "...", "description": "...", "lat": 14.6104, "lng": 120.9921 },
  "claim": { "claim_id": 9, "user_id": 4, "full_name": "Karl Atienza", "claimed_at": "...", "picked_up_at": null, "accepted": false, "is_mine": true, "is_auto": false }
}
```
**Locked listings:** a listing in its partners-only window, seen by someone who isn't a partner, returns only `listing_id`, `food_name`, `quantity`, `pickup_end`, `created_at`, `priority_ends_at` and `is_locked: true`. The `vendor` and `claim` fields are `null`. **`pickup_code` is never in this shape.**

### Claim, from the vendor's view (`vendor.jsx` `toClaim`)
```json
{
  "claim_id": 6, "user_id": 5, "listing_id": 12, "food_name": "Monay and Putok", "quantity": 8,
  "pickup_end": "...", "claimer": "Helping Hands Philippines", "full_name": "Helping Hands Philippines",
  "area": "Sampaloc, Manila", "is_verified": true, "picked_up_at": null, "phone_number": "...",
  "role": "charity", "priority": "med", "state": "waiting", "accepted": false,
  "pickup_code": "6148", "claimed_at": "...", "is_auto": false
}
```
- **`priority`:** `high` for a linked charity, `med` for any other charity, `low` for a recipient.
- **`state`:** `waiting`, `picked_up`, `no_show` or `cancelled`.
- **`is_auto`:** `true` when B9 claimed it for a partner charity's standing pickup (no tap). It is still `pending` until the vendor accepts.

---

## 5. Endpoints

### Dev A: auth (`routes/api/auth.php`), already built
| Method | Path | Body | Response |
|---|---|---|---|
| POST | `/auth/register` | multipart: `role` (vendor\|charity\|recipient), `full_name`, `email`, `phone_number?`, `password`, `password_confirmation`, `picture_with_id` (jpg/png/pdf ≤5 MB), `vendor_name`\* `address?` `description?` (vendor), `charity_name`\* (charity), `permit`\* (vendor, charity) | `201 { message, user }`. The account starts `pending` |
| POST | `/auth/login` | `{ email, password }` | `200 { message, otp_required: true, email, resend_in: 60 }`. No token yet. Wrong email or wrong password returns the same `422` |
| POST | `/auth/otp/verify` | `{ email, code }` (6 digits) | `200 { token, user }` |
| POST | `/auth/otp/resend` | `{ email }` | `200 { message }` or `429 { message, retry_after }` |
| POST | `/auth/logout` | none | `204`. Revokes the current token |

### Dev A: me (`routes/api/me.php`)
| Method | Path | Story | Body / Response |
|---|---|---|---|
| GET | `/me` | A2 | `{ data: User }` (already built) |
| PATCH | `/me` | A11 | `{ full_name, email, phone_number, avatar? }` → `{ data: User }` (`profile.jsx` `updateProfile`) |
| GET | `/me/profile-summary` | A10 | `{ stats: { claims_completed, on_time_rate, meals, no_shows, months_active }, organization: { charity_name, is_verified } \| null, activity: [{ claim_id, title, detail, when }] }` (`profile.jsx`) |
| GET | `/me/notifications` | A11 | `[{ notification_id, notification_name, is_subscribed }]`, filtered by the user's role |
| PUT | `/me/notifications` | A11 | `[{ notification_id, is_subscribed }]` → same list |
| POST | `/me/deactivate` | A12 | `204`. `422` if the user has an open claim. A charity is removed from future priority windows |
| GET | `/me/charity-settings` | A11/B8 | the `charity.jsx` `getCharitySettings` shape: `{ organization, contact, links, notifications, stats }` |
| PUT | `/me/charity/organization` | A11 | `{ charity_name, registration_number, organization_type, service_area }` |
| PUT | `/me/charity/contact` | A11 | `{ full_name, contact_role, email, phone_number }` → `{ data: User }` |
| GET | `/me/vendor-settings` | A11 | the `vendor.jsx` `getVendorSettings` shape: `{ business, contact, is_verified, partners, notifications, stats }` |
| PUT | `/me/vendor/business` | A11 | `{ vendor_name, phone, address, description }` |
| PUT | `/me/vendor/contact` | A11 | `{ full_name, email, phone_number }` → `{ data: User }` |

### Dev A: admin (`routes/api/admin.php`), admin only, `403` for other roles
| Method | Path | Story | Notes |
|---|---|---|---|
| GET | `/admin/users?role=recipient\|vendor\|charity&status=&search=&page=` | A5 | paginated, plus `meta.stats: { total, verified, deactivated, pending }` |
| POST | `/admin/users/{user}/approve` | A5 | sets `verification_status=verified` |
| POST | `/admin/users/{user}/reject` | A5 | sets `verification_status=rejected` |
| GET | `/admin/users/{user}/documents/{id\|permit}` | A5 | streams the file from the private disk. Admin only |
| POST | `/admin/users/{user}/deactivate` | A6 | `is_active=false`, revokes all tokens |
| POST | `/admin/users/{user}/activate` | A6 | `is_active=true` |
| GET | `/admin/dashboard` | A7 | `{ stats: { active_listings, total_redirected, claimed_by_charities, pending_pickups }, listings_over_time: [{ date, count }], outcomes: { picked_up, expired, cancelled }, top_vendors: [{ vendor_id, vendor_name, meals }] }` |

### Dev B: listings (`routes/api/listings.php`)
| Method | Path | Story | Role | Body / Response |
|---|---|---|---|---|
| GET | `/listings?sort=nearest\|closing&search=&lat=&lng=&per_page=&page=` | B2 | verified charity/recipient | paginated Listing (claimer view), plus `server_time`. Only claimable listings (`priority`/`public`, `pickup_end` in the future, active vendor) the user has never claimed. Partners-only listings come back as locked stubs to non-partners. `sort` defaults to `nearest` and falls back to `closing` without `lat`/`lng`. `distance_km` is set when `lat`/`lng` are sent (`null` for locked stubs). `is_expiring_soon` (pickup ends within 20 min) is always present. `search` matches food name, plus description and vendor name on unlocked listings. `per_page` max 50. A `priority` listing whose window has passed is reported as `public`. ETag / `304` when unchanged (B12) |
| GET | `/listings/{listing}` | B3 | charity/recipient (verification **not** required: viewing is not claiming) | `{ data: Listing, current_stage, stages: [{ key, label, reached_at, state }], server_time }`. `current_stage`: `partners_only`, `open`, `claimed`, `picked_up`, `expired` or `cancelled` (same keys as `format.jsx` `phase()`), decided from timestamps as well as status. `stages` always has 4 entries: `partners_only` "Partners only", `open` "Anyone can claim", `claimed` "Someone claims it", and `picked_up` "Picked up", replaced by the failure `expired` "Nobody came" or `cancelled` "Cancelled by vendor". `state`: `done`, `current`, `upcoming`, `skipped` (passed without being reached) or `failed`. `data.claim` is filled with the holder's claim (`{ claim_id, user_id, full_name, status, claimed_at, picked_up_at, accepted, is_mine }`, never the code). Anyone who ever claimed the listing can always open it; for everyone else `403` while locked for non-partners and `404` once closed or when the vendor is deactivated. Vendors and admins get `403` |
| POST | `/vendor/listings` | B1 | verified vendor | multipart `{ food_name, food_description?, notes?, quantity, photo?, pickup_start, pickup_end, priority_ends_at? }`. Rules: `pickup_end` after `pickup_start`, `priority_ends_at` ≤ `pickup_end`. With no approved links to active charities the listing starts as `public`; otherwise `priority`, and `priority_ends_at` defaults to `pickup_start` + 30 min (capped at `pickup_end`). Unverified or deactivated vendors get `403`. Response: `201` + the vendor dashboard payload (as `GET /vendor/dashboard`), built after the B9 auto-claim, so the new listing may already be `for_pickup` |
| POST | `/vendor/listings/cancel` | B1 | vendor | `{ listing_ids: [..] }`. Cancels the vendor's own active/for-pickup listings, and their open claims become `cancelled`. Other vendors' ids and closed listings are skipped silently. Works even if the vendor's verification was revoked. Response: the vendor dashboard payload |
| GET | `/vendor/dashboard` | A8/A9 | vendor | the `vendor.jsx` `getVendor` shape: `{ vendor, listings, claims, partners, requests, other_charities, followers, meals: { charity, others }, stats: { active, redirected, by_charity, pending } }`, plus `server_time` |

### Dev B: claims (`routes/api/claims.php`)
| Method | Path | Story | Role | Body / Response |
|---|---|---|---|---|
| POST | `/listings/{listing}/claim` | B4 | verified charity/recipient, not restricted | `{ data: Listing, server_time }`. Errors: `409` already claimed, `403` partners-only window, unverified or restricted, `422` closed, holding limit reached (charity 3, recipient 1) or already claimed once |
| POST | `/listings/{listing}/cancel` | B6 | the claimer (charity/recipient; verification not rechecked) | `{ data: Listing, server_time }`. Only a `pending` or `accepted` claim can be cancelled; it becomes `cancelled` and the listing returns to `priority` (window still running) or `public`, so `data.claim` is `null` and a non-partner may get the locked stub. The user cannot claim that listing again. Errors: `404` no open claim, `422` already picked up or pickup window closed |
| POST | `/listings/{listing}/verify-code` | B5 | the claimer | `{ pickup_code: "1234" }` → `{ data: Listing }`. `422` if the claim is not accepted yet or the code is wrong. `429`/`422` after 5 failed attempts |
| GET | `/my-claims` | B6 | charity/recipient | `{ data: [Listing], waiting: [Listing], picked_up: [Listing], server_time }`. `waiting`: pending/accepted claims whose pickup window is still open, closing soonest first. `picked_up`: finished pickups, newest first. `data` is both lists together (waiting first) for the frontend's `http()` helper. Each Listing carries `claim` (`is_mine: true`), never the code. Cancelled, declined, expired and no-show claims are left out |
| POST | `/vendor/claims/{claim}/accept` | B4 | the listing's vendor | → vendor dashboard payload |
| POST | `/vendor/claims/{claim}/decline` | B4 | the listing's vendor | → vendor dashboard payload. The listing reopens |
| POST | `/vendor/claims/{claim}/confirm-pickup` | B5 | the listing's vendor | → vendor dashboard payload |
| POST | `/vendor/claims/{claim}/excuse` | B11 | the listing's vendor | → vendor dashboard payload. Excuses a missed pickup: a `no_show` claim, or a `pending`/`accepted` one past `pickup_end` the scheduler hasn't swept yet. The claim becomes `expired` (`state: "cancelled"`). If it was a `no_show`, the strike is removed (`no_show_count - 1`) and the restriction is rebuilt from the strikes left. `404 "This is not a missed pickup."` otherwise. No `verified` middleware |
| GET | `/follows` | (extra) | charity/recipient | `{ data: [{ follow_id, vendor: { vendor_id, vendor_name, address, description, phone }, listings: [{ listing_id, food_name, pickup_end }] }], server_time }` (`follows.jsx`), newest follow first. `listings` = what this user could claim from that vendor right now (same rules as `/listings`; partners-only food locked to them is left out), closing soonest first. ETag / `304` when unchanged |
| POST | `/vendors/{vendor}/follow` | (extra) | charity/recipient (verification not required) | toggles the follow → `{ vendor_id, is_followed, server_time }`. Unfollowing always works; following an unverified or deactivated vendor is `404` |

### Dev B: partners (`routes/api/partners.php`)
| Method | Path | Story | Role | Body / Response |
|---|---|---|---|---|
| GET | `/partners` | B7 | charity | the `charity.jsx` `getPartners` shape: `{ charity_name, organization_type, service_area, is_verified, full_name, links, other_vendors, server_time }`. `links` = pending and approved links (declined hidden); `other_vendors` = verified, active vendors with no pending/approved link |
| POST | `/partners/{vendor}` | B7 | verified charity | requests a link (`pending`) → `201` + the GET payload. A previously **declined** request may be sent again (the same row goes back to `pending`). `422` if a pending/approved link already exists, `404` if the vendor is unverified or deactivated |
| DELETE | `/partners/{vendor}` | B7 | charity | unlinks (or withdraws a pending request), and the vendor's remaining priorities are renumbered 1..n → the GET payload. `404` if not linked |
| GET | `/partners/pickup-settings` | B8 | charity | `{ data: [link], server_time }`: the charity's **approved** links (the Charity Settings linked-vendors tab), each in the `links` shape below |
| PUT | `/partners/pickup-settings` | B8 | charity | top-level array `[{ vendor_id, pick_up_mode, days, standing_pickup_start, standing_pickup_end }]` (or `{ links: [...] }`; extra fields ignored) → `{ data: [link], server_time }` (approved links). Only the vendors sent change. `standing` needs `days` (≥1 of `Mon`..`Sun`) and `HH:MM` times with end after start; days are stored in week order. `manual` clears days and times. All or nothing: `422` if any `vendor_id` is not an approved partner (pending links can't be set) or any rule fails |
| GET | `/vendor/partners` | B7 | vendor | `{ partners, requests, other_charities, server_time }`: the partner slice of `vendor.jsx` `getVendor`. The `/vendor/partners/...` changes below all return the whole vendor dashboard payload instead (the vendor pages put the response straight into their state). `partners` (approved, by `priority_order`): `{ charity_id, charity_name, organization_type, service_area, registration_number, is_verified, contact_name, contact_role, phone_number, priority_order, pick_up_mode, days, standing_pickup_start, standing_pickup_end, donations, servings, last_pickup }`. `requests` (pending): `{ charity_id, charity_name, organization_type, service_area, registration_number }`. `other_charities`: `{ charity_id, charity_name, service_area }` |
| POST | `/vendor/partners/{charity}` | B7 | verified vendor | links a verified, active charity directly (`approved`, priority = last) → `201`. A pending or declined row for that pair is approved. `422` if already a partner or the charity is unverified |
| POST | `/vendor/partners/{charity}/approve` | B7 | verified vendor | approves a pending request (priority = last). `404` if not pending |
| POST | `/vendor/partners/{charity}/decline` | B7 | vendor | declines a pending request (row kept as `declined`; the charity may ask again). `404` if not pending |
| DELETE | `/vendor/partners/{charity}` | B7 | vendor | unlinks an approved partner and renumbers 1..n. `404` if not a partner |
| POST | `/vendor/partners/{charity}/move-up` | B7 | vendor | swaps priority with the charity above (no-op if already first). `404` if not a partner |

Each link in `links` is shaped like this:
`{ vendor_id, vendor_name, address, priority_order, pending, food_ready, pick_up_mode, days, standing_pickup_start, standing_pickup_end }`

---

## 6. Demo accounts (`php artisan migrate:fresh --seed`, password `password`)

| Email | Role | Notes |
|---|---|---|
| admin@pegay.test | admin | |
| recipient@pegay.test | recipient | follows Ilars Tapsilogan, 2 completed pickups |
| restricted@pegay.test | recipient | 1 no-show, restricted for about a day |
| charity@pegay.test | charity | Bayanihan Care Network, linked to vendor1–3 |
| helpinghands@pegay.test | charity | Helping Hands Philippines, pending link to vendor1, 1 pending claim |
| vendor1@pegay.test … vendor7@pegay.test | vendor | Green Leaf Bakery, Corner Deli Market, Sunrise Grocery, Brats Cafeteria, Ilars Tapsilogan, Enrico's Eatery, Dorm ni Ate Ryujin |
| pending-vendor@, pending-charity@, pending-recipient@pegay.test | various | waiting in the admin verification queue |
