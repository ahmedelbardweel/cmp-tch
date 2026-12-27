<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ApiToken;
use App\Models\User;
use App\Models\UserDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DeviceManager
{
    public const COOKIE_NAME = 'cmptch_device_id';

    /** How many times a user may swap an old device for a new one without an administrator. */
    public const REPLACEMENT_LIMIT = 2;

    public const REPLACEMENT_WINDOW_DAYS = 30;

    /** A web device used this recently counts as still in use by someone. */
    private const IN_USE_MINUTES = 15;

    public function resolveDeviceUuid(Request $request): string
    {
        $fromHeader = $request->header('X-Device-ID');
        if (is_string($fromHeader) && strlen($fromHeader) >= 8) {
            return substr($fromHeader, 0, 100);
        }

        if ($known = $this->browserDeviceUuid($request)) {
            return $known;
        }

        $uuid = (string) Str::uuid();
        $this->rememberBrowser($request, $uuid);

        return $uuid;
    }

    /** The identity this browser already carries: its cookie, or the copy kept in the session. */
    private function browserDeviceUuid(Request $request): ?string
    {
        $candidates = [
            $request->attributes->get(self::COOKIE_NAME),
            $request->cookie(self::COOKIE_NAME),
            $request->hasSession() ? $request->session()->get(self::COOKIE_NAME) : null,
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && strlen($candidate) >= 8) {
                return substr($candidate, 0, 100);
            }
        }

        return null;
    }

    private function rememberBrowser(Request $request, string $uuid): void
    {
        // Kept on the request too: signing in looks the device up more than once before the cookie comes back.
        $request->attributes->set(self::COOKIE_NAME, $uuid);

        if ($request->hasSession()) {
            $request->session()->put(self::COOKIE_NAME, $uuid);
        }

        Cookie::queue(cookie(self::COOKIE_NAME, $uuid, 60 * 24 * 365, '/', null, $request->isSecure(), true, false, 'lax'));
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
            str_contains($ua, 'SamsungBrowser/') => 'Samsung Internet',
            str_contains($ua, 'OPR/') => 'Opera',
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
            'device_name' => mb_substr($deviceName, 0, 150),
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

        if (! $device && ! $request->header('X-Device-ID') && $request->userAgent()) {
            $device = $this->reclaimLostDevice($user, $request, $uuid, $sessionId);
        }

        if ($device) {
            $updateData = [
                'device_name' => $this->nameAfterVisit($device, $explicitName, $meta['device_name']),
                'platform' => $meta['platform'],
                'browser' => $meta['browser'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'session_id' => $sessionId ?? $device->session_id,
                'last_used_at' => now(),
            ];

            // Approve a waiting device once a place is free, unless an administrator has to decide.
            if ($device->status === UserDevice::STATUS_PENDING && $device->revoked_at === null && ! $this->requiresAdminApproval($user)) {
                $approved = DB::transaction(function () use ($user, $device) {
                    $maxDevices = $this->lockedDeviceLimit($user);

                    return $user->approvedDevicesCount() < $maxDevices
                        && UserDevice::whereKey($device->id)
                            ->where('status', UserDevice::STATUS_PENDING)
                            ->whereNull('revoked_at')
                            ->update(['status' => UserDevice::STATUS_APPROVED, 'approved_at' => now()]) === 1;
                });

                if ($approved) {
                    $device->refresh();
                }
            }

            // Skip the write on every page view: save only real changes, or "last used" every five minutes.
            $device->fill($updateData);
            $changed = array_diff(array_keys($device->getDirty()), ['last_used_at']) !== [];
            if ($changed || ! $device->getOriginal('last_used_at') || $device->getOriginal('last_used_at')->lt(now()->subMinutes(5))) {
                $device->save();
            }

            return $device;
        }

        // The user row is locked so that two sign-ins at the same moment cannot both take the last place.
        [$device, $approvedCount] = DB::transaction(function () use ($user, $request, $uuid, $meta, $sessionId) {
            $maxDevices = $this->lockedDeviceLimit($user);

            $existing = UserDevice::where('user_id', $user->id)->where('device_uuid', $uuid)->first();
            if ($existing) {
                return [$existing, null];
            }

            $approvedCount = $user->approvedDevicesCount();
            $approve = $approvedCount < $maxDevices && ! $this->requiresAdminApproval($user);

            return [UserDevice::create([
                'user_id' => $user->id,
                'device_uuid' => $uuid,
                'device_name' => $meta['device_name'],
                'platform' => $meta['platform'],
                'browser' => $meta['browser'],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'status' => $approve ? UserDevice::STATUS_APPROVED : UserDevice::STATUS_PENDING,
                'session_id' => $sessionId,
                'approved_at' => $approve ? now() : null,
                'last_used_at' => now(),
            ]), $approvedCount];
        });

        if ($approvedCount === null) {
            return $device;
        }

        ActivityLogger::log(
            category: 'devices',
            action: 'device.registered',
            description: "Registered device {$device->device_name} ({$device->status})",
            actor: $user,
            target: $device,
            metadata: [
                'device_uuid' => $device->device_uuid,
                'status' => $device->status,
                'approved_count' => $approvedCount,
                'max_devices' => $user->max_devices,
            ],
            request: $request,
        );

        return $device;
    }

    /**
     * A browser that lost its cookie at the same place takes its own record back instead of using another place.
     */
    private function reclaimLostDevice(User $user, Request $request, string $uuid, ?string $sessionId): ?UserDevice
    {
        $device = UserDevice::where('user_id', $user->id)
            ->where('user_agent', $request->userAgent())
            ->where('ip_address', $request->ip())
            ->whereIn('status', [UserDevice::STATUS_APPROVED, UserDevice::STATUS_PENDING])
            ->latest('last_used_at')
            ->first();

        if (! $device || $sessionId === null) {
            return $device;
        }

        // Identical computers on one network look the same. While the other one is in use, this is a second device.
        if (
            $device->last_used_at?->gt(now()->subMinutes(self::IN_USE_MINUTES))
            && $user->approvedDevicesCount() < max(1, (int) $user->max_devices)
        ) {
            return null;
        }

        // One record belongs to one browser only, so the previous holder is signed out.
        if ($device->session_id !== $sessionId) {
            $this->deleteSessions([$device->session_id]);
        }
        $device->update(['device_uuid' => $uuid, 'session_id' => $sessionId]);

        return $device;
    }

    /** Keep a name the user chose; refresh only names generated from the browser. */
    private function nameAfterVisit(UserDevice $device, ?string $explicitName, string $generated): string
    {
        if ($explicitName) {
            return mb_substr($explicitName, 0, 150);
        }

        $previous = $this->parseUserAgent($device->user_agent)['device_name'];

        return $device->device_name === $previous ? $generated : $device->device_name;
    }

    /** Must run inside a transaction. */
    private function lockedDeviceLimit(User $user): int
    {
        return max(1, (int) User::whereKey($user->id)->lockForUpdate()->value('max_devices'));
    }

    /**
     * After an administrator blocks, rejects or revokes a device, new devices on the account wait for a decision.
     * Otherwise clearing the cookies would be enough to get back in.
     */
    public function requiresAdminApproval(User $user): bool
    {
        return UserDevice::where('user_id', $user->id)
            ->where(fn ($q) => $q
                ->whereIn('status', [UserDevice::STATUS_BLOCKED, UserDevice::STATUS_REJECTED])
                ->orWhere(fn ($p) => $p->where('status', UserDevice::STATUS_PENDING)->whereNotNull('revoked_at')))
            ->exists();
    }

    /** Replacements left in the current window. Null means no limit (people who approve devices themselves). */
    public function replacementsLeft(User $user): ?int
    {
        if ($user->hasPermission('devices.approve')) {
            return null;
        }

        $used = ActivityLog::where('actor_id', $user->id)
            ->where('action', 'device.replaced')
            ->where('created_at', '>=', now()->subDays(self::REPLACEMENT_WINDOW_DAYS))
            ->count();

        return max(0, self::REPLACEMENT_LIMIT - $used);
    }

    /**
     * The user gives up one of their approved devices. With $newDevice, that waiting device takes its place.
     *
     * @return array{ok: bool, message: string}
     */
    public function replaceOwn(User $user, UserDevice $oldDevice, ?UserDevice $newDevice, Request $request): array
    {
        $isAr = app()->getLocale() === 'ar';

        $error = DB::transaction(function () use ($user, $oldDevice, $newDevice, $request, $isAr) {
            $maxDevices = $this->lockedDeviceLimit($user);

            if ($newDevice && ($newDevice->fresh()?->status !== UserDevice::STATUS_PENDING || $this->requiresAdminApproval($user))) {
                return $isAr ? 'هذا الجهاز يحتاج موافقة مدير النظام.' : 'This device needs administrator approval.';
            }

            if ($this->replacementsLeft($user) === 0) {
                return $isAr
                    ? 'استخدمت كل مرات الاستبدال المتاحة خلال '.self::REPLACEMENT_WINDOW_DAYS.' يومًا. تواصل مع مدير النظام.'
                    : 'You have used all device replacements for the last '.self::REPLACEMENT_WINDOW_DAYS.' days. Please contact an administrator.';
            }

            $oldDevice = UserDevice::whereKey($oldDevice->id)
                ->where('user_id', $user->id)
                ->where('status', UserDevice::STATUS_APPROVED)
                ->first();
            if (! $oldDevice) {
                return $isAr ? 'الجهاز المختار لم يعد معتمدًا. حدّث الصفحة.' : 'The selected device is no longer approved. Refresh the page.';
            }

            if ($newDevice && $user->approvedDevicesCount() > $maxDevices) {
                return $isAr
                    ? "أجهزتك المعتمدة أكثر من الحد الحالي ({$maxDevices}). تواصل مع مدير النظام."
                    : "You have more approved devices than the current limit ({$maxDevices}). Please contact an administrator.";
            }

            $this->terminateSessions($oldDevice);
            $oldDevice->delete();
            $newDevice?->update(['status' => UserDevice::STATUS_APPROVED, 'approved_at' => now()]);

            ActivityLogger::log(
                category: 'devices',
                action: 'device.replaced',
                description: $newDevice
                    ? "Replaced device {$oldDevice->device_name} with {$newDevice->device_name}"
                    : "Removed own device {$oldDevice->device_name}",
                actor: $user,
                target: $user,
                metadata: ['old_device' => $oldDevice->device_name, 'new_device' => $newDevice?->device_name],
                request: $request,
            );

            return null;
        });

        return ['ok' => $error === null, 'message' => $error ?? ''];
    }

    /** Whether a "remember me" sign-in may continue: the device must be known and not signed out remotely. */
    public function mayResume(User $user, Request $request): bool
    {
        $uuid = $this->browserDeviceUuid($request);

        return $uuid !== null && UserDevice::where('user_id', $user->id)
            ->where('device_uuid', $uuid)
            ->whereNotNull('session_id')
            ->exists();
    }

    /**
     * Sign the user out of every device, optionally keeping the one making this request.
     */
    public function signOutEverywhere(User $user, ?Request $keep = null): void
    {
        $sessionId = $keep?->hasSession() ? $keep->session()->getId() : null;
        $token = $keep?->attributes->get('api_token');

        if (config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->when($sessionId, fn ($q) => $q->where('id', '!=', $sessionId))
                ->delete();
        }

        ApiToken::where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->when($token, fn ($q) => $q->whereKeyNot($token->getKey()))
            ->update(['revoked_at' => now()]);

        UserDevice::where('user_id', $user->id)
            ->when($sessionId, fn ($q) => $q->where(fn ($d) => $d->whereNull('session_id')->orWhere('session_id', '!=', $sessionId)))
            ->update(['session_id' => null]);
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function approve(UserDevice $device, User $actor, Request $request): array
    {
        $owner = $device->user;

        $approvedCount = DB::transaction(function () use ($device, $owner, $actor) {
            $maxDevices = $this->lockedDeviceLimit($owner);
            $approvedCount = $owner->approvedDevicesCount();

            if ($device->status !== UserDevice::STATUS_APPROVED && $approvedCount >= $maxDevices) {
                return $approvedCount;
            }

            $device->update([
                'status' => UserDevice::STATUS_APPROVED,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'revoked_at' => null,
            ]);

            return null;
        });

        if ($approvedCount !== null) {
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

    /**
     * End the sessions and API tokens of this device only. Without a session id, its "remember me"
     * cookie is refused as well (see mayResume), so the user's other devices stay signed in.
     */
    public function terminateSessions(UserDevice $device): void
    {
        $this->deleteSessions([$device->session_id]);

        $device->apiTokens()
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now()]);

        $device->update(['session_id' => null]);
    }

    /** @param  array<int, string|null>  $ids */
    private function deleteSessions(array $ids): void
    {
        $ids = array_filter($ids);

        if ($ids !== [] && config('session.driver') === 'database') {
            DB::connection(config('session.connection'))
                ->table(config('session.table', 'sessions'))
                ->whereIn('id', $ids)
                ->delete();
        }
    }
}
