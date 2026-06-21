<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StockCountResource\Pages;
use App\Filament\Resources\StockCountResource\Pages\CreateStockCount;
use App\Filament\Resources\StockCountResource\Pages\ListStockCounts;
use App\Models\StockCount;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\DateTimePicker;
use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;

class StockCountResource extends Resource
{
    protected static ?string $model = StockCount::class;

    // navigationIcon typing differs across Filament versions; omit to avoid fatal error.
    // protected static $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 22;

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('stockcount.view') ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('stockcount.create') ?? false;
    }

    public static function canEdit($record): bool
    {
        // Keep variance report read-only for now (approve happens elsewhere later).
        return false;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('product');

        $user = auth()->user();

        // Full access: show everything
        if ($user?->can('stockcount.view')) {
            return $query;
        }

        // Restricted: only today + counted_by = user
        if ($user?->can('stockcount.create')) {
            return $query
                ->whereDate('counted_at', now()->toDateString())
                ->where('counted_by', $user->id);
        }

        // No access
        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('product_id')
                ->label('Product')
                ->required()
                ->relationship('product', 'name')
                ->searchable()
                ->preload(),

            TextInput::make('counted_quantity')
                ->label('Counted Quantity')
                ->required()
                ->numeric(),

            TextInput::make('reason')
                ->label('Reason / Notes')
                ->maxLength(255),

            Hidden::make('counted_by')
                ->default(fn () => auth()->id()),

            Hidden::make('counted_at')
                ->default(now()),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('counted_at')->dateTime()->sortable(),
                TextColumn::make('product.name')->label('Product')->sortable()->searchable(),
                TextColumn::make('system_quantity')->label('System Qty')->sortable(),
                TextColumn::make('counted_quantity')->label('Counted Qty')->sortable(),
                TextColumn::make('variance_quantity')->label('Variance')->sortable(),
                TextColumn::make('reason')->limit(40),
            ])
            ->defaultSort('counted_at', 'desc')
            ->headerActions([
                CreateAction::make()
                    ->label('Add Stock Count')
                    ->visible(fn () => auth()->user()?->can('stockcount.create') ?? false),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockCounts::route('/'),
            'create' => CreateStockCount::route('/create'),
        ];
    }
}
