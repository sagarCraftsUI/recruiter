<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPermissionsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Recruiter', 'guard_name' => 'web']);

        Permission::firstOrCreate(['name' => 'admin.permissions', 'guard_name' => 'web']);

        Role::findByName('Admin', 'web')->givePermissionTo('admin.permissions');
    }

    public function test_admin_can_view_permissions_matrix(): void
    {
        $admin = User::factory()->create([
            'role' => 'Admin',
            'is_active' => true,
        ]);
        $admin->assignRole('Admin');

        Sanctum::actingAs($admin);

        $response = $this->getJson('/api/v1/admin/permissions');

        $response->assertOk()
            ->assertJsonStructure([
                'roles',
                'permissions',
            ]);
    }

    public function test_recruiter_cannot_view_permissions_matrix(): void
    {
        $recruiter = User::factory()->create([
            'role' => 'Recruiter',
            'is_active' => true,
        ]);
        $recruiter->assignRole('Recruiter');

        Sanctum::actingAs($recruiter);

        $response = $this->getJson('/api/v1/admin/permissions');

        $response->assertForbidden();
    }
}
