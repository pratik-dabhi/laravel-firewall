# Upgrade Guide

## 3.1 to 3.2

No breaking changes to routes, route names, the gate or the middleware. Estimated time: 5 minutes.

1. Update the package and run the migration (two optional indexes on the log table):

   ```bash
   composer update pratik-dabhi/laravel-firewall
   php artisan migrate
   ```

   If you published the migrations earlier, publish again first:
   `php artisan vendor:publish --tag=firewall-migrations`.
   On a very large `firewall_logs` table, run it in a quiet period. The dashboard works without
   the indexes, only slower on big tables.

2. **The dashboard has a new design by default.** Everything you could do before still works, and
   the rules table now lives on its own page, `/firewall/rules`. To keep the old dashboard for now:

   ```env
   FIREWALL_DASHBOARD_DESIGN=classic
   ```

   `classic` is deprecated and will be removed in 4.0.

3. **Published views.** If you published the views with `--tag=firewall-views`, your copies are still
   used by `classic` and are not used for the pages of the new design. To customise the new design,
   use the language file (step 5) and the CSS custom properties (`--fw-*`) in `firewall.css`: publish
   the assets (step 4), then edit `public/vendor/firewall/firewall.css`, which takes precedence.

4. **Content Security Policy.** The dashboard loads `firewall.css` and `firewall.js` from
   `/firewall/assets/...` on your own domain and uses no inline script or style. If your policy needs a
   nonce, register it in a service provider:

   ```php
   use PratikDabhi\Firewall\Support\Dashboard;

   Dashboard::nonceUsing(fn () => app(\Vite::class)->cspNonce());
   ```

   To serve the files from `public/` instead, run `php artisan vendor:publish --tag=firewall-assets`.

5. **Translations.** Publish them with `php artisan vendor:publish --tag=firewall-lang` and edit
   `lang/vendor/firewall/en/dashboard.php`, or add another language folder next to it.

6. Review the new **System** page. It lists setup checks, for example when proxy headers are ignored,
   when pruning has not run, or when the `viewFirewall` gate lets guests in.

7. Adding a blacklist or CIDR rule that matches your own address now asks for a confirmation in the
   new dashboard. The artisan commands are unchanged.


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
