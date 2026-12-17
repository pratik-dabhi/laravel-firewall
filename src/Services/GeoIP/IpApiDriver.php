<?php

namespace PratikDabhi\Firewall\Services\GeoIP;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class IpApiDriver implements GeoIPDriver
{
    protected static bool $warned = false;

    public function __construct(protected array $config = []) {}

    public function lookup(string $ip): ?string
    {
        $key = $this->config['key'] ?? null;

        if ($key) {
            $endpoint = $this->config['endpoint'] ?? 'https://pro.ip-api.com/json';
            $query = "fields=countryCode&key={$key}";
        } else {
            // The free tier of ip-api.com is HTTP only and meant for development.
            $endpoint = $this->config['endpoint'] ?? 'http://ip-api.com/json';
            $query = 'fields=countryCode';
            $this->warnOnce();
        }

        try {
            $response = Http::timeout((int) ($this->config['timeout'] ?? 2))
                ->get(rtrim($endpoint, '/').'/'.rawurlencode($ip).'?'.$query);

            if ($response->successful()) {
                return $response->json('countryCode') ?: null;
            }
        } catch (Throwable $e) {
            // Unknown country: never block because the lookup failed.
        }

        return null;
    }

    protected function warnOnce(): void
    {
        if (static::$warned) {
            return;
        }

        static::$warned = true;

        Log::warning('Firewall GeoIP is using the free ip-api.com endpoint over plain HTTP. Set IP_API_KEY, use the maxmind driver, or bind your own GeoIPServiceInterface for production.');
    }
}
