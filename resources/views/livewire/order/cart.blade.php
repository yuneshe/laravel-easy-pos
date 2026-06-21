<div class="">

    @if (session()->has('error'))
        <p class="text-red-500">{{ session('error') }}</p>
    @endif
    <div class="overflow-x-auto md:overflow-x-none">
        <table class="min-w-full border border-gray-300">
            <thead>
                <tr class="bg-gray-200">
                    <th class="px-2 py-1 border border-gray-400 text-left w-3/5 dark:text-gray-800">Item</th>
                    <th class="px-2 py-1 border border-gray-400 text-center w-1/6 dark:text-gray-800">Rate</th>
                    <th class="px-2 py-1 border border-gray-400 text-center w-1/6 dark:text-gray-800">Tax(%)</th>
                    <th class="px-2 py-1 border border-gray-400 text-center w-1/6 dark:text-gray-800">Quantity</th>
                    <th class="px-2 py-1 border border-gray-400 text-center w-1/6 dark:text-gray-800">Total</th>
                </tr>
            </thead>
            <tbody>
            @if ( !is_countable($cartItems) || count($cartItems) < 1)
                <tr class="min-h-32"><td class="p-4">Add Items.</td></tr>
            @else
                @php 
                    $total_price = 0;
                    $total_tax = [];
                    $grand_total = 0;
                @endphp
                
                @foreach ($cartItems as $item) 
                @php 
                    $tax = $item->tax;
                    $item_total = $item->price * $item->quantity;
                    $gst_amount = ($item_total * $tax) / 100;
                    $item_total_with_gst = $item_total + $gst_amount;
                    $total_price += $item_total;
                    $total_tax[$tax] = ($total_tax[$tax] ?? 0) + $gst_amount;
                    $grand_total += $item_total_with_gst;
                    $item->item_total_with_gst = $item_total_with_gst;
                @endphp
                    <livewire:order.cart-item :cartItem="$item" :currency_symbol="$currency_symbol" :order-id="$orderId" :key="$item->id" />
                @endforeach
                
                <tr class="border-gray-400 border">
                    <td colspan="3" class="px-4 py-2 border-r text-right font-semibold">Subtotal</td>
                    <td colspan="2" class="px-4 py-2 text-center font-semibold">{{ number_format($total_price, 0) }} {{ $currency_symbol }}</td>
                </tr>

                @foreach ($total_tax as $rate => $amount)
                    <tr class="border-gray-400 border">
                        <td colspan="3" class="px-4 py-2 border-r text-right font-semibold">VAT/GST @ {{ $rate }}%</td>
                        <td colspan="2" class="px-4 py-2 text-center font-semibold">{{ number_format($amount, 0) }} {{ $currency_symbol }}</td>
                    </tr>
                @endforeach

                <tr class="bg-gray-100 border-gray-400 border">
                    <td colspan="3" class="px-4 py-2 border-r text-right font-bold">Grand Total</td>
                    <td colspan="2" class="px-4 py-2 text-center font-bold">{{ number_format($grand_total, 0) }} {{ $currency_symbol }}</td>
                </tr>

            @endif
            </tbody>
        </table>
    </div>

    {{-- Payment form (before checkout) or Print/Preview buttons (after checkout) --}}
    <div class="mt-4">
        @if($isCheckedOut)
            {{-- Payment summary after checkout --}}
            @php
                $netPaid = collect($payments)->sum('amount');
                $methods = collect($payments)->groupBy('method')->map(fn($g) => $g->sum('amount'));
                $grandTotal = 0;
                foreach($cartItems as $item) {
                    $grandTotal += $item->price * $item->quantity * (1 + $item->tax / 100);
                }
                $balance = $grandTotal - $netPaid;
            @endphp
            <table class="w-full border border-gray-300 mb-3">
                <tr class="border-b border-gray-300">
                    <td class="px-4 py-2 text-right font-semibold">Net Paid</td>
                    <td class="px-4 py-2 text-center">{{ number_format($netPaid, 0) }} {{ $currency_symbol }}</td>
                </tr>
                @foreach($methods as $method => $amount)
                <tr class="border-b border-gray-300">
                    <td class="px-4 py-2 text-right font-semibold">Net Paid ({{ $method }})</td>
                    <td class="px-4 py-2 text-center">{{ number_format($amount, 0) }} {{ $currency_symbol }}</td>
                </tr>
                @endforeach
                <tr class="bg-gray-100">
                    <td class="px-4 py-2 text-right font-bold">Balance</td>
                    <td class="px-4 py-2 text-center font-bold">{{ number_format($balance, 0) }} {{ $currency_symbol }}</td>
                </tr>
            </table>

            {{-- Print/preview buttons after checkout --}}
            <div class="flex gap-2 items-center">
                <a
                    href="{{ url('/print/'.$orderId) }}"
                    target="_blank"
                    class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded"
                >
                    Print
                </a>
                <a
                    href="{{ url('/print/'.$orderId) }}"
                    target="_blank"
                    class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded"
                >
                    Preview
                </a>
                <button
                    wire:click="goToOrders"
                    class="bg-green-500 hover:bg-green-600 text-white px-4 py-2 rounded ml-auto"
                >
                    Done
                </button>
            </div>
        @else
            {{-- Payment entry form before checkout --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-2 items-end">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Net Paid</label>
                    <input
                        type="number"
                        name="netPaid"
                        step="0.01"
                        min="0"
                        wire:model.live.debounce.250ms="netPaid"
                        class="w-full p-2 bg-white border border-gray-300 rounded-md text-sm"
                    />
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Payment Method</label>
                    <select
                        name="paymentMethod"
                        wire:model="paymentMethod"
                        class="w-full p-2 bg-white border border-gray-300 rounded-md text-sm"
                    >
                        <option value="Cash">Cash</option>
                        <option value="Momo">Momo</option>
                    </select>
                </div>

                <div class="text-right">
                    <button
                        type="button"
                        wire:click="savePaymentAndCheckout"
                        class="bg-green-500 rounded text-white px-4 py-2 mt-2"
                    >
                        Checkout
                    </button>
                </div>
            </div>

            <div class="mt-3 text-xs text-gray-500">
                Balance will be calculated at print time as: <b>Grand Total - Net Paid</b>.
            </div>
        @endif
    </div>

</div>
