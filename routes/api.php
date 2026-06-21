<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Models\Order;
use App\Models\Product;
use App\Models\InventoryMovement;
use App\Models\Setting;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Helper function to validate API key
function requireSyncApiKey(Request $request): bool
{
    $apiKey = $request->bearerToken();
    $storedKey = Setting::where('key', 'sync_api_key')->first()?->value;
    return $apiKey && $apiKey === $storedKey;
}

// Sync endpoints
Route::prefix('sync')->group(function () {
    // Connectivity check - no auth needed
    Route::get('/status', function () {
        return response()->json([
            'status' => 'ok',
            'time' => now()->toDateTimeString(),
        ]);
    });

    // Receive orders from remote (with API key check)
    Route::post('/orders', function (Request $request) {
        if (!requireSyncApiKey($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->all();
        $orderData = $data['order'] ?? [];
        $items = $data['items'] ?? [];
        $customer = $data['customer'] ?? [];

        $order = Order::create([
            'customer_id' => $customer['id'] ?? null,
            'total_price' => $orderData['total_price'] ?? 0,
            'created_by' => $orderData['created_by'] ?? 1,
        ]);

        foreach ($items as $item) {
            $order->items()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'price' => $item['price'],
                'tax' => $item['tax'] ?? 0,
            ]);
        }

        return response()->json(['success' => true, 'local_id' => $order->id]);
    });

    // Receive products from remote (with API key check)
    Route::post('/products', function (Request $request) {
        if (!requireSyncApiKey($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->all();
        $productData = $data['product'] ?? [];

        Product::updateOrCreate(
            ['id' => $productData['id'] ?? null],
            [
                'name' => $productData['name'],
                'price' => $productData['price'],
                'tax' => $productData['tax'] ?? 0,
                'quantity' => $productData['quantity'] ?? 0,
                'sku' => $productData['sku'] ?? null,
                'barcode' => $productData['barcode'] ?? null,
                'image' => $productData['image'] ?? null,
            ]
        );

        return response()->json(['success' => true]);
    });

    // Receive inventory movements from remote (with API key check)
    Route::post('/inventory', function (Request $request) {
        if (!requireSyncApiKey($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->all();
        $movementData = $data['movement'] ?? [];

        InventoryMovement::create([
            'product_id' => $movementData['product_id'],
            'type' => $movementData['type'],
            'quantity' => $movementData['quantity'],
            'reference' => $movementData['reference'] ?? 'sync',
            'notes' => $movementData['notes'] ?? 'Synced from remote',
        ]);

        return response()->json(['success' => true]);
    });

    // Backup endpoint - export all data as JSON
    Route::get('/backup', function (Request $request) {
        if (!requireSyncApiKey($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        return response()->json([
            'orders' => Order::with('items', 'customer')->get(),
            'products' => Product::all(),
            'settings' => Setting::pluck('value', 'key')->toArray(),
            'created_at' => now()->toDateTimeString(),
        ]);
    });

    // Restore endpoint - import data from JSON
    Route::post('/restore', function (Request $request) {
        if (!requireSyncApiKey($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        $data = $request->all();
        $imported = ['orders' => 0, 'products' => 0, 'settings' => 0];

        // Import products
        foreach ($data['products'] ?? [] as $product) {
            Product::updateOrCreate(['id' => $product['id']], $product);
            $imported['products']++;
        }

        // Import orders (basic - items need separate handling for complex relations)
        foreach ($data['orders'] ?? [] as $order) {
            Order::updateOrCreate(['id' => $order['id']], [
                'customer_id' => $order['customer_id'],
                'total_price' => $order['total_price'],
                'created_by' => $order['created_by'] ?? 1,
                'created_at' => $order['created_at'],
                'updated_at' => $order['updated_at'],
            ]);
            $imported['orders']++;
        }

        // Import settings
        foreach ($data['settings'] ?? [] as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
            $imported['settings']++;
        }

        return response()->json(['success' => true, 'imported' => $imported]);
    });
});