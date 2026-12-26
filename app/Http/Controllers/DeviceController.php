<?php

namespace App\Http\Controllers;

use App\Models\UserDevice;
use App\Services\DeviceManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeviceController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function index(Request $request): Response
    {
        $query = UserDevice::query()
            ->with(['user:id,name,email,max_devices', 'approver:id,name']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('device_name', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
            });
        }

        return Inertia::render('Devices/Index', [
            'devices' => $query->latest('last_used_at')->paginate(15)->withQueryString(),
            'filters' => $request->only(['status', 'search']),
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
        ]);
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
        $this->devices->reject($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم رفض الجهاز.' : 'Device rejected.');
    }

    public function block(Request $request, UserDevice $device): RedirectResponse
    {
        $this->devices->block($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم حظر الجهاز.' : 'Device blocked.');
    }

    public function revoke(Request $request, UserDevice $device): RedirectResponse
    {
        $this->devices->revokeApproval($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إلغاء اعتماد الجهاز.' : 'Device approval revoked.');
    }

    public function remoteLogout(Request $request, UserDevice $device): RedirectResponse
    {
        $this->devices->remoteLogout($device, $request->user(), $request);

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تسجيل الخروج عن بُعد للجهاز.' : 'Remote logout executed.');
    }
}
