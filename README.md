# Laravel Firewall

An application-level firewall for **Laravel 12 and 13**.

- **IP blacklist and whitelist**: IPv4 and IPv6, single addresses or CIDR ranges
- **Rate limiting** per IP
- **Bot blocking** by user agent (common scanners such as sqlmap, nikto and nuclei)
- **Country blocking** with pluggable GeoIP drivers (see the caveats below)
- **Dashboard** to manage rules and browse blocked requests
- **Database logging** of blocked requests, with the reason, rule and country, retention and write throttling
- **Artisan commands** to block, unblock, list, prune and check status
- **`AttackDetected` event** to hook in your own alerts

It filters requests inside your application. It is not a replacement for a network firewall or DDoS protection.

## Requirements

PHP 8.2+ and Laravel 12 or 13.

## Installation

```bash
composer require pratik-dabhi/laravel-firewall
```

```bash
php artisan migrate
```

## Usage

The `firewall` middleware alias is registered automatically:

```php
Route::middleware('firewall')->group(function () {
    Route::get('/', fn () => 'Protected page');
});
```

To protect every request, add it as global middleware in `bootstrap/app.php`:

```php
->withMiddleware(function (Middleware $middleware) {
    $middleware->append(\PratikDabhi\Firewall\Middleware\Firewall::class);
})
```

### Behind a proxy or load balancer

The firewall acts on `$request->ip()`. Behind Cloudflare, nginx or a load balancer you **must** configure [trusted proxies](https://laravel.com/docs/requests#configuring-trusted-proxies). Otherwise every visitor appears to have the proxy's address, so they share one rate limit and one block rule affects everyone.

## Dashboard

The dashboard is at `/firewall`. It has four pages:

| Page | URL | What it is for |
|---|---|---|
| Overview | `/firewall` | Blocks today and this week, a 24-hour chart, blocks by reason, recent blocks and setup checks |
| Logs | `/firewall/logs` | Filter blocked requests, see the details of each one, and block or allow an address |
| Rules | `/firewall/rules` | Add, edit, import, enable, disable and delete rules, one at a time or in bulk |
| System | `/firewall/system` | The configuration the firewall runs with, and checks that tell you when something is set up wrongly |

It has light and dark themes, works on phones, needs no JavaScript to use (JavaScript only adds the drawers, bulk selection and shortcuts), loads nothing from other websites and works under a strict Content Security Policy. Press `?` on any page for the keyboard shortcuts.

The original dashboard is still available until 4.0 with `FIREWALL_DASHBOARD_DESIGN=classic`.

In the `local` environment it is open. Everywhere else it returns `403` until you define the `viewFirewall` gate, for example in `AppServiceProvider::boot()`:

```php
use Illuminate\Support\Facades\Gate;

Gate::define('viewFirewall', function ($user) {
    return in_array($user->email, ['admin@example.com'], true);
});
```

Once the gate is defined it applies in every environment, including `local`.

To turn the dashboard off completely, set `FIREWALL_DASHBOARD=false`.

## Configuration

```bash
php artisan vendor:publish --tag="firewall-config"
```

| Key | Default | Purpose |
|---|---|---|
| `enabled` | `true` (`FIREWALL_ENABLED`) | Turn the firewall on or off |
| `rules` | all built-in rules | Rule classes, evaluated in order |
| `whitelist` | `['127.0.0.1']` | Always allowed, checked before every rule |
| `blacklist` | `[]` | Always blocked |
| `cidr` | `[]` | Blocked ranges |
| `block_countries` | `[]` | ISO 3166-1 alpha-2 codes |
| `rate_limit` | 100 requests per 60 seconds | Exceeding it returns `429` |
| `logging.enabled` | `true` | Log blocked requests |
| `logging.retention_days` | `30` (`FIREWALL_LOG_RETENTION_DAYS`) | Used by `firewall:prune`; `null` keeps logs forever |
| `logging.throttle` | on, 60 seconds | One row per IP and reason per window |
| `logging.queue` | off | Write log rows from a queued job |
| `geoip` | `ip-api` driver, fail open | See GeoIP below |
| `bots` / `bots_allow` | common scanners / empty | User agent fragments to block, and to exempt |
| `rate_limit.key_prefix` | `fw_rate_` | Cache key prefix |
| `dashboard.enabled` | `true` (`FIREWALL_DASHBOARD`) | Register the dashboard routes |
| `dashboard.middleware` | `['web']` | Extra middleware; the gate always applies |
| `response` | `403`, "Access denied by firewall." | What blocked visitors receive |

Rules added in the dashboard are stored in the database and apply alongside the config values. They can be disabled, edited, given an expiry date, and imported in bulk (one entry per line, or `ip,type,description`).

```php
'blacklist' => ['203.0.113.7', '2001:db8::/32'],
'whitelist' => ['127.0.0.1', '10.0.0.0/8'],
```

### Country blocking and GeoIP

Set `block_countries` and choose a driver with `FIREWALL_GEOIP_DRIVER`:

| Driver | Notes |
|---|---|
| `ip-api` (default) | Without `IP_API_KEY` it uses the free endpoint over plain HTTP, which is rate limited and for non-commercial development only. With a key it uses HTTPS. |
| `maxmind` | Offline. `composer require geoip2/geoip2` and put a GeoLite2 country file at `storage/app/geoip/GeoLite2-Country.mmdb`. |
| `null` | No lookups. |

Private and reserved addresses are never looked up. Results are cached for 30 days, failures for 30 minutes. With `geoip.fail_open` (default) an unknown country is allowed. Check the setup with `php artisan firewall:geoip-status`.

To use your own service, bind `PratikDabhi\Firewall\Services\GeoIPServiceInterface`.

### Bot blocking

`bots` lists user agent fragments to block. `bots_allow` exempts matching user agents. A user agent can be forged, so the allow list is not proof that a crawler is genuine.

## Custom rules

Implement `RuleInterface` and add the class to `firewall.rules`:

```php
use PratikDabhi\Firewall\Services\Rules\RuleInterface;

class BlockLegacyClient implements RuleInterface
{
    public function isBlocked(string $ip, array $config): bool
    {
        return request()->header('X-Client-Version') === '1.0';
    }

    public function reason(): string
    {
        return 'legacy_client';
    }
}
```

## Commands

```bash
php artisan firewall:block 203.0.113.9 --description="scanner" --expires="+2 hours"
php artisan firewall:unblock 203.0.113.9
php artisan firewall:list --active
php artisan firewall:status
php artisan firewall:prune --days=30 --dry-run
php artisan firewall:geoip-status
```

Schedule pruning so the log table does not grow without limit:

```php
use Illuminate\Support\Facades\Schedule;

Schedule::command('firewall:prune')->daily();
```

## Events

`PratikDabhi\Firewall\Events\AttackDetected` is dispatched for each blocked request while logging is enabled. It exposes `ip`, `action`, `reason`, `rule` and `path`. It fires for every blocked request, even when the log throttle skips the database row.

```php
Event::listen(AttackDetected::class, function (AttackDetected $event) {
    Log::warning("Blocked {$event->ip}: {$event->reason}");
});
```

## Publishing views, translations, assets and migrations

```bash
php artisan vendor:publish --tag="firewall-views"
php artisan vendor:publish --tag="firewall-lang"
php artisan vendor:publish --tag="firewall-assets"
```

Published views are used by the `classic` design. For the default design, customise the text through `firewall-lang` and the look through the CSS custom properties in `firewall.css`. If your Content Security Policy needs a nonce, use `Dashboard::nonceUsing()` (see UPGRADE.md).

```bash
php artisan vendor:publish --tag="firewall-migrations"
```

## Testing

```bash
composer test
composer lint
composer analyse
```

See [CONTRIBUTING.md](CONTRIBUTING.md) and [UPGRADE.md](UPGRADE.md).

## Credits

- Pratik Dabhi
- All Contributors

## License

MIT License.
