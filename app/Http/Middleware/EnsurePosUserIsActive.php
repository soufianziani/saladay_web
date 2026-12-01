<?php

namespace App\Http\Middleware;

use App\Services\AuditLogService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsurePosUserIsActive
{
    public function __construct(private AuditLogService $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            $this->audit->log('auth.deactivated_session_invalidated', $user, null, 'User', $user->id, [], $request);

            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('pos.errors.inactive_account'),
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => __('pos.errors.inactive_account'),
            ]);
        }

        return $next($request);
    }
}
