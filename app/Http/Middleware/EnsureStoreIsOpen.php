<?php

namespace App\Http\Middleware;

use App\Support\StoreSwitch;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** While the store is hidden, its old links go to the home page and nothing can be bought */
class EnsureStoreIsOpen
{
    public function handle(Request $request, Closure $next): Response
    {
        return StoreSwitch::isOpen() ? $next($request) : redirect()->route('home');
    }
}
