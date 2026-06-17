<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class InventoryManagement extends Page
{
    // navigation icon intentionally omitted (Filament Page base type mismatch)










    protected static ?string $navigationLabel = 'Inventory management';

    protected static ?int $navigationSort = 20;

    protected static ?string $title = 'Inventory management';

    protected static bool $shouldRegisterNavigation = false;













    // Filament base Page::$view is non-static in this project version.
    public function getView(): string
    {
        return 'filament.pages.inventory-management';
    }




    public static function canView(): bool
    {
        return auth()->user()?->can('inventory.view') ?? false;
    }
}

