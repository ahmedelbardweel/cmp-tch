<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->with('role:id,slug,name_ar,name_en')
            ->withCount(['devices as approved_devices_count' => fn ($q) => $q->where('status', 'approved')]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"));
        }

        if ($role = $request->input('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $role));
        }

        if ($request->filled('status') && in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        return response()->json($query->latest()->paginate((int) $request->input('per_page', 15)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_id' => ['required', 'exists:roles,id'],
            'max_devices' => ['nullable', 'integer', 'min:1', 'max:50'],
            'is_active' => ['boolean'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role_id' => $data['role_id'],
            'max_devices' => $data['max_devices'] ?? 2,
            'is_active' => $data['is_active'] ?? true,
            'email_verified_at' => now(),
        ]);

        ActivityLogger::log('users', 'user.created', "API created user {$user->email}", $request->user(), $user, [], $request);

        return response()->json(['user' => $user->load('role')], 201);
    }

    public function show(User $user): JsonResponse
    {
        $user->load(['role', 'devices']);

        return response()->json([
            'user' => $user,
            'effective_permissions' => $user->effectivePermissions(),
        ]);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'max_devices' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        if (! empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if (isset($data['email'])) {
            $data['email'] = strtolower($data['email']);
        }

        $user->update($data);

        if (isset($data['password'])) {
            app(DeviceManager::class)->signOutEverywhere($user, $user->is($request->user()) ? $request : null);
        }

        ActivityLogger::log('users', 'user.updated', "API updated user {$user->email}", $request->user(), $user, [], $request);

        return response()->json(['user' => $user->fresh('role')]);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Cannot delete your own account.'], 422);
        }

        if ($user->isAdmin() && User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->count() <= 1) {
            return response()->json(['message' => 'Cannot delete the last admin.'], 422);
        }

        $email = $user->email;
        $user->delete();

        ActivityLogger::log('users', 'user.deleted', "API deleted user {$email}", $request->user(), null, ['deleted_email' => $email], $request);

        return response()->json(['message' => 'User deleted.']);
    }

    public function toggleStatus(Request $request, User $user): JsonResponse
    {
        if ($user->id === $request->user()->id) {
            return response()->json(['message' => 'Cannot deactivate your own account.'], 422);
        }

        $user->update(['is_active' => ! $user->is_active]);

        ActivityLogger::log(
            'users',
            $user->is_active ? 'user.activated' : 'user.deactivated',
            'API '.($user->is_active ? 'activated' : 'deactivated')." user {$user->email}",
            $request->user(),
            $user,
            [],
            $request,
        );

        return response()->json(['user' => $user]);
    }

    public function assignRole(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['role_id' => ['required', 'exists:roles,id']]);

        if ($user->isAdmin() && Role::whereKey($data['role_id'])->value('slug') !== Role::ADMIN
            && User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->count() <= 1) {
            return response()->json(['message' => 'The last system administrator keeps the role.'], 422);
        }

        $user->update(['role_id' => $data['role_id']]);
        $user->load('role');

        ActivityLogger::log('permissions', 'user.role_assigned', "API assigned role {$user->role?->slug} to {$user->email}", $request->user(), $user, [], $request);

        return response()->json(['user' => $user]);
    }

    public function syncPermissions(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'grants' => ['array'],
            'grants.*' => ['string', 'exists:permissions,slug'],
            'revokes' => ['array'],
            'revokes.*' => ['string', 'exists:permissions,slug'],
        ]);

        $grants = $data['grants'] ?? [];
        $revokes = array_diff($data['revokes'] ?? [], $grants);

        $syncData = [];
        $perms = Permission::whereIn('slug', array_merge($grants, $revokes))->pluck('id', 'slug');
        foreach ($grants as $slug) {
            $syncData[$perms[$slug]] = ['type' => 'grant'];
        }
        foreach ($revokes as $slug) {
            $syncData[$perms[$slug]] = ['type' => 'revoke'];
        }

        $user->directPermissions()->sync($syncData);
        $user->forgetPermissions();

        ActivityLogger::log('permissions', 'permissions.updated', "API updated permissions for {$user->email}", $request->user(), $user, ['grants' => $grants, 'revokes' => array_values($revokes)], $request);

        return response()->json([
            'user_id' => $user->id,
            'effective_permissions' => $user->effectivePermissions(),
        ]);
    }

    public function updateMaxDevices(Request $request, User $user): JsonResponse
    {
        $data = $request->validate(['max_devices' => ['required', 'integer', 'min:1', 'max:50']]);
        $user->update(['max_devices' => $data['max_devices']]);

        ActivityLogger::log('devices', 'device.limit_updated', "API updated max devices for {$user->email} to {$data['max_devices']}", $request->user(), $user, [], $request);

        return response()->json(['user' => $user]);
    }
}
