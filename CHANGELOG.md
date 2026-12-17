# Changelog

All notable changes to `laravel-firewall` will be documented in this file.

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
