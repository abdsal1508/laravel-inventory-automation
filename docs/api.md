# API reference
Use Accept: application/json and Authorization: Bearer <INVENTORY_API_TOKEN> for private routes.
- GET /api/health — health probe.
- GET /api/products?page=1 — paginated inventory.
- POST /api/products — {"sku":"BAG-01","name":"Bag","stock":5}
- POST /api/orders — {"external_id":"ORDER-1","items":[{"sku":"BAG-01","quantity":2}]}
- GET /api/feeds/csv (also json and xml) — private product export.
- POST /api/webhooks/orders — order payload with X-Webhook-Signature, hex HMAC-SHA256 over raw body.
Catalog sync: php artisan catalog:sync. Upstream contract: {"items":[{"sku":"BAG-01","name":"Bag","stock":5}],"next_cursor":null}. Configure CATALOG_URL and CATALOG_TOKEN. This is a generic adapter, not a Shopify-specific implementation.
