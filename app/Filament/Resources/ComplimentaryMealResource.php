<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ComplimentaryMealResource\Pages;
use App\Models\ComplimentaryMeal;
use App\Services\AuditLogService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ComplimentaryMealResource extends Resource
{
    protected static ?string $model = ComplimentaryMeal::class;

    protected static ?string $navigationIcon = 'heroicon-o-gift';

    public static function getNavigationGroup(): ?string
    {
        return __('pos.filament.security_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('pos.filament.complimentary_meals');
    }

    public static function getModelLabel(): string
    {
        return __('pos.filament.complimentary_meal');
    }

    public static function getPluralModelLabel(): string
    {
        return __('pos.filament.complimentary_meals');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canView(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false; // Created via Admin POS screen with Menu Picker
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('meal_type')->label(__('pos.filament.meal_type'))->disabled(),
            Forms\Components\TextInput::make('beneficiary_name')->label(__('pos.filament.beneficiary'))->disabled(),
            Forms\Components\DatePicker::make('meal_date')->disabled(),
            Forms\Components\TextInput::make('meal_time')->disabled(),
            Forms\Components\TextInput::make('indicative_total')->label(__('pos.filament.indicative_total'))->suffix('MAD')->disabled(),
            Forms\Components\TextInput::make('collected_amount')->label(__('pos.filament.collected_amount'))->suffix('MAD')->disabled(),
            Forms\Components\TextInput::make('status')->disabled(),
            Forms\Components\Textarea::make('notes')->disabled(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('ticket_number')->label('Ticket')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('id')->label('ID')->sortable(),
                Tables\Columns\BadgeColumn::make('meal_type')
                    ->label(__('pos.filament.meal_type'))
                    ->formatStateUsing(fn (string $state) => $state === ComplimentaryMeal::TYPE_FAMILY
                        ? __('pos.filament.meal_family')
                        : __('pos.filament.meal_personnel'))
                    ->colors([
                        'info' => ComplimentaryMeal::TYPE_PERSONNEL,
                        'warning' => ComplimentaryMeal::TYPE_FAMILY,
                    ]),
                Tables\Columns\TextColumn::make('beneficiary_name')
                    ->label(__('pos.filament.beneficiary'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('meal_date')->date('d/m/Y')->sortable(),
                Tables\Columns\TextColumn::make('meal_time'),
                Tables\Columns\TextColumn::make('indicative_total')
                    ->label(__('pos.filament.indicative_total'))
                    ->money('mad')
                    ->sortable(),
                Tables\Columns\TextColumn::make('collected_amount')
                    ->label(__('pos.filament.collected_amount'))
                    ->money('mad'),
                Tables\Columns\TextColumn::make('approvedBy.name')
                    ->label(__('pos.filament.approved_by'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('cashier.name')
                    ->label(__('pos.filament.cashier_attribution'))
                    ->placeholder('—'),
                Tables\Columns\BadgeColumn::make('status')
                    ->colors([
                        'success' => ComplimentaryMeal::STATUS_APPROVED,
                        'danger' => ComplimentaryMeal::STATUS_CANCELLED,
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('meal_type')
                    ->label(__('pos.filament.meal_type'))
                    ->options([
                        ComplimentaryMeal::TYPE_PERSONNEL => __('pos.filament.meal_personnel'),
                        ComplimentaryMeal::TYPE_FAMILY => __('pos.filament.meal_family'),
                    ]),
                Tables\Filters\SelectFilter::make('approved_by_user_id')
                    ->label(__('pos.filament.approved_by'))
                    ->relationship('approvedBy', 'name'),
                Tables\Filters\SelectFilter::make('cashier_user_id')
                    ->label(__('pos.filament.cashier_attribution'))
                    ->relationship('cashier', 'name'),
                Tables\Filters\Filter::make('meal_date')
                    ->form([
                        Forms\Components\DatePicker::make('from'),
                        Forms\Components\DatePicker::make('until'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $date) => $q->whereDate('meal_date', '>=', $date))
                            ->when($data['until'], fn (Builder $q, $date) => $q->whereDate('meal_date', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\Action::make('cancel_meal')
                    ->label(__('pos.statuses.cancel'))
                    ->color('danger')
                    ->icon('heroicon-o-x-circle')
                    ->visible(fn (ComplimentaryMeal $record) => $record->status === ComplimentaryMeal::STATUS_APPROVED)
                    ->form([
                        Forms\Components\TextInput::make('reason')
                            ->required()
                            ->minLength(3)
                            ->maxLength(255),
                    ])
                    ->action(function (ComplimentaryMeal $record, array $data): void {
                        $actor = auth()->user();
                        $record->update([
                            'status' => ComplimentaryMeal::STATUS_CANCELLED,
                            'cancelled_by_user_id' => $actor?->id,
                            'cancelled_at' => now(),
                            'cancellation_reason' => $data['reason'],
                        ]);

                        app(AuditLogService::class)->log(
                            'complimentary_meal.cancelled',
                            $actor,
                            $actor,
                            'ComplimentaryMeal',
                            $record->id,
                            ['reason' => $data['reason']]
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListComplimentaryMeals::route('/'),
            'view' => Pages\ViewComplimentaryMeal::route('/{record}'),
        ];
    }
}
