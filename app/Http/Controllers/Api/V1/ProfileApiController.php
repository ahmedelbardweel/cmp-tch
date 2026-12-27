<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileApiController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function show(Request $request): JsonResponse
    {
        $user = $request->user()->load('role');

        return response()->json([
            'user' => $user,
            'permissions' => $user->effectivePermissions(),
            'two_factor_enabled' => $user->two_factor_confirmed_at !== null,
            'current_device' => $request->attributes->get('current_device'),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        ]);

        $email = strtolower($data['email']);
        $emailChanged = $email !== strtolower($user->email);

        $user->forceFill([
            'name' => $data['name'],
            'email' => $email,
            'email_verified_at' => $emailChanged ? null : $user->email_verified_at,
        ])->save();

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return response()->json([
            'message' => 'Profile updated.',
            'user' => $user->fresh('role'),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($request->input('password')),
        ]);

        $this->devices->signOutEverywhere($request->user(), $request);

        ActivityLogger::log('auth', 'auth.password_changed', "API password changed for {$request->user()->email}", $request->user(), $request->user(), [], $request);

        return response()->json(['message' => 'Password updated successfully.']);
    }

    public function updateNotifications(Request $request): JsonResponse
    {
        $data = $request->validate([
            'email_notifications_enabled' => ['required', 'boolean'],
        ]);

        $request->user()->update([
            'email_notifications_enabled' => $data['email_notifications_enabled'],
        ]);

        return response()->json([
            'message' => 'Notification preferences updated.',
            'email_notifications_enabled' => $request->user()->email_notifications_enabled,
        ]);
    }

    public function devices(Request $request): JsonResponse
    {
        return response()->json([
            'max_devices' => $request->user()->max_devices,
            'devices' => $request->user()->devices()->latest('last_used_at')->get(),
        ]);
    }

    public function logoutDevice(Request $request, UserDevice $device): JsonResponse
    {
        if ($device->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Forbidden.'], 403);
        }

        $this->devices->remoteLogout($device, $request->user(), $request);

        return response()->json(['message' => 'Device signed out.']);
    }
}
