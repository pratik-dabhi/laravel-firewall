# Changelog

All notable changes to `laravel-firewall` will be documented in this file.

## v2.2.0 - Unreleased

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

## v1.1.0 - Dashboard & Logs Feature Release
- Dashboard with today's blocks & total logs
- Threat breakdown by type
- Logs viewer with search

## v1.0.0 - Initial Release
- IP blocking
- CIDR blocking
- Rate limiting
- Logging
- Laravel 10+ support
