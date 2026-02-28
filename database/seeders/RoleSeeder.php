<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run()
    {
        // Create or update the Super Admin role
        $superAdminRole = Role::updateOrCreate(['name' => 'Super Admin']);

        // Create or update the Sales role
        $salesRole = Role::updateOrCreate(['name' => 'Sales']);

        // Inquiry Management Permissions
        $inquiryManagementPermissions = [
            'View Inquiries',
            'Edit Inquiry',
            'View Inquiry',
        ];

        // Requirement Management Permissions
        $requirementManagementPermissions = [
            'View Requirements',
            'Create Requirement',
            'Edit Requirement',
            'Delete Requirement',
            'Insert Requirement',
            'Update Requirement',
        ];

        $allPermissions = Permission::all();

        $inquiryPermissions = Permission::whereIn('name', $inquiryManagementPermissions)->get();
        $requirementPermissions = Permission::whereIn('name', $requirementManagementPermissions)->get();

        $superAdminRole->givePermissionTo($allPermissions);

        $salesRole->givePermissionTo($inquiryPermissions);
        $salesRole->givePermissionTo($requirementPermissions);
    }
}
