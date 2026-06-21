<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\InventoryMovement;
use App\Models\Setting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SyncService
{
    protected ?string $syncUrl;
    protected ?string $apiKey;
    protected bool $enabled;

    public function __construct()
    {
        $this->syncUrl = config('settings.sync_url');
        $this->apiKey = config('settings.sync_api_key');
        $this->enabled = config('settings.sync_enabled') === true || config('settings.sync_enabled') === '1';
    }

    /**
     * Check if sync is configured and enabled
     */
    public function isEnabled(): bool
    {
        return $this->enabled && !empty($this->syncUrl) && !empty($this->apiKey);
    }

    /**
     * Get the sync URL
     */
    public function getSyncUrl(): ?string
    {
        return $this->syncUrl;
    }

    /**
     * Get last sync timestamp
     */
    public function getLastSyncTime(): ?string
    {
        return Setting::where('key', 'last_sync_at')->first()?->value;
    }

    /**
     * Update last sync timestamp
     */
    public function updateLastSyncTime(): void
    {
        Setting::updateOrCreate(
            ['key' => 'last_sync_at'],
            ['value' => now()->toDateTimeString()]
        );
    }

    /**
     * Push data to remote server
     */
    protected function pushData(string $endpoint, array $data): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        try {
            $response = Http::timeout(30)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json',
                ])
                ->withBody(json_encode($data), 'application/json')
                ->post($this->syncUrl . $endpoint);

            if ($response->successful()) {
                $this->updateLastSyncTime();
                return true;
            }

            Log::warning('Sync failed: ' . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error('Sync error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Test connection to sync server
     */
    public function testConnection(): array
    {
        if (!$this->isEnabled()) {
            return ['success' => false, 'message' => 'Sync is not enabled'];
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $this->apiKey,
                    'Accept' => 'application/json',
                ])
                ->get($this->syncUrl . '/sync/status');

            if ($response->successful()) {
                return ['success' => true, 'message' => 'Connected successfully'];
            }

            return ['success' => false, 'message' => 'Server returned: ' . $response->status()];
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Sync a single order
     */
    public function syncOrder(Order $order): bool
    {
        $data = [
            'order' => $order->toArray(),
            'items' => $order->items->toArray(),
            'payments' => $order->payments->toArray(),
            'customer' => $order->customer?->toArray(),
            'synced_at' => now()->toDateTimeString(),
            'local_id' => $order->id,
        ];

        return $this->pushData('/sync/orders', $data);
    }

    /**
     * Sync a product
     */
    public function syncProduct(Product $product): bool
    {
        $data = [
            'product' => $product->toArray(),
            'synced_at' => now()->toDateTimeString(),
            'local_id' => $product->id,
        ];

        return $this->pushData('/sync/products', $data);
    }

    /**
     * Sync an inventory movement
     */
    public function syncInventory(InventoryMovement $movement): bool
    {
        $data = [
            'movement' => $movement->toArray(),
            'product' => $movement->product?->toArray(),
            'synced_at' => now()->toDateTimeString(),
            'local_id' => $movement->id,
        ];

        return $this->pushData('/sync/inventory', $data);
    }

    /**
     * Sync all pending data (manual trigger)
     */
    public function syncAll(): array
    {
        $results = [
            'orders' => 0,
            'products' => 0,
            'inventory' => 0,
            'errors' => 0,
        ];

        if (!$this->isEnabled()) {
            return ['success' => false, 'message' => 'Sync not enabled', 'results' => $results];
        }

        // Sync recent orders (last 24 hours)
        $orders = Order::where('created_at', '>=', now()->subDay())->get();
        foreach ($orders as $order) {
            if ($this->syncOrder($order)) {
                $results['orders']++;
            } else {
                $results['errors']++;
            }
        }

        // Sync products updated recently
        $products = Product::where('updated_at', '>=', now()->subDay())->get();
        foreach ($products as $product) {
            if ($this->syncProduct($product)) {
                $results['products']++;
            } else {
                $results['errors']++;
            }
        }

        // Sync inventory movements from today
        $movements = InventoryMovement::where('created_at', '>=', now()->subDay())->get();
        foreach ($movements as $movement) {
            if ($this->syncInventory($movement)) {
                $results['inventory']++;
            } else {
                $results['errors']++;
            }
        }

        return ['success' => true, 'results' => $results];
    }
}