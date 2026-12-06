<?php

namespace App\Filament\Resources\Announcements;

use App\Filament\Resources\Announcements\Pages;
use App\Models\Announcement;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'الإعلانات';

    protected static ?string $modelLabel = 'إعلان';

    protected static ?string $pluralModelLabel = 'الإعلانات';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('محتوى الإعلان')
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->label('عنوان الإعلان')
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Textarea::make('description')
                        ->label('شرح وتفاصيل الإعلان')
                        ->rows(4)
                        ->columnSpanFull(),

                    FileUpload::make('image')
                        ->label('الصورة الرئيسية للإعلان')
                        ->disk('public')
                        ->directory('announcements/images')
                        ->image()
                        ->imageEditor(),

                    FileUpload::make('attachments')
                        ->label('مرفقات إضافية (صور أو PDF)')
                        ->disk('public')
                        ->directory('announcements/attachments')
                        ->multiple()
                        ->downloadable()
                        ->acceptedFileTypes(['image/*', 'application/pdf']),

                    TextInput::make('action_url')
                        ->label('رابط خارجي (اختياري)')
                        ->url()
                        ->columnSpanFull(),
                ]),

            Section::make('الجدولة والتفعيل')
                ->columns(3)
                ->schema([
                    Toggle::make('is_active')
                        ->label('مفعّل')
                        ->default(true),

                    DateTimePicker::make('starts_at')
                        ->label('تاريخ بدء الظهور'),

                    DateTimePicker::make('ends_at')
                        ->label('تاريخ انتهاء الظهور'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('الصورة')
                    ->disk('public')
                    ->circular(),
                TextColumn::make('title')->label('العنوان')->searchable()->sortable(),
                IconColumn::make('is_active')->label('الحالة')->boolean(),
                TextColumn::make('starts_at')->label('يبدأ في')->dateTime('Y-m-d H:i')->sortable(),
                TextColumn::make('ends_at')->label('ينتهي في')->dateTime('Y-m-d H:i')->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}