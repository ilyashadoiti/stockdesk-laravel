# StockDesk — Laravel inventory showcase

**Independent portfolio demo · Ilyas Hadoiti · Morocco**

StockDesk models a small business inventory and draft-order workflow with a real Laravel REST API and relational SQLite database. The responsive dashboard reads current inventory, filters products, and creates multi-item draft orders that persist across reloads. Every price and stock update is calculated and validated by the server.

This is a fictional demo, not a live client deployment, invoicing platform, accounting solution or payment service. No real person, customer, payment or order data is included. Draft values are not revenue.

## Stack

- PHP 8.4.1+ / Laravel 12
- SQLite database, migrations and seed data
- Laravel Query Builder, request validation, transaction boundaries, foreign keys
- Responsive Blade, CSS and dependency-free JavaScript (no npm build required)

## Run locally

Install PHP 8.4.1 or newer with PDO SQLite, mbstring, openssl, tokenizer, ctype, fileinfo, XML and other Laravel-required extensions, then install Composer from its official source. From the project folder:

```sh
composer install --no-dev
cp .env.example .env
php artisan key:generate
# Fresh local demo database only:
touch database/database.sqlite
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8178
```

PowerShell users can replace `cp` and `touch` with `Copy-Item .env.example .env` and `New-Item -ItemType File database/database.sqlite` respectively, when those files do not already exist. Open `http://127.0.0.1:8178`. Do not expose the demo publicly: it deliberately does not implement account authentication/authorization; API rate limiting is not authorization.

No paid service, account, credentials or API keys are needed. The generated local application key and mutable database are intentionally not packaged. **GitHub Pages hosts static files only, not Laravel.** The backend demo source can be reviewed on GitHub and run locally. A separate static frontend portfolio can link to the source and screenshots, not pretend to call this local API.

## API

| Method | Route | Purpose |
|---|---|---|
| GET | `/api/snapshot` | Inventory, last 20 draft orders, live aggregate totals |
| POST | `/api/orders` | Create a demo draft and adjust stock atomically |
| GET | `/up` | Laravel health endpoint |

```sh
curl http://127.0.0.1:8178/api/snapshot
curl -X POST http://127.0.0.1:8178/api/orders \
  -H 'Accept: application/json' -H 'Content-Type: application/json' \
  -d '{"customer_label":"Demo customer","items":[{"product_id":1,"quantity":2}]}'
```

A successful POST returns HTTP 201 and a draft reference. Invalid quantities, duplicate/unknown products, unexpected fields, and insufficient stock return HTTP 422. Stock changes and the order/item inserts are one database transaction; no partial changes remain after a failed order. Amounts use integer centimes (MAD), not floating-point arithmetic. Client-provided prices are not accepted; SQL is the source of truth.

## SQL relationships

- `products`: unique SKU, name, category, unit price and available inventory.
- `orders`: local fictitious customer label, draft status, subtotal.
- `order_items`: foreign keys to product and order, quantity, unit price snapshot; each product appears at most once per order.

A draft decrements available stock in the simulation, as if stock were reserved. There is no real checkout, payment capture, tax computation, fulfillment or cancellation flow.

## Validation test

Run the smoke test only against a **fresh disposable demo DB**, while the local server is running. It creates a draft as part of testing.

```sh
python3 tests/smoke/api_test.py
```

The HTTP checks exercise the actual Laravel route and database. They cover invalid quantity, duplicate/unknown product, tampered unit price, insufficient stock, rollback, server-calculated total, persistence, and aggregate updates. A rerun requires enough stock or a new disposable database. Do not use destructive database reset commands on another project.

## Browser verification

The included Playwright test covers the dashboard, product search, multiple-item draft creation and persistence after reload, responsive mobile layout and uncaught page errors. Install the optional test dependencies with `python3 -m pip install playwright` and `python3 -m playwright install chromium`. Run `python3 tests/smoke/ui_test.py` against a fresh disposable local demo DB. See [test results](docs/test-results.txt), [desktop screenshot](docs/stockdesk-desktop.png) and [mobile screenshot](docs/stockdesk-mobile.png).

## Repository shape

```text
app/Http/Controllers/StockDeskController.php
bootstrap/app.php
database/migrations/2026_12_29_000001_create_stockdesk_tables.php
database/seeders/DatabaseSeeder.php
routes/api.php
routes/web.php
resources/views/stockdesk.blade.php
public/assets/stockdesk.{css,js}
tests/smoke/api_test.py
```

## Next steps for a production deployment

Add organization-level authorization, user roles, CSRF or appropriate token authentication, deployment secrets management, proper order lifecycle and stock reservations/releases, audit logging, migrations/recovery, error handling and comprehensive integration tests. For real invoices, implement jurisdiction-appropriate tax and numbering rules. This demo does not claim to implement these features.

## Original portfolio

Visit Ilyas's creative work: [URRIGHTCHOICE Works](https://urrightchoice.store/pages/works).
