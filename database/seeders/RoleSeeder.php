<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleSeeder extends Seeder
{
    public function run()
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create Owner Role - Full access
        $owner = Role::firstOrCreate(['name' => 'Owner']);
        $owner->givePermissionTo(Permission::all());
        $owner->givePermissionTo('auditlogs.view');

        // Create Manager Role
        $manager = Role::firstOrCreate(['name' => 'Manager']);
        $managerPermissions = [
            'dashboard.view',
            'sales.view',
            'sales.create',
            'sales.void',
            'orders.view',
            'orders.create',
            'orders.edit',
            'orders.export',
            'inventory.view',
            'inventory.adjust',
            'products.view',
            'products.edit',
            'products.export',
            'products.price.edit',
            'purchases.view',
            'purchases.create',
            'purchases.approve',
            'suppliers.view',
            'reports.view',
            'reports.sales.view',
            'reports.inventory.view',
            'payments.view',
            'stockcount.view',
            'stockcount.create',
            'stockcount.approve',
            'users.view',
            'auditlogs.view',
            'sync.view',
            'customers.edit',
            'customers.delete',
        ];
        $manager->syncPermissions($managerPermissions);

        // Create Store Keeper Role
        $storeKeeper = Role::firstOrCreate(['name' => 'Store Keeper']);
        $storeKeeperPermissions = [
            'dashboard.view',
            'inventory.view',
            'inventory.create',
            'inventory.edit',
            'inventory.adjust',
            'products.view.own',
            'purchases.view',
            'purchases.create',
            'purchases.edit',
            'suppliers.view',
            'suppliers.create',
            'suppliers.edit',
            'stockcount.view',
            'stockcount.create',
            'reports.inventory.view',
            'receipts.print',

            // Allow Store Keeper to preview/print orders they created today from Order edit page
            'orders.view.own',
            'orders.edit.own',
        ];
        $storeKeeper->syncPermissions($storeKeeperPermissions);

        // Create Cashier Role
        $cashier = Role::firstOrCreate(['name' => 'Cashier']);
        $cashierPermissions = [
            'dashboard.view.basic',
            'sales.create',
            'orders.view.own',
            'orders.create',
            'orders.edit.own',
            'payments.create',
            'products.view.own',
            'tables.view',
            'tables.manage',
            'receipts.print',
            'customer_tabs.create',
            'customer_tabs.edit',
            'customer_tabs.close',
        ];
        $cashier->syncPermissions($cashierPermissions);

        $this->command->info('✅ Roles seeded successfully.');
    }
}
