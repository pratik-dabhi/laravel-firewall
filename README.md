# Laravel Firewall

An application-level firewall for **Laravel 11, 12 and 13**.

- **IP blacklist and whitelist**: IPv4 and IPv6, single addresses or CIDR ranges
- **Rate limiting** per IP
- **Bot blocking** by user agent (common scanners such as sqlmap, nikto and nuclei)
- **Country blocking** (see the caveats below)
- **Dashboard** to manage rules and browse blocked requests
- **Database logging** of blocked requests
- **`AttackDetected` event** to hook in your own alerts

It filters requests inside your application. It is not a replacement for a network firewall or DDoS protection.

## Requirements

PHP 8.2+ and Laravel 11, 12 or 13.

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

The dashboard is at `/firewall`, with logs at `/firewall/logs`.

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
| `dashboard.enabled` | `true` (`FIREWALL_DASHBOARD`) | Register the dashboard routes |
| `dashboard.middleware` | `['web']` | Extra middleware; the gate always applies |
| `response` | `403`, "Access denied by firewall." | What blocked visitors receive |

Rules added in the dashboard are stored in the database and apply alongside the config values.

```php
'blacklist' => ['203.0.113.7', '2001:db8::/32'],
'whitelist' => ['127.0.0.1', '10.0.0.0/8'],
```

### Country blocking caveats

The built-in lookup calls [ip-api.com](https://ip-api.com) over plain HTTP during the request. Its free tier is rate limited and for non-commercial use only. For production, bind your own implementation of `PratikDabhi\Firewall\Services\GeoIPServiceInterface`.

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

## Events

`PratikDabhi\Firewall\Events\AttackDetected` is dispatched for each blocked request while logging is enabled. It exposes `ip`, `action`, `reason`, `rule` and `path`.

## Publishing views and migrations

```bash
php artisan vendor:publish --tag="firewall-views"
```

```bash
php artisan vendor:publish --tag="firewall-migrations"
```

## Testing

```bash
composer test
```

## Credits

- Pratik Dabhi
- All Contributors

## License

MIT License.
