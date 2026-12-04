# Database schema

MySQL 8 or SQLite for local demonstrations. Laravel migrations are authoritative.

| Table | Primary key | Constraints / indexes | Purpose |
|---|---|---|---|
| products | id | unique sku | Current inventory snapshot |
| orders | id | unique external_id | Order identity and allocation status |
| order_items | id | order_id and product_id foreign keys | Allocated quantities |
| sync_checkpoints | source | primary source | Resume pagination |
| sync_runs | id | source, created_at | Operational run history |

Relationships: products 1:N order_items; orders 1:N order_items. Sync checkpoint and run history share a logical source identifier.

Catalog upserts and checkpoint updates share a transaction. The demo assumes the upstream cursor can be resumed and stock snapshots are authoritative; production integration must reconcile upstream snapshots against local reservations and prevent concurrent sync runs.
