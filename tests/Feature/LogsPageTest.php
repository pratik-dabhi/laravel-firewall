<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Tests\TestCase;

class LogsPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewFirewall', fn ($user = null) => true);
        config(['firewall.dashboard.design' => 'modern']);
    }

    private function log(string $ip, array $extra = []): int
    {
        return DB::table('firewall_logs')->insertGetId(array_merge([
            'ip_address' => $ip, 'method' => 'GET', 'path' => '/admin', 'action' => 'block', 'reason' => 'bot_detected',
            'user_agent' => 'sqlmap/1.7', 'created_at' => now(), 'updated_at' => now(),
        ], $extra));
    }

    public function test_page_renders_rows_with_details_and_accessible_markup()
    {
        $this->log('203.0.113.7', ['country_code' => 'US', 'rule' => 'bot']);

        $html = $this->get('/firewall/logs')->assertOk()->getContent();

        $this->assertStringContainsString('class="fw-shell"', $html);
        $this->assertStringContainsString('<caption class="fw-sr-only">Firewall log entries</caption>', $html);
        $this->assertStringContainsString('203.0.113.7', $html);
        $this->assertStringContainsString('sqlmap/1.7', $html);
        $this->assertStringContainsString('<details class="fw-details">', $html);
        $this->assertStringContainsString('role="search"', $html);
        $this->assertMatchesRegularExpression('#<a class="fw-nav-link" href="[^"]+/firewall/logs"[^>]*aria-current="page"#', $html);
    }

    public function test_classic_logs_view_is_untouched_by_default()
    {
        config(['firewall.dashboard.design' => 'classic']);

        $this->get('/firewall/logs')->assertOk()->assertSee('Firewall Logs')->assertDontSee('fw-shell', false);
    }

    public function test_filters_by_ip_action_reason_country_and_dates()
    {
        $this->log('203.0.113.7');
        $this->log('198.51.100.1', ['action' => 'ratelimit', 'reason' => 'rate_limit', 'country_code' => 'DE']);
        $this->log('192.0.2.5', ['created_at' => now()->subDays(10), 'updated_at' => now()->subDays(10)]);

        $this->get('/firewall/logs?search=203.0')->assertSee('203.0.113.7')->assertDontSee('198.51.100.1');
        $this->get('/firewall/logs?action=ratelimit')->assertSee('198.51.100.1')->assertDontSee('203.0.113.7');
        $this->get('/firewall/logs?reason=rate_limit')->assertSee('198.51.100.1')->assertDontSee('203.0.113.7');
        $this->get('/firewall/logs?country=de')->assertSee('198.51.100.1')->assertDontSee('203.0.113.7');
        $this->get('/firewall/logs?from='.now()->subDays(2)->toDateString())->assertDontSee('192.0.2.5')->assertSee('203.0.113.7');
        $this->get('/firewall/logs?to='.now()->subDays(5)->toDateString())->assertSee('192.0.2.5')->assertDontSee('203.0.113.7');
        $this->get('/firewall/logs?action=all')->assertSee('203.0.113.7')->assertSee('192.0.2.5');
    }

    public function test_garbage_dates_and_page_sizes_are_ignored()
    {
        $this->log('203.0.113.7');

        $this->get('/firewall/logs?from=not-a-date&to=2026-13-99&per_page=99999')->assertOk()->assertSee('203.0.113.7');
        $this->get('/firewall/logs?from[]=x&search[]=y')->assertOk();
    }

    public function test_active_filters_show_as_removable_chips_and_keep_the_url_shareable()
    {
        $this->log('203.0.113.7');

        $html = $this->get('/firewall/logs?search=203&reason=bot_detected')->getContent();

        $this->assertStringContainsString('IP: 203', $html);
        $this->assertStringContainsString('Reason: bot_detected', $html);
        $this->assertStringContainsString('aria-label="Remove filter: IP: 203"', $html);
        $this->assertStringContainsString(str_replace('&', '&amp;', route('firewall.logs', ['reason' => 'bot_detected'])), $html);
    }

    public function test_per_page_is_limited_to_the_allowed_sizes()
    {
        foreach (range(1, 30) as $i) {
            $this->log("10.0.0.$i");
        }

        $this->assertSame(25, substr_count($this->get('/firewall/logs?per_page=25')->getContent(), '<time '));
        $this->assertSame(30, substr_count($this->get('/firewall/logs?per_page=50')->getContent(), '<time '));
        $this->assertSame(30, substr_count($this->get('/firewall/logs?per_page=7')->getContent(), '<time '));
        $this->get('/firewall/logs?per_page=25')->assertSee('Showing 1 to 25 of 30');
    }

    public function test_pagination_links_keep_filters()
    {
        foreach (range(1, 30) as $i) {
            $this->log("10.0.0.$i");
        }

        $html = $this->get('/firewall/logs?per_page=25&reason=bot_detected')->getContent();

        $this->assertStringContainsString('reason=bot_detected', $html);
        $this->assertStringContainsString('page=2', $html);
    }

    public function test_empty_states_differ_with_and_without_filters()
    {
        $this->get('/firewall/logs')->assertSee('No log entries');

        $this->log('203.0.113.7');
        $this->get('/firewall/logs?search=nothing')->assertSee('No entries match these filters');
    }

    public function test_row_actions_block_whitelist_and_copy()
    {
        $this->log('203.0.113.7');

        $html = $this->get('/firewall/logs')->getContent();

        $this->assertStringContainsString('aria-label="Block 203.0.113.7"', $html);
        $this->assertStringContainsString('aria-label="Whitelist 203.0.113.7"', $html);
        $this->assertStringContainsString('data-fw-copy="203.0.113.7"', $html);
        $this->assertStringContainsString('name="rule_type" value="whitelist"', $html);
    }

    public function test_ips_that_already_have_a_rule_show_it_instead_of_a_block_button()
    {
        $this->log('203.0.113.7');
        $this->log('198.51.100.9');
        $this->log('192.0.2.50');
        FirewallRule::create(['rule_type' => 'cidr', 'ip_or_range' => '203.0.113.0/24']);
        FirewallRule::create(['rule_type' => 'whitelist', 'ip_or_range' => '198.51.100.9']);

        $html = $this->get('/firewall/logs')->getContent();

        $this->assertStringContainsString('Blocked by 203.0.113.0/24', $html);
        $this->assertStringContainsString('Allowed by 198.51.100.9', $html);
        $this->assertStringNotContainsString('aria-label="Block 203.0.113.7"', $html);
        $this->assertStringContainsString('aria-label="Block 192.0.2.50"', $html);
    }

    public function test_own_ip_cannot_be_blocked_from_the_row()
    {
        $this->log('127.0.0.1');

        $html = $this->get('/firewall/logs')->getContent();

        $this->assertStringContainsString('Your IP', $html);
        $this->assertStringNotContainsString('aria-label="Block 127.0.0.1"', $html);
    }

    public function test_matched_rule_row_is_shown_or_reported_missing()
    {
        $rule = FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '203.0.113.7']);
        $this->log('203.0.113.7', ['rule' => 'blacklist', 'rule_id' => $rule->id]);
        $this->log('203.0.113.8', ['rule' => 'blacklist', 'rule_id' => 9999]);

        $html = $this->get('/firewall/logs')->getContent();

        $this->assertStringContainsString('blacklist 203.0.113.7', $html);
        $this->assertStringContainsString('Rule no longer exists', $html);
    }

    public function test_output_is_escaped()
    {
        $this->log('203.0.113.7', ['path' => '/<img src=x onerror=alert(1)>', 'user_agent' => '<script>alert(1)</script>', 'reason' => '<b>r</b>']);

        $html = $this->get('/firewall/logs')->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringNotContainsString('<b>r</b>', $html);
    }

    public function test_page_is_csp_clean_and_gated()
    {
        $this->log('203.0.113.7');

        $html = $this->get('/firewall/logs')->getContent();
        $this->assertDoesNotMatchRegularExpression('/\sstyle="/', $html);
        $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/', $html);

        Gate::define('viewFirewall', fn ($user = null) => false);
        $this->get('/firewall/logs')->assertForbidden();
    }

    public function test_page_makes_a_bounded_number_of_queries()
    {
        foreach (range(1, 50) as $i) {
            $this->log("10.0.1.$i", ['rule_id' => $i]);
        }

        DB::enableQueryLog();
        $this->get('/firewall/logs?per_page=50')->assertOk();
        $queries = collect(DB::getQueryLog())->filter(fn ($q) => ! str_contains($q['query'], 'pragma_') && ! str_contains($q['query'], 'sqlite_master'));

        $this->assertLessThanOrEqual(12, $queries->count(), $queries->pluck('query')->implode("\n"));
    }
}
