<?php

namespace PratikDabhi\Firewall\Tests\Unit;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use PHPUnit\Framework\Attributes\DataProvider;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\GeoIPServiceInterface;
use PratikDabhi\Firewall\Services\Rules\BotRule;
use PratikDabhi\Firewall\Services\Rules\CountryRule;
use PratikDabhi\Firewall\Services\Rules\RateLimitRule;
use PratikDabhi\Firewall\Support\IpRange;
use PratikDabhi\Firewall\Support\RuleStore;
use PratikDabhi\Firewall\Tests\TestCase;

class RulesTest extends TestCase
{
    private function geo(?string $country): GeoIPServiceInterface
    {
        return new class($country) implements GeoIPServiceInterface
        {
            public function __construct(private ?string $country) {}

            public function getCountryCode(string $ip): ?string
            {
                return $this->country;
            }
        };
    }

    // --- RateLimitRule ---

    public function test_rate_limit_blocks_after_the_limit()
    {
        $rule = new RateLimitRule;
        $config = ['rate_limit' => ['max_attempts' => 2, 'decay_seconds' => 60]];

        $this->assertFalse($rule->isBlocked('9.9.9.9', $config));
        $this->assertFalse($rule->isBlocked('9.9.9.9', $config));
        $this->assertTrue($rule->isBlocked('9.9.9.9', $config));
        $this->assertGreaterThan(0, $rule->retryAfter('9.9.9.9'));
        $this->assertSame('rate_limit', $rule->reason());
    }

    public function test_rate_limit_counts_each_ip_separately()
    {
        $rule = new RateLimitRule;
        $config = ['rate_limit' => ['max_attempts' => 1, 'decay_seconds' => 60]];

        $this->assertFalse($rule->isBlocked('9.9.9.1', $config));
        $this->assertFalse($rule->isBlocked('9.9.9.2', $config));
        $this->assertTrue($rule->isBlocked('9.9.9.1', $config));
    }

    public function test_rate_limit_can_be_disabled_or_zero()
    {
        $rule = new RateLimitRule;

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($rule->isBlocked('9.9.9.9', ['rate_limit' => ['enabled' => false, 'max_attempts' => 1]]));
            $this->assertFalse($rule->isBlocked('9.9.9.9', ['rate_limit' => ['max_attempts' => 0]]));
        }
    }

    public function test_rate_limit_uses_the_configured_key_prefix()
    {
        $rule = new RateLimitRule;
        $rule->isBlocked('9.9.9.9', ['rate_limit' => ['max_attempts' => 5, 'key_prefix' => 'custom_']]);

        $this->assertSame(1, RateLimiter::attempts('custom_9.9.9.9'));
        $this->assertSame(0, RateLimiter::attempts('fw_rate_9.9.9.9'));
    }

    // --- CountryRule ---

    public function test_country_rule_blocks_listed_countries_case_insensitively()
    {
        $rule = new CountryRule($this->geo('cn'));

        $this->assertTrue($rule->isBlocked('8.8.8.8', ['block_countries' => ['CN']]));
        $this->assertSame(['country_code' => 'CN'], $rule->logContext());
    }

    public function test_country_rule_allows_other_countries_and_empty_lists()
    {
        $this->assertFalse((new CountryRule($this->geo('US')))->isBlocked('8.8.8.8', ['block_countries' => ['CN']]));
        $this->assertFalse((new CountryRule($this->geo('CN')))->isBlocked('8.8.8.8', ['block_countries' => []]));
    }

    public function test_unknown_country_is_allowed_when_failing_open()
    {
        $rule = new CountryRule($this->geo(null));

        $this->assertFalse($rule->isBlocked('8.8.8.8', ['block_countries' => ['CN']]));
        $this->assertFalse($rule->isBlocked('8.8.8.8', ['block_countries' => ['CN'], 'geoip' => ['fail_open' => true]]));
    }

    public function test_unknown_country_is_blocked_when_failing_closed_but_not_for_private_ips()
    {
        $rule = new CountryRule($this->geo(null));
        $config = ['block_countries' => ['CN'], 'geoip' => ['fail_open' => false]];

        $this->assertTrue($rule->isBlocked('8.8.8.8', $config));
        $this->assertFalse($rule->isBlocked('10.0.0.5', $config));
        $this->assertFalse($rule->isBlocked('172.16.0.5', $config));
    }

    // --- BotRule ---

    public function test_bot_allow_list_skips_blocking()
    {
        request()->headers->set('User-Agent', 'Mozilla/5.0 (compatible; Googlebot/2.1; nmap)');

        $this->assertTrue((new BotRule)->isBlocked('8.8.8.8', []));
        $this->assertFalse((new BotRule)->isBlocked('8.8.8.8', ['bots_allow' => ['googlebot']]));
    }

    public function test_custom_bot_list_replaces_the_default()
    {
        request()->headers->set('User-Agent', 'EvilScanner/1.0');

        $this->assertFalse((new BotRule)->isBlocked('8.8.8.8', []));
        $this->assertTrue((new BotRule)->isBlocked('8.8.8.8', ['bots' => ['evilscanner']]));
    }

    // --- IpRange ---

    public function test_first_match_returns_the_matching_entry()
    {
        $this->assertSame('10.0.0.0/8', IpRange::firstMatch('10.1.2.3', ['1.1.1.1', 'bad', '10.0.0.0/8']));
        $this->assertNull(IpRange::firstMatch('11.1.2.3', ['10.0.0.0/8']));
        $this->assertNull(IpRange::firstMatch('1.1.1.1', []));
    }

    #[DataProvider('addresses')]
    public function test_is_public(string $ip, bool $public)
    {
        $this->assertSame($public, IpRange::isPublic($ip));
    }

    public static function addresses(): array
    {
        return [
            'google dns' => ['8.8.8.8', true],
            'ipv6 public' => ['2001:4860:4860::8888', true],
            'loopback' => ['127.0.0.1', false],
            '10/8' => ['10.0.0.1', false],
            '172.16/12' => ['172.16.5.1', false],
            '172.31' => ['172.31.255.255', false],
            '172.32 is public' => ['172.32.0.1', true],
            '192.168' => ['192.168.1.1', false],
            'link local' => ['169.254.1.1', false],
            'ipv6 loopback' => ['::1', false],
            'ipv6 unique local' => ['fc00::1', false],
            'ipv6 link local' => ['fe80::1', false],
            'garbage' => ['unknown', false],
        ];
    }

    // --- RuleStore ---

    public function test_expired_rules_are_ignored_without_clearing_the_cache()
    {
        $rule = FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '5.5.5.5', 'expires_at' => now()->addMinute()]);

        $this->assertSame('5.5.5.5', RuleStore::match('5.5.5.5', [], 'blacklist')['entry']);

        $this->travel(2)->minutes();

        $this->assertNull(RuleStore::match('5.5.5.5', [], 'blacklist')['entry']);
        $this->assertTrue(FirewallRule::find($rule->id)->isExpired());
    }

    public function test_inactive_rules_are_ignored()
    {
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '5.5.5.5', 'is_active' => false]);

        $this->assertNull(RuleStore::match('5.5.5.5', [], 'blacklist')['entry']);
    }

    public function test_missing_rules_table_is_survivable()
    {
        Schema::drop('firewall_rules');
        Cache::flush();
        RuleStore::resetWarning();

        $this->assertNull(RuleStore::match('5.5.5.5', ['1.1.1.1'], 'blacklist')['entry']);
        $this->assertSame('1.1.1.1', RuleStore::match('1.1.1.1', ['1.1.1.1'], 'blacklist')['entry']);
    }
}
