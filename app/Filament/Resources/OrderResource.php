<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Maatwebsite\Excel\Excel;
use App\Filament\Resources\OrderResource\Pages\ListOrders;
use App\Filament\Resources\OrderResource\Pages\EditOrder;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\Setting;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\DatePicker;
use pxlrbt\FilamentExcel\Actions\Tables\ExportBulkAction;
use pxlrbt\FilamentExcel\Exports\ExcelExport;
use pxlrbt\FilamentExcel\Columns\Column;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        $user = auth()->user();

        // Full access
        if ($user?->can('orders.view')) {
            return true;
        }

        // Any order permission
        if (($user?->can('orders.view.own') ?? false)
            || ($user?->can('orders.edit.own') ?? false)
            || ($user?->can('orders.create') ?? false)
            || ($user?->can('orders.edit') ?? false)) {
            return true;
        }

        // Fallback: any authenticated user can see their orders list
        if ($user) {
            return true;
        }

        return false;
    }

    protected static function isOwnOrderToday($record): bool
    {
        $user = auth()->user();

        return (string) ($record->created_by ?? '') === (string) ($user->id ?? '')
            && $record->created_at?->isToday();
    }

    public static function canView($record): bool
    {
        $user = auth()->user();

        // Full view: can view any order
        if ($user->can('orders.view')) {
            return true;
        }

        // Any order permission: can view own orders (or orders without owner)
        if ($user->can('orders.view.own') || $user->can('orders.edit.own') || $user->can('orders.create')) {
            // Allow if no created_by OR if own order
            return is_null($record->created_by) || $record->created_by === $user->id;
        }

        // Fallback: if user is authenticated, allow viewing own orders or orders without owner
        if ($user) {
            return is_null($record->created_by) || $record->created_by === $user->id;
        }

        return false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->can('orders.create') ?? false;
    }

    public static function canEdit($record): bool
    {
        $user = auth()->user();

        // Full editors
        if ($user->can('orders.edit')) {
            return true;
        }

        // Any order permission: can edit own orders (or orders without owner)
        if ($user->can('orders.edit.own') || $user->can('orders.view.own')) {
            // Allow if no created_by OR if own order
            return is_null($record->created_by) || $record->created_by === $user->id;
        }

        // Fallback: any authenticated user can edit own orders (or orders without owner)
        if ($user) {
            return is_null($record->created_by) || $record->created_by === $user->id;
        }

        return false;
    }

    public static function canDelete($record): bool
    {
        return auth()->user()?->can('orders.delete') ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return auth()->user()?->can('orders.delete') ?? false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $user = auth()->user();

        // Full access: show everything
        if ($user?->can('orders.view')) {
            return $query;
        }

        // Any order permission: show own orders (any date) OR orders with no owner
        if (($user?->can('orders.view.own') ?? false)
            || ($user?->can('orders.edit.own') ?? false)
            || ($user?->can('orders.create') ?? false)
            || ($user?->can('orders.edit') ?? false)) {
            return $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhereNull('created_by');
            });
        }

        // Fallback: any authenticated user can see their own orders OR orders with no owner
        if ($user) {
            return $query->where(function ($q) use ($user) {
                $q->where('created_by', $user->id)
                  ->orWhereNull('created_by');
            });
        }

        // No access: show none
        return $query->whereRaw('1 = 0');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                //
            ]);
    }

    public static function table(Table $table): Table
    {
        $currency_symbol = config('settings.currency_symbol');
        $user = auth()->user();
        $canExport = $user && ($user->can('orders.export') || $user->hasRole('Owner') || $user->hasRole('Manager'));
        $canEdit = $user && ($user->can('orders.edit') || $user->hasRole('Manager'));
        $canDelete = $user && ($user->can('orders.delete') || $user->hasRole('Owner'));

        return $table
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('customer.first_name')
                            ->label('Customer Name')
                            ->searchable()
                            ->formatStateUsing(fn ($record) => $record->customer->first_name . ' ' . $record->customer->last_name),
                TextColumn::make('total_price')
                            ->formatStateUsing(fn ($record) => number_format($record->total_price, 0) . ' ' . $currency_symbol)->sortable(),
                TextColumn::make('created_at')->sortable()->dateTime(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Filter::make('created_at')
                ->schema([
                    DatePicker::make('start_date')
                        ->label('From Date'),
                    DatePicker::make('end_date')
                        ->label('To Date'),
                ])
                ->query(function ($query, array $data) {
                    return $query
                        ->when($data['start_date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['end_date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date));
                })
                ->indicateUsing(function (array $data) {
                    $indicators = [];

                    if (!empty($data['start_date'])) {
                        $indicators[] = 'From: ' . $data['start_date'];
                    }

                    if (!empty($data['end_date'])) {
                        $indicators[] = 'To: ' . $data['end_date'];
                    }

                    return $indicators;
                }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn ($record) => static::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn ($record) => $canDelete),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible($canDelete),
                    ExportBulkAction::make()
                        ->visible($canExport)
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
                        ])
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }


    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            // 'create' => Pages\CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
        ];
    }
}
