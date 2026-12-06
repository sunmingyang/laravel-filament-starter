<?php

declare(strict_types=1);

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', static fn () => view('welcome'));

Route::post('/console/locale', static function (Request $request): RedirectResponse {
    $locale = in_array($request->input('locale'), ['zh_CN', 'en'], true)
        ? (string) $request->input('locale')
        : 'zh_CN';

    return back()->withCookie(cookie('locale', $locale, 60 * 24 * 365));
})->name('console.locale.switch');
