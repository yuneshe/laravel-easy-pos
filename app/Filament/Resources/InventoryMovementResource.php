<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InventoryMovementResource\Pages;
use App\Filament\Resources\InventoryMovementResource\Pages\CreateInventoryMovement;
use App\Filament\Resources\InventoryMovementResource\Pages\EditInventoryMovement;
use App\Filament\Resources\InventoryMovementResource\Pages\ListInventoryMovements;
use App\Filament\Resources\InventoryMovementResource\Pages\ViewInventoryMovement;
use App\Models\InventoryMovement;
use Filament\Forms;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Columns\Column;


class InventoryMovementResource extends Resource
{
    protected static ?string $model = InventoryMovement::class;

    // navigationIcon typing differs across Filament versions; omit to avoid fatal error.
    // protected static $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?int $navigationSort = 21;

    public static function canViewAny(): bool
    {
        // Full view or own view
        return auth()->user()?->can('inventory.view')
            ?? auth()->user()?->can('inventory.view.own')
            ?? false;
    }

    public static function canCreate(): bool
    {
        // Write access: create inbound
        return auth()->user()?->can('inventory.create') ?? false;
    }

    public static function canEdit($record): bool
    {
        return auth()->user()?->can('inventory.edit') ?? false;
    }

    public static function canDelete($record): bool
    {
        // Keep deletions disabled unless explicitly desired
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        // Full access: show everything
        if ($user?->can('inventory.view')) {
            return $query->latest('id');
        }

        // Restricted: only today + created_by = user (like orders model)
        if (($user?->can('inventory.view.own') ?? false) || ($user?->can('inventory.create') ?? false)) {
            return $query
                ->whereDate('created_at', now()->toDateString())
                ->where('created_by', $user->id)
                ->latest('id');
        }

        // No access - return empty
        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Wizard::make([
                Step::make('Movement')->schema([
                    Select::make('type')
                        ->required()
                        ->options([
                            'inbound' => 'inbound (Stock In/Receive)',
                            'outbound' => 'outbound (Stock Out)',
                            'adjustment' => 'adjustment (Variance / Adjustment)',
                        ]),

                    Select::make('product_id')
                        ->label('Product')
                        ->required()
                        ->relationship('product', 'name')
                        ->searchable()
                        ->preload(),

                    TextInput::make('quantity')
                        ->required()
                        ->numeric(),

                    TextInput::make('reason')
                        ->label('Reason')
                        ->maxLength(255),

                    Textarea::make('notes')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),

                Step::make('Meta')->schema([
                    Hidden::make('created_by')
                        ->default(fn () => auth()->id()),

                    DateTimePicker::make('created_at')
                        ->label('Movement date/time')
                        ->default(now())
                        ->disabled(),
                ]),
            ])->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->label('Movement')->wrap(),
                TextColumn::make('product.name')->label('Product')->sortable()->searchable(),
                TextColumn::make('type')->label('Type')->sortable(),
                TextColumn::make('quantity')->label('Qty')->sortable(),
                TextColumn::make('reason')->label('Reason')->limit(40),
                TextColumn::make('created_at')->label('Date')->dateTime()->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Add Movement')
                    ->visible(fn () => auth()->user()?->can('inventory.create') ?? false),
            ])
            ->actions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn () => auth()->user()?->can('inventory.edit') ?? false),
            ])
            ->bulkActions([
                ExportBulkAction::make()->exports([
                    ExcelExport::make()
                        ->withFilename(fn ($resource) => $resource::getModelLabel() . '-' . date('Y-m-d'))
                        ->withWriterType(\Maatwebsite\Excel\Excel::CSV)
                        ->withColumns([
                            Column::make('product.name')->heading('Product'),
                            Column::make('type')->heading('Type'),
                            Column::make('quantity')->heading('Quantity'),
                            Column::make('reason')->heading('Reason'),
                            Column::make('created_at')->heading('Created At'),
                        ]),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInventoryMovements::route('/'),
            'create' => CreateInventoryMovement::route('/create'),
            'edit' => EditInventoryMovement::route('/{record}/edit'),
            'view' => ViewInventoryMovement::route('/{record}'),
        ];
    }
}
