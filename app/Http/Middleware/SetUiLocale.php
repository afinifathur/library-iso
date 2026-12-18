<?php

namespace App\Http\Middleware;

use App\Support\UiLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetUiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->hasSession() && $request->session()->get('ui_mode') === UiLocale::MODE_MANDARIN) {
            App::setLocale(UiLocale::MODE_MANDARIN);
        } else {
            App::setLocale((string) config('app.locale', 'en'));
        }

        return $next($request);
    }
}
