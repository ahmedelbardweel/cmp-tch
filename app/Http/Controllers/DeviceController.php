<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\UserDevice;
use App\Services\DeviceManager;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function index(Request $request): Response
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('search'));

        $users = User::query()
            ->select(['id', 'name', 'email', 'role_id', 'max_devices'])
            ->with(['role:id,slug,name_ar,name_en'])
            ->whereHas('devices', function ($q) use ($status, $search) {
                if ($status) {
                    $q->where('status', $status);
                }
                if ($search !== '') {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('device_name', 'like', Words::like($search))
                            ->orWhere('ip_address', 'like', Words::like($search))
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', Words::like($search))->orWhere('email', 'like', Words::like($search)));
                    });
                }
            })
            ->with(['devices' => function ($q) use ($status, $search) {
                if ($status) {
                    $q->where('status', $status);
                }
                if ($search !== '') {
                    $q->where(function ($sub) use ($search) {
                        $sub->where('device_name', 'like', Words::like($search))
                            ->orWhere('ip_address', 'like', Words::like($search))
                            ->orWhereHas('user', fn ($u) => $u->where('name', 'like', Words::like($search))->orWhere('email', 'like', Words::like($search)));
                    });
                }
                $q->orderByRaw("CASE status WHEN 'pending' THEN 0 WHEN 'approved' THEN 1 WHEN 'rejected' THEN 2 ELSE 3 END")
                    ->orderByDesc('last_used_at');
            }])
            ->withCount([
                'devices as approved_devices_count' => fn ($q) => $q->where('status', UserDevice::STATUS_APPROVED),
                'devices as pending_devices_count' => fn ($q) => $q->where('status', UserDevice::STATUS_PENDING),
                'devices as total_devices_count',
            ])
            ->withMax('devices', 'last_used_at')
            ->orderByDesc('pending_devices_count')
            ->orderByDesc('devices_max_last_used_at')
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('Devices/Index', [
            'users' => $users,
            'filters' => $request->only(['status', 'search']),
            'pendingDevices' => UserDevice::where('status', UserDevice::STATUS_PENDING)->count(),
            'currentDeviceId' => $request->attributes->get('current_device')?->id,
        ]);
    }

    public function pendingNotice(Request $request): Response|RedirectResponse
    {
        $user = $request->user();
        $device = $this->devices->registerOrTouch($user, $request, null, $request->session()->getId());

        if ($device->isApproved()) {
            return redirect()->route('dashboard');
        }

        $connectedDevices = $user->devices()
            ->where('status', UserDevice::STATUS_APPROVED)
            ->orderByDesc('last_used_at')
            ->get(['id', 'device_name', 'platform', 'browser', 'ip_address', 'last_used_at', 'approved_at']);

        return Inertia::render('Auth/DevicePending', [
            'device' => $device,
            'approvedCount' => $user->approvedDevicesCount(),
            'maxDevices' => $user->max_devices,
            'connectedDevices' => $connectedDevices,
            'needsAdmin' => $this->devices->requiresAdminApproval($user),
            'replacementsLeft' => $this->devices->replacementsLeft($user),
            'replacementLimit' => DeviceManager::REPLACEMENT_LIMIT,
            'replacementDays' => DeviceManager::REPLACEMENT_WINDOW_DAYS,
        ]);
    }

    /** The waiting device takes the place of an approved one that the user picks. */
    public function replace(Request $request, UserDevice $device): RedirectResponse
    {
        $user = $request->user();
        abort_unless($device->user_id === $user->id, 403);

        $current = $this->devices->registerOrTouch($user, $request, null, $request->session()->getId());
        if ($current->isApproved()) {
            return redirect()->route('dashboard');
        }

        $result = $this->devices->replaceOwn($user, $device, $current, $request);
        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return redirect()->route('dashboard')->with('success', app()->getLocale() === 'ar'
            ? 'تم اعتماد هذا الجهاز بدل الجهاز السابق.'
            : 'This device has replaced the previous one.');
    }

    /** Locking out the device in use would shut the administrator out of this very page. */
    private function isCurrentDevice(Request $request, UserDevice $device): bool
    {
        return $request->attributes->get('current_device')?->is($device) ?? false;
    }

    private function refuseCurrentDevice(): RedirectResponse
    {
        return back()->with('error', app()->getLocale() === 'ar'
            ? 'هذا هو الجهاز الذي تستخدمه الآن، ولا يمكن إيقافه من هنا.'
            : 'This is the device you are using now, so it cannot be disabled here.');
    }

    public function approve(Request $request, UserDevice $device): RedirectResponse
    {
        $result = $this->devices->approve($device, $request->user(), $request);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم اعتماد الجهاز بنجاح.' : 'Device approved.');
    }

    public function reject(Request $request, UserDevice $device): RedirectResponse
    {
        if ($this->isCurrentDevice($request, $device)) {
            return $this->refuseCurrentDevice();
        }

        $this->devices->reject($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم رفض الجهاز.' : 'Device rejected.');
    }

    public function block(Request $request, UserDevice $device): RedirectResponse
    {
        if ($this->isCurrentDevice($request, $device)) {
            return $this->refuseCurrentDevice();
        }

        $this->devices->block($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حظر الجهاز.' : 'Device blocked.');
    }

    public function revoke(Request $request, UserDevice $device): RedirectResponse
    {
        if ($this->isCurrentDevice($request, $device)) {
            return $this->refuseCurrentDevice();
        }

        $this->devices->revokeApproval($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إلغاء اعتماد الجهاز.' : 'Device approval revoked.');
    }

    public function remoteLogout(Request $request, UserDevice $device): RedirectResponse
    {
        $this->devices->remoteLogout($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تسجيل الخروج عن بُعد للجهاز.' : 'Remote logout executed.');
    }

    public function destroy(Request $request, UserDevice $device): RedirectResponse
    {
        if ($this->isCurrentDevice($request, $device)) {
            return $this->refuseCurrentDevice();
        }

        $this->devices->delete($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حذف سجل الجهاز بنجاح.' : 'Device deleted successfully.');
    }
}
