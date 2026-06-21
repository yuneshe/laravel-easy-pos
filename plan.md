# Permissions & Role Access Explanation (Current Implementation)

This document explains how role permissions currently affect access to the key Filament areas:
- Orders (list/edit/preview/print)
- Inventory management page (Stock In / Adjust / Variance)
- Dashboard stats (SalesOverview widget)

## Roles (Spatie)
The app uses **Spatie permissions**. Roles are seeded in `database/seeders/RoleSeeder.php`.

- **Owner**
  - Full access: `Permission::all()`
- **Manager**
  - Has broad access including:
    - `orders.view`, `orders.create`, `orders.edit`
    - `inventory.view`, `inventory.create`, `inventory.edit`, `inventory.adjust`
    - `reports.inventory.view`, `stockcount.*`, etc.
- **Store Keeper**
  - Inventory: can view & write
    - `inventory.view`
    - `inventory.create`
    - `inventory.edit`
    - `inventory.adjust`
  - Orders: restricted to *own orders created today* for view/edit actions
    - `orders.view.own`
    - `orders.edit.own`
- **Cashier**
  - Orders: restricted to *own orders created today* for view/edit actions
    - `orders.view.own`
    - `orders.edit.own`
  - Inventory: can access inventory pages via `inventory.view` permission
    - `inventory.view` (added to allow access to Inventory Management page)

## Orders Access Rules (Filament)
Implemented in `app/Filament/Resources/OrderResource.php`.

### 1) Visibility (who can see the Orders page)
- **User has `orders.view`** → can view all orders
- Otherwise if user has (`orders.view.own` or `orders.edit.own`) → can view only own orders created today
- If neither applies → no access to list

### 2) Row-level authorization (who can open/operate on an order)
- **`canView($record)`**
  - `orders.view` → view any record
  - `orders.view.own` + record is **today** and `created_by == auth()->id()` → view
- **`canEdit($record)`**
  - `orders.edit` → edit any record
  - `orders.edit.own` + record is **today** and `created_by == auth()->id()` → edit
  - If the user can only view their own orders, opening the edit page is still permitted for “preview/print” style actions (based on `orders.view.own` + today + own)

### 3) Index query scoping (prevents seeing other users’ orders)
- **`orders.view` present** → index shows last unrestricted set (table filters still apply)
- **Restricted user** (`orders.view.own` or `orders.edit.own`) → index includes only:
  - `whereDate(created_at, today)`
  - `where(created_by, auth()->id())`
- **No permission** → index returns none (`whereRaw('1 = 0')`)

## Dashboard Stats Access (Filament Widget)
Implemented in `app/Filament/Widgets/SalesOverview.php`.

### Orders Count & Income
- **If user has `orders.view`**:
  - Orders Count and Income show **last 30 days** (global)
- **If user does NOT have `orders.view`** (restricted roles):
  - Orders Count and Income show only **today’s own orders**
  - based on:
    - `whereDate(created_at, today)`
    - `where(created_by, auth()->id())`

### Customers Count
- Currently remains based on customer creation in the last 30 days (not restricted by orders permissions).

## Inventory Management Page Access
Implemented via:
- `app/Filament/Pages/InventoryManagement.php` (page visibility)
- `resources/views/filament/pages/inventory-management.blade.php` (UI gating)

### Page visibility
- Users must have **`inventory.view`** to see the Inventory Management page.

### Write vs read-only sections
- UI write sections are shown only if user has:
  - `inventory.create` / `inventory.edit` / `inventory.adjust`
- Users with only `inventory.view` see read-only inventory screens (no create/adjust forms or submit buttons).

## Current Testing Status
- No manual UI verification steps were completed after these permission changes.
- Permission logic was updated directly in code to address runtime errors and to align with the existing orders restriction model.

## Completed Tasks

- [x] Fix EditAction class not found (added import from `Filament\Actions`)
- [x] Add View page for InventoryMovement CRUD
- [x] Add ViewAction to table actions
- [x] Fix Wizard class not found (moved import to `Filament\Schemas\Components`)
- [x] Add CreateAction button in table header with permission check
- [x] Allow Cashier role to access inventory pages (added `inventory.view` permission to RoleSeeder)
- [x] Hide export/edit buttons for non-admin users in OrderResource
- [x] Hide export/edit buttons for non-admin users in ProductResource
- [x] Hide export/edit buttons for non-admin users in CustomerResource
- [x] Hide Import Products and Export buttons for non-admin users in ListProducts
- [x] Hide Export button for non-admin users in ListOrders
- [x] Add backup restore functionality to Settings page (admin only)
- [x] Display storage path (storage/app/backups/) in Settings backup section
