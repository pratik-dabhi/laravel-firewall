<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Tests\TestCase;

class IpMatchingTest extends TestCase
{
    protected function defineRoutes($router)
    {
        $router->get('/', fn () => 'ok')->middleware('firewall');
    }

    private function visit(string $ip)
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->get('/');
    }

    public function test_ipv6_cidr_blocks_only_addresses_inside_the_range()
    {
        config(['firewall.cidr' => ['2001:db8::/32']]);

        $this->visit('2001:db8::1')->assertStatus(403);
        $this->visit('2001:dead::1')->assertOk();
        $this->visit('8.8.8.8')->assertOk();
    }

    public function test_malformed_ranges_block_nobody()
    {
        config(['firewall.cidr' => ['10.0.0.0/abc', '10.0.0.0/99', 'garbage/24', '', '2001:db8::/abc']]);

        $this->visit('8.8.8.8')->assertOk();
        $this->visit('2001:db8::1')->assertOk();
    }

    public function test_blacklist_accepts_ranges()
    {
        config(['firewall.blacklist' => ['203.0.113.0/24']]);

        $this->visit('203.0.113.9')->assertStatus(403);
    }

    public function test_blacklist_matches_any_ipv6_notation()
    {
        config(['firewall.blacklist' => ['2001:0db8:0000:0000:0000:0000:0000:0001']]);

        $this->visit('2001:db8::1')->assertStatus(403);
    }

    public function test_whitelisted_range_overrides_blacklist()
    {
        config([
            'firewall.whitelist' => ['198.51.100.0/24'],
            'firewall.blacklist' => ['198.51.100.7'],
        ]);

        $this->visit('198.51.100.7')->assertOk();
    }

    public function test_database_rules_survive_a_cache_that_refuses_to_unserialize_objects()
    {
        config([
            'cache.default' => 'array',
            'cache.stores.array.serialize' => true,
            'cache.serializable_classes' => false,
        ]);
        Cache::forgetDriver('array');

        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '5.5.5.5']);

        // First request fills the cache, the second one reads it back.
        $this->visit('5.5.5.5')->assertStatus(403);
        $this->visit('5.5.5.5')->assertStatus(403);
    }
}
