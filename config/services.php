<?php
return [
    'api_token' => env('INVENTORY_API_TOKEN', ''),
    'order_webhook_secret' => env('ORDER_WEBHOOK_SECRET', ''),
    'catalog_url' => env('CATALOG_URL'),
    'catalog_token' => env('CATALOG_TOKEN'),
];
