<?php

namespace App\Filament\Resources\Orders;

use App\Enums\OrderStatus;
use App\Enums\SubOrderPickupStatus;
use App\Filament\Resources\Orders\Pages;
use App\Models\Order;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?string $navigationLabel = 'سجل الطلبات (COD)';

    protected static ?string $modelLabel = 'طلب';

    protected static ?string $pluralModelLabel = 'سجل الطلبات';

    protected static ?int $navigationSort = 5;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('بيانات الطلب والتحصيل النقدي (COD)')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('order_number')
                                ->label('رقم الطلب')
                                ->badge()
                                ->color('primary'),

                            TextEntry::make('status')
                                ->label('حالة الطلب')
                                ->badge()
                                ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                                ->color(fn (OrderStatus $state) => $state->color()),

                            TextEntry::make('total_cash_to_collect')
                                ->label('الإجمالي المطلوب كاش')
                                ->money('SYP', locale: 'en')
                                ->weight('bold')
                                ->color('danger'),

                            TextEntry::make('customer.name')
                                ->label('العميل'),

                            TextEntry::make('customer.phone')
                                ->label('هاتف العميل'),

                            TextEntry::make('captain.user.name')
                                ->label('الكابتن المُسند')
                                ->placeholder('بانتظار الإسناد'),

                            TextEntry::make('address.street_details')
                                ->label('عنوان التوصيل')
                                ->columnSpan(2),

                            TextEntry::make('cash_note')
                                ->label('ملاحظة الفكة النقدية')
                                ->placeholder('لا توجد ملاحظات'),
                        ]),
                    ]),

                Section::make('محطات الاستلام حسب المتاجر (Multi-Store Breakdown)')
                    ->schema([
                        RepeatableEntry::make('subOrders')
                            ->label('')
                            ->schema([
                                Grid::make(4)->schema([
                                    TextEntry::make('pickup_sequence')
                                        ->label('ترتيب المرور')
                                        ->badge(),

                                    TextEntry::make('store.name')
                                        ->label('المتجر')
                                        ->weight('bold'),

                                    TextEntry::make('pickup_status')
                                        ->label('حالة الاستلام')
                                        ->badge()
                                        ->formatStateUsing(fn (SubOrderPickupStatus $state) => $state->label()),

                                    TextEntry::make('store_subtotal')
                                        ->label('فاتورة المتجر')
                                        ->money('SYP', locale: 'en'),
                                ]),

                                RepeatableEntry::make('items')
                                    ->label('الأصناف المطلوبة من هذا المتجر')
                                    ->schema([
                                        Grid::make(4)->schema([
                                            TextEntry::make('product.name')->label('الصنف'),
                                            TextEntry::make('quantity')->label('الكمية'),
                                            TextEntry::make('unit_price')->label('سعر الوحدة')->money('SYP', locale: 'en'),
                                            TextEntry::make('item_note')->label('ملاحظة الصنف')->placeholder('-'),
                                        ]),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('order_number')
                    ->label('رقم الطلب')
                    ->searchable()
                    ->weight('bold')
                    ->color('primary'),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label('العميل')
                    ->searchable(),

                Tables\Columns\TextColumn::make('subOrders.store.name')
                    ->label('المتاجر المطلوبة')
                    ->badge()
                    ->separator(' + '),

                Tables\Columns\TextColumn::make('captain.user.name')
                    ->label('الكابتن المُسند')
                    ->placeholder('بانتظار التوزيع'),

                Tables\Columns\TextColumn::make('status')
                    ->label('حالة الطلب')
                    ->badge()
                    ->formatStateUsing(fn (OrderStatus $state) => $state->label())
                    ->color(fn (OrderStatus $state) => $state->color()),

                Tables\Columns\TextColumn::make('total_cash_to_collect')
                    ->label('المطلوب كاش (COD)')
                    ->money('SYP', locale: 'en')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('وقت الطلب')
                    ->dateTime('Y-m-d H:i'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}