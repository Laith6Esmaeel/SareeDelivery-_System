<?php

namespace App\Filament\Resources\Stores\RelationManagers;

use App\Models\ProductCategory;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    protected static ?string $title = 'قائمة المنتجات والأصناف';

    protected static ?string $modelLabel = 'صنف';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('product_category_id')
                    ->label('التصنيف داخل المتجر')
                    ->options(fn () => ProductCategory::where('store_id', $this->getOwnerRecord()->id)
                        ->orderBy('sort_order')
                        ->pluck('name_ar', 'id'))
                    ->searchable()
                    ->preload()
                    ->placeholder('اختر التصنيف (مثل: مشويات)')
                    ->createOptionForm([
                        TextInput::make('name_ar')
                            ->label('اسم التصنيف الجديد')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('sort_order')
                            ->label('ترتيب الظهور')
                            ->numeric()
                            ->default(1),
                    ])
                    ->createOptionUsing(function (array $data): int {
                        return ProductCategory::create([
                            'store_id' => $this->getOwnerRecord()->id,
                            'name_ar' => $data['name_ar'],
                            'sort_order' => $data['sort_order'] ?? 1,
                            'is_active' => true,
                        ])->id;
                    }),

                TextInput::make('name')
                    ->label('اسم الصنف')
                    ->placeholder('مثال: مشاوي لحمة / مشاوي دجاج')
                    ->required(),

                TextInput::make('price')
                    ->label('السعر (ل.س)')
                    ->numeric()
                    ->required(),

                FileUpload::make('image')
                    ->label('صورة المنتج / الوجبة')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->visibility('public')
                    ->imageEditor()
                    ->maxSize(2048)
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label('الوصف والمكونات')
                    ->columnSpanFull(),

                Toggle::make('is_available')
                    ->label('متوفر حالياً')
                    ->default(true),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('الصورة')
                    ->disk('public')
                    ->visibility('public')
                    ->square(),

                Tables\Columns\TextColumn::make('name')
                    ->label('الصنف')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('productCategory.name_ar')
                    ->label('التصنيف')
                    ->badge()
                    ->color('primary')
                    ->placeholder('بدون تصنيف'),

                Tables\Columns\TextColumn::make('price')
                    ->label('السعر')
                    ->money('SYP', locale: 'en'),

                Tables\Columns\ToggleColumn::make('is_available')
                    ->label('متوفر'),
            ])
            ->filters([
                SelectFilter::make('product_category_id')
                    ->label('تصفية حسب التصنيف')
                    ->options(fn () => ProductCategory::where('store_id', $this->getOwnerRecord()->id)
                        ->pluck('name_ar', 'id')),
            ])
            ->headerActions([
                CreateAction::make()->label('إضافة صنف جديد'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
// namespace App\Filament\Resources\Stores\RelationManagers;

// use Filament\Actions\CreateAction;
// use Filament\Actions\DeleteAction;
// use Filament\Actions\EditAction;
// use Filament\Forms\Components\FileUpload;
// use Filament\Forms\Components\Textarea;
// use Filament\Forms\Components\TextInput;
// use Filament\Forms\Components\Toggle;
// use Filament\Resources\RelationManagers\RelationManager;
// use Filament\Schemas\Schema;
// use Filament\Tables;
// use Filament\Tables\Table;

// class ProductsRelationManager extends RelationManager
// {
//     protected static string $relationship = 'products';

//     protected static ?string $title = 'قائمة المنتجات والأصناف';

//     protected static ?string $modelLabel = 'صنف';

//     public function form(Schema $schema): Schema
//     {
//         return $schema
//             ->components([
//                 TextInput::make('name')
//                     ->label('اسم الصنف')
//                     ->required(),

//                 TextInput::make('price')
//                     ->label('السعر (ل.س)')
//                     ->numeric()
//                     ->required(),

//                 FileUpload::make('image')
//                     ->label('صورة المنتج / الوجبة')
//                     ->image()
//                     ->disk('public')
//                     ->directory('products')
//                     ->visibility('public')
//                     ->imageEditor()
//                     ->maxSize(2048)
//                     ->columnSpanFull(),

//                 Textarea::make('description')
//                     ->label('الوصف والمكونات')
//                     ->columnSpanFull(),

//                 Toggle::make('is_available')
//                     ->label('متوفر حالياً')
//                     ->default(true),
//             ]);
//     }

//     public function table(Table $table): Table
//     {
//         return $table
//             ->columns([
//                 Tables\Columns\ImageColumn::make('image')
//                     ->label('الصورة')
//                     ->disk('public')
//                     ->visibility('public')
//                     ->square(),

//                 Tables\Columns\TextColumn::make('name')
//                     ->label('الصنف')
//                     ->searchable()
//                     ->weight('bold'),

//                 Tables\Columns\TextColumn::make('price')
//                     ->label('السعر')
//                     ->money('SYP', locale: 'en'),

//                 Tables\Columns\ToggleColumn::make('is_available')
//                     ->label('متوفر'),
//             ])
//             ->headerActions([
//                 CreateAction::make()->label('إضافة صنف جديد'),
//             ])
//             ->recordActions([
//                 EditAction::make(),
//                 DeleteAction::make(),
//             ]);
//     }
// }