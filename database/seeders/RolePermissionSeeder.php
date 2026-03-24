<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Define all modules and actions
        $modules = [
            'user', 'contact', 'role', 'request', 'referral', 'blog',
            'lead', 'case', 'document', 'checklist', 'communication',
            'booking', 'review', 'ai_agent', 'audit_log', 'organization',
            'portal_question',
        ];

        $actions = ['view', 'create', 'edit', 'delete'];

        // Create permissions
        $allPermissions = [];
        foreach ($modules as $module) {
            foreach ($actions as $action) {
                $perm = Permission::firstOrCreate([
                    'name' => "{$action} {$module}",
                    'guard_name' => 'web',
                ]);
                $allPermissions["{$action} {$module}"] = $perm;
            }
        }

        // Additional granular permissions
        $extraPermissions = [
            'assign lead', 'convert lead', 'score lead',
            'assign case', 'transition case status', 'view all cases',
            'upload document', 'download document', 'classify document',
            'run ai agent', 'approve ai action',
            'submit review', 'approve review', 'reject review',
            'send communication', 'view reports', 'export data',
            'manage settings', 'impersonate user',
        ];

        foreach ($extraPermissions as $permName) {
            $perm = Permission::firstOrCreate([
                'name' => $permName,
                'guard_name' => 'web',
            ]);
            $allPermissions[$permName] = $perm;
        }

        // Create roles and assign permissions
        // Admin — full access
        $admin = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $admin->syncPermissions(array_values($allPermissions));

        // Staff — internal operations, no admin functions
        $staff = Role::firstOrCreate(['name' => 'Staff', 'guard_name' => 'web']);
        $staffPermissions = collect($allPermissions)->filter(function ($perm, $key) {
            $excluded = ['delete user', 'delete role', 'create role', 'edit role',
                'manage settings', 'impersonate user', 'delete audit_log'];
            return !in_array($key, $excluded);
        })->values()->all();
        $staff->syncPermissions($staffPermissions);

        // Preparer — case preparation focused
        $preparer = Role::firstOrCreate(['name' => 'Preparer', 'guard_name' => 'web']);
        $preparer->syncPermissions([
            'view lead', 'view case', 'edit case', 'view document', 'upload document',
            'download document', 'classify document', 'view checklist', 'edit checklist',
            'create checklist', 'view communication', 'create communication',
            'send communication', 'view portal_question', 'create portal_question',
            'run ai agent', 'submit review', 'view booking', 'view organization',
            'view user', 'view contact', 'view blog',
        ]);

        // Reviewer — review and approval focused
        $reviewer = Role::firstOrCreate(['name' => 'Reviewer', 'guard_name' => 'web']);
        $reviewer->syncPermissions([
            'view case', 'view all cases', 'view document', 'download document',
            'view checklist', 'view review', 'edit review', 'approve review',
            'reject review', 'approve ai action', 'view communication',
            'view portal_question', 'view lead', 'view user', 'view organization',
            'view audit_log', 'view blog',
        ]);

        // Editor — content management (blog, contacts)
        $editor = Role::firstOrCreate(['name' => 'Editor', 'guard_name' => 'web']);
        $editorModules = ['contact', 'request', 'referral', 'blog', 'user'];
        $editorPerms = [];
        foreach ($editorModules as $mod) {
            $editorPerms[] = "view {$mod}";
            $editorPerms[] = "edit {$mod}";
        }
        $editorPerms = array_merge($editorPerms, ['create blog', 'delete blog', 'create contact']);
        $editor->syncPermissions($editorPerms);

        // Client — portal access only
        $client = Role::firstOrCreate(['name' => 'Client', 'guard_name' => 'web']);
        $client->syncPermissions([
            'view case', 'view document', 'upload document', 'download document',
            'view checklist', 'view portal_question', 'view communication',
            'view booking',
        ]);

        // User — basic authenticated user (legacy)
        $user = Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']);
        $user->syncPermissions([]);
    }
}
