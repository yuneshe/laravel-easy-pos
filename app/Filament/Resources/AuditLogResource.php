<?php

namespace App\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables;
use App\Models\AuditLog;
use App\Filament\Resources\AuditLogResource\Pages\ListAuditLogs;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\Filter;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?int $navigationSort = 20;

    public static function getNavigationLabel(): string
    {
        return 'Audit Logs';
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('auditlogs.view') ?? false;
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
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Time')
                    ->dateTime('diffForHumans')
                    ->sortable()
                    ->size('sm')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('user_name')
                    ->label('User')
                    ->searchable()
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\BadgeColumn::make('action')
                    ->label('Action')
                    ->colors([
                        'success' => 'created',
                        'warning' => 'updated',
                        'danger' => 'deleted',
                        'info' => 'viewed',
                    ])
                    ->formatStateUsing(fn ($state) => AuditLog::getActionLabel($state))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('entity_type')
                    ->label('Entity')
                    ->formatStateUsing(fn ($state) => AuditLog::getEntityTypes()[$state] ?? $state)
                    ->badge()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('entity_name')
                    ->label('Details')
                    ->limit(40)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('changes_summary')
                    ->label('Changes')
                    ->limit(50)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->size('sm')
                    ->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('entity_type')
                    ->label('Entity Type')
                    ->options(AuditLog::getEntityTypes()),
                SelectFilter::make('action')
                    ->label('Action')
                    ->options([
                        'created' => 'Created',
                        'updated' => 'Updated',
                        'deleted' => 'Deleted',
                    ]),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('start_date')->label('From'),
                        DatePicker::make('end_date')->label('To'),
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
                //
            ])
            ->bulkActions([
                //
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
            'index' => ListAuditLogs::route('/'),
        ];
    }
}