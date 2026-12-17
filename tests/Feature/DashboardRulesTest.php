<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Tests\TestCase;

class DashboardRulesTest extends TestCase
{
    protected function defineRoutes($router)
    {
        $router->get('/', fn () => 'ok')->middleware('firewall');
    }

    private function open(): void
    {
        Gate::define('viewFirewall', fn ($user = null) => true);
    }

    private function rule(string $ip = '1.2.3.4', array $extra = []): FirewallRule
    {
        return FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => $ip] + $extra);
    }

    public function test_new_routes_are_closed_without_the_gate()
    {
        $rule = $this->rule();

        $this->patch("/firewall/rules/{$rule->id}/toggle")->assertForbidden();
        $this->get("/firewall/rules/{$rule->id}/edit")->assertForbidden();
        $this->put("/firewall/rules/{$rule->id}", ['rule_type' => 'blacklist', 'ip_or_range' => '9.9.9.9'])->assertForbidden();
        $this->post('/firewall/rules/import', ['entries' => '9.9.9.9', 'rule_type' => 'blacklist'])->assertForbidden();

        $this->assertTrue($rule->fresh()->is_active);
        $this->assertSame('1.2.3.4', $rule->fresh()->ip_or_range);
        $this->assertSame(1, FirewallRule::count());
    }

    public function test_toggle_disables_and_enables_a_rule_that_stops_matching()
    {
        $this->open();
        $rule = $this->rule();

        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertForbidden();

        $this->from('/firewall')->patch("/firewall/rules/{$rule->id}/toggle")->assertRedirect('/firewall');
        $this->assertFalse($rule->fresh()->is_active);
        $this->app->forgetInstance(FirewallManager::class);
        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertOk();

        $this->patch("/firewall/rules/{$rule->id}/toggle");
        $this->assertTrue($rule->fresh()->is_active);
        $this->app->forgetInstance(FirewallManager::class);
        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertForbidden();
    }

    public function test_edit_form_shows_the_rule()
    {
        $this->open();
        $rule = $this->rule('7.7.7.7', ['description' => 'noisy scanner']);

        $this->get("/firewall/rules/{$rule->id}/edit")->assertOk()->assertSee('7.7.7.7')->assertSee('noisy scanner');
        $this->get('/firewall/rules/9999/edit')->assertNotFound();
    }

    public function test_update_changes_the_rule_and_validates()
    {
        $this->open();
        $rule = $this->rule();
        $other = $this->rule('8.8.8.8');

        $this->from("/firewall/rules/{$rule->id}/edit")
            ->put("/firewall/rules/{$rule->id}", ['rule_type' => 'cidr', 'ip_or_range' => '10.0.0.0/8', 'description' => 'moved'])
            ->assertRedirect('/firewall')->assertSessionHasNoErrors();

        $rule->refresh();
        $this->assertSame(['cidr', '10.0.0.0/8', 'moved'], [$rule->rule_type, $rule->ip_or_range, $rule->description]);

        $this->put("/firewall/rules/{$rule->id}", ['rule_type' => 'cidr', 'ip_or_range' => 'garbage'])->assertSessionHasErrors('ip_or_range');
        $this->put("/firewall/rules/{$rule->id}", ['rule_type' => 'cidr', 'ip_or_range' => $other->ip_or_range])->assertSessionHasErrors('ip_or_range');
        $this->put("/firewall/rules/{$rule->id}", ['rule_type' => 'nope', 'ip_or_range' => '10.0.0.0/8'])->assertSessionHasErrors('rule_type');
        // Saving a rule without changing its address is not a duplicate.
        $this->put("/firewall/rules/{$rule->id}", ['rule_type' => 'cidr', 'ip_or_range' => '10.0.0.0/8'])->assertSessionHasNoErrors();
    }

    public function test_update_can_set_and_clear_an_expiry()
    {
        $this->open();
        $rule = $this->rule();

        $this->put("/firewall/rules/{$rule->id}", ['rule_type' => 'blacklist', 'ip_or_range' => '1.2.3.4', 'expires_at' => now()->addDay()->format('Y-m-d\TH:i')]);
        $this->assertNotNull($rule->fresh()->expires_at);

        $this->put("/firewall/rules/{$rule->id}", ['rule_type' => 'blacklist', 'ip_or_range' => '1.2.3.4', 'expires_at' => '']);
        $this->assertNull($rule->fresh()->expires_at);
    }

    public function test_store_accepts_a_future_expiry_only()
    {
        $this->open();

        $this->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '1.1.1.1', 'expires_at' => now()->subDay()->toDateTimeString()])
            ->assertSessionHasErrors('expires_at');

        $this->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '1.1.1.1', 'expires_at' => now()->addDay()->toDateTimeString()])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, FirewallRule::whereNotNull('expires_at')->count());
    }

    public function test_an_expired_rule_stops_matching_without_a_cache_flush()
    {
        $this->open();
        $this->rule('1.2.3.4', ['expires_at' => now()->addHour()]);

        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertForbidden();

        $this->travel(2)->hours();
        $this->app->forgetInstance(FirewallManager::class);

        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertOk();
    }

    public function test_import_adds_valid_lines_and_reports_the_rest()
    {
        $this->open();
        $this->rule('1.1.1.1');

        $entries = "2.2.2.2\n1.1.1.1\n  \nnot-an-ip\n10.0.0.0/8,cidr,office range\n3.3.3.3,whitelist\n";

        $this->from('/firewall')->post('/firewall/rules/import', ['entries' => $entries, 'rule_type' => 'blacklist'])
            ->assertRedirect('/firewall')
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Imported 3') && str_contains($m, '1 duplicate') && str_contains($m, '1 invalid line(s): 4'));

        $this->assertSame('blacklist', FirewallRule::where('ip_or_range', '2.2.2.2')->value('rule_type'));
        $this->assertSame('cidr', FirewallRule::where('ip_or_range', '10.0.0.0/8')->value('rule_type'));
        $this->assertSame('office range', FirewallRule::where('ip_or_range', '10.0.0.0/8')->value('description'));
        $this->assertSame('whitelist', FirewallRule::where('ip_or_range', '3.3.3.3')->value('rule_type'));
    }

    public function test_import_clears_the_cache_once_and_rules_apply_immediately()
    {
        $this->open();
        $this->get('/', ['REMOTE_ADDR' => '4.4.4.4'])->assertOk();
        $this->app->forgetInstance(FirewallManager::class);

        $this->post('/firewall/rules/import', ['entries' => '4.4.4.4', 'rule_type' => 'blacklist']);

        $this->get('/', ['REMOTE_ADDR' => '4.4.4.4'])->assertForbidden();
    }

    public function test_import_is_limited_to_500_lines()
    {
        $this->open();
        $entries = implode("\n", array_map(fn ($i) => '10.0.'.intdiv($i, 250).'.'.($i % 250 + 1), range(0, 500)));

        $this->post('/firewall/rules/import', ['entries' => $entries, 'rule_type' => 'blacklist'])->assertSessionHasErrors('entries');
        $this->assertSame(0, FirewallRule::count());

        $this->post('/firewall/rules/import', ['entries' => '', 'rule_type' => 'blacklist'])->assertSessionHasErrors('entries');
    }

    public function test_deleting_a_rule_takes_effect_immediately()
    {
        $this->open();
        $rule = $this->rule();
        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertForbidden();
        $this->app->forgetInstance(FirewallManager::class);

        $this->delete("/firewall/rules/{$rule->id}");

        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertOk();
    }

    public function test_rules_are_paginated_and_show_status_and_hits()
    {
        $this->open();

        for ($i = 1; $i <= 30; $i++) {
            $this->rule("10.1.0.{$i}");
        }
        $disabled = $this->rule('9.9.9.9', ['is_active' => false]);
        DB::table('firewall_logs')->insert(array_fill(0, 3, [
            'ip_address' => '10.1.0.1', 'method' => 'GET', 'path' => '/', 'action' => 'block',
            'rule_id' => $disabled->id, 'created_at' => now(), 'updated_at' => now(),
        ]));

        $first = $this->get('/firewall')->assertOk();
        $first->assertSee('9.9.9.9')->assertSee('Disabled')->assertSee('Older');
        $this->assertStringContainsString('<td style="padding: 10px;">3</td>', $first->getContent());

        $this->get('/firewall?rules_page=2')->assertOk()->assertSee('10.1.0.1');
    }

    public function test_dashboard_total_includes_blocks_the_throttle_did_not_write()
    {
        $this->open();
        Cache::put(FirewallManager::suppressedCounterKey(), 41);
        DB::table('firewall_logs')->insert([
            'ip_address' => '1.1.1.1', 'method' => 'GET', 'path' => '/', 'action' => 'block',
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->get('/firewall')->assertSee('42');
    }

    public function test_logs_page_shows_reason_rule_and_filters_by_reason()
    {
        $this->open();
        foreach ([['1.1.1.1', 'blacklist', 'BlacklistRule'], ['2.2.2.2', 'bot_detected', 'BotRule']] as [$ip, $reason, $rule]) {
            DB::table('firewall_logs')->insert([
                'ip_address' => $ip, 'method' => 'GET', 'path' => '/', 'action' => 'block',
                'reason' => $reason, 'rule' => $rule, 'country_code' => 'DE',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $this->get('/firewall/logs')->assertOk()->assertSee('bot_detected')->assertSee('BlacklistRule')->assertSee('Reason');

        $this->get('/firewall/logs?reason=bot_detected')->assertSee('2.2.2.2')->assertDontSee('1.1.1.1');
    }
}
