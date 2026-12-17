<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Support\DashboardStats;
use PratikDabhi\Firewall\Tests\TestCase;

class OverviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewFirewall', fn ($user = null) => true);
        config(['firewall.dashboard.design' => 'modern']);
    }

    private function log(string $ip, $at, string $reason = 'bot_detected', string $action = 'block'): void
    {
        DB::table('firewall_logs')->insert([
            'ip_address' => $ip, 'method' => 'GET', 'path' => '/x', 'action' => $action, 'reason' => $reason,
            'created_at' => $at, 'updated_at' => $at,
        ]);
    }

    private function stats(): array
    {
        return (new DashboardStats(fn () => DB::table('firewall_logs')))->get();
    }

    public function test_counts_today_yesterday_and_week()
    {
        $this->log('1.1.1.1', now());
        $this->log('1.1.1.2', now());
        $this->log('1.1.1.3', now()->subDay());
        $this->log('1.1.1.4', now()->subDays(5));
        $this->log('1.1.1.5', now()->subDays(20));

        $stats = $this->stats();

        $this->assertSame(2, $stats['today']);
        $this->assertSame(1, $stats['yesterday']);
        $this->assertSame(100, $stats['change']);
        $this->assertSame(4, $stats['week']);
        $this->assertSame(5, $stats['total']);
    }

    public function test_change_is_unknown_without_yesterday()
    {
        $this->log('1.1.1.1', now());

        $this->assertNull($this->stats()['change']);
        $this->get('/firewall')->assertOk();
    }

    public function test_hourly_series_has_24_buckets_ending_now()
    {
        $this->log('1.1.1.1', now());
        $this->log('1.1.1.2', now()->subHours(3));
        $this->log('1.1.1.3', now()->subHours(30));

        $hourly = $this->stats()['hourly'];

        $this->assertCount(24, $hourly);
        $this->assertSame(1, $hourly[23]['value']);
        $this->assertSame(1, $hourly[20]['value']);
        $this->assertSame(2, array_sum(array_column($hourly, 'value')));
        $this->assertSame(now()->format('H').':00', $hourly[23]['label']);
    }

    public function test_reasons_are_grouped_and_fall_back_to_the_action()
    {
        $this->log('1.1.1.1', now(), 'bot_detected');
        $this->log('1.1.1.2', now(), 'bot_detected');
        $this->log('1.1.1.6', now(), 'bot_detected');
        $this->log('1.1.1.7', now(), 'rate_limit', 'ratelimit');
        $this->log('1.1.1.3', now(), 'rate_limit', 'ratelimit');
        DB::table('firewall_logs')->insert(['ip_address' => '1.1.1.4', 'method' => 'GET', 'path' => '/', 'action' => 'block', 'created_at' => now(), 'updated_at' => now()]);

        $stats = $this->stats();

        $this->assertSame(['bot_detected', 'rate_limit', 'block'], array_column($stats['reasons'], 'key'));
        $this->assertSame(['reason', 'reason', 'action'], array_column($stats['reasons'], 'filter'));
        $this->assertSame('bot_detected', $stats['top_reason']['label']);
        $this->assertSame(3, $stats['top_reason']['total']);
    }

    public function test_recent_blocks_are_limited_and_newest_first()
    {
        foreach (range(1, 15) as $i) {
            $this->log("10.0.0.$i", now()->subMinutes(20 - $i));
        }

        $recent = $this->stats()['recent'];

        $this->assertCount(10, $recent);
        $this->assertSame('10.0.0.15', $recent[0]['ip']);
    }

    public function test_active_rules_and_expiring_count()
    {
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '9.9.9.1']);
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '9.9.9.2', 'expires_at' => now()->addHours(2)]);
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '9.9.9.3', 'expires_at' => now()->addDays(5)]);
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '9.9.9.4', 'is_active' => false]);

        $rules = $this->stats()['rules'];

        $this->assertSame(['active' => 3, 'expiring' => 1], $rules);
    }

    public function test_suppressed_blocks_count_towards_today_even_when_cached()
    {
        $this->log('1.1.1.1', now());
        $this->stats();

        Cache::put(FirewallManager::suppressedCounterKey(), 5);

        $this->assertSame(6, $this->stats()['today']);
    }

    public function test_stats_are_cached_for_a_short_time()
    {
        $this->log('1.1.1.1', now());
        $this->assertSame(1, $this->stats()['total']);

        $this->log('1.1.1.2', now());
        $this->assertSame(1, $this->stats()['total']);

        DashboardStats::flush();
        $this->assertSame(2, $this->stats()['total']);
    }

    public function test_overview_stays_within_the_query_budget()
    {
        foreach (range(1, 30) as $i) {
            $this->log("10.0.1.$i", now()->subMinutes($i));
        }

        DB::enableQueryLog();
        $this->get('/firewall')->assertOk();
        $queries = collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'firewall_') && ! str_contains($q['query'], 'pragma_') && ! str_contains($q['query'], 'sqlite_master'));

        $this->assertLessThanOrEqual(11, $queries->count(), $queries->pluck('query')->implode("\n"));
    }

    public function test_page_shows_kpis_chart_reasons_and_recent_blocks()
    {
        $this->log('203.0.113.7', now()->subMinutes(5));
        $this->log('203.0.113.8', now()->subDay(), 'rate_limit', 'ratelimit');

        $html = $this->get('/firewall')->assertOk()->getContent();

        foreach (['Blocks today', 'Last 7 days', 'Active rules', 'Top reason today', 'Blocks, last 24 hours', 'By reason, today', 'Recent blocks', '203.0.113.7', 'class="fw-chart"', 'View data'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringContainsString(route('firewall.logs', ['reason' => 'bot_detected']), str_replace('&amp;', '&', $html));
        $this->assertMatchesRegularExpression('#<time datetime="[^"]+" title="[^"]+">\d+#', $html);
    }

    public function test_block_ip_button_posts_a_blacklist_rule_and_skips_your_own_ip()
    {
        $this->log('203.0.113.7', now());
        $this->log('127.0.0.1', now()->subMinute());

        $html = $this->get('/firewall')->getContent();

        $this->assertStringContainsString('aria-label="Block 203.0.113.7"', $html);
        $this->assertStringNotContainsString('aria-label="Block 127.0.0.1"', $html);
        $this->assertStringContainsString('Your IP', $html);
        $this->assertStringContainsString('name="ip_or_range" value="203.0.113.7"', $html);

        $this->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '203.0.113.7', 'description' => 'x'])->assertRedirect();
        $this->assertDatabaseHas('firewall_rules', ['ip_or_range' => '203.0.113.7']);
    }

    public function test_empty_state_shows_the_middleware_snippet()
    {
        $this->get('/firewall')->assertSee('Nothing blocked yet')->assertSee("Route::middleware('firewall')")->assertDontSee('class="fw-chart"', false);
    }

    public function test_paths_with_markup_are_escaped()
    {
        DB::table('firewall_logs')->insert(['ip_address' => '203.0.113.9', 'method' => 'GET', 'path' => '/<script>alert(1)</script>', 'action' => 'block', 'reason' => '<b>x</b>', 'created_at' => now(), 'updated_at' => now()]);

        $html = $this->get('/firewall')->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<b>x</b>', $html);
    }
}
