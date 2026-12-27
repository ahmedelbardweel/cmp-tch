<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use App\Services\DeviceManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DeviceApiController extends Controller
{
    public function __construct(private readonly DeviceManager $devices) {}

    public function index(Request $request): JsonResponse
    {
        $query = UserDevice::query()->with(['user:id,name,email,max_devices', 'approver:id,name']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($userId = $request->input('user_id')) {
            $query->where('user_id', $userId);
        }

        return response()->json($query->latest('last_used_at')->paginate((int) $request->input('per_page', 15)));
    }

    /** Locking out the device in use would shut the administrator out of this very page. */
    private function isCurrentDevice(Request $request, UserDevice $device): bool
    {
        return $request->attributes->get('current_device')?->is($device) ?? false;
    }

    public function approve(Request $request, UserDevice $device): JsonResponse
    {
        $result = $this->devices->approve($device, $request->user(), $request);

        return response()->json([
            'message' => $result['message'],
            'device' => $device->fresh(),
        ], $result['ok'] ? 200 : 422);
    }

    public function reject(Request $request, UserDevice $device): JsonResponse
    {
        if ($this->isCurrentDevice($request, $device)) {
            return response()->json(['message' => 'You cannot disable the device you are using.'], 422);
        }

        $this->devices->reject($device, $request->user(), $request);

        return response()->json(['message' => 'Device rejected.', 'device' => $device->fresh()]);
    }

    public function block(Request $request, UserDevice $device): JsonResponse
    {
        if ($this->isCurrentDevice($request, $device)) {
            return response()->json(['message' => 'You cannot disable the device you are using.'], 422);
        }

        $this->devices->block($device, $request->user(), $request);

        return response()->json(['message' => 'Device blocked.', 'device' => $device->fresh()]);
    }

    public function revoke(Request $request, UserDevice $device): JsonResponse
    {
        if ($this->isCurrentDevice($request, $device)) {
            return response()->json(['message' => 'You cannot disable the device you are using.'], 422);
        }

        $this->devices->revokeApproval($device, $request->user(), $request);

        return response()->json(['message' => 'Device approval revoked.', 'device' => $device->fresh()]);
    }

    public function remoteLogout(Request $request, UserDevice $device): JsonResponse
    {
        $this->devices->remoteLogout($device, $request->user(), $request);

        return response()->json(['message' => 'Remote logout executed.']);
    }
}
