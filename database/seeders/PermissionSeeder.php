<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        // Define permissions array organized by modules
        $permissions = [
            // Dashboard Permissions
            'Dashboard' => [
                'View Dashboard',
            ],

            // User Management Permissions
            'User Management' => [
                'View Users',
                'Create User',
                'Edit User',
                'Delete User',
                'View User Data',
                'Insert User',
                'Update User',
            ],

            // Profile Management Permissions
            'Profile Management' => [
                'View Profile',
                'Update Company Profile',
                'Update User Profile',
                'Change User Password',
            ],

            // Attribute Management Permissions
            'Attribute Management' => [
                'View Attributes',
                'Create Attribute',
                'Edit Attribute',
                'Delete Attribute',
                'Insert Attribute',
                'Update Attribute',
            ],

            // Source Management Permissions
            'Source Management' => [
                'View Sources',
                'Create Source',
                'Edit Source',
                'Delete Source',
                'Insert Source',
                'Update Source',
                'View Active Countries',
                'View Vendors',
                'View Attributes for Source',
            ],

            // Package Management Permissions
            'Package Management' => [
                'View Packages',
                'Create Package',
                'Edit Package',
                'Delete Package',
                'Insert Package',
                'Update Package',
                'View Package Data',
                'View Subscriptions Data',
            ],

            // Transaction Management Permissions
            'Transaction Management' => [
                'View Transactions',
                'View Transactions Data',
            ],

            // Support Management Permissions
            'Support Management' => [
                'View Support Tickets',
                'Create Support Ticket',
                'Change Support Ticket Status',
            ],

            // Message Management Permissions
            'Message Management' => [
                'View Messages',
                'Send Message',
                'View Messages by Ticket',
                'Update Message Status',
                'Delete Message',
            ],

            // Inquiry Management Permissions
            'Inquiry Management' => [
                'View Inquiries',
                'Create Inquiry',
                'Edit Inquiry',
                'Delete Inquiry',
                'View Inquiry',
            ],

            // Requirement Management Permissions
            'Requirement Management' => [
                'View Requirements',
                'Create Requirement',
                'Edit Requirement',
                'Delete Requirement',
                'Insert Requirement',
                'Update Requirement',
            ],

            'Role Management' => [
                'View Roles',
                'Create Role',
                'Edit Role',
                'Delete Role',
                'Insert Role',
                'Update Role',
            ],
        ];

        foreach ($permissions as $module => $modulePermissions) {
            foreach ($modulePermissions as $permissionName) {
                Permission::updateOrCreate(
                    ['name' => $permissionName, 'guard_name' => 'web'],
                    ['module' => $module]
                );
            }
        }
    }
}
