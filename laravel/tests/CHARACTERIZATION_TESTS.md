# Characterization tests (Phase 0)

These tests **record what the live code does today** for sales on Feed & Fodder and
Auto Parts shops. They change no application code. If one fails after a future
change, behavior for live clients has changed and that must be a deliberate decision.

## One-time setup

1. Create a **separate** test database (never the real one):

   ```sql
   CREATE DATABASE easysalepoints_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

2. Make sure the MySQL user in your `.env` (`DB_USERNAME` / `DB_PASSWORD`) can use it.
   Host, username and password come from `.env`; the database name is forced to
   `easysalepoints_test` by `phpunit.mysql.xml`.

## Run

From the `laravel/` folder:

```bash
php artisan config:clear
vendor/bin/phpunit -c phpunit.mysql.xml
```

(`php artisan test --configuration=phpunit.mysql.xml` should also work.)

A plain `php artisan test` still uses the default SQLite config; these tests are
**skipped** there, so nothing else changes.

## Safety

- The tests rebuild the database (`migrate:fresh`) before running.
- They refuse to run unless the database name ends in `_test`.
- They only run on MySQL/MariaDB.

## What is covered

| File | Covers |
|---|---|
| `FodderSaleTest` | Bags/Kg deduction, `stock_quantity` mirroring, no FIFO batches, item units and cost fallback, invoice and payment rows, oversell rejection, delete restores stock, credit sale balance |
| `AutoPartsSaleTest` | FIFO oldest-first across batches, weighted-average cost, oversell rejection, delete restores stock as a new batch, payment row left in place (known quirk) |
| `SaleRulesTest` | Walk-in must pay in full, no overpayment, validation, invoice numbering (1001, 1002), cross-shop isolation, hold / list / delete-hold |

## If a test fails

1. Do **not** change application code to make it pass.
2. Read the failure message. Two likely causes:
   - **A fixture problem** (a column my fixtures assumed is nullable/exists, for example
     `stock_movements.location_id`, `shops.owner_id`, `products.unit_1`). Tell me the SQL error and I will fix the fixture.
   - **A real difference** between what I read and what the live code does. That is exactly
     what these tests are for. Send me the output.

## Assumptions I could not verify (I could not run PHP)

- Several columns added by later migrations are nullable or have defaults.
- `Sanctum::actingAs()` with an `X-Shop-Id` header resolves the acting shop as in `ResolveActingShop`.
- Money columns accept the whole-number test values.
