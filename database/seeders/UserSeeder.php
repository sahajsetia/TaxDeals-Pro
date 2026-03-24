<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run()
    {
        // Admin — full platform access
        $admin = User::firstOrCreate([
            'email' => 'admin@ustaxdeals.com',
        ], [
            'name' => 'Admin',
            'password' => Hash::make('password'),
        ]);

        // Staff — internal operations
        $staff = User::firstOrCreate([
            'email' => 'staff@ustaxdeals.com',
        ], [
            'name' => 'Staff User',
            'password' => Hash::make('password'),
        ]);

        // Preparer — case preparation
        $preparer = User::firstOrCreate([
            'email' => 'preparer@ustaxdeals.com',
        ], [
            'name' => 'Tax Preparer',
            'password' => Hash::make('password'),
        ]);

        // Reviewer — review and approval
        $reviewer = User::firstOrCreate([
            'email' => 'reviewer@ustaxdeals.com',
        ], [
            'name' => 'Tax Reviewer',
            'password' => Hash::make('password'),
        ]);

        // Editor — content management
        $editor = User::firstOrCreate([
            'email' => 'editor@ustaxdeals.com',
        ], [
            'name' => 'Editor',
            'password' => Hash::make('password'),
        ]);

        // Client — portal access
        $client = User::firstOrCreate([
            'email' => 'client@example.com',
        ], [
            'name' => 'Test Client',
            'password' => Hash::make('password'),
        ]);

        // Assign roles (must run after RolePermissionSeeder)
        $admin->assignRole('Admin');
        $staff->assignRole('Staff');
        $preparer->assignRole('Preparer');
        $reviewer->assignRole('Reviewer');
        $editor->assignRole('Editor');
        $client->assignRole('Client');
    }
} 