<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $supported = User::SUPPORTED_LOCALES;
        $locale = User::DEFAULT_LOCALE;

        $user = $request->user();
        if ($user && in_array($user->locale, $supported, true)) {
            $locale = $user->locale;
            if (Session::get('locale') !== $locale) {
                Session::put('locale', $locale);
            }
        } elseif (Session::has('locale') && in_array(Session::get('locale'), $supported, true)) {
            $locale = Session::get('locale');
        } elseif ($request->hasCookie('saladay_locale') && in_array($request->cookie('saladay_locale'), $supported, true)) {
            $locale = (string) $request->cookie('saladay_locale');
            Session::put('locale', $locale);
        }

        App::setLocale($locale);

        return $next($request);
    }
}
