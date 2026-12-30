<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        // The site is in Arabic only, whatever an older visit chose
        app()->setLocale('ar');

        return $next($request);
    }
}
