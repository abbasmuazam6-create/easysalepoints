# Restaurant module (release 1)

Branch: `restaurant-module` (built on top of `deploy-mysql`). `deploy-mysql` is untouched and stays the backup.

## What is included

| Area | What it does |
|---|---|
| Shop type | New `restaurant` shop type (insert-only seeder). Create a shop of this type in Admin > Shops. |
| Restaurant POS | Menu grid by category (photos, Urdu names, sold-out). Dine-in (tables), takeaway and delivery. Kitchen notes per item. Discount. Running (unpaid) orders can be reopened, extended and paid later. |
| Tokens | Daily token number per shop (001, 002 ... resets every day). Atomic (row lock), configurable prefix and digits. Printed large on bill and KOT. |
| Printing | 80 mm / 58 mm bill and KOT through the browser print dialog (any Windows thermal printer). Copies 0–3 per print, cashier may change them if allowed. Reprints are marked DUPLICATE / REPRINT and audited. English, Urdu or both. Logo, header, footer, payment text (e.g. Raast ID). |
| Payments | Cash (with change), Easypaisa, JazzCash, Raast QR, Card, plus any custom method. Methods are data per shop; a transaction reference can be required per method. |
| Kitchen screen | Live KOT queue (refreshes every 15 s), "Food Ready" and "Served". Orders older than 20 minutes are highlighted. |
| Menu | Categories (colour, Urdu), items with sale price, cost price (margin shown), unit, sold-by-weight (fish per kg), availability, photo upload. Starter BBQ & karahi menu for an empty shop. |
| Reports & profit | Sales, discounts, service charge, tax, food cost, expenses (from the existing Expenses module), gross and net profit, payment-method collection, day-end cash check, top items, by order type, by cashier. |
| Settings | Everything above is configurable in Settings > Restaurant. Stored as one JSON row in the existing `shop_settings` table. |
| Udhaar (khata) | "Udhaar" in the POS pay screen puts the whole bill on a customer's khata. It creates a normal credit `sales` row (no items, no stock) and raises the customer balance, so **Customers › Receipts** and the ledger take full or partial payments as usual. Cancelling the bill in Restaurant › Orders reverses it (refused if a payment was already received). Customer Receipts cannot edit or delete these bills. |
| Customers / Suppliers | The existing general Customers (list, ledger, receipts) and Suppliers modules are in the restaurant menu. |
| Staff & Payroll | General module (any shop type). **Staff list** with editable staff types, photo, CNIC, salary, and an optional app login (username + password) for the future staff / rider app (`POST /api/staff-app/login`; the web email login is unchanged). **Attendance**: daily sheet (present / absent / half day / leave / off, check-in/out) and a monthly grid. **Salaries**: generate one slip per staff per month (never twice), attendance deduction only when enabled in Salaries › Settings (absent, half day, extra leaves, day rate rules), advances deducted automatically (optional), bonus / other deduction, full or partial payment, printable pay slip. Advances and salary payments are added to Expenses so profit stays correct. |
| Inventory (general) | **Stock Items** (raw materials with group, unit, decimal stock, low-stock alert, average cost, opening stock, use, wastage with reason, corrections). **Stock-In**: a supplier bill with decimal quantities; it is saved as a normal `purchases` row, so **Supplier Bills** (existing Purchases list) takes full / half payments and the supplier ledger updates exactly as today. Unpaid part goes on the supplier khata. **History & Wastage** with wastage by reason. **Recipes**: per menu item (Menu › mortar icon), ingredients deducted when a bill is paid and put back when it is cancelled; the item's cost price follows the recipe. Wastage is subtracted in Reports › Net profit. |
| Permissions | `restaurant-pos.*`, `restaurant-orders.*` (incl. `cancel`, `discount`), `restaurant-kitchen.view`, `restaurant-menu.*`, `restaurant-reports.view`, `restaurant-settings.*`, `staff.*`, `staff-attendance.*`, `staff-salaries.*` (`pay`), `staff-settings.edit`, `inventory.view/edit`, `inventory-stock-in.create/delete`, `inventory-recipes.edit`. New roles **Waiter**, **Kitchen**, **Rider** are created if missing. Permissions are given to super_admin and shop_admin only; turn them on for other roles in Admin > Roles. |

## Adding a new shop type later (reuse)

The Staff, Inventory, Customers / Suppliers and Expenses modules are general. For a new shop type:
1. Add the type (seeder or Admin › Shop Types) with its slug.
2. Optional: add a preset for that slug in `laravel/config/inventory.php` (groups, units, wastage reasons, starter items). Without one, the `default` preset is used.
3. In `AppSidebar.vue`, give the type a menu that includes `INVENTORY_MENU_ITEM` and the staff menu, like `RESTAURANT_MENU_ITEMS`.
Recipes can be attached to any module's items by adding its owner to `InventoryController::RECIPE_OWNERS`.

## Safety (why existing shops are not affected)

- **Only new tables** (`restaurant_*`, `staff_*`) and **one new nullable column** `users.username`. No existing column is changed.
- The only edits to existing code paths are guards that are a no-op for every existing record: `CustomerReceiptController` refuses edit/delete of restaurant udhaar bills, and `PurchaseController` refuses edit/delete/restore of Inventory stock-in bills (paying them still works).
- **No changes** to `SaleController`, products, stock, sales, payments, ledgers or the fodder / auto-parts code.
- Every `/api/restaurant/*` endpoint refuses to work unless the selected shop's type is `restaurant`.
- The sidebar shows the restaurant menu only when the selected shop is a restaurant; every other shop gets exactly the old menu.
- Money is computed on the server: the client sends only item ids, quantities and a discount.
- Bills store a snapshot (name, price, cost), so menu edits never change old bills or reports.
- The seeder is insert-only (`firstOrCreate`, `syncWithoutDetaching`). **Do not run `RolePermissionSeeder` on live** (it re-syncs all roles).
- Rollback: `php artisan migrate:rollback --step=4` drops only the new tables and the `username` column.

Paid restaurant orders do **not** write to `sales` / `payments`; only udhaar bills create a `sales` row (so Customer Receipts works). Restaurant numbers are in Restaurant > Reports, not in the old dashboard reports.

## Setup on your laptop (Laragon)

```bat
cd "C:\Muazam\Laptop data\easyshop-pos"
git fetch origin
git checkout restaurant-module

cd laravel
php artisan config:clear
php artisan migrate
php artisan db:seed --class=RestaurantModuleSeeder
php artisan storage:link

REM tests: the 20 old ones must still pass, plus the new restaurant ones
php vendor/bin/phpunit -c phpunit.mysql.xml

cd ..\frontend
npm install
npm run build
npm run dev
```

Then: Admin > Shops > Add shop, type **Restaurant** (e.g. "Jan Kabab & Restaurant – Branch 2"). Switch to that shop, open **Menu & Items** and click **Load starter menu** (or add your own). Set Settings > Restaurant (tables, tax, copies, payment methods). Use **Restaurant POS**.

## Deploying to live (only after local testing)

1. Back up the live database.
2. Merge the pull request into `main`, deploy, then run on the server:
   `php artisan migrate --force` and `php artisan db:seed --class=RestaurantModuleSeeder --force`.
3. Check a fodder shop: POS, a sale, reports — they must look and behave exactly as before.

## Not in release 1 (next steps)

 floor plan with merge/split tables, kitchen stations with separate printers, riders and delivery tracking, split payments, FBR/PRA integration, offline mode, online ordering.
