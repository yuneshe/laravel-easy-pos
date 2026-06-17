- [ ] Update Store Keeper role permissions
  - [x] (Initial) Edit database/seeders/RoleSeeder.php to add `orders.view` and `orders.edit` to Store Keeper permissions
  - [x] Run seeder to apply changes
  - [x] Verified Store Keeper can open `/admin/orders/{id}/edit` and Preview/Print works

- [ ] Restrict Cashier + Store Keeper to only “their own orders created today”
  - [x] Add `orders.created_by` column migration
  - [x] Set `created_by` in app/Livewire/Cart.php::checkout()
  - [x] Update app/Filament/Resources/OrderResource.php authorization to use `created_by` + “today”
  - [x] Update Store Keeper permissions to use `orders.view.own` + `orders.edit.own`
  - [ ] Run migrations + reseed and verify UI access for each role

- [ ] Add Inventory management tab (single warehouse)
  - [x] Create inventory DB tables + models
    - [x] `database/migrations/*create_inventory_movements_table.php` + `app/Models/InventoryMovement.php`
    - [x] `database/migrations/*create_stock_counts_table.php` + `app/Models/StockCount.php`
  - [x] Add Filament Inventory management page + UI skeleton
    - [x] `app/Filament/Pages/InventoryManagement.php`
    - [x] `resources/views/filament/pages/inventory-management.blade.php` (tabs/sections + ledger-based “System Current Stock” column)
  - [x] Add suitable “title” attributes for Filament UI
    - [x] `InventoryMovement` title: `[Product Name] - [Type] (#ID)`
    - [x] `StockCount` title: `Count #ID - [Product Name] - [yyyy-mm-dd]`
  - [ ] Implement Stock In / Adjust Stock forms to create `inventory_movements` and update product system quantity (admin-only)
  - [ ] Implement Variance Report to show `stock_counts` with variance filters (by product/date)
  - [x] Wire permissions into Inventory page behavior (admin-only UI actions; others read-only; page still gated by `inventory.view`)

