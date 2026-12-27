<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** The website asks for a verified email; the API answers with JSON instead of a redirect. */
class EnsureApiEmailIsVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()?->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'Your email address is not verified.',
                'email_verification_required' => true,
            ], 403);
        }

        return $next($request);
    }
}
