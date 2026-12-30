<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\EducationalStage;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\ActivityLogger;
use App\Services\DeviceManager;
use App\Services\SubjectBrowser;
use App\Services\SubscriptionService;
use App\Support\Words;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $query = User::query()
            ->with([
                'role:id,slug,name_ar,name_en',
                'subscriptions' => fn ($q) => $q->with('plan:id,name_ar,name_en')
                    ->where('status', Subscription::STATUS_ACTIVE)
                    ->where('ends_at', '>', now())
                    ->latest('ends_at'),
            ])
            ->withCount(['devices as approved_devices_count' => fn ($q) => $q->where('status', 'approved')]);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', Words::like($search))
                    ->orWhere('email', 'like', Words::like($search))
                    ->orWhere('phone', 'like', Words::like($search));
            });
        }

        if ($roleSlug = $request->input('role')) {
            $query->whereHas('role', fn ($q) => $q->where('slug', $roleSlug));
        }

        if ($request->filled('status') && in_array($request->input('status'), ['active', 'inactive'], true)) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        return Inertia::render('Users/Index', [
            'users' => $query->latest()->paginate(12)->withQueryString(),
            'roles' => Role::all(['id', 'slug', 'name_ar', 'name_en']),
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'filters' => $request->only(['search', 'role', 'status']),
            'pendingDevices' => UserDevice::where('status', UserDevice::STATUS_PENDING)->count(),
            ...$this->subjectChoices(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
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

        ActivityLogger::log(
            category: 'users',
            action: 'user.created',
            description: "Created user {$user->email}",
            actor: $request->user(),
            target: $user,
            metadata: ['role_id' => $user->role_id, 'max_devices' => $user->max_devices],
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم إنشاء المستخدم بنجاح.' : 'User created successfully.');
    }

    public function show(Request $request, User $user): Response
    {
        $user->load([
            'role.permissions:id,slug',
            'directPermissions:id,slug',
            'devices' => fn ($q) => $q->latest('last_used_at'),
        ]);

        $logs = ActivityLog::with('actor:id,name,email')
            ->where(function ($q) use ($user) {
                $q->where('actor_id', $user->id)
                    ->orWhere(fn ($sub) => $sub->where('target_type', 'User')->where('target_id', $user->id));
            })
            ->latest('created_at')
            ->limit(20)
            ->get();

        return Inertia::render('Users/Show', [
            'managedUser' => $user,
            'activeSubscriptions' => $user->activeSubscriptions(),
            ...$this->subjectChoices(),
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
            'effectivePermissions' => $user->effectivePermissions(),
            'rolePermissions' => $user->role ? $user->role->permissions->pluck('slug')->all() : [],
            'directGrants' => $user->directPermissions->filter(fn ($p) => $p->pivot->type === 'grant')->pluck('slug')->values()->all(),
            'directRevokes' => $user->directPermissions->filter(fn ($p) => $p->pivot->type === 'revoke')->pluck('slug')->values()->all(),
            'roles' => Role::all(['id', 'slug', 'name_ar', 'name_en']),
            'permissions' => Permission::orderBy('group')->orderBy('id')->get(),
            'logs' => $logs,
            'currentDeviceId' => $request->attributes->get('current_device')?->id,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'max_devices' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $update = [
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'max_devices' => $data['max_devices'] ?? $user->max_devices,
        ];

        if (! empty($data['password'])) {
            $update['password'] = Hash::make($data['password']);
        }

        $user->update($update);

        if (isset($update['password'])) {
            app(DeviceManager::class)->signOutEverywhere($user, $user->is($request->user()) ? $request : null);
        }

        ActivityLogger::log(
            category: 'users',
            action: 'user.updated',
            description: "Updated user {$user->email}",
            actor: $request->user(),
            target: $user,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث بيانات المستخدم.' : 'User updated successfully.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', app()->getLocale() === 'ar' ? 'لا يمكنك حذف حسابك الحالي.' : 'You cannot delete your own account.');
        }

        if ($user->isAdmin() && User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->count() <= 1) {
            return back()->with('error', app()->getLocale() === 'ar' ? 'لا يمكن حذف آخر مدير نظام.' : 'Cannot delete the last system administrator.');
        }

        $email = $user->email;
        $user->delete();

        ActivityLogger::log(
            category: 'users',
            action: 'user.deleted',
            description: "Deleted user {$email}",
            actor: $request->user(),
            metadata: ['deleted_email' => $email],
            request: $request,
        );

        return redirect()->route('users.index')->with('success', app()->getLocale() === 'ar' ? 'تم حذف المستخدم.' : 'User deleted.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', app()->getLocale() === 'ar' ? 'لا يمكنك تعطيل حسابك الحالي.' : 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        ActivityLogger::log(
            category: 'users',
            action: $user->is_active ? 'user.activated' : 'user.deactivated',
            description: ($user->is_active ? 'Activated' : 'Deactivated')." user {$user->email}",
            actor: $request->user(),
            target: $user,
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث حالة الحساب.' : 'Account status updated.');
    }

    public function assignRole(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        if ($user->isAdmin() && Role::whereKey($data['role_id'])->value('slug') !== Role::ADMIN
            && User::whereHas('role', fn ($q) => $q->where('slug', Role::ADMIN))->count() <= 1) {
            return back()->with('error', app()->getLocale() === 'ar' ? 'لا يمكن تغيير دور آخر مدير نظام.' : 'The last system administrator keeps the role.');
        }

        $oldRole = $user->role?->slug;
        $user->update(['role_id' => $data['role_id']]);
        $user->load('role');

        ActivityLogger::log(
            category: 'permissions',
            action: 'user.role_assigned',
            description: "Assigned role {$user->role?->slug} to {$user->email}",
            actor: $request->user(),
            target: $user,
            metadata: ['from' => $oldRole, 'to' => $user->role?->slug],
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث دور المستخدم.' : 'User role updated.');
    }

    public function syncPermissions(Request $request, User $user): RedirectResponse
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
            if (isset($perms[$slug])) {
                $syncData[$perms[$slug]] = ['type' => 'grant'];
            }
        }
        foreach ($revokes as $slug) {
            if (isset($perms[$slug])) {
                $syncData[$perms[$slug]] = ['type' => 'revoke'];
            }
        }

        $user->directPermissions()->sync($syncData);
        $user->forgetPermissions();

        ActivityLogger::log(
            category: 'permissions',
            action: 'permissions.updated',
            description: "Updated dynamic permissions for {$user->email}",
            actor: $request->user(),
            target: $user,
            metadata: ['grants' => $grants, 'revokes' => array_values($revokes)],
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث صلاحيات المستخدم.' : 'User permissions updated.');
    }

    public function updateMaxDevices(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'max_devices' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        $old = $user->max_devices;
        $user->update(['max_devices' => $data['max_devices']]);

        ActivityLogger::log(
            category: 'devices',
            action: 'device.limit_updated',
            description: "Changed max devices for {$user->email} from {$old} to {$data['max_devices']}",
            actor: $request->user(),
            target: $user,
            metadata: ['from' => $old, 'to' => $data['max_devices']],
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar' ? 'تم تحديث الحد الأقصى للأجهزة.' : 'Device limit updated.');
    }

    /** @return array<string, mixed> what an admin picks from for a plan sold by number of subjects */
    private function subjectChoices(): array
    {
        return [
            'stages' => EducationalStage::with('grades:id,educational_stage_id,name_ar,name_en')->orderBy('sort_order')->get(['id', 'name_ar', 'name_en']),
            'available' => app(SubjectBrowser::class)->availableSubjects(),
        ];
    }

    public function activateSubscription(Request $request, User $user, SubscriptionService $subscriptions): RedirectResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'exists:subscription_plans,id'],
            'coupon_code' => ['nullable', 'string', 'max:50'],
            'subjects' => ['nullable', 'array', 'max:60'],
        ]);

        $plan = SubscriptionPlan::findOrFail($data['plan_id']);
        $request->merge(['payment_method' => 'manual']);

        $result = $subscriptions->subscribe(
            user: $user,
            plan: $plan,
            couponCode: $data['coupon_code'] ?? null,
            actor: $request->user(),
            request: $request,
            subjects: $data['subjects'] ?? [],
        );

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
