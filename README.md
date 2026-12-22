# Canvassing and Supplier Quotation Management System

A Laravel web application for organization canvassing: employees prepare multi-item requests, the request and canvassing forms are generated immediately, three active suppliers are invited, suppliers submit quotations through a portal, and the employee compares prices, records supplier selections, and completes a final printable PDF report.

## Requirements

- PHP 8.3 or newer (the project runs on Laravel 13)
- Composer
- SQLite (default) or MySQL/MariaDB
- A writable `storage/` and `bootstrap/cache/` directory

## Setup

```bash
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate:fresh --seed
php artisan serve
```

Open `http://localhost:8000`.

The default database connection is SQLite. The database file is created automatically by Laravel when the `database/` directory exists and is writable. To use MySQL, update the `DB_*` values in `.env`.

## Accounts

All accounts use the password `password`.

| Role | Email | Capabilities |
| --- | --- | --- |
| Admin | `admin@canvass.test` | Manage users, suppliers, and products; view all requests |
| Employee | `employee@canvass.test` | Create requests, generate forms, select suppliers, compare quotations, complete final report |
| Supplier | `supplier1@canvass.test` … `supplier10@canvass.test` | View assigned RFQs and submit quotations for their own store |

There is no approval step. Requests are generated immediately with the **Processed** status and become **Completed** when the final report is marked complete. No organization-head account is seeded.

See `ACCOUNTS.txt` for the supplier-to-account mapping.

## Workflow

1. **Processed** — An employee creates a request with one or more items. The request form and canvassing form are generated immediately. The request can be edited or deleted until it is sent to suppliers.
2. **Sent to Suppliers** — The employee selects exactly three active suppliers and a deadline. A separate RFQ letter and PDF is generated for each supplier. A printable **canvassing sheet** is also available for supplier item lookup and price reference.
3. **Awaiting Quotations / Quotations Received** — Suppliers quote through the portal. Status changes automatically as quotations arrive.
4. **Comparison and selection** — All quotations are shown side by side. Lowest and highest comparable prices are highlighted. The employee manually selects a supplier for every item; choosing a non-lowest offer requires a written reason.
5. **Final report** — A report with selections, totals, justifications, and signatures is generated as a printable page and PDF.
6. **Completed** — The employee marks the report complete.

## Main Features

- Multi-item canvassing requests with server-side validation and a requesting budget for the canvassing
- Item-name suggestions from the active supplier catalog, including per-item variants (e.g. A4, A3, Legal, and Short Bond Paper), with automatic category and unit fill and a category dropdown limited to catalog categories
- Printable request forms with a head acknowledgement signature and date, canvassing sheets, RFQ letters, and final reports (HTML + PDF via dompdf)
- Supplier lookup/reference sheet with availability, price, brand/model, delivery, and remarks columns
- Exactly ten suppliers in Urdaneta City, Pangasinan, with a three-supplier rule per request and supplier-to-item category alignment enforced when sending RFQs; every supplier cross-stocks the full displayed canvassing catalog (360 base items across all categories, with per-supplier price and stock) so any requested item can be quoted
- Register-new-supplier button inside the supplier selection step
- Supplier portal with inventory-assisted quotation entry limited to items from the supplier's own inventory that are similar to the requested canvassing item (brand, model, category, and price taken from the inventory record; no manual or unrelated items), product category and specifications
- Supplier Items navigation in the supplier portal: all of the supplier's items fetched and grouped/displayed by category with search and category filters, an add-resupply form for new supplies, and quick per-item restock actions (internal supplier detail pages remain read-only inventory views)
- Side-by-side quotation comparison per item with category, brand/model, unit and total prices, lowest/highest highlighting, and an automatic selected total checked against the requesting budget
- Manual supplier selection with mandatory justification for non-lowest choices
- Role-based access for admin, head, employee, and supplier accounts
- Database transactions for request generation, supplier assignment, selections, and quotation saves

## Configuration

Organization details and canvassing rules are configured in `config/canvass.php` and can be overridden in `.env`:

```
CANVASS_ORG_NAME="Urdaneta Community Development Organization"
CANVASS_ORG_ADDRESS="Rizal Street, Poblacion, Urdaneta City, Pangasinan 2428, Philippines"
CANVASS_ORG_EMAIL="procurement@canvass.test"
CANVASS_ORG_PHONE="(075) 555-0100"
CANVASS_CURRENCY="₱"
CANVASS_DEADLINE_DAYS=7
CANVASS_MAX_DOCUMENT_KB=5120
```

Uploaded quotation documents are stored on the local disk under `storage/app/private/quotations`.

## Seed Data

`php artisan migrate:fresh --seed` creates:

- 1 admin, 1 employee, and 10 supplier accounts (no head account is seeded)
- 10 suppliers in Urdaneta City, Pangasinan
- Supplier product inventories
- `CR-2026-0001` — a processed request ready for supplier selection
- `CR-2026-0002` — a request with three suppliers and submitted quotations, ready for comparison and final reporting

## Resetting the Data

```bash
php artisan migrate:fresh --seed
```

This deletes all data and restores the seeded state.
