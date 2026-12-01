<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

class PinService
{
    public function __construct(private AuditLogService $audit) {}

    /**
     * Verify a personal 6-digit employee PIN for a pre-selected user.
     *
     * @return array{ok: bool, status: int, message: string}
     */
    public function verifyPersonalPin(User $user, string $pin, ?Request $request = null): array
    {
        $ip = $request?->ip() ?? '127.0.0.1';
        $userKey = 'pos-pin-user:' . $user->id;
        $ipKey = 'pos-pin-ip:' . $ip;

        if (RateLimiter::tooManyAttempts($userKey, 5) || RateLimiter::tooManyAttempts($ipKey, 10)) {
            $this->audit->log('pin.login.rate_limited', $user, null, 'User', $user->id, [], $request);

            return [
                'ok' => false,
                'status' => 429,
                'message' => __('pos.errors.rate_limited'),
            ];
        }

        if (! $user->is_active) {
            $this->audit->log('pin.login.inactive_user', $user, null, 'User', $user->id, [], $request);

            return [
                'ok' => false,
                'status' => 403,
                'message' => __('pos.errors.inactive_account'),
            ];
        }

        if (! $user->hasPersonalPin() || ! preg_match('/^\d{6}$/', $pin) || ! Hash::check($pin, $user->pin_hash)) {
            RateLimiter::hit($userKey, 300);
            RateLimiter::hit($ipKey, 60);
            $this->audit->log('pin.login.failed', $user, null, 'User', $user->id, [], $request);

            return [
                'ok' => false,
                'status' => 403,
                'message' => __('pos.errors.invalid_personal_pin'),
            ];
        }

        RateLimiter::clear($userKey);
        $this->audit->log('pin.login.success', $user, null, 'User', $user->id, ['role' => $user->role], $request);

        return [
            'ok' => true,
            'status' => 200,
            'message' => __('pos.messages.login_success'),
        ];
    }

    /**
     * Verify the master CAISSE_PIN.
     * When $requireOwnerRole is true, the acting user MUST be an authenticated active admin.
     *
     * @return array{ok: bool, status: int, message: string}
     */
    public function verifyCaissePin(
        string $pin,
        ?User $actor = null,
        string $action = 'caisse_pin.verify',
        ?Request $request = null,
        bool $requireOwnerRole = false,
    ): array {
        $ip = $request?->ip() ?? '127.0.0.1';
        $ipKey = 'pos-caisse-pin-ip:' . $ip;
        $userKey = $actor ? 'pos-caisse-pin-user:' . $actor->id : null;

        if (RateLimiter::tooManyAttempts($ipKey, 10) || ($userKey && RateLimiter::tooManyAttempts($userKey, 5))) {
            $this->audit->log($action . '.rate_limited', $actor, null, null, null, [], $request);

            return [
                'ok' => false,
                'status' => 429,
                'message' => __('pos.errors.rate_limited'),
            ];
        }

        if ($requireOwnerRole) {
            if (! $actor || ! $actor->is_active || ! $actor->isAdmin()) {
                $this->audit->log($action . '.forbidden_role', $actor, null, null, null, [
                    'required_role' => User::ROLE_ADMIN,
                ], $request);

                return [
                    'ok' => false,
                    'status' => 403,
                    'message' => __('pos.errors.owner_required'),
                ];
            }
        }

        $expectedPin = (string) config('pos.caisse_pin');
        if ($expectedPin === '' || ! hash_equals($expectedPin, $pin)) {
            RateLimiter::hit($ipKey, 60);
            if ($userKey) {
                RateLimiter::hit($userKey, 300);
            }
            $this->audit->log($action . '.failed', $actor, null, null, null, [], $request);

            return [
                'ok' => false,
                'status' => 403,
                'message' => __('pos.errors.invalid_caisse_pin'),
            ];
        }

        RateLimiter::clear($ipKey);
        if ($userKey) {
            RateLimiter::clear($userKey);
        }

        return [
            'ok' => true,
            'status' => 200,
            'message' => __('pos.messages.pin_valid'),
        ];
    }
}
