<?php

namespace App\Filament\Resources\OrderInvoices;

use App\Filament\Resources\OrderInvoices\Pages;
use App\Models\Order;
use App\Models\OrderInvoice;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class OrderInvoiceResource extends Resource
{
    protected static ?string $model = OrderInvoice::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'فواتير الطلبات والتدقيق';

    protected static ?string $modelLabel = 'فاتورة';

    protected static ?string $pluralModelLabel = 'فواتير الطلبات والتدقيق';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات الطلب ومكان الشراء (للتدقيق والشفافية مع الزبون)')
                ->columns(2)
                ->schema([
                    Select::make('order_id')
                        ->label('الطلب المرتبط')
                        ->options(function () {
                            return Order::with('customer')
                                ->latest()
                                ->limit(100)
                                ->get()
                                ->mapWithKeys(fn (Order $order) => [
                                    $order->id => "#{$order->order_number} - {$order->customer?->name} ({$order->order_type_label})",
                                ]);
                        })
                        ->searchable()
                        ->live()
                        ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                            if ($state && $order = Order::find($state)) {
                                $set('delivery_fee', (float) $order->shared_delivery_fee);
                                self::recalculateTotals($get, $set);
                            }
                        })
                        ->required()
                        ->columnSpanFull(),

                    Hidden::make('created_by')
                        ->default(fn () => auth()->id()),

                    TextInput::make('vendor_name')
                        ->label('اسم مكان الشراء / الجهة')
                        ->placeholder('مثال: مركز غاز المزة / مخبر الشام / خياط الأناقة')
                        ->required()
                        ->maxLength(255),

                    TextInput::make('vendor_phone')
                        ->label('رقم هاتف مكان الشراء (ليتأكد الزبون بنفسه)')
                        ->tel()
                        ->placeholder('09xxxxxxxx أو 011xxxxxxx')
                        ->required()
                        ->maxLength(30),
                ]),

            Section::make('تفاصيل الأغراض والحساب')
                ->columns(3)
                ->schema([
                    Repeater::make('items_details')
                        ->label('الأغراض / الخدمات المشتراة')
                        ->columns(3)
                        ->columnSpanFull()
                        ->live()
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateTotals($get, $set))
                        ->schema([
                            TextInput::make('item_name')
                                ->label('اسم الغرض / الخدمة')
                                ->placeholder('مثال: تبديل أسطوانة غاز منزلية')
                                ->required(),

                            TextInput::make('quantity')
                                ->label('الكمية')
                                ->numeric()
                                ->default(1)
                                ->minValue(1)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateTotals($get, $set))
                                ->required(),

                            TextInput::make('price')
                                ->label('السعر الإفرادي (ل.س)')
                                ->numeric()
                                ->default(0)
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateTotals($get, $set))
                                ->required(),
                        ]),

                    TextInput::make('items_total')
                        ->label('إجمالي سعر الأغراض (ل.س)')
                        ->numeric()
                        ->readOnly()
                        ->default(0),

                    TextInput::make('delivery_fee')
                        ->label('أجرة التوصيل (ل.س)')
                        ->numeric()
                        ->default(0)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set) => self::recalculateTotals($get, $set)),

                    TextInput::make('grand_total')
                        ->label('المجموع النهائي المطلوب من الزبون (ل.س)')
                        ->numeric()
                        ->readOnly()
                        ->default(0),

                    FileUpload::make('receipt_image')
                        ->label('صورة الفاتورة الورقية / الإيصال (إن وجدت)')
                        ->disk('public')
                        ->directory('invoices/receipts')
                        ->visibility('public')
                        ->image()
                        ->imageEditor()
                        ->columnSpanFull(),
                ]),

            Section::make('التدقيق وحل الشكاوى')
                ->columns(2)
                ->schema([
                    Select::make('dispute_status')
                        ->label('حالة التدقيق')
                        ->options([
                            'none' => 'سليمة (لا يوجد اعتراض)',
                            'under_review' => 'قيد التدقيق من الإدارة',
                            'resolved' => 'تم الحل والتسوية بما يرضي الزبون',
                        ])
                        ->default('none')
                        ->required(),

                    Textarea::make('dispute_notes')
                        ->label('ملاحظات الزبون أو قرار التدقيق الإداري')
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    protected static function recalculateTotals(Get $get, Set $set): void
    {
        $items = $get('items_details') ?? [];
        $itemsTotal = collect($items)->sum(
            fn ($item) => ((float) ($item['quantity'] ?? 1)) * ((float) ($item['price'] ?? 0))
        );

        $deliveryFee = (float) ($get('delivery_fee') ?? 0);

        $set('items_total', $itemsTotal);
        $set('grand_total', $itemsTotal + $deliveryFee);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('order.order_number')
                    ->label('رقم الطلب')
                    ->badge()
                    ->color('primary')
                    ->sortable()
                    ->searchable(),
TextColumn::make('creator.name')
    ->label('مُدخل الفاتورة')
    ->badge()
    ->color('info')
    ->placeholder('الإدارة'),
                TextColumn::make('vendor_name')
                    ->label('مكان الشراء')
                    ->weight('bold')
                    ->searchable(),

                TextColumn::make('vendor_phone')
                    ->label('هاتف مكان الشراء')
                    ->copyable()
                    ->icon('heroicon-m-phone'),

                TextColumn::make('items_total')
                    ->label('سعر الأغراض')
                    ->money('SYP', locale: 'en'),

                TextColumn::make('delivery_fee')
                    ->label('التوصيل')
                    ->money('SYP', locale: 'en'),

                TextColumn::make('grand_total')
                    ->label('الإجمالي النهائي')
                    ->weight('bold')
                    ->color('danger')
                    ->money('SYP', locale: 'en'),

                ImageColumn::make('receipt_image')
                    ->label('الإيصال')
                    ->disk('public')
                    ->visibility('public')
                    ->square(),

                TextColumn::make('dispute_status')
                    ->label('حالة التدقيق')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'none' => 'success',
                        'under_review' => 'danger',
                        'resolved' => 'warning',
                        default => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'none' => 'سليمة',
                        'under_review' => 'قيد التدقيق',
                        'resolved' => 'تم الحل',
                        default => $state,
                    }),

                TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('Y-m-d H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('dispute_status')
                    ->label('حالة التدقيق')
                    ->options([
                        'none' => 'سليمة',
                        'under_review' => 'قيد التدقيق',
                        'resolved' => 'تم الحل',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrderInvoices::route('/'),
            'create' => Pages\CreateOrderInvoice::route('/create'),
            'edit' => Pages\EditOrderInvoice::route('/{record}/edit'),
        ];
    }
}