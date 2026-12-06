<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetConsoleLocale
{
    /** @var array<int, string> */
    private const array SUPPORTED = ['zh_CN', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = (string) $request->cookie('locale', config('app.locale', 'zh_CN'));
        if (in_array($locale, self::SUPPORTED, true)) {
            app()->setLocale($locale);
        }

        return $next($request);
    }
}
