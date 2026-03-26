<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionController extends Controller
{
    /**
     * GET /admin/permissions
     * Returns all roles with their assigned permissions.
     */
    public function index(): JsonResponse
    {
        $roles = Role::with('permissions')->where('guard_name', 'web')->get()->map(function (Role $role) {
            return [
                'id'          => $role->id,
                'name'        => $role->name,
                'permissions' => $role->permissions->pluck('name')->values(),
            ];
        });

        $allPermissions = Permission::where('guard_name', 'web')->orderBy('name')->pluck('name')->values();

        return response()->json([
            'roles'       => $roles,
            'permissions' => $allPermissions,
        ]);
    }

    /**
     * PUT /admin/permissions/{role}
     * Sync permissions assigned to a role (Admin-only).
     */
    public function update(Request $request, Role $role): JsonResponse
    {
        $data = $request->validate([
            'permissions'   => ['required', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $role->syncPermissions($data['permissions']);

        return response()->json([
            'role'        => $role->name,
            'permissions' => $role->permissions()->pluck('name')->values(),
        ]);
    }
}
