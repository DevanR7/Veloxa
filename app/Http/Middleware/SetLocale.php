<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $supportedLocales = ['id', 'en'];

        $locale = session('locale');

        if (!$locale && $request->user() && !empty($request->user()->locale)) {
            $locale = $request->user()->locale;
            session(['locale' => $locale]);
        }

        if (!$locale) {
            $locale = $request->cookie('locale');
        }

        if (!$locale || !in_array($locale, $supportedLocales)) {
            $locale = config('app.locale', 'id');
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
