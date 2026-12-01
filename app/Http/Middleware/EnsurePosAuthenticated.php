<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePosAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('pos.require_auth', false)) {
            return $next($request);
        }

        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('pos.errors.unauthenticated'),
                ], 401);
            }

            return redirect()->route('customer.order');
        }

        if (! $user->is_active) {
            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('pos.errors.inactive_account'),
                ], 403);
            }

            abort(403, 'Compte employé désactivé.');
        }

        return $next($request);
    }
}
