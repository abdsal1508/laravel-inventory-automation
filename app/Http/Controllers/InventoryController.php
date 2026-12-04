<?php
namespace App\Http\Controllers;
use App\Models\Product;
use App\Services\OrderAllocator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class InventoryController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Product::query()->orderBy('sku')->paginate(20));
    }
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:64', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'stock' => ['required', 'integer', 'min:0'],
        ]);
        return response()->json(Product::create($data), 201);
    }
    public function order(Request $request, OrderAllocator $allocator): JsonResponse
    {
        $data = $request->validate([
            'external_id' => ['required', 'string', 'max:128'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string', 'max:64'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        $order = $allocator->allocate($data['external_id'], $data['items']);
        return response()->json($order->load('items'), 200);
    }
    public function webhook(Request $request, OrderAllocator $allocator): JsonResponse
    {
        $secret = (string) config('services.order_webhook_secret');
        $signature = (string) $request->header('X-Webhook-Signature', '');
        if ($secret === '' || ! hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature)) {
            return response()->json(['message' => 'Invalid signature'], 401);
        }
        return $this->order($request, $allocator);
    }
}
