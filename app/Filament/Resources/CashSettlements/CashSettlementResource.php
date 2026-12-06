<?php

namespace App\Filament\Resources\CashSettlements;

use App\Filament\Resources\CashSettlements\Pages;
use App\Models\CashSettlement;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CashSettlementResource extends Resource
{
    protected static ?string $model = CashSettlement::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationLabel = 'سندات تصفية الكاش';

    protected static ?string $modelLabel = 'سند تصفية';

    protected static ?string $pluralModelLabel = 'سندات تصفية الكاش';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('settled_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('receipt_number')
                    ->label('رقم سند القبض')
                    ->searchable()
                    ->weight('bold')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('captain.user.name')
                    ->label('الكابتن')
                    ->searchable(),

                Tables\Columns\TextColumn::make('previous_custody')
                    ->label('العهدة السابقة')
                    ->money('SYP', locale: 'en'),

                Tables\Columns\TextColumn::make('settled_amount')
                    ->label('المبلغ المستلم كاش')
                    ->money('SYP', locale: 'en')
                    ->weight('bold')
                    ->color('success'),

                Tables\Columns\TextColumn::make('remaining_custody')
                    ->label('المتبقي في العهدة')
                    ->money('SYP', locale: 'en'),

                Tables\Columns\TextColumn::make('receivedByStaff.name')
                    ->label('أمين الصندوق المستلم'),

                Tables\Columns\TextColumn::make('settled_at')
                    ->label('تاريخ التصفية')
                    ->dateTime('Y-m-d H:i'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCashSettlements::route('/'),
        ];
    }
}