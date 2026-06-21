<x-filament-panels::page>
    @php
        $user = auth()->user();

        // Enable write actions only if user has an inventory write permission.
        // (RoleSeeder/PermissionSeeder define: inventory.create/edit/adjust)
        $canWriteInventory = $user?->canAny([
            'inventory.create',
            'inventory.edit',
            'inventory.adjust',
        ]) ?? false;

        $canReadInventory = $user?->can('inventory.view') ?? false;

        // Ledger-based current stock per product:
        // inbound => +quantity
        // outbound => -quantity
        // adjustment => signed quantity (+ increase / - decrease) stored in quantity
        $currentStockQuery = function () {
            return \Illuminate\Support\Facades\DB::table('inventory_movements')
                ->selectRaw('product_id')
                ->selectRaw("
                    SUM(
                        CASE
                            WHEN type = 'inbound' THEN quantity
                            WHEN type = 'outbound' THEN -quantity
                            WHEN type = 'adjustment' THEN quantity
                            ELSE 0
                        END
                    ) as current_stock
                ")
                ->groupBy('product_id');
        };

        $products = \App\Models\Product::query()
            ->orderByDesc('id')
            ->get();

        // Preload current stock map for performance (single query)
        $stockRows = $currentStockQuery()->get();
        $stockMap = $stockRows->pluck('current_stock', 'product_id')->toArray();
    @endphp

    <div class="space-y-6">
        <section>
            <h2 class="text-lg font-semibold">Inventory Overview</h2>
            <div class="text-sm text-gray-500">Current stock is computed from ledger movements (not from products.quantity).</div>

            <div class="mt-4 overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="text-left border-b">
                            <th class="py-2 pr-4">Product</th>
                            <th class="py-2 pr-4">Barcode</th>
                            <th class="py-2 pr-4">Unit Price</th>
                            <th class="py-2 pr-4">System Current Stock</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($products as $product)
                            <tr class="border-b">
                                <td class="py-2 pr-4">
                                    <div class="font-semibold">{{ $product->name }}</div>
                                </td>
                                <td class="py-2 pr-4">{{ $product->barcode ?? '-' }}</td>
                                <td class="py-2 pr-4">{{ number_format((float) $product->price, 2) }}</td>
                                <td class="py-2 pr-4">
                                    <span class="font-semibold">
                                    {{
                                            number_format(
                                                (float) (
                                                    $stockMap[$product->id]
                                                    ?? 0
                                                ),
                                                2
                                            )
                                        }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-4 text-gray-500">No products found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-semibold">Stock In (Receive)</h2>
            <div class="text-sm text-gray-500">Create inbound movements for a product.</div>

            <div class="mt-4 p-4 rounded border border-gray-200 bg-gray-50">
                @if ($canWriteInventory)
                    <div class="text-gray-700">
                        <a class="text-primary-600 hover:underline" href="/admin/inventory-movements/create">
                            + Create Stock In
                        </a>
                    </div>
                @else
                    <div class="text-gray-500">
                        Read-only for your role.
                    </div>
                @endif
            </div>
        </section>

        <section class="space-y-2">
            <h2 class="text-lg font-semibold">Adjust Stock</h2>
            <div class="text-sm text-gray-500">Create adjustment movements (use +quantity for increase, -quantity for decrease).</div>

            <div class="mt-4 p-4 rounded border border-gray-200 bg-gray-50">
                @if ($canWriteInventory)
                    <div class="text-gray-700">
                        <a class="text-primary-600 hover:underline" href="/admin/inventory-movements/create">
                            + Create Adjustment
                        </a>
                    </div>
                @else
                    <div class="text-gray-500">
                        Read-only for your role.
                    </div>
                @endif
            </div>
        </section>

        <section>
            <h2 class="text-lg font-semibold">Variance Report</h2>
            <div class="text-sm text-gray-500">Read-only variance report from stock_counts.</div>

            <div class="mt-4">
                @php
                    $counts = \App\Models\StockCount::query()
                        ->with('product')
                        ->orderByDesc('counted_at')
                        ->limit(50)
                        ->get();
                @endphp

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead>
                            <tr class="text-left border-b">
                                <th class="py-2 pr-4">Counted At</th>
                                <th class="py-2 pr-4">Product</th>
                                <th class="py-2 pr-4">System Qty</th>
                                <th class="py-2 pr-4">Counted Qty</th>
                                <th class="py-2 pr-4">Variance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($counts as $count)
                                <tr class="border-b">
                                    <td class="py-2 pr-4">{{ \Illuminate\Support\Carbon::parse($count->counted_at)->format('Y-m-d H:i') }}</td>
                                    <td class="py-2 pr-4 font-semibold">{{ $count->product->name ?? '-' }}</td>
                                    <td class="py-2 pr-4">{{ number_format((float) $count->system_quantity, 2) }}</td>
                                    <td class="py-2 pr-4">{{ number_format((float) $count->counted_quantity, 2) }}</td>
                                    <td class="py-2 pr-4 font-semibold {{ ((float) $count->variance_quantity) < 0 ? 'text-red-600' : 'text-green-600' }}">
                                        {{ number_format((float) $count->variance_quantity, 2) }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-gray-500">No stock counts found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</x-filament-panels::page>

