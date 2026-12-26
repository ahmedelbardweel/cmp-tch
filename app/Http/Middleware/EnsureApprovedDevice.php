<?php

namespace App\Http\Middleware;

use App\Services\DeviceManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedDevice
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        $sessionId = $request->hasSession() ? $request->session()->getId() : null;
        $device = $this->devices->registerOrTouch($user, $request, null, $sessionId);

        if (! $device->isApproved()) {
            if (($request->expectsJson() || $request->is('api/*')) && ! $request->header('X-Inertia')) {
                return response()->json([
                    'message' => 'Device is not approved.',
                    'device_status' => $device->status,
                    'device_id' => $device->id,
                ], 403);
            }

            return redirect()->route('device.pending');
        }

        $request->attributes->set('current_device', $device);

        return $next($request);
    }
}
