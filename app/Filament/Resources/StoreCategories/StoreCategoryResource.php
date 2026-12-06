<?php

namespace App\Filament\Resources\StoreCategories;

use App\Filament\Resources\StoreCategories\Pages;
use App\Models\StoreCategory;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;

class StoreCategoryResource extends Resource
{
    protected static ?string $model = StoreCategory::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-tag';

    protected static ?string $navigationLabel = 'تصنيفات المتاجر';

    protected static ?string $modelLabel = 'تصنيف';

    protected static ?string $pluralModelLabel = 'تصنيفات المتاجر';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name_ar')
                    ->label('اسم التصنيف (بالعربية)')
                    ->placeholder('مثال: مطاعم، صيدليات، حلويات، سوبرماركت')
                    ->required()
                    ->maxLength(80)
                    ->unique(ignoreRecord: true),

                Select::make('icon_slug')
                    ->label('أيقونة التصنيف في التطبيق')
                    ->options([
                        'utensils' => '🍴 مطاعم ووجبات سريعة (utensils)',
                        'shopping-bag' => '🛍️ سوبرماركت ومواد غذائية (shopping-bag)',
                        'pill' => '💊 صيدليات ومستلزمات طبية (pill)',
                        'cake' => '🍰 حلويات ومعجنات (cake)',
                        'coffee' => '☕ مشروبات وكافيه (coffee)',
                        'sparkles' => '✨ عطور وهدايا ومتنوعات (sparkles)',
                    ])
                    ->default('utensils')
                    ->required(),

                TextInput::make('sort_order')
                    ->label('ترتيب الظهور في التطبيق')
                    ->numeric()
                    ->default(1)
                    ->minValue(0)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('الترتيب')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('name_ar')
                    ->label('اسم التصنيف')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('icon_slug')
                    ->label('رمز الأيقونة')
                    ->badge()
                    ->color('primary'),

                Tables\Columns\TextColumn::make('stores_count')
                    ->counts('stores')
                    ->label('عدد المتاجر المرتبطة')
                    ->badge()
                    ->color('info'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->before(function (DeleteAction $action, StoreCategory $record): void {
                        if ($record->stores()->exists()) {
                            Notification::make()
                                ->title('لا يمكن حذف التصنيف')
                                ->body("التصنيف ({$record->name_ar}) مرتبط بمتاجر حالية. انقل المتاجر إلى تصنيف آخر أولاً.")
                                ->danger()
                                ->send();

                            $action->cancel();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageStoreCategories::route('/'),
        ];
    }
}