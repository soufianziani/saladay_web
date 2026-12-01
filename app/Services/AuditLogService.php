<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogService
{
    private const SENSITIVE_KEYS = [
        'pin',
        'password',
        'caisse_pin',
        'pin_hash',
        'token',
        'secret',
    ];

    public function log(
        string $action,
        ?User $actor = null,
        ?User $authorizer = null,
        ?string $targetType = null,
        string|int|null $targetId = null,
        array $metadata = [],
        ?Request $request = null,
        ?int $cashSessionId = null,
    ): AuditLog {
        $req = $request ?? request();

        return AuditLog::create([
            'user_id' => $actor?->id ?? auth()->id(),
            'authorized_by_user_id' => $authorizer?->id,
            'cash_session_id' => $cashSessionId,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId !== null ? (string) $targetId : null,
            'metadata' => $this->sanitizeMetadata($metadata),
            'ip_address' => $req?->ip(),
            'created_at' => now(),
        ]);
    }

    private function sanitizeMetadata(array $metadata): array
    {
        $clean = [];
        foreach ($metadata as $key => $value) {
            if (in_array(strtolower((string) $key), self::SENSITIVE_KEYS, true)) {
                continue;
            }
            $clean[$key] = is_array($value) ? $this->sanitizeMetadata($value) : $value;
        }

        return $clean;
    }
}
