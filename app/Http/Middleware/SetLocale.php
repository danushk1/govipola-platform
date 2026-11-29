<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED_LOCALES = ['en', 'si', 'ta'];
    public const DEFAULT_LOCALE = 'en';

    public function handle(Request $request, Closure $next): Response
    {
        $requestedLocale = $request->get('lang');

        if ($requestedLocale && in_array($requestedLocale, self::SUPPORTED_LOCALES, true)) {
            Session::put('locale', $requestedLocale);
            App::setLocale($requestedLocale);
        } elseif (Session::has('locale') && in_array(Session::get('locale'), self::SUPPORTED_LOCALES, true)) {
            App::setLocale(Session::get('locale'));
        } else {
            $default = config('app.locale', self::DEFAULT_LOCALE);
            App::setLocale($default);
        }

        return $next($request);
    }
}
