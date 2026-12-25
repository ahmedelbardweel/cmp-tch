<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $bearer = $request->bearerToken();

        if (! $bearer) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $token = ApiToken::findByPlainText($bearer);
        $token?->load(['user.role', 'device']);

        if (! $token || ! $token->isValid() || ! $token->user) {
            return response()->json(['message' => 'Invalid or expired token.'], 401);
        }

        if (! $token->user->is_active) {
            return response()->json(['message' => 'Account is deactivated.'], 403);
        }

        if ($token->device && ! $token->device->isApproved()) {
            return response()->json([
                'message' => 'Device is not approved.',
                'device_status' => $token->device->status,
            ], 403);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        if ($token->device) {
            $token->device->forceFill([
                'last_used_at' => now(),
                'ip_address' => $request->ip(),
            ])->save();
        }

        Auth::setUser($token->user);
        $request->setUserResolver(fn () => $token->user);
        $request->attributes->set('api_token', $token);
        $request->attributes->set('current_device', $token->device);

        return $next($request);
    }
}
