<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Services\AuditLogService;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    private bool $pinWasReset = false;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $rawPin = $this->data['new_pin'] ?? null;
        if (filled($rawPin)) {
            $data['pin_hash'] = Hash::make((string) $rawPin);
            $this->pinWasReset = true;
        }

        return $data;
    }

    protected function afterSave(): void
    {
        if (! $this->record->is_active && config('session.driver') === 'database') {
            DB::table('sessions')->where('user_id', $this->record->id)->delete();
        }

        app(AuditLogService::class)->log(
            $this->pinWasReset ? 'user.pin_reset' : 'user.updated',
            auth()->user(),
            auth()->user(),
            'User',
            $this->record->id,
            ['role' => $this->record->role, 'is_active' => $this->record->is_active]
        );
    }
}
