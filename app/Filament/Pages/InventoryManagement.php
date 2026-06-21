<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class InventoryManagement extends Page
{
    protected static ?string $navigationLabel = 'Inventory management';
    protected static ?int $navigationSort = 20;
    protected static ?string $title = 'Inventory management';

    // Filament base Page::$view is non-static in this project version.
    public function getView(): string
    {
        return 'filament.pages.inventory-management';
    }

    public static function canView(): bool
    {
        // Full view or own view
        return auth()->user()?->can('inventory.view')
            ?? auth()->user()?->can('inventory.view.own')
            ?? false;
    }
}

