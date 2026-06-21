# Audit Log Implementation Plan

## Overview
Create an audit log system to track all CRUD actions by users on:
- Orders
- Products
- Inventory (movements/adjustments)
- Customers

## 1. Database Migration
**File:** `database/migrations/2026_06_19_100000_create_audit_logs_table.php`

```php
Schema::create('audit_logs', function (Blueprint $table) {
    $table->id();
    $table->string('user_type')->nullable(); // User model class
    $table->unsignedBigInteger('user_id')->nullable();
    $table->string('action'); // created, updated, deleted, viewed
    $table->string('entity_type'); // Order, Product, Customer, InventoryMovement
    $table->unsignedBigInteger('entity_id');
    $table->json('old_values')->nullable(); // Previous state
    $table->json('new_values')->nullable(); // New state
    $table->string('ip_address', 45)->nullable();
    $table->text('user_agent')->nullable();
    $table->timestamps();

    $table->index(['entity_type', 'entity_id']);
    $table->index(['user_id', 'user_type']);
    $table->index('created_at');
});
```

## 2. AuditLog Model
**File:** `app/Models/AuditLog.php`

- Relationships to User
- Scopes for filtering by entity type, user, date range
- Accessors for formatted old/new values

## 3. AuditService (Observer Pattern)
**File:** `app/Services/AuditService.php`

Methods:
- `log($entity, $action, $oldValues = null, $newValues = null)`
- `getLogsForEntity($entityType, $entityId)`
- `getLogsByUser($userId, $dateRange = null)`
- `getLogsByEntityType($entityType, $dateRange = null)`

## 4. Model Observers
Register observers in `AppServiceProvider` to automatically log:

- **Order observer:**
  - created: Log new order details
  - updated: Log changed fields (status, items, payments)
  - deleted: Log order before deletion

- **Product observer:**
  - created: Log new product
  - updated: Log price, quantity, status changes
  - deleted: Log product before deletion

- **Customer observer:**
  - created: Log new customer
  - updated: Log field changes
  - deleted: Log customer before deletion

- **InventoryMovement:**
  - created: Log stock adjustments

## 5. Filament Resource for Audit Logs
**File:** `app/Filament/Resources/AuditLogResource.php`

- List page with filters: entity type, user, date range, action
- Read-only view (no create/edit/delete)
- Columns: timestamp, user, action, entity, changes
- Accessible only to users with `auditlogs.view` permission

## 6. Navigation
Add to Filament sidebar under Reports or Settings for users with `auditlogs.view`.

## Implementation Order

1. Create migration (2026_06_19_100000_create_audit_logs_table.php)
2. Create AuditLog model
3. Create AuditService
4. Add Observers to models (Order, Product, Customer)
5. Create Filament AuditLogResource
6. Register in AppServiceProvider
7. Update RoleSeeder to ensure auditlogs.view is assigned to Owner/Manager

## Notes
- Use `class_basename($model)` for entity_type to keep it short (e.g., "App\Models\Order" -> "Order")
- Store user_type/user_id for multi-tenant scenarios
- JSON fields store serialized old/new values
- Consider adding soft deletes for audit logs if needed