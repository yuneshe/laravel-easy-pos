<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            // Dashboard
            'dashboard.view',
            'dashboard.view.basic',

            // Sales
            'sales.view',
            'sales.create',
            'sales.edit',
            'sales.void',
            'sales.delete',

            // Orders
            'orders.view',
            'orders.view.own',
            'orders.create',
            'orders.edit',
            'orders.edit.own',
            'orders.delete',
            'orders.export',

            // Inventory
            'inventory.view',
            'inventory.view.own',
            'inventory.create',
            'inventory.edit',
            'inventory.adjust',
            'inventory.transfer',

            // Products
            'products.view',
            'products.view.own',
            'products.create',
            'products.edit',
            'products.export',
            'products.delete',
            'products.price.edit',

            // Purchases
            'purchases.view',
            'purchases.create',
            'purchases.edit',
            'purchases.approve',

            // Customers
            'customers.view',
            'customers.create',
            'customers.edit',
            'customers.delete',

            // Suppliers
            'suppliers.view',
            'suppliers.create',
            'suppliers.edit',
            'suppliers.delete',

            // Reports
            'reports.view',
            'reports.sales.view',
            'reports.inventory.view',
            'reports.profit.view',
            'reports.employee.view',

            // Payments
            'payments.view',
            'payments.create',
            'payments.refund',

            // Stock Count
            'stockcount.view',
            'stockcount.view.own',
            'stockcount.create',
            'stockcount.approve',

            // Users
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Roles
            'roles.view',
            'roles.create',
            'roles.edit',

            // Audit Logs
            'auditlogs.view',

            // Settings
            'settings.view',
            'settings.edit',

            // Backup
            'backup.view',
            'backup.create',
            'backup.restore',

            // Sync
            'sync.view',
            'sync.manage',

            // Tables
            'tables.view',
            'tables.manage',

            // Receipts
            'receipts.print',

            // Customer Tabs
            'customer_tabs.create',
            'customer_tabs.edit',
            'customer_tabs.close',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $this->command->info('✅ Permissions seeded successfully.');
    }
}
