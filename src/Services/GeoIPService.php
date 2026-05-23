<?php

namespace PratikDabhi\Firewall\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

class GeoIPService implements GeoIPServiceInterface
{
    public function getCountryCode(string $ip): ?string
    {
        // Ignore local IPs
        if ($ip === '127.0.0.1' || str_starts_with($ip, '192.168.') || str_starts_with($ip, '10.')) {
            return null;
        }

        return Cache::remember('geoip_country_' . $ip, now()->addDays(30), function () use ($ip) {
            try {
                $response = Http::timeout(2)->get("http://ip-api.com/json/{$ip}?fields=countryCode");
                if ($response->successful()) {
                    return $response->json('countryCode');
                }
            } catch (\Exception $e) {
                // Return null if the API call fails to prevent blocking requests
            }
            return null;
        });
    }
}
