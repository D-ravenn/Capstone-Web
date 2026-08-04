# Scheduler Deployment

Operational alert reconciliation depends on Laravel’s scheduler, not on users opening the dashboard or badges.

## Development

```bash
php artisan schedule:work
```

Stop with Ctrl+C. Alternatively run `php artisan riamel:sync-operational-alerts` after seeding or when verifying alert freshness.

Windows: use the same `schedule:work` terminal session. A local Task Scheduler entry that runs `php artisan schedule:run` every minute is optional and is not a substitute for production hosting cron.

## Production

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

Registered job: `riamel:sync-operational-alerts` every 15 minutes (`withoutOverlapping` + command lock).

## Verification

```bash
php artisan schedule:list
php artisan riamel:sync-operational-alerts
```

Details: [OPERATIONAL_ALERTS.md](./OPERATIONAL_ALERTS.md).
