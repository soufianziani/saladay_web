<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Services\AuditLogService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $rawPin = $this->data['new_pin'] ?? null;
        if (filled($rawPin)) {
            $data['pin_hash'] = Hash::make((string) $rawPin);
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        app(AuditLogService::class)->log(
            'user.created',
            auth()->user(),
            auth()->user(),
            'User',
            $this->record->id,
            ['role' => $this->record->role, 'has_pin' => $this->record->hasPersonalPin()]
        );
    }
}
