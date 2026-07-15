# Demo Data Summary

Totals measured after:

```powershell
php artisan migrate:fresh --force
php artisan db:seed --class=DemoDataSeeder --force
php scripts/demo_seed_counts.php
```

## Users

| Role | Count | Notes |
|------|------:|-------|
| Manager | 1 | Elena Vargas (`manager@riameldemo.test`) |
| Secretary | 1 | Marco Dela Peña (`secretary@riameldemo.test`) |
| Flockmen (field demo) | 11 | `flockman01`–`flockman11@riameldemo.test` |
| Approval subject users | 3 | pending / approved / rejected registration demos |
| **Total users** | **16** | |

## Poultry houses

| Status / use | Count |
|--------------|------:|
| Total houses | 5 |
| Growing (one batch each) | 3 |
| Available (empty Active) | 1 |
| Maintenance | 1 |

## Batches

| Status | Count |
|--------|------:|
| Growing | 3 |
| Harvested | 4 |
| Closed | 1 |
| **Total** | **8** |
| Sum of `bird_count` | 79,700 |
| Growing `current_population` | 29,970 |
| Total mortality deaths | 2,154 |

## Inventory & ops records

| Metric | Count |
|--------|------:|
| Inventory items | 10 |
| Low-stock items | 2 |
| Negative stock | 0 |
| Feed records | 75 |
| Medicine records | 26 |
| Mortality records | 75 |
| Environmental observations | 75 |
| Mortality analyses | 3 |
| Weight records | 6 |

## Visitors & compliance

| Metric | Count |
|--------|------:|
| Visitors | 30 |
| With signature files | 30 |
| Notifications | 8 |
| Approval requests | 3 |

## Finance (`financial_transactions`)

| Metric | Amount / count |
|--------|----------------|
| Transactions | 64 |
| Total revenue | ₱4,572,000.00 |
| Total expenses | ₱3,926,340.00 |
| Net income | ₱645,660.00 |
| Approx. margin | 14.1% |

All financial figures are stored transaction rows (Vitarich/manure revenue; feed/labor/medicine/utilities/maintenance/other expenses).

## Notes

- One Growing batch per house.
- Feed/medicine use `InventoryStockService` stock movements.
- Visitors use `Visitor::nextQrCode()` plus signature paths.
- Relative dates depend on seed day; money totals and most structural counts are fixed for this seeder version.
