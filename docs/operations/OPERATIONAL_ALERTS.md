# Operational Alerts

## Read paths (no alert generation)

These endpoints aggregate existing notifications only and must not call `syncOperationalAlerts()`:

- `GET /api/notifications/badges`
- `GET /api/notifications/unread-count`
- `GET /api/notifications`
- `GET /api/dashboard` (and the web dashboard summary)

## Immediate (domain-triggered) alerts

Created when the business condition changes:

| Condition | Trigger | Cleared when |
|-----------|---------|--------------|
| Low / critical stock | Inventory stock-out | Stock-in restores levels (immediate + reconcile) |
| Mortality threshold / spike | Mortality record create | Remains historical (incident) |
| Environmental out of range | Farm observation create | Remains historical (incident) |
| Visitor check-in / failed sanitation | Visitor check-in | Remains historical; overstay clears on checkout |
| Pending approvals | User registration | Approve / reject |

## Scheduled (time / absence) alerts

Reconciled by `php artisan riamel:sync-operational-alerts`:

| Condition | Notes | Cleared when |
|-----------|-------|--------------|
| Missing daily feed | Active batches without feed today | Feed recorded for that date |
| Batch reminders (flockmen) | Same missing-feed window | Feed recorded for that date |
| Missing medicine (3-day gap) | Growing batches age ≥ 3 | Medicine in last 3 days |
| Missing environmental record | Active batches without observation today | Observation recorded for that date |
| Harvest age | Batch age ≥ configured harvest days | Batch harvested or closed |
| Inventory expiry (30/14/7 days) | Items with `expires_at` | Window ends / item updated |
| Visitor overstay | Checked-in past `visitor_max_hours` | Visitor checkout |

Resolution archives active alerts (`archived_at`) without deleting history. Archived alerts are excluded from unread badges. Listing with `status=archived` still shows them.

## Authoritative timezone

Operational “today”, overstay cutoffs, medicine windows, and expiry day counts use **`FarmSetting.timezone`** (default `Asia/Manila` outside tests).

Verify with Settings → farm timezone. Application `config/app.php` timezone may differ; alert math follows the farm setting.

## Local development

```bash
# Recommended — Laravel scheduler loop (stops with Ctrl+C)
php artisan schedule:work

# Manual reconciliation anytime
php artisan riamel:sync-operational-alerts

# Confirm registration (every 15 minutes)
php artisan schedule:list
```

Windows alternative (development only, not production infrastructure): run `php artisan schedule:work` in a dedicated terminal, or invoke `php artisan schedule:run` once per minute from a local Task Scheduler entry if you prefer. Prefer `schedule:work` for day-to-day development.

Expected freshness window: up to **15 minutes** for time-based alerts if only the scheduler runs. Domain clears (feed, stock-in, checkout, etc.) resolve immediately.

### Scheduler health checks

```bash
php artisan schedule:list
php artisan riamel:sync-operational-alerts
php artisan riamel:sync-operational-alerts   # second run must not duplicate active alerts
```

Logs: `storage/logs/laravel.log` (no tokens/passwords; failures are reported without payloads).

### If alerts look stale

1. Confirm `schedule:work` (dev) or host cron → `schedule:run` (prod) is running.
2. Run `php artisan riamel:sync-operational-alerts` manually.
3. Confirm farm timezone and that the clearing record exists for the expected date.
4. Check `storage/logs/laravel.log` for rule failures.

## Production Linux / hosting

Do not run a busy loop. Configure the host to invoke Laravel’s scheduler every minute:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

`riamel:sync-operational-alerts` is registered every **15 minutes** with `withoutOverlapping` plus a command-level cache lock.

Database must be reachable; farm timezone should match operational locale.

## Legacy sync: `mortality_photos`

Standalone `mortality_photos` sync items are **rejected** with a deterministic per-item validation error. Include photos on the all-in-one `mortality` push. Mixed sync batches continue processing other items (HTTP 207 when partial errors).

## Related

See also deployment notes in this file for scheduler operation. Heavy-load testing is out of scope for this phase.
