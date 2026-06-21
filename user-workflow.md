# User Workflow (How to Use the App)

This document explains how a user can work with **Laravel Easy POS** features through the Filament admin panel and the built-in **Point of Sale (POS)** screen.

> The exact buttons/menus you see depend on your **role & permissions** (Spatie permissions). If an action is missing, your account likely does not have the required permission.

---

## 1) Start a Sale (Point Of Sale)

### Navigate
- Open **Point Of Sale** (POS) from the Filament sidebar.

### Add products
You have two ways to add products to the cart:

**A. Barcode add**
1. Use **Barcode Scan** panel.
2. Enter/scan the product barcode into the input.
3. Click the action that adds it to the cart.

Rules:
- If the barcode does not match a product, you’ll see an error.
- If stock is insufficient, you’ll see **Product Is Out of Stock!**

**B. Search products and add**
1. Use **Product Search** panel.
2. Type part of the product name.
3. Select a product and add it to the cart.

### Choose a customer
1. Use **Customer Search** panel.
2. Type customer name or phone.
3. Select the correct customer.

Notes:
- If a customer is not selected, checkout will block and ask you to select one.
- The chosen customer is stored in session during the workflow.

### Cart behavior
- The cart displays the current items and quantities.
- Cart totals are calculated during checkout.

### Checkout
1. Click **Checkout** in the cart.
2. The system will:
   - Create an **Order**.
   - Create **Order Items** for each cart product.
   - Reduce product stock quantities.
   - Clear the cart.
3. You are redirected to **Orders → Edit** for the new order.

### Payment + receipt summary (what you’ll see after checkout)
On the order edit/preview/print area, the receipt will include:
- **Grand Total**
- **Net Paid** (split by payment method, e.g. **Momo** and **Cash**)
- **Balance** (amount remaining, if any)

These values should be visible on both:
- **Order Preview**
- **Receipt / Print output**

---

## 2) Manage Orders

### Navigate
- Open **Orders** from the Filament sidebar.

### View / search / filter
- The Orders list shows:
  - ID
  - Customer Name
  - Total Price
  - Created At
- Use the filter **From Date / To Date** to limit results.

### Edit an order
- If your permissions allow editing, open the row action **Edit**.
- Editing is allowed by your role rules (for your own orders vs all orders depending on permissions).

### Export orders (CSV)
- If your permissions allow **orders.export** (or your role is Owner/Manager), you can use the export bulk action.

---

## 3) Manage Products

### Navigate
- Open **Products** from the Filament sidebar.

### Create a product
- Use the **Create** button (if visible to your role).
- Fill:
  - Name
  - Barcode
  - Price
  - Quantity
  - Tax (%)
  - Image (optional)
  - Status (Active toggle)

### Edit products
- Use **Edit** action on a product row (visible based on permissions).

### Delete products
- Deletion visibility depends on permissions.

### Export products (CSV)
- If you have export permission (or Owner/Manager role), use export bulk action.

---

## 4) Manage Customers

### Navigate
- Open **Customers** from the Filament sidebar.

### Create or edit a customer
- Use **Edit** action on a customer row.
- Fields:
  - First Name, Last Name
  - Email
  - Phone
  - Address
  - Avatar image (optional)

### View customer orders
- Customers include an **Orders** relation manager (see the Orders tab/section inside the customer resource).

### Delete customers
- Deletion visibility depends on permissions.

---

## 5) Inventory Management (Stock overview + stock in/adjustment + variance)

### Navigate
- Open **Inventory management** from the Filament sidebar.

### Inventory Overview (read)
- This table shows **System Current Stock** per product.
- Current stock is computed from ledger movements (**inventory_movements**), not from **Product.quantity**.

### Stock In / Receive (write)
- If your role allows inventory write permissions, you will see:
  - **+ Create Stock In**
- Otherwise, you’ll see a read-only message.

### Adjust Stock (write)
- If your role allows inventory write permissions, you will see:
  - **+ Create Adjustment**
- Otherwise, you’ll see a read-only message.

Adjustment note:
- Use the movement type **adjustment**.
- The UI message indicates use **+quantity** to increase and **-quantity** to decrease.

### Variance Report (read-only)
- Inventory page shows recent stock counts (from **stock_counts**) including:
  - System Qty
  - Counted Qty
  - Variance
- This section is **read-only**.

---

## 6) Inventory Movements (Ledger)

### Navigate
- Open **Inventory Movements** from Filament.

### Create a movement
- If visible to your role, click **Add Movement**.
- Movement wizard steps:
  1. **Movement**
     - Type: inbound / outbound / adjustment
     - Product
     - Quantity
     - Reason
  2. **Meta**
     - created_by is auto-filled
     - created_at is set (disabled)

### View movement details
- Use **View** action.

### Edit movement
- If your permissions allow, the **Edit** action appears.

### Export (CSV)
- If export is enabled for your role, bulk export is available.

---

## 7) Stock Count (Variance inputs)

### Navigate
- Open **Stock Counts**.

### Add a stock count
- If visible, click **Add Stock Count**.
- Fields:
  - Product
  - Counted Quantity
  - Reason / Notes
  - counted_by and counted_at are set automatically

### Permissions behavior
- Access is restricted by permissions:
  - Users can typically view their own today counts (and create depending on permission).

---

## 8) Settings (Sync + Backups)

### Navigate
- Open **Settings**.

### Update site settings
You can edit:
- Site name, email, description
- Currency symbol
- Sync settings:
  - Enable Sync (true/false)
  - Sync Server URL
  - API Key

Click **Save**.

### Test synchronization
- If your role is **Owner** or **Manager**, you can click **Test Sync**.

### Sync now
- If your role is **Owner** or **Manager**, you can click **Sync Now**.

### Backup & Restore (Owner/Manager)
You can manage backups in:
- `storage/app/backups/`

Actions:
- **Create Backup**: exports orders, products, and settings into a JSON file.
- **Refresh List**: reloads available backup files.
- **Restore**: restores products and settings from a selected backup.

---

## 9) Role-based access (quick reference)

- **Orders**:
  - Some roles may see only their own orders (and in some cases only today) while others can see all.
- **Inventory management**:
  - `inventory.view` controls read access.
  - `inventory.create` / `inventory.edit` / `inventory.adjust` control whether you see stock in/adjustment actions.
- **Owner/Manager**:
  - Full capabilities for settings sync and backup/restore.

---

## Common workflow examples

### Example A: Cashier making a sale
1. POS → scan/search → add items to cart.
2. POS → pick customer.
3. POS → checkout.
4. Orders → edit/preview the new order (if allowed by permissions).

### Example B: Store keeper updating inventory
1. Inventory management → create stock in / adjustment.
2. Optionally review ledger in Inventory Movements.
3. Optionally add Stock Count entries for variance reporting.

### Example C: Owner/Manager maintaining system
1. Settings → configure sync.
2. Settings → test sync and sync now.
3. Settings → create backup before changes.
4. Settings → restore from backups if needed.

