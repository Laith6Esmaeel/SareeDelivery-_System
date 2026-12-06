<?php

namespace App\Filament\Resources\Stores\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class ProductCategoriesRelationManager extends RelationManager
{
    protected static string $relationship = 'productCategories';

    protected static ?string $title = 'تصنيفات قائمة المتجر (الأقسام الداخلية)';

    protected static ?string $modelLabel = 'تصنيف منتجات';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_ar')
                    ->label('اسم التصنيف داخل المتجر')
                    ->placeholder('مثال: مشويات، شاورما، مقبلات، حلويات')
                    ->required()
                    ->maxLength(100),

                TextInput::make('sort_order')
                    ->label('ترتيب الظهور')
                    ->numeric()
                    ->default(1)
                    ->minValue(0)
                    ->required(),

                Toggle::make('is_active')
                    ->label('مفعّل ويظهر للعملاء')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('الترتيب')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\TextColumn::make('name_ar')
                    ->label('اسم التصنيف')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('products_count')
                    ->counts('products')
                    ->label('عدد المنتجات')
                    ->badge()
                    ->color('info'),

                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('مفعّل'),
            ])
            ->headerActions([
                CreateAction::make()->label('إضافة تصنيف للمتجر'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}