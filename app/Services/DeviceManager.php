<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeviceManager
{
    public const COOKIE_NAME = 'cmptch_device_id';

    public function resolveDeviceUuid(Request $request): string
    {
        $fromHeader = $request->header('X-Device-ID');
        if (is_string($fromHeader) && strlen($fromHeader) >= 8) {
            return substr($fromHeader, 0, 100);
        }

        $fromCookie = $request->cookie(self::COOKIE_NAME);
        if (is_string($fromCookie) && strlen($fromCookie) >= 8) {
            return substr($fromCookie, 0, 100);
        }

        $uuid = (string) Str::uuid();
        Cookie::queue(cookie(self::COOKIE_NAME, $uuid, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));

        return $uuid;
    }

    /**
     * @return array{platform: string, browser: string, device_name: string}
     */
    public function parseUserAgent(?string $ua, ?string $explicitName = null): array
    {
        $ua = $ua ?? '';

        $platform = match (true) {
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Unknown OS',
        };

        $deviceLabel = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            default => $platform,
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') || str_contains($ua, 'EdgiOS/') || str_contains($ua, 'EdgA/') => 'Edge',
            str_contains($ua, 'CriOS/') || str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'FxiOS/') || str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') => 'Safari',
            str_contains($ua, 'Postman') => 'Postman',
            str_contains($ua, 'curl') => 'cURL',
            default => 'Browser / Client',
        };

        $deviceName = $explicitName ?: "{$browser} on {$deviceLabel}";

        return [
            'platform' => $platform,
            'browser' => $browser,
            'device_name' => substr($deviceName, 0, 150),
        ];
    }

    /**
     * Register or update a device for the user and evaluate its approval status.
     */
    public function registerOrTouch(User $user, Request $request, ?string $explicitName = null, ?string $sessionId = null): UserDevice
    {
        $uuid = $this->resolveDeviceUuid($request);
        $meta = $this->parseUserAgent($request->userAgent(), $explicitName ?: $request->header('X-Device-Name'));

        $device = UserDevice::where('user_id', $user->id)
            ->where('device_uuid', $uuid)
            ->first();

        // Fallback match: if cookie was cleared or not yet persisted, avoid duplicating the exact same browser + IP
        if (! $device && ! $request->header('X-Device-ID') && $request->userAgent()) {
            $device = UserDevice::where('user_id', $user->id)
                ->where('user_agent', $request->userAgent())
                ->where('ip_address', $request->ip())
                ->latest('last_used_at')
                ->first();

            if ($device) {
                Cookie::queue(cookie(self::COOKIE_NAME, $device->device_uuid, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));
            }
        }

        if ($device) {
            $updateData = [
                'device_name' => $explicitName ?: $meta['device_name'],
                'platform' => $meta['platform'],
                'browser' => $meta['browser'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'session_id' => $sessionId ?? $device->session_id,
                'last_used_at' => now(),
            ];

            // Auto-approve pending devices that were never explicitly revoked when user is within max_devices
            if (
                $device->status === UserDevice::STATUS_PENDING
                && $device->revoked_at === null
                && $user->approvedDevicesCount() < max(1, (int) $user->max_devices)
            ) {
                $updateData['status'] = UserDevice::STATUS_APPROVED;
                $updateData['approved_at'] = now();
            }

            // Skip the write on every page view: save only real changes, or "last used" every five minutes.
            $device->fill($updateData);
            $changed = array_diff(array_keys($device->getDirty()), ['last_used_at']) !== [];
            if ($changed || ! $device->getOriginal('last_used_at') || $device->getOriginal('last_used_at')->lt(now()->subMinutes(5))) {
                $device->save();
            }

            return $device;
        }

        $approvedCount = $user->approvedDevicesCount();
        $underLimit = $approvedCount < max(1, (int) $user->max_devices);

        // Auto-approve devices while user is within their max_devices limit (default 2).
        // Devices exceeding max_devices remain pending until approved or an old device is revoked.
        $initialStatus = $underLimit
            ? UserDevice::STATUS_APPROVED
            : UserDevice::STATUS_PENDING;

        $device = UserDevice::create([
            'user_id' => $user->id,
            'device_uuid' => $uuid,
            'device_name' => $meta['device_name'],
            'platform' => $meta['platform'],
            'browser' => $meta['browser'],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'status' => $initialStatus,
            'session_id' => $sessionId,
            'approved_at' => $initialStatus === UserDevice::STATUS_APPROVED ? now() : null,
            'last_used_at' => now(),
        ]);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.registered',
            description: "Registered device {$device->device_name} ({$initialStatus})",
            actor: $user,
            target: $device,
            metadata: [
                'device_uuid' => $device->device_uuid,
                'status' => $initialStatus,
                'approved_count' => $approvedCount,
                'max_devices' => $user->max_devices,
            ],
            request: $request,
        );

        return $device;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function approve(UserDevice $device, User $actor, Request $request): array
    {
        $owner = $device->user;

        if ($device->status !== UserDevice::STATUS_APPROVED) {
            $approvedCount = $owner->approvedDevicesCount();
            if ($approvedCount >= max(1, (int) $owner->max_devices)) {
                ActivityLogger::log(
                    category: 'devices',
                    action: 'device.limit_exceeded',
                    description: "Cannot approve device {$device->device_name}: max devices ({$owner->max_devices}) reached",
                    actor: $actor,
                    target: $device,
                    metadata: ['max_devices' => $owner->max_devices, 'approved_count' => $approvedCount],
                    request: $request,
                );

                return [
                    'ok' => false,
                    'message' => app()->getLocale() === 'ar'
                        ? "تم الوصول للحد الأقصى للأجهزة المسموح بها ({$owner->max_devices}). قم بإلغاء جهاز أو زيادة الحد أولاً."
                        : "Maximum allowed devices ({$owner->max_devices}) reached. Revoke a device or increase the limit first.",
                ];
            }
        }

        $device->update([
            'status' => UserDevice::STATUS_APPROVED,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'revoked_at' => null,
        ]);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.approved',
            description: "Approved device {$device->device_name} for {$owner->email}",
            actor: $actor,
            target: $device,
            request: $request,
        );

        return ['ok' => true, 'message' => 'approved'];
    }

    public function reject(UserDevice $device, User $actor, Request $request): void
    {
        $device->update([
            'status' => UserDevice::STATUS_REJECTED,
            'revoked_at' => now(),
        ]);

        $this->terminateSessions($device);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.rejected',
            description: "Rejected device {$device->device_name} for {$device->user->email}",
            actor: $actor,
            target: $device,
            request: $request,
        );
    }

    public function block(UserDevice $device, User $actor, Request $request): void
    {
        $device->update([
            'status' => UserDevice::STATUS_BLOCKED,
            'revoked_at' => now(),
        ]);

        $this->terminateSessions($device);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.blocked',
            description: "Blocked device {$device->device_name} for {$device->user->email}",
            actor: $actor,
            target: $device,
            request: $request,
        );
    }

    public function revokeApproval(UserDevice $device, User $actor, Request $request): void
    {
        $device->update([
            'status' => UserDevice::STATUS_PENDING,
            'approved_at' => null,
            'approved_by' => null,
            'revoked_at' => now(),
        ]);

        $this->terminateSessions($device);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.revoked',
            description: "Revoked approval for device {$device->device_name} ({$device->user->email})",
            actor: $actor,
            target: $device,
            request: $request,
        );
    }

    public function remoteLogout(UserDevice $device, User $actor, Request $request): void
    {
        $this->terminateSessions($device);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.remote_logout',
            description: "Remote logout executed for device {$device->device_name} ({$device->user->email})",
            actor: $actor,
            target: $device,
            request: $request,
        );
    }

    public function delete(UserDevice $device, User $actor, Request $request): void
    {
        $ownerEmail = $device->user?->email ?? 'unknown';
        $deviceName = $device->device_name;

        $this->terminateSessions($device);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.deleted',
            description: "Deleted device {$deviceName} ({$ownerEmail})",
            actor: $actor,
            target: $device,
            request: $request,
        );

        $device->delete();
    }

    public function terminateSessions(UserDevice $device): void
    {
        if ($device->session_id && config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('id', $device->session_id)
                ->delete();
        }

        // Otherwise the "remember me" cookie would sign the device straight back in.
        $device->user?->forceFill(['remember_token' => Str::random(60)])->save();

        $device->apiTokens()
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $device->update(['session_id' => null]);
    }
}
