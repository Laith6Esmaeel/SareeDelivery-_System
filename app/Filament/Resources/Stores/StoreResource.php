<?php

namespace App\Filament\Resources\Stores;

use App\Filament\Resources\Stores\Pages;
use App\Filament\Resources\Stores\RelationManagers\ProductCategoriesRelationManager;
use App\Filament\Resources\Stores\RelationManagers\ProductsRelationManager;
use App\Models\Store;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class StoreResource extends Resource
{
    protected static ?string $model = Store::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?string $navigationLabel = 'المتاجر والقوائم';

    protected static ?string $modelLabel = 'متجر';

    protected static ?string $pluralModelLabel = 'المتاجر الشريكة';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('category_id')
                    ->label('تصنيف المتجر')
                    ->relationship('category', 'name_ar')
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('name')
                    ->label('اسم المتجر')
                    ->required(),

                FileUpload::make('image')
                    ->label('شعار / صورة المتجر')
                    ->image()
                    ->disk('public')
                    ->directory('stores')
                    ->visibility('public')
                    ->imageEditor()
                    // ->maxSize(2048)
                    ->columnSpanFull(),

                TextInput::make('address_text')
                    ->label('العنوان التفصيلي')
                    ->required()
                    ->columnSpanFull(),

                TextInput::make('latitude')
                    ->label('خط العرض (Latitude)')
                    ->numeric()
                    ->default(33.5138)
                    ->required(),

                TextInput::make('longitude')
                    ->label('خط الطول (Longitude)')
                    ->numeric()
                    ->default(36.2765)
                    ->required(),

                TextInput::make('commission_rate')
                    ->label('نسبة عمولة سريع (%)')
                    ->numeric()
                    ->default(10.00)
                    ->required(),

                Toggle::make('is_open')
                    ->label('المتجر مفتوح ويستقبل الطلبات')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('الشعار')
                    ->disk('public')
                    ->visibility('public')
                    ->circular(),

                Tables\Columns\TextColumn::make('name')
                    ->label('اسم المتجر')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('category.name_ar')
                    ->label('التصنيف')
                    ->badge(),

                Tables\Columns\TextColumn::make('products_count')
                    ->counts('products')
                    ->label('عدد الأصناف'),

                Tables\Columns\TextColumn::make('commission_rate')
                    ->label('العمولة')
                    ->suffix('%'),

                Tables\Columns\ToggleColumn::make('is_open')
                    ->label('مفتوح'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

   public static function getRelations(): array
    {
        return [
            ProductCategoriesRelationManager::class,
            ProductsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStores::route('/'),
            'create' => Pages\CreateStore::route('/create'),
            'edit' => Pages\EditStore::route('/{record}/edit'),
        ];
    }
}