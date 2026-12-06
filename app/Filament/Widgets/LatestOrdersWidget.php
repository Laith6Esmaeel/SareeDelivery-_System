<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Models\Order;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestOrdersWidget extends BaseWidget
{
    protected static ?string $heading = 'جدول متابعة الطلبات المباشرة (الدفع كاش عند الاستلام)';

    protected static ?int $sort = 4;

    protected int | string | array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Order::query()
                    ->with(['customer', 'subOrders.store', 'captain.user'])
                    ->latest()
            )
            ->defaultPaginationPageOption(5)
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('رقم الطلب')
                    ->badge()
                    ->color('primary')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label('العميل')
                    ->searchable(),

                Tables\Columns\TextColumn::make('subOrders.store.name')
                    ->label('المتاجر (Multi-Store)')
                    ->badge()
                    ->color('info')
                    ->separator(' + '),

                Tables\Columns\TextColumn::make('captain.user.name')
                    ->label('الكابتن المُسند')
                    ->placeholder('⏳ بانتظار الإسناد'),

                Tables\Columns\TextColumn::make('status')
                    ->label('حالة التوصيل')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => $state->color()),

                Tables\Columns\TextColumn::make('total_cash_to_collect')
                    ->label('المطلوب كاش (COD)')
                    ->money('SYP', locale: 'en')
                    ->weight('bold')
                    ->color('danger'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('وقت الإنشاء')
                    ->since(),
            ]);
    }
}