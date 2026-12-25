<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RoleApiController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'roles' => Role::with('permissions:id,slug,group,name_ar,name_en')->withCount('users')->get(),
        ]);
    }

    public function permissions(): JsonResponse
    {
        return response()->json([
            'permissions' => Permission::orderBy('group')->orderBy('id')->get(),
        ]);
    }

    public function updatePermissions(Request $request, Role $role): JsonResponse
    {
        if ($role->slug === Role::ADMIN) {
            return response()->json(['message' => 'Admin always holds all permissions.'], 422);
        }

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['string', 'exists:permissions,slug'],
        ]);

        $slugs = $data['permissions'] ?? [];
        $role->permissions()->sync(Permission::whereIn('slug', $slugs)->pluck('id')->all());

        ActivityLogger::log('permissions', 'role.permissions_updated', "API updated role {$role->slug} permissions", $request->user(), $role, ['permissions' => $slugs], $request);

        return response()->json([
            'role' => $role->load('permissions:id,slug,group,name_ar,name_en'),
        ]);
    }
}
