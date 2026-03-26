<?php

namespace Database\Seeders;

use App\Models\Organization;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Seed roles + permissions matrix first
        $this->call(RolePermissionSeeder::class);

        $admin = User::firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin User',
                'role' => 'Admin',
                'is_active' => true,
                'password' => Hash::make('Password@123'),
            ]
        );
        $admin->assignRole('Admin');

        $recruiter = User::firstOrCreate(
            ['email' => 'recruiter@example.com'],
            [
                'name' => 'Recruiter User',
                'role' => 'Recruiter',
                'is_active' => true,
                'password' => Hash::make('Password@123'),
            ]
        );
        $recruiter->assignRole('Recruiter');

        $author = User::firstOrCreate(
            ['email' => 'author@example.com'],
            [
                'name' => 'Author User',
                'role' => 'Author',
                'is_active' => true,
                'password' => Hash::make('Password@123'),
            ]
        );
        $author->assignRole('Author');

        Organization::firstOrCreate(['id' => 1], ['name' => 'AssessHub']);
    }
}
