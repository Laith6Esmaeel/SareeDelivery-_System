<?php

namespace App\Filament\Resources\Captains;

use App\Enums\CaptainStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Captains\Pages;
use App\Models\Captain;
use App\Services\Finance\CashCustodyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Throwable;

class CaptainResource extends Resource
{
    protected static ?string $model = Captain::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-truck';

    protected static ?string $navigationLabel = 'الكباتن والعهدة النقدية';

    protected static ?string $modelLabel = 'كابتن';

    protected static ?string $pluralModelLabel = 'الكباتن والعهدة النقدية';

    protected static ?int $navigationSort = 2;

  public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('user_id')
                    ->label('حساب المستخدم')
                    ->relationship('user', 'name', fn ($query) => $query->where('role', UserRole::CAPTAIN->value))
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('vehicle_plate')
                    ->label('رقم لوحة الدراجة')
                    ->required()
                    ->unique(ignoreRecord: true),

                TextInput::make('vehicle_model')
                    ->label('طراز ولون المتور')
                    ->required(),

                TextInput::make('max_cash_limit')
                    ->label('سقف العهدة النقدية المسموح (ل.س) - BR-02')
                    ->numeric()
                    ->default(500000)
                    ->required(),

                TextInput::make('current_lat')
                    ->label('خط العرض الابتدائي (Latitude)')
                    ->numeric()
                    ->default(33.5125)
                    ->required(),

                TextInput::make('current_lng')
                    ->label('خط الطول الابتدائي (Longitude)')
                    ->numeric()
                    ->default(36.2780)
                    ->required(),

                Select::make('status')
                    ->label('الحالة التشغيلية')
                    ->options([
                        CaptainStatus::IDLE->value => CaptainStatus::IDLE->label(),
                        CaptainStatus::BUSY->value => CaptainStatus::BUSY->label(),
                        CaptainStatus::SUSPENDED->value => CaptainStatus::SUSPENDED->label(),
                    ])
                    ->default(CaptainStatus::IDLE->value)
                    ->required(),

                Toggle::make('is_online')
                    ->label('متصل حالياً (Online)')
                    ->default(true),
            ]);
    }
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('user.name')
                    ->label('اسم الكابتن')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('user.phone')
                    ->label('الهاتف')
                    ->searchable(),

                Tables\Columns\TextColumn::make('vehicle_plate')
                    ->label('لوحة المتور')
                    ->badge()
                    ->color('gray'),

                Tables\Columns\IconColumn::make('is_online')
                    ->label('الاتصال')
                    ->boolean(),

                Tables\Columns\TextColumn::make('status')
                    ->label('الحالة')
                    ->badge()
                    ->formatStateUsing(fn (CaptainStatus $state) => $state->label())
                    ->color(fn (CaptainStatus $state) => $state->color()),

                Tables\Columns\TextColumn::make('current_cash_custody')
                    ->label('الكاش في يد الكابتن')
                    ->money('SYP', locale: 'en')
                    ->weight('bold')
                    ->color(fn (Captain $record) => $record->custodyUsagePercentage() >= 80 ? 'danger' : 'success'),

                Tables\Columns\TextColumn::make('max_cash_limit')
                    ->label('سقف العهدة')
                    ->money('SYP', locale: 'en'),
            ])
            ->recordActions([
                Action::make('settle_cash')
                    ->label('تصفية واستلام الكاش 💵')
                    ->icon('heroicon-o-banknotes')
                    ->color('danger')
                    ->visible(fn (Captain $record): bool => auth()->user()?->role === UserRole::FINANCE_ADMIN
                        && (float) $record->current_cash_custody > 0)
                    ->schema(fn (Captain $record) => [
                        TextInput::make('settled_amount')
                            ->label('المبلغ النقدي المستلم من الكابتن (ل.س)')
                            ->numeric()
                            ->default((float) $record->current_cash_custody)
                            ->minValue(1)
                            ->maxValue((float) $record->current_cash_custody)
                            ->required(),
                        Textarea::make('notes')
                            ->label('ملاحظات أمين الصندوق')
                            ->placeholder('مثال: تصفية وردية المساء نقداً'),
                    ])
                    ->action(function (Captain $record, array $data): void {
                        try {
                            $settlement = app(CashCustodyService::class)->settleCaptainCash(
                                captainId: $record->id,
                                staffId: (int) auth()->id(),
                                settledAmount: (float) $data['settled_amount'],
                                notes: $data['notes'] ?? null
                            );

                            Notification::make()
                                ->title('تمت تصفية الكاش بنجاح')
                                ->body("رقم سند القبض: {$settlement->receipt_number} | المتبقي في العهدة: " . number_format((float) $settlement->remaining_custody, 0) . ' ل.س')
                                ->success()
                                ->send();
                        } catch (Throwable $e) {
                            Notification::make()
                                ->title('فشلت عملية التصفية')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),

                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageCaptains::route('/'),
        ];
    }
}