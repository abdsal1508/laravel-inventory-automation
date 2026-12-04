# Laravel Inventory Automation API

A portfolio learning project demonstrating inventory allocation, transaction boundaries, and signed webhook ingestion. Not affiliated with Gusti Leder.

## Features
- Product creation, paginated listing and stock allocation.
- Hash-map aggregation of duplicate SKUs: O(n) expected time and O(k) space.
- Deterministic lock order using sorting: O(k log k).
- MySQL row-locking transaction to protect inventory stock.
- Order idempotency by unique external identifier.
- HMAC-SHA256 webhook signature verification.
- Feature tests for repeat submissions and insufficient inventory.

## Install
Requires PHP 8.2+, Composer and the PHP SQLite extension (or MySQL). From the project root:

```bash
composer install
cp .env.example .env
mkdir -p database storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs
touch database/database.sqlite
php artisan key:generate
php artisan migrate
php artisan serve
php artisan test
```

On Windows PowerShell use `Copy-Item .env.example .env` and `New-Item database/database.sqlite -ItemType File`; create storage subdirectories if absent. An absolute `DB_DATABASE` path is safest. For MySQL, configure database credentials in `.env`.

## API endpoints
- GET `/api/health`
- GET `/api/products`
- POST `/api/products`: `{"sku":"BAG-01","name":"Leather Bag","stock":5}`
- POST `/api/orders`: `{"external_id":"ORDER-100","items":[{"sku":"BAG-01","quantity":2}]}`
- POST `/api/webhooks/orders`: same JSON with `X-Webhook-Signature` equal to HMAC-SHA256 of raw JSON bytes, hex-encoded using `ORDER_WEBHOOK_SECRET`.

## Integration and security
Set INVENTORY_API_TOKEN to a strong random value; send it as a Bearer token. Configure CATALOG_URL and CATALOG_TOKEN for the generic catalog adapter. Run php artisan catalog:sync or php artisan schedule:run from cron. See [API](docs/api.md) and [schema](docs/schema.md). Private CSV, JSON and XML feeds are available.

## Limitations
Portfolio code; runtime tests not verified. Generic upstream adapter, not a live Shopify integration. Concurrent duplicate orders and stock snapshot reconciliation require further hardening. No external alert delivery. Use HTTPS and replace example secrets before deployment.
