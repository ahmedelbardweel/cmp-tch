<?php

namespace App\Http\Controllers;

use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class RoleController extends Controller
{
    public function index(): Response
    {
        $roles = Role::with('permissions:id,slug')
            ->withCount('users')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'slug' => $role->slug,
                'name_ar' => $role->name_ar,
                'name_en' => $role->name_en,
                'description_ar' => $role->description_ar,
                'description_en' => $role->description_en,
                'users_count' => $role->users_count,
                'permissions' => $role->permissions->pluck('slug')->all(),
            ]);

        return Inertia::render('Roles/Index', [
            'roles' => $roles,
            // The site has no news any more, but an older database still has its permissions
            'permissions' => Permission::where('group', '!=', 'news')->orderBy('group')->orderBy('id')->get(),
        ]);
    }

    public function updatePermissions(Request $request, Role $role): RedirectResponse
    {
        if ($role->slug === Role::ADMIN) {
            return back()->with('error', app()->getLocale() === 'ar'
                ? 'يمتلك مدير النظام جميع الصلاحيات دائماً.'
                : 'Admin always possesses all permissions.');
        }

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);

        $slugs = $data['permissions'] ?? [];
        $ids = Permission::whereIn('slug', $slugs)->pluck('id')->all();
        $role->permissions()->sync($ids);

        ActivityLogger::log(
            category: 'permissions',
            action: 'role.permissions_updated',
            description: "Updated permissions for role {$role->slug}",
            actor: $request->user(),
            target: $role,
            metadata: ['permissions' => $slugs],
            request: $request,
        );

        return back()->with('success', app()->getLocale() === 'ar'
            ? 'تم تحديث صلاحيات الدور بنجاح.'
            : 'Role permissions updated successfully.');
    }
}
