# Riamel Demo Data Guide

Deterministic demo dataset for local/testing demonstrations, screenshots, web/mobile smoke tests, and capstone walkthroughs.

## Purpose

Populate every major Riamel module with believable farm operations data:

- users and role assignments
- poultry houses and batches
- inventory + stock movements
- feed, medicine, mortality, environmental logs
- AI mortality advisory samples
- visitors with QR + signatures
- notifications and approval requests
- finance transactions and weight samples

## Safety warning

- Demo seeding is **blocked outside `local` and `testing`**.
- Prefer a disposable local database.
- `php artisan migrate:fresh` **deletes all local database data**.
- Demo password `Password123!` is for local demos only — never use it in production.
- Do not commit real farm credentials or personal data.

## Environment restriction

`DemoDataSeeder` throws:

`Demo data may only be seeded in local or testing environments.`

when `APP_ENV` is not `local` or `testing`.

## Demo credentials

Shared password for all accounts: **`Password123!`**

| Role | Name | Email |
|------|------|-------|
| Farm Manager | Elena Vargas | manager@riameldemo.test |
| Secretary | Marco Dela Peña | secretary@riameldemo.test |
| Flockman | Andres Cruz … Kevin Dela Cruz | flockman01@riameldemo.test … flockman11@riameldemo.test |

Approval-demo accounts also exist (`pending.flockman@`, `approved.flockman@`, `rejected.flockman@`) for registration-request screens.

## Commands

```powershell
cd C:\laragon\www\riamel-poultry
php artisan optimize:clear
php artisan migrate:fresh --force
php artisan db:seed --class=DemoDataSeeder --force
php artisan storage:link
php artisan test --filter=DemoDataSeederTest
```

Optional count check:

```powershell
php scripts/demo_seed_counts.php
```

## How to reset

```powershell
php artisan migrate:fresh --force
php artisan db:seed --class=DemoDataSeeder --force
```

Or wipe with `php artisan farm:clear-data --force` then reseed (clears users too).

## How to run only the demo seeder

```powershell
php artisan db:seed --class=DemoDataSeeder
```

`DatabaseSeeder` does **not** run the demo package automatically.

## How to disable demo seeding

- Do nothing: keep using `php artisan db:seed` (defaults only farm settings).
- Do not call `DemoDataSeeder` in production deploy scripts.
- Leave `APP_ENV=production` so the seeder refuses to run even if invoked.

## Screenshot checklist

1. Login as manager / secretary.
2. Dashboard Overview KPIs and charts with non-zero values.
3. Poultry Houses: occupied, available, maintenance.
4. Batches: growing + historical harvested/closed.
5. Inventory low-stock badges and transaction history.
6. Feed / medicine / mortality / environmental lists.
7. AI Advisory analyses with disclaimer text.
8. Visitors QR detail with signature preview.
9. Notifications inbox (read + unread mix).
10. Users approval queue (pending registration).
11. Finance monthly income/expense chart.
12. Reports PDF/CSV preview pages.

See also [DEMO_DATA_SUMMARY.md](DEMO_DATA_SUMMARY.md).
