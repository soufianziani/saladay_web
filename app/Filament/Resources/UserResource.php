<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use App\Services\AuditLogService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    public static function getNavigationGroup(): ?string
    {
        return __('pos.filament.security_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('pos.filament.employees');
    }

    public static function getModelLabel(): string
    {
        return __('pos.filament.employee');
    }

    public static function getPluralModelLabel(): string
    {
        return __('pos.filament.employees');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->isAdmin() ?? false;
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
            Forms\Components\Section::make('Informations Employé')
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->label('Nom complet')
                        ->required()
                        ->maxLength(255),
                    Forms\Components\TextInput::make('email')
                        ->email()
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    Forms\Components\Select::make('role')
                        ->label('Rôle')
                        ->options(User::ROLES)
                        ->required()
                        ->default(User::ROLE_CASHIER),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Compte actif')
                        ->default(true),
                ])->columns(2),

            Forms\Components\Section::make('Sécurité & PIN POS')
                ->schema([
                    Forms\Components\TextInput::make('password')
                        ->label('Mot de passe Web')
                        ->password()
                        ->revealable()
                        ->required(fn (string $operation): bool => $operation === 'create')
                        ->dehydrated(fn (?string $state): bool => filled($state))
                        ->dehydrateStateUsing(fn (string $state): string => Hash::make($state)),
                    Forms\Components\TextInput::make('new_pin')
                        ->label('Code PIN personnel (6 chiffres)')
                        ->password()
                        ->revealable()
                        ->rule('regex:/^\d{6}$/')
                        ->helperText('Laissez vide lors d\'une modification pour conserver le PIN actuel.')
                        ->dehydrated(false),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nom')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\BadgeColumn::make('role')
                    ->label('Rôle')
                    ->colors([
                        'danger' => User::ROLE_ADMIN,
                        'warning' => User::ROLE_MANAGER,
                        'success' => User::ROLE_CASHIER,
                    ]),
                Tables\Columns\IconColumn::make('is_active')->label('Actif')->boolean(),
                Tables\Columns\IconColumn::make('pin_hash')
                    ->label('PIN configuré')
                    ->boolean()
                    ->getStateUsing(fn (User $record): bool => $record->hasPersonalPin()),
                Tables\Columns\TextColumn::make('updated_at')->dateTime()->sortable(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('toggle_active')
                    ->label(fn (User $record): string => $record->is_active ? 'Désactiver' : 'Activer')
                    ->color(fn (User $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (User $record): void {
                        $newStatus = ! $record->is_active;
                        $record->update(['is_active' => $newStatus]);
                        if (! $newStatus && config('session.driver') === 'database') {
                            DB::table('sessions')->where('user_id', $record->id)->delete();
                        }
                        app(AuditLogService::class)->log(
                            $newStatus ? 'user.activated' : 'user.deactivated',
                            auth()->user(),
                            auth()->user(),
                            'User',
                            $record->id,
                            ['target_name' => $record->name]
                        );
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
            'create' => Pages\CreateUser::route('/create'),
            'edit' => Pages\EditUser::route('/{record}/edit'),
        ];
    }
}
