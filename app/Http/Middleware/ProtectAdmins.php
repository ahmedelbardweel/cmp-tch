<?php

namespace App\Http\Middleware;

use App\Models\Role;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * An employee trusted with accounts or permissions must not reach an admin through them:
 * they cannot change an admin's account, make anyone an admin, or hand out what they do not have.
 */
class ProtectAdmins
{
    public function handle(Request $request, Closure $next): Response
    {
        $actor = $request->user();
        if ($actor->isAdmin()) {
            return $next($request);
        }

        $target = $request->route('user');
        $role = $request->route('role');

        $refused = ($target instanceof User && $target->isAdmin())
            || ($request->filled('role_id') && Role::whereKey($request->input('role_id'))->value('slug') === Role::ADMIN)
            || ($request->filled('role_id') && $this->beyond($actor, Role::find($request->input('role_id'))?->permissions()->pluck('slug')->all() ?? []))
            || $this->beyond($actor, array_diff((array) $request->input('grants', []), $target instanceof User ? $target->effectivePermissions() : []))
            || $this->beyond($actor, array_diff((array) $request->input('permissions', []), $role instanceof Role ? $role->permissions()->pluck('slug')->all() : []));

        abort_if($refused, 403);

        return $next($request);
    }

    /** @param  array<int, mixed>  $slugs */
    private function beyond(User $actor, array $slugs): bool
    {
        return array_diff(array_filter($slugs, 'is_string'), $actor->effectivePermissions()) !== [];
    }
}
