<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    /**
     * Role → permissions matrix.
     * Keys map directly to the sidebar/feature names used across the app.
     */
    private const MATRIX = [
        'Admin' => [
            'questions.view', 'questions.create', 'questions.edit', 'questions.delete',
            'tests.view',     'tests.create',     'tests.edit',     'tests.delete',
            'invitations.send',
            'reports.view',
            'admin.users', 'admin.settings', 'admin.permissions',
        ],
        'Recruiter' => [
            'questions.view',
            'tests.view', 'tests.create', 'tests.edit', 'tests.delete',
            'invitations.send',
            'reports.view',
        ],
        'Author' => [
            'questions.view', 'questions.create', 'questions.edit', 'questions.delete',
            'tests.view',
        ],
    ];

    public function run(): void
    {
        // Collect all unique permission names
        $allPermissions = collect(self::MATRIX)->flatten()->unique();

        // Create permissions that don't yet exist
        foreach ($allPermissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // Assign permissions to each role
        foreach (self::MATRIX as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->syncPermissions($permissions);
        }
    }
}
