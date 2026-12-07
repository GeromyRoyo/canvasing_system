# Canvassing System

An internal procurement canvassing system built with **Laravel 13**. A member searches for
an item, sees the nearby stores that sell it (with prices, sorted by distance from their
current location), picks at least three stores, and saves a printable PDF canvass sheet.
The head reviews that saved file and approves or rejects it with remarks.

There is **no public registration** — accounts are created by the head only.

---

## Roles

| Role | What they can do |
| --- | --- |
| **Member** | Sign in, search items, grant location, compare nearby store prices, select 3–5 stores, save/print/download the canvass PDF, and track their own approval status. |
| **Head** | Everything a member can review, plus: approve or reject submitted canvasses (with remarks), create/edit/deactivate accounts, manage stores, manage items, and maintain the store price catalog. |

---

## End-to-end workflow

1. **Head prepares master data** — creates accounts, stores (with GPS coordinates), items,
   and each store's prices.
2. **Member searches an item** — the browser asks for location access. The system lists
   active stores within the configured radius that have an available price for that item.
   If the member is outside that radius (for example, canvassing from another province),
   the nearest stores that carry the item are shown instead, with a notice, so prices are
   never hidden.
3. **Member picks stores** — at least 3 and at most 5 (both configurable). Quantity and
   optional notes are added.
4. **Saving creates a submission** — the system generates a reference number like
   `CV-20261027-0001`, stores a PDF snapshot under
   `storage/app/private/canvasses/<year>/`, and sets the status to **For approval**.
5. **Member prints or downloads** — the same data is available as a print-optimized page
   and as the saved PDF.
6. **Head reviews the saved file** — compares the stores/prices, then approves or rejects
   with remarks. Every decision is recorded in an audit trail.
7. **Member sees the result** — on their dashboard and canvass history. A rejected canvass
   offers a "Canvass again" shortcut.

---

## Requirements

- PHP **8.3+** with `ext-dom`, `ext-mbstring`, `ext-fileinfo` (standard in XAMPP)
- Composer 2
- SQLite (default) or MySQL/MariaDB
- Node.js **not required** — the UI uses plain CSS, no build step

---

## Setup

```bash
cd C:\xampp\htdocs\canvasing_system

composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Open <http://127.0.0.1:8000>.

### Using XAMPP's Apache instead

Point your browser at:

```
http://localhost/canvasing_system/public
```

or configure a virtual host whose document root is `C:\xampp\htdocs\canvasing_system\public`.

### Optional: MySQL instead of SQLite

Edit `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=canvassing_system
DB_USERNAME=root
DB_PASSWORD=
```

Then run `php artisan migrate:fresh --seed`.

---

## Seeded demo accounts

The seeder creates three accounts. Their credentials are listed in
[`DEMO-ACCOUNTS.txt`](DEMO-ACCOUNTS.txt) at the project root (they are intentionally not
shown on the login page).

The seeder also adds about 490 stores covering all 48 LGUs of Pangasinan (4 cities and
44 municipalities, 10 stores each plus a few featured shops), 10 office-supply and
equipment items (paper, writing, filing, desktop, furniture, and IT equipment), a price
matrix, and one submitted demo canvass so the head dashboard/approval flow has content
immediately. Change these passwords before using the system for real.

---

## Configuration

Business rules live in `config/canvass.php` and can be overridden from `.env`:

| Variable | Default | Purpose |
| --- | --- | --- |
| `CANVASS_ORG_NAME` | `Your Organization` | Name printed on sheets and PDFs |
| `CANVASS_CURRENCY` | `₱` | Currency symbol |
| `CANVASS_MIN_STORES` | `3` | Minimum stores per canvass |
| `CANVASS_MAX_STORES` | `5` | Maximum stores per canvass |
| `CANVASS_RADIUS_KM` | `25` | Nearby-store search radius |
| `CANVASS_MAX_SUGGESTIONS` | `20` | Maximum stores listed per search |
| `CANVASS_DEFAULT_LAT` / `CANVASS_DEFAULT_LNG` | `15.90130` / `120.58800` (Villasis, Pangasinan) | Fallback when GPS is unavailable |
| `CANVASS_DEFAULT_LABEL` | `Villasis, Pangasinan (default area)` | Label for the fallback location |
| `CANVASS_FILE_DISK` | `local` | Storage disk for PDF snapshots |
| `CANVASS_FILE_FOLDER` | `canvasses` | Folder inside the disk |

---

## Tests

```bash
php artisan test
```

The suite covers authentication (including the missing registration route and inactive
accounts), nearby store results, the minimum-three-stores rule, PDF generation, ownership
authorization, head approval, role separation, and head-only account creation.

---

## Documentation

- [`docs/ARCHITECTURE.md`](docs/ARCHITECTURE.md) — full file hierarchy, database ERD,
  request lifecycle, routes, and business rules.
- [`docs/USER-GUIDE.md`](docs/USER-GUIDE.md) — short guide for members and heads.

---

## Tech notes

- **Auth** is session-based with a custom `LoginController`; the `register` routes are
  intentionally absent. Deactivated users are logged out by `EnsureAccountIsActive`.
- **Authorization** uses a `role` middleware alias plus a `CanvassPolicy` (members only see
  their own canvasses; heads can review all; self-approval is blocked).
- **Distance** is calculated with the Haversine formula in PHP, so the app works on SQLite,
  MySQL, or MariaDB without database-specific math functions.
- **PDF** generation uses `dompdf/dompdf` directly through `CanvassPdfService`, versioned
  per submission.
- **Location** uses the browser Geolocation + Permissions APIs (`public/js/location.js`),
  reverse geocoded through OpenStreetMap Nominatim (cached per session) and drawn with
  Leaflet (`public/js/location-map.js`, assets vendored in `public/vendor/leaflet`). Nothing
  is shown until the member approves: the pages stay on "Location not shared", the item page
  hides the map behind a placeholder, and the member presses **Request location permission**. If
  permission was already granted, the location is loaded automatically without a new prompt.
  The button calls `CanvassLocation.requestPermission()`, which uses
  `navigator.permissions.request()` where supported and otherwise relies on
  `navigator.geolocation.getCurrentPosition()` — the call that opens the browser's permission
  prompt.
