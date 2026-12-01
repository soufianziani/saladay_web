<?php

namespace App\Http\Controllers;

use App\Models\CashRegister;
use App\Models\User;
use App\Services\AuditLogService;
use App\Services\PinService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PosAuthController extends Controller
{
    public function __construct(
        private PinService $pinService,
        private AuditLogService $audit,
    ) {}

    public function employees()
    {
        $employees = User::query()
            ->where('is_active', true)
            ->whereNotNull('pin_hash')
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return response()->json([
            'success' => true,
            'employees' => $employees,
        ]);
    }

    public function loginWithPin(Request $request)
    {
        $validated = $request->validate([
            'cash_register_id' => 'required_without:user_id|nullable|integer|exists:cash_registers,id',
            'user_id' => 'required_without:cash_register_id|nullable|integer|exists:users,id',
            'pin' => ['required', 'string', 'regex:/^\d{6}$/'],
        ]);

        $register = null;
        if (! empty($validated['cash_register_id'])) {
            $register = CashRegister::with('user')->findOrFail((int) $validated['cash_register_id']);
            if (! $register->is_active || ! $register->user) {
                return response()->json([
                    'success' => false,
                    'message' => __('pos.errors.inactive_account'),
                ], 403);
            }
            if (! empty($validated['user_id']) && (int) $validated['user_id'] !== (int) $register->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => __('pos.errors.forbidden'),
                ], 403);
            }
            $user = $register->user;
        } else {
            $user = User::findOrFail((int) $validated['user_id']);
        }

        $result = $this->pinService->verifyPersonalPin($user, $validated['pin'], $request);

        if (! $result['ok']) {
            return response()->json([
                'success' => false,
                'message' => $result['message'],
            ], $result['status']);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        if ($register) {
            $request->session()->put('pos_cash_register_id', $register->id);
        } else {
            $request->session()->forget('pos_cash_register_id');
        }
        $locale = $user->preferredLocale();
        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        return response()->json([
            'success' => true,
            'user' => $user->only(['id', 'name', 'role', 'is_active', 'locale']),
            'cash_register' => $register ? $register->only(['id', 'name', 'is_active']) : null,
            'locale' => $locale,
        ])->withCookie(cookie('saladay_locale', $locale, 60 * 24 * 365, '/', null, false, false));
    }

    public function updateLocale(Request $request)
    {
        $validated = $request->validate([
            'locale' => ['required', 'string', 'in:' . implode(',', User::SUPPORTED_LOCALES)],
        ]);

        $locale = $validated['locale'];
        $request->session()->put('locale', $locale);
        app()->setLocale($locale);

        $user = $request->user();
        if ($user) {
            $user->update(['locale' => $locale]);
            $this->audit->log('user.locale_updated', $user, null, 'User', $user->id, [
                'locale' => $locale,
            ], $request);
        }

        return response()->json([
            'success' => true,
            'locale' => $locale,
        ])->withCookie(cookie('saladay_locale', $locale, 60 * 24 * 365, '/', null, false, false));
    }

    public function logout(Request $request)
    {
        $user = $request->user();
        if ($user) {
            $this->audit->log('auth.pos_logout', $user, null, 'User', $user->id, [], $request);
        }

        $request->session()->forget('pos_cash_register_id');
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
        ]);
    }
}
