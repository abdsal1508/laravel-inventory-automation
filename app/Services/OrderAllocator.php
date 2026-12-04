<?php
namespace App\Services;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Atomic inventory allocation with hash-map aggregation and stable lock ordering. */
class OrderAllocator
{
    public function allocate(string $externalId, array $items): Order
    {
        return DB::transaction(function () use ($externalId, $items): Order {
            $existing = Order::query()->where('external_id', $externalId)->first();
            if ($existing) { return $existing; }
            $quantities = [];
            foreach ($items as $item) {
                $sku = $item['sku'];
                $quantities[$sku] = ($quantities[$sku] ?? 0) + (int) $item['quantity'];
            }
            ksort($quantities);
            $products = [];
            foreach ($quantities as $sku => $quantity) {
                $product = Product::query()->where('sku', $sku)->lockForUpdate()->first();
                if (! $product || $product->stock < $quantity) {
                    throw ValidationException::withMessages(['items' => "Insufficient stock for SKU {$sku}"]);
                }
                $products[$sku] = $product;
            }
            $order = Order::create(['external_id' => $externalId, 'status' => 'allocated']);
            foreach ($quantities as $sku => $quantity) {
                $product = $products[$sku];
                $product->decrement('stock', $quantity);
                $order->items()->create(['product_id' => $product->id, 'quantity' => $quantity]);
            }
            return $order;
        }, 3);
    }
}
