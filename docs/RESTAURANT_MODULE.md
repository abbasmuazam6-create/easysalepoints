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
| Permissions | `restaurant-pos.*`, `restaurant-orders.*` (incl. `cancel`, `discount`), `restaurant-kitchen.view`, `restaurant-menu.*`, `restaurant-reports.view`, `restaurant-settings.*`. Given to super_admin and shop_admin only; turn them on for other roles in Admin > Roles. |

## Safety (why existing shops are not affected)

- **Only new tables**: `restaurant_menu_categories`, `restaurant_menu_items`, `restaurant_orders`, `restaurant_order_items`, `restaurant_token_counters`. No existing table or column is changed.
- **No changes** to `SaleController`, products, stock, sales, payments, ledgers or the fodder / auto-parts code.
- Every `/api/restaurant/*` endpoint refuses to work unless the selected shop's type is `restaurant`.
- The sidebar shows the restaurant menu only when the selected shop is a restaurant; every other shop gets exactly the old menu.
- Money is computed on the server: the client sends only item ids, quantities and a discount.
- Bills store a snapshot (name, price, cost), so menu edits never change old bills or reports.
- The seeder is insert-only (`firstOrCreate`, `syncWithoutDetaching`). **Do not run `RolePermissionSeeder` on live** (it re-syncs all roles).
- Rollback: `php artisan migrate:rollback --step=1` drops only the five new tables.

Restaurant orders do **not** write to `sales` / `payments` (decision D1 is still open). Restaurant numbers are in Restaurant > Reports, not in the old dashboard reports.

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

Recipes and ingredient stock, floor plan with merge/split tables, kitchen stations with separate printers, riders and delivery tracking, split payments, staff attendance and payroll, khata for restaurant customers, FBR/PRA integration, offline mode, online ordering.
