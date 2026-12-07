# Architecture & File Hierarchy

This document describes how the canvassing system is organized, the data model, and the
request lifecycle. Use it as the map when extending the project.

---

## 1. Full source tree

Only application files are shown; `vendor/`, `node_modules/`, and framework boilerplate are
omitted.

```text
canvasing_system/
├── app/
│   ├── Enums/
│   │   ├── ApprovalAction.php          Approved / Rejected decision values
│   │   ├── CanvassStatus.php           Submitted / Approved / Rejected + labels
│   │   └── UserRole.php                Head / Member + labels & options
│   │
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/
│   │   │   │   ├── ItemController.php      Item catalog CRUD (no delete, toggle active)
│   │   │   │   ├── PriceController.php     Per-store price catalog (upsert / remove)
│   │   │   │   ├── StoreController.php     Store directory CRUD + hide/show
│   │   │   │   └── UserController.php      Head-only account creation & management
│   │   │   ├── Auth/
│   │   │   │   └── LoginController.php     show / login / logout (no registration)
│   │   │   ├── ApprovalController.php      Head approval queue + approve/reject
│   │   │   ├── CanvassController.php       Search, nearby stores, save, print, PDF
│   │   │   ├── Controller.php              Base controller (AuthorizesRequests)
│   │   │   └── DashboardController.php     Role-aware dashboard stats
│   │   │
│   │   ├── Middleware/
│   │   │   ├── EnsureAccountIsActive.php   Logs out deactivated accounts
│   │   │   └── EnsureRole.php              `role:head` / `role:member` alias
│   │   │
│   │   └── Requests/
│   │       ├── Admin/
│   │       │   ├── ItemRequest.php
│   │       │   ├── StoreRequest.php
│   │       │   ├── UpdatePricesRequest.php
│   │       │   └── UserRequest.php
│   │       ├── Auth/
│   │       │   └── LoginRequest.php
│   │       └── StoreCanvassRequest.php     Validates item, location, 3–5 stores
│   │
│   ├── Models/
│   │   ├── Canvass.php                     Submission header + price helpers
│   │   ├── CanvassApproval.php             Append-only decision log
│   │   ├── CanvassFile.php                 Versioned PDF snapshot metadata
│   │   ├── CanvassSelection.php            One chosen store + price snapshot
│   │   ├── Item.php                        Searchable item catalog
│   │   ├── Store.php                       Store + coordinates
│   │   ├── StoreItemPrice.php              Price of an item at a store
│   │   └── User.php                        Head/member account + relations
│   │
│   ├── Policies/
│   │   └── CanvassPolicy.php               view / create / approve rules
│   │
│   ├── Providers/
│   │   └── AppServiceProvider.php          Pagination view + pending badge composer
│   │
│   ├── Services/
│   │   ├── CanvassPdfService.php           Renders Blade → PDF → storage, versioned
│   │   ├── CanvassService.php              Create submission, decide, ensure file
│   │   └── StoreLocator.php                Haversine distance + nearby store query
│   │
│   └── Support/
│       └── Money.php                       Currency formatting helper
│
├── bootstrap/
│   └── app.php                             Middleware aliases, guest/user redirects
│
├── config/
│   └── canvass.php                         Organization + business rule settings
│
├── database/
│   ├── migrations/
│   │   ├── 0001_01_01_000000_create_users_table.php
│   │   ├── 2026_10_27_000001_add_profile_fields_to_users_table.php
│   │   ├── 2026_10_27_000002_create_stores_table.php
│   │   ├── 2026_10_27_000003_create_items_table.php
│   │   ├── 2026_10_27_000004_create_store_item_prices_table.php
│   │   ├── 2026_10_27_000005_create_canvasses_table.php
│   │   ├── 2026_10_27_000006_create_canvass_selections_table.php
│   │   ├── 2026_10_27_000007_create_canvass_files_table.php
│   │   └── 2026_10_27_000008_create_canvass_approvals_table.php
│   │
│   └── seeders/
│       ├── DatabaseSeeder.php
│       ├── DemoCanvassSeeder.php           One submitted canvass for the demo
│       ├── ItemSeeder.php
│       ├── PriceSeeder.php
│       ├── StoreSeeder.php
│       └── UserSeeder.php                  head@ / member@ / member2@
│
├── docs/
│   ├── ARCHITECTURE.md                     ← this file
│   └── USER-GUIDE.md
│
├── DEMO-ACCOUNTS.txt                       Seeded login credentials (not shown in the UI)
│
├── public/
│   ├── css/
│   │   └── app.css                         Complete UI stylesheet (no build step)
│   ├── js/
│   │   ├── location.js                     Geolocation + OpenStreetMap geocoding helper
│   │   └── location-map.js                 Leaflet map (user location pin)
│   └── vendor/leaflet/                     Leaflet 1.9.4 assets (served locally)
│
├── resources/views/
│   ├── admin/
│   │   ├── items/{index,form}.blade.php
│   │   ├── prices/index.blade.php
│   │   ├── stores/{index,form}.blade.php
│   │   └── users/{index,form}.blade.php
│   ├── approvals/{index,show}.blade.php
│   ├── auth/login.blade.php
│   ├── canvass/{create,item}.blade.php     Search page + store picker
│   ├── canvasses/{index,show,print}.blade.php
│   ├── layouts/{app,guest,print}.blade.php
│   ├── partials/{errors,flash,pagination,status-badge}.blade.php
│   ├── pdf/canvass.blade.php               Server-rendered PDF sheet
│   └── dashboard.blade.php                 Shared dashboard, split by role
│
├── routes/
│   └── web.php                             All application routes
│
├── storage/app/private/canvasses/
│   └── <YYYY>/<reference>-v<n>.pdf          Saved canvass snapshots (not public)
│
└── tests/Feature/
    ├── AuthTest.php
    ├── CanvassFlowTest.php
    └── ExampleTest.php
```

---

## 2. Database model

```mermaid
erDiagram
    users ||--o{ canvasses : "submits (member)"
    users ||--o{ canvasses : "approves (head)"
    users ||--o{ canvass_approvals : "decides"
    users ||--o{ canvass_files : "generates"
    users ||--o{ users : "creates accounts"

    stores ||--o{ store_item_prices : offers
    items ||--o{ store_item_prices : "priced at"
    items ||--o{ canvasses : "is canvassed"

    canvasses ||--|{ canvass_selections : contains
    stores ||--o{ canvass_selections : chosen
    canvasses ||--o{ canvass_files : "has snapshots"
    canvasses ||--o{ canvass_approvals : "audit trail"

    users {
        id PK
        name
        email UK
        password
        role "head|member"
        phone
        is_active
        created_by FK
    }

    stores {
        id PK
        name
        address
        city
        latitude
        longitude
        contact_number
        is_active
    }

    items {
        id PK
        name
        sku UK
        unit
        category
        description
        is_active
    }

    store_item_prices {
        id PK
        store_id FK
        item_id FK
        price
        is_available
        notes
    }

    canvasses {
        id PK
        reference_no UK
        user_id FK
        item_id FK
        quantity
        status "submitted|approved|rejected"
        location_label
        latitude
        longitude
        notes
        head_remarks
        approved_by FK
        submitted_at
        approved_at
    }

    canvass_selections {
        id PK
        canvass_id FK
        store_id FK
        price
        distance_km
        notes
    }

    canvass_files {
        id PK
        canvass_id FK
        version
        disk
        path
        original_name
        mime_type
        size
        generated_at
        generated_by FK
    }

    canvass_approvals {
        id PK
        canvass_id FK
        head_id FK
        action "approved|rejected"
        remarks
    }
```

### Why prices are snapshotted

`canvass_selections.price` stores the price at the moment of submission. If the head later
updates a store's price in `store_item_prices`, old canvass sheets remain historically
accurate — both in the database and in the saved PDF.

---

## 3. Request lifecycle

### Member submission

```text
GET  /canvass?q=paper
  └─ CanvassController@create
       └─ Item::active()->search($q)

GET  /canvass/items/{item}?lat=..&lng=..&label=..
  └─ CanvassController@item
       ├─ StoreCanvassRequest? no — query validated inline
       └─ StoreLocator@nearbyForItem
            ├─ active stores with an available price for the item
            ├─ Haversine distance per store
            └─ filter by radius, sort, limit

POST /canvasses
  └─ StoreCanvassRequest   (min/max stores, coordinates, quantity)
       └─ CanvassService@create
            ├─ re-validate stores & prices server-side
            ├─ DB transaction
            │    ├─ Canvass::create(reference CV-YYYYMMDD-####)
            │    └─ selections()->createMany(price + distance snapshot)
            │    └─ CanvassPdfService@generate (v1)
            └─ redirect → /canvasses/{id}
```

### Head approval

```text
GET  /approvals?status=submitted
  └─ ApprovalController@index   (counts + filtered queue)

GET  /approvals/{canvass}
  └─ ApprovalController@show    (data + embedded saved PDF)

GET  /canvasses/{canvass}/preview
  └─ CanvassController@preview → streams the saved PDF inline

POST /approvals/{canvass}/approve
POST /approvals/{canvass}/reject
  └─ ApprovalController@approve|reject
       ├─ guard: still pending, not own canvass (policy)
       ├─ remarks required when rejecting
       └─ CanvassService@decide
            ├─ status, approved_by, approved_at, head_remarks
            └─ canvass_approvals row (audit trail)
```

---

## 4. Routes

| Method | URI | Name | Access |
| --- | --- | --- | --- |
| GET | `/` | — | Redirects to login/dashboard |
| GET | `/login` | `login` | Guest |
| POST | `/login` | `login.store` | Guest, throttled 6/min |
| POST | `/logout` | `logout` | Authenticated |
| GET | `/dashboard` | `dashboard` | Authenticated |
| GET | `/canvass` | `canvass.create` | Member |
| GET | `/canvass/items/{item}` | `canvass.item` | Member |
| POST | `/canvasses` | `canvasses.store` | Member |
| GET | `/canvasses` | `canvasses.index` | Authenticated (scoped by role) |
| GET | `/canvasses/{canvass}` | `canvasses.show` | Owner or head |
| GET | `/canvasses/{canvass}/print` | `canvasses.print` | Owner or head |
| GET | `/canvasses/{canvass}/preview` | `canvasses.preview` | Owner or head |
| GET | `/canvasses/{canvass}/file` | `canvasses.file` | Owner or head |
| GET | `/approvals` | `approvals.index` | Head |
| GET | `/approvals/{canvass}` | `approvals.show` | Head |
| POST | `/approvals/{canvass}/approve` | `approvals.approve` | Head |
| POST | `/approvals/{canvass}/reject` | `approvals.reject` | Head |
| GET/POST | `/admin/users…` | `admin.users.*` | Head |
| GET/POST | `/admin/stores…` | `admin.stores.*` | Head |
| GET/POST | `/admin/items…` | `admin.items.*` | Head |
| GET/PUT | `/admin/prices…` | `admin.prices.*` | Head |

`/login` is the only guest route. No `register`, `password/email`, or social login routes
exist because accounts are provisioned by the head.

---

## 5. Business rules (where they live)

| Rule | Location |
| --- | --- |
| Minimum 3 / maximum 5 stores | `config/canvass.php`, `StoreCanvassRequest`, `CanvassService` (defense in depth) |
| Only active stores with an available price | `StoreLocator@nearbyForItem`, `CanvassService@create` |
| Search radius | `StoreLocator`, `CANVASS_RADIUS_KM` |
| Distance sorting | `StoreLocator@distanceKm` (Haversine) |
| Sequential daily reference | `CanvassService@nextReference` |
| PDF snapshot + versioning | `CanvassPdfService@generate` + `canvass_files` |
| Rejection requires remarks | `ApprovalController@decide` |
| No self-approval | `CanvassPolicy@approve` |
| Members see only their own | `CanvassPolicy@view` + query scope in `CanvassController@index` |
| Deactivated users blocked | `EnsureAccountIsActive`, login query (`is_active = true`) |

---

## 6. Where to extend

| Feature | Start here |
| --- | --- |
| Multiple items per canvass | Add `canvass_items` table; move `item_id`/`quantity` from `canvasses` to it; update `CanvassService` and PDF view |
| Email/SMS on submit or decision | Laravel notifications in `CanvassService@create` / `@decide` |
| Store inventory levels | Add `stock_quantity` to `store_item_prices`; show in `StoreLocator` results |
| Approval by multiple heads | Add a `canvass_approval_steps` table and change `CanvassPolicy@approve` |
| Audit of price edits | Add `price_histories` written by `PriceController@update` |
| Google Maps preview | Store `maps_url` or compute from coordinates; add link in store/print views |
| Export CSV | New controller action using `Canvass::with('selections.store')` |
| Mobile/PWA | `public/css/app.css` is responsive; add manifest + service worker |

---

## 7. Conventions

- **Thin controllers, fat services** — submission and decision logic lives in `app/Services`.
- **Form Requests** validate every write; authorization is duplicated in the request and
  the policy/middleware for safety.
- **Enums with labels** keep status text consistent between UI, PDF, and filters.
- **No JS build** — Alpine is not used; the two interactive screens (search location and
  store picker) use small inline scripts.
- **No hard deletes** for master data — stores/items/accounts are toggled `is_active`,
  which preserves historical canvasses.
