<?php

namespace App\Filament\Resources\ProductResource\Pages;

use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Throwable;
use Filament\Actions\CreateAction;
use App\Filament\Resources\ProductResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\ProductsImport;
use Filament\Notifications\Notification;
use pxlrbt\FilamentExcel\Actions\Pages\ExportAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Columns\Column;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        $user = auth()->user();
        $canExport = $user && ($user->can('products.export') || $user->hasRole('Owner') || $user->hasRole('Manager'));
        $canCreate = $user && ($user->can('products.create') || $user->hasRole('Manager'));

        $actions = [];

        // Import - only for Manager/Owner
        if ($user && ($user->hasRole('Owner') || $user->hasRole('Manager'))) {
            $actions[] = Action::make('Import Products')
            ->icon('heroicon-o-arrow-up-tray')
            ->schema([
                FileUpload::make('file')
                    ->disk('public_uploads')
                    ->directory('imports')
                    ->acceptedFileTypes([
                        'text/csv',
                        'text/plain',
                    ])
                    ->required(),
            ])
            ->action(function (array $data) {

                try {
                    Excel::import(new ProductsImport, public_path('uploads/'.$data['file']));
                } catch (Throwable $e) {
                    Notification::make()
                        ->title('Import Failed!')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                        unlink(public_path('uploads/'.$data['file']));
                    return;
                }
                Notification::make()
                    ->title('Products Imported Successfully!')
                    ->success()
                    ->send();
                unlink(public_path('uploads/'.$data['file']));

            });
        }

        // Export - only for Manager/Owner
        if ($canExport) {
            $actions[] = ExportAction::make()
            ->exports([
                ExcelExport::make()
                    ->withFilename(fn ($resource) => $resource::getModelLabel() . '-' . date('Y-m-d'))
                    ->withWriterType(\Maatwebsite\Excel\Excel::CSV)
                    ->withColumns([
                        Column::make('name')->heading('Name'),
                        Column::make('barcode')->heading('Barcode'),
                        Column::make('price')->heading('Price'),
                        Column::make('quantity')->heading('Quantity'),
                    ])
            ]);
        }

        // Create - only for Manager/Owner
        if ($canCreate) {
            $actions[] = CreateAction::make()->color('success');
        }

        return $actions;
    }
}
