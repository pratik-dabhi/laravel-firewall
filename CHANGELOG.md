# Changelog

All notable changes to `laravel-firewall` will be documented in this file.

## v3.2.0 - 2026-12-17

No breaking changes to routes, the gate or the middleware. **The dashboard looks different by default.** Set `FIREWALL_DASHBOARD_DESIGN=classic` to keep the old one. See UPGRADE.md.

### Added
- A redesigned dashboard with light and dark themes, a sidebar, and four pages: Overview, Logs, Rules and System.
- Overview: blocks today with the change against yesterday, the last 7 days, active and expiring rules, the top reason, a 24-hour chart, blocks by reason, recent blocks with a one-click "Block IP", and setup checks.
- Logs: filters for IP, action, reason, country and dates shown as removable chips, 25, 50 or 100 per page, row details (full path, user agent, matched rule), and Block, Allow and Copy actions that notice when a rule already covers the IP.
- Rules (`/firewall/rules`): type tabs with counts, search, status filter, add and import in a drawer with expiry presets and a live import preview, and bulk enable, disable and delete.
- System (`/firewall/system`): the effective configuration by feature (secrets are never shown) and setup checks for migrations, the gate, trusted proxies, the middleware, log retention, GeoIP, cache and queue.
- Protection against locking yourself out: adding a blacklist or CIDR rule that matches your own address needs a confirmation.
- Keyboard shortcuts (`g o`, `g l`, `g r`, `g s`, `/`, `?`).
- All text lives in `lang/en/dashboard.php` and can be published with `--tag=firewall-lang`. Assets can be published with `--tag=firewall-assets`.
- `dashboard.design` (`FIREWALL_DASHBOARD_DESIGN`) and `Dashboard::nonceUsing()` for a CSP nonce.
- Migration `2027_01_03` adds two optional indexes to the log table.

### Changed
- The default dashboard design is `modern`. The old design stays as `classic` for the rest of 3.x and is removed in 4.0.
- Dashboard text and flash messages come from the language file.
- The dashboard needs no JavaScript framework, no build step and no external request, and works under a strict Content Security Policy.

### Fixed
- The classic logs page returned a server error for array values such as `?search[]=x`.

## v3.1.0 - 2026-12-17

No breaking changes. See UPGRADE.md.

### Added
- Log rows now store `reason`, `rule`, `country_code` and `rule_id`; the logs page shows them and can filter by reason.
- `firewall:prune` command and `logging.retention_days` to delete old logs.
- Log write protection: `logging.throttle` (one row per IP and reason per window) and optional queued writes (`logging.queue`).
- GeoIP drivers (`ip-api`, offline `maxmind`, `null`), `geoip.fail_open`, and `firewall:geoip-status`.
- Dashboard: enable/disable, edit, expiry date, bulk import and pagination for rules, plus a hit count per rule.
- `expires_at` on database rules; expired rules stop matching without clearing the cache.
- Commands: `firewall:block`, `firewall:unblock`, `firewall:list`, `firewall:status`.
- `bots` and `bots_allow` in the published config, and `rate_limit.key_prefix`.
- Larastan, Laravel Pint and a coverage job in CI. `CONTRIBUTING.md`, `SECURITY.md`, `UPGRADE.md`.

### Changed
- GeoIP skips every private or reserved address (including `172.16.0.0/12` and IPv6) and caches failed lookups for 30 minutes.
- A database error while writing logs is reported instead of failing the request.
- A missing rules table now logs one warning instead of failing silently.
- Log rows are throttled by default; set `logging.throttle.enabled` to `false` for the old behaviour.

### Fixed
- Deleting a rule from the dashboard did not clear the rules cache, so the rule kept applying.

## v3.0.0 - 2026-12-11

### Upgrade notes
- **Laravel 11 is no longer supported.** It no longer receives security fixes. Laravel 11 applications stay on v2.1.0, where the dashboard is public by default, so protect `/firewall` there through `firewall.dashboard.middleware`.
- **The dashboard is now closed outside the `local` environment.** Define a `viewFirewall` gate to grant access (see the README).
- Rate-limited requests now receive `429` with a `Retry-After` header instead of `403`.
- Blocked JSON responses no longer include the `reason` and `rule` keys.

### Security
- The dashboard and its rule management routes now require authorization.

### Fixed
- An IPv6 CIDR rule blocked every IPv6 visitor.
- A CIDR rule with a non-numeric mask blocked every IPv4 visitor.
- Database rules failed when the cache refuses to unserialize objects (`cache.serializable_classes`, Laravel 13).
- Adding a duplicate rule from the dashboard caused a server error.
- `rate_limit.enabled` was ignored.

### Added
- IPv6 and CIDR ranges in the blacklist and whitelist.
- Validation of addresses entered in the dashboard.
- `dashboard.enabled` option (`FIREWALL_DASHBOARD`) to turn the dashboard off.
- GitHub Actions tests for Laravel 12 and 13.

## v2.1.0 - 2026-05-23
- Laravel 13 support.

## v2.0.1 - 2026-05-23
- Bot user-agent blocking.
- Database-managed rules, editable from the dashboard.
- `AttackDetected` event.

## v2.0.0 - 2026-03-29
- **BREAKING**: Renamed package namespace to `pratik-dabhi/laravel-firewall` to resolve Packagist conflicts.
- Improved release workflow to ignore temporary test files.

## v1.2.0 - 2026-03-29
- Refactored firewall rules, logging mechanisms, and rate limiting for improved performance and maintainability.

## v1.1.0 - 2025-12-11 - Dashboard & Logs Feature Release
- Dashboard with today's blocks & total logs
- Threat breakdown by type
- Logs viewer with search

## v1.0.0 - 2025-12-05 - Initial Release
- IP blocking
- CIDR blocking
- Rate limiting
- Logging
- Laravel 10+ support
