# Upgrade Guide

## 3.0 to 3.1

No breaking changes. Estimated time: 5 minutes.

1. Update the package:

   ```bash
   composer update pratik-dabhi/laravel-firewall
   ```

2. Run the new migrations. They are additive and nullable:

   ```bash
   php artisan migrate
   ```

   If you published the migrations earlier, publish again first:
   `php artisan vendor:publish --tag=firewall-migrations`.

   `firewall_logs` gains `reason`, `rule`, `country_code`, `rule_id`. `firewall_rules` gains `expires_at`.
   On a very large `firewall_logs` table, run the migration in a quiet period because adding
   indexes can lock the table on some databases.

   Until you migrate, the firewall keeps working: log rows are written with the old columns.

3. Schedule log pruning (optional but recommended):

   ```php
   use Illuminate\Support\Facades\Schedule;

   Schedule::command('firewall:prune')->daily();
   ```

   Nothing is deleted unless this runs. The default retention is 30 days (`FIREWALL_LOG_RETENTION_DAYS`).

4. Review behaviour changes:

   - **Log throttle is on by default.** At most one log row per IP and reason per 60 seconds.
     Every block still fires `AttackDetected` and is counted on the dashboard. Set
     `logging.throttle.enabled` to `false` for the 3.0 behaviour.
   - **GeoIP** skips all private and reserved addresses (including `172.16.0.0/12` and IPv6) and
     remembers failed lookups for 30 minutes. If you bound your own `GeoIPServiceInterface`, nothing changes for you.
   - Log write failures are reported through `report()` instead of failing the request.

5. Optional: publish the config to see the new keys (`geoip`, `bots`, `bots_allow`,
   `logging.retention_days`, `logging.throttle`, `logging.queue`, `rate_limit.key_prefix`).

No changes are needed to custom rules, listeners or routes.
