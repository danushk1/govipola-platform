<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Session;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED_LOCALES = ['en', 'si', 'ta'];
    public const DEFAULT_LOCALE = 'en';
    public const COOKIE_NAME = 'govipola_locale';
    public const COOKIE_MINUTES = 525600; // 1 year

    public function handle(Request $request, Closure $next): Response
    {
        $requestedLocale = $request->get('lang');
        $cookieLocale = $request->cookie(self::COOKIE_NAME);

        if ($requestedLocale && in_array($requestedLocale, self::SUPPORTED_LOCALES, true)) {
            Session::put('locale', $requestedLocale);
            Cookie::queue(self::COOKIE_NAME, $requestedLocale, self::COOKIE_MINUTES);
            App::setLocale($requestedLocale);
        } elseif (Session::has('locale') && in_array(Session::get('locale'), self::SUPPORTED_LOCALES, true)) {
            App::setLocale(Session::get('locale'));
        } elseif (is_string($cookieLocale) && in_array($cookieLocale, self::SUPPORTED_LOCALES, true)) {
            Session::put('locale', $cookieLocale);
            App::setLocale($cookieLocale);
        } else {
            App::setLocale(self::DEFAULT_LOCALE);
        }

        return $next($request);
    }
}
