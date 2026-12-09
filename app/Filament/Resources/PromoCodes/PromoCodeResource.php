<?php

namespace App\Filament\Resources\PromoCodes;

use App\Filament\Resources\PromoCodes\Pages;
use App\Models\PromoCode;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PromoCodeResource extends Resource
{
    protected static ?string $model = PromoCode::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'الكوبونات والعروض';

    protected static ?string $modelLabel = 'كوبون خصم';

    protected static ?string $pluralModelLabel = 'الكوبونات والعروض الترويجية';

    protected static ?int $navigationSort = 6;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('بيانات كود الخصم ونوعه')
                ->columns(2)
                ->schema([
                    TextInput::make('code')
                        ->label('كود الخصم (بالإنجليزية)')
                        ->placeholder('مثال: SAREE50 أو FREEFIRST')
                        ->required()
                        ->maxLength(40)
                        ->unique(ignoreRecord: true),

                    TextInput::make('title')
                        ->label('وصف العرض للعميل')
                        ->placeholder('مثال: خصم 50% على أجرة التوصيل')
                        ->required()
                        ->maxLength(150),

                    Select::make('discount_target')
                        ->label('يطبق الخصم على')
                        ->options([
                            'delivery_fee' => '🏍️ أجرة التوصيل',
                            'items_total' => '🛍️ قيمة الأصناف والمشتريات',
                        ])
                        ->default('delivery_fee')
                        ->required(),

                    Select::make('discount_type')
                        ->label('طريقة احتساب الخصم')
                        ->options([
                            'percentage' => 'نسبة مئوية (%)',
                            'fixed_amount' => 'مبلغ ثابت (ل.س)',
                        ])
                        ->default('percentage')
                        ->required(),

                    TextInput::make('discount_value')
                        ->label('قيمة الخصم (% أو ل.س)')
                        ->numeric()
                        ->default(50)
                        ->required(),

                    TextInput::make('max_discount_amount')
                        ->label('الحد الأقصى للخصم بالليرة (اختياري للنسب المئوية)')
                        ->numeric()
                        ->placeholder('مثال: 15000'),
                ]),

            Section::make('شروط التفعيل والتخصيص')
                ->columns(2)
                ->schema([
                    Select::make('store_id')
                        ->label('تخصيص لمتجر معين (اتركه فارغاً ليشمل كل المتاجر)')
                        ->relationship('store', 'name')
                        ->searchable()
                        ->preload(),

                    TextInput::make('min_order_amount')
                        ->label('الحد الأدنى لقيمة الأصناف (ل.س)')
                        ->numeric()
                        ->default(0)
                        ->required(),

                    Toggle::make('first_order_only')
                        ->label('مخصص لأول طلب للعميل فقط (مثل توصيل مجاني لأول طلب)')
                        ->default(false)
                        ->columnSpanFull(),
                ]),

            Section::make('الحدود والصلاحية الزمنية')
                ->columns(3)
                ->schema([
                    TextInput::make('usage_limit')
                        ->label('الحد الأقصى للاستخدام الكلي')
                        ->numeric()
                        ->placeholder('مثال: 100 (فارغ = غير محدود)'),

                    TextInput::make('per_user_limit')
                        ->label('الحد الأقصى لكل عميل')
                        ->numeric()
                        ->default(1)
                        ->minValue(1)
                        ->required(),

                    Toggle::make('is_active')
                        ->label('الكوبون مفعّل')
                        ->default(true),

                    DateTimePicker::make('starts_at')
                        ->label('تاريخ بدء الصلاحية (اختياري)'),

                    DateTimePicker::make('expires_at')
                        ->label('تاريخ انتهاء الصلاحية (اختياري)'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('الكود')
                    ->badge()
                    ->color('danger')
                    ->weight('bold')
                    ->copyable()
                    ->searchable(),

                TextColumn::make('title')
                    ->label('الوصف')
                    ->searchable(),

                TextColumn::make('discount_value')
                    ->label('قيمة الخصم')
                    ->formatStateUsing(fn (PromoCode $record): string => $record->discount_type === 'percentage'
                        ? (int) $record->discount_value . '%'
                        : number_format((float) $record->discount_value, 0) . ' ل.س'),

                TextColumn::make('discount_target')
                    ->label('يشمل')
                    ->badge()
                    ->color('info')
                    ->formatStateUsing(fn (string $state): string => $state === 'delivery_fee' ? 'أجرة التوصيل' : 'قيمة الأصناف'),

                TextColumn::make('store.name')
                    ->label('المتجر')
                    ->placeholder('جميع المتاجر'),

                TextColumn::make('used_count')
                    ->label('الاستخدام')
                    ->formatStateUsing(fn (PromoCode $record): string => $record->used_count . ' / ' . ($record->usage_limit ?? '∞')),

                TextColumn::make('expires_at')
                    ->label('ينتهي في')
                    ->dateTime('Y-m-d H:i')
                    ->placeholder('مفتوح'),

                IconColumn::make('is_active')
                    ->label('مفعّل')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPromoCodes::route('/'),
            'create' => Pages\CreatePromoCode::route('/create'),
            'edit' => Pages\EditPromoCode::route('/{record}/edit'),
        ];
    }
}