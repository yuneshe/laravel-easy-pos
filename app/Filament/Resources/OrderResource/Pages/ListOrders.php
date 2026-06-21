<?php

namespace App\Filament\Resources\OrderResource\Pages;

use Filament\Actions\CreateAction;
use Maatwebsite\Excel\Excel;
use App\Filament\Resources\OrderResource\Widgets\OrderStats;
use App\Filament\Resources\OrderResource;
use Filament\Actions;
use Filament\Pages\Concerns\ExposesTableToWidgets;
use Filament\Resources\Pages\ListRecords;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Columns\Column;

class ListOrders extends ListRecords
{
    use ExposesTableToWidgets;

    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();
        $canExport = $user && ($user->can('orders.export') || $user->hasRole('Owner') || $user->hasRole('Manager'));

        $actions = [];

        // Create - only for users who can create orders
        if ($user && ($user->can('orders.create') || $user->hasRole('Manager') || $user->hasRole('Store Keeper'))) {
            $actions[] = CreateAction::make();
        }

        // Export - only for Manager/Owner
        if ($canExport) {
            $actions[] = ExportAction::make()
            ->exports([
                ExcelExport::make()
                    ->fromTable()
                    ->withFilename(fn ($resource) => $resource::getModelLabel() . '-' . date('Y-m-d'))
                    ->withWriterType(Excel::CSV)
                    ->withColumns([
                        Column::make('customer.phone')->heading('Mobile'),
                        Column::make('customer.email')->heading('Email'),
                        Column::make('customer.address')->heading('Address'),
                        Column::make('updated_at'),
                    ])
            ]);
        }

        return $actions;
    }

    protected function getWidgets(): array
    {
        // Only show stats for users with orders.view (Owner, Manager)
        if (auth()->user()?->can('orders.view')) {
            return [
                OrderStats::class,
            ];
        }
        return [];
    }

    protected function getHeaderWidgets(): array
    {
        // Only show stats for users with orders.view (Owner, Manager)
        if (auth()->user()?->can('orders.view')) {
            return [
                OrderStats::class,
            ];
        }
        return [];
    }
}
