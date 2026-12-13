<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    private const ALLOWED = ['en', 'gu', 'hi'];

    public function handle(Request $request, Closure $next): Response
    {
        $sessionLocale = $request->session()->get('locale');

        if (is_string($sessionLocale) && in_array($sessionLocale, self::ALLOWED, true)) {
            $locale = $sessionLocale;
        } elseif ($request->user() !== null && is_string($request->user()->language) && in_array($request->user()->language, self::ALLOWED, true)) {
            $locale = $request->user()->language;
        } else {
            $locale = (string) config('app.locale');
        }

        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
