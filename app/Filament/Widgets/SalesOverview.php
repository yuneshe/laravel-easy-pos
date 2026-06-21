<?php

namespace App\Filament\Widgets;

use App\Models\Customer;
use App\Models\Order;
use Carbon\Carbon;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesOverview extends BaseWidget
{
    protected function getStats(): array
    {
        $currency_symbol = config('settings.currency_symbol');
        $user = auth()->user();

        $ordersBaseQuery = Order::query();

        // Match OrderResource authorization behavior:
        // - orders.view => all orders (no ownership restriction)
        // - orders.view.own / orders.edit.own => only orders created today by the user
        $canViewAllOrders = $user?->can('orders.view') ?? false;

        if ($canViewAllOrders) {
            $ordersBaseQuery->where('created_at', '>=', Carbon::now()->subDays(30));
        } else {
            $ordersBaseQuery
                ->whereDate('created_at', now()->toDateString())
                ->where('created_by', $user?->id);
        }

        $totalOrders = (clone $ordersBaseQuery)->count();
        $totalIncome = (clone $ordersBaseQuery)->sum('total_price');

        $totalcustomersLast30Days = Customer::where('created_at', '>=', Carbon::now()->subDays(30))->count();

        return [
            Stat::make('Orders Count', $totalOrders)
                ->description($canViewAllOrders ? 'Total orders in the last 30 days' : 'Today orders (your own)')
                ->descriptionIcon('heroicon-o-inbox-stack', IconPosition::Before)
                ->chart([1, 5, 10, 50])
                ->color('success'),

            Stat::make('Income', $totalIncome . ' ' . $currency_symbol)
                ->description($canViewAllOrders ? 'Total income in the last 30 days' : 'Today income (your own)')
                ->descriptionIcon('heroicon-o-banknotes', IconPosition::Before)
                ->chart([1, 5, 30, 50])
                ->color('success'),

            Stat::make('Customers Count', $totalcustomersLast30Days)
                ->description('Last 30 days customers count')
                ->descriptionIcon('heroicon-o-user-group', IconPosition::Before)
                ->chart([1, 5, 15, 25])
                ->color('success'),
        ];
    }
}
