<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AuditLogResource\Pages;
use App\Models\AuditLog;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    public static function getNavigationGroup(): ?string
    {
        return __('pos.filament.security_group');
    }

    public static function getNavigationLabel(): string
    {
        return __('pos.filament.audit_logs');
    }

    public static function getModelLabel(): string
    {
        return __('pos.filament.audit_log');
    }

    public static function getPluralModelLabel(): string
    {
        return __('pos.filament.audit_logs');
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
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

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Date')->dateTime()->sortable(),
                Tables\Columns\TextColumn::make('action')->label('Action')->searchable()->badge(),
                Tables\Columns\TextColumn::make('user.name')->label('Acteur')->placeholder('Anonyme'),
                Tables\Columns\TextColumn::make('authorizedBy.name')->label('Autorisé par')->placeholder('-'),
                Tables\Columns\TextColumn::make('target_type')->label('Cible'),
                Tables\Columns\TextColumn::make('target_id')->label('ID Cible'),
                Tables\Columns\TextColumn::make('ip_address')->label('IP'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('action')
                    ->options(fn () => AuditLog::query()->distinct()->pluck('action', 'action')->toArray()),
            ])
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAuditLogs::route('/'),
        ];
    }
}
