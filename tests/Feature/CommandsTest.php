<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Tests\TestCase;

class CommandsTest extends TestCase
{
    protected function defineRoutes($router)
    {
        $router->get('/', fn () => 'ok')->middleware('firewall');
    }

    private function log(string $ip, $createdAt): void
    {
        DB::table('firewall_logs')->insert([
            'ip_address' => $ip, 'method' => 'GET', 'path' => '/', 'action' => 'block',
            'created_at' => $createdAt, 'updated_at' => $createdAt,
        ]);
    }

    public function test_prune_deletes_only_old_rows()
    {
        $this->log('1.1.1.1', now()->subDays(40));
        $this->log('2.2.2.2', now()->subDays(31));
        $this->log('3.3.3.3', now()->subDays(5));

        $this->artisan('firewall:prune', ['--days' => 30])->assertSuccessful();

        $this->assertSame(['3.3.3.3'], DB::table('firewall_logs')->pluck('ip_address')->all());
    }

    public function test_prune_dry_run_deletes_nothing()
    {
        $this->log('1.1.1.1', now()->subDays(40));

        $this->artisan('firewall:prune', ['--days' => 30, '--dry-run' => true])
            ->expectsOutputToContain('1 log entries')
            ->assertSuccessful();

        $this->assertSame(1, DB::table('firewall_logs')->count());
    }

    public function test_prune_uses_the_configured_retention_and_deletes_in_chunks()
    {
        config(['firewall.logging.retention_days' => 7]);

        for ($i = 0; $i < 1500; $i++) {
            $rows[] = ['ip_address' => '1.1.1.1', 'method' => 'GET', 'path' => '/', 'action' => 'block',
                'created_at' => now()->subDays(10), 'updated_at' => now()];
        }
        foreach (array_chunk($rows, 300) as $chunk) {
            DB::table('firewall_logs')->insert($chunk);
        }
        $this->log('2.2.2.2', now());

        $this->artisan('firewall:prune')->expectsOutputToContain('Deleted 1500')->assertSuccessful();

        $this->assertSame(1, DB::table('firewall_logs')->count());
    }

    public function test_prune_without_retention_does_nothing()
    {
        config(['firewall.logging.retention_days' => null]);
        $this->log('1.1.1.1', now()->subYear());

        $this->artisan('firewall:prune')->assertSuccessful();

        $this->assertSame(1, DB::table('firewall_logs')->count());
    }

    public function test_prune_rejects_a_bad_days_value()
    {
        $this->artisan('firewall:prune', ['--days' => 'abc'])->assertFailed();
        $this->artisan('firewall:prune', ['--days' => 0])->assertFailed();
    }

    public function test_block_creates_a_rule_that_takes_effect()
    {
        $this->artisan('firewall:block', ['ip' => '203.0.113.9', '--description' => 'incident'])->assertSuccessful();

        $this->assertSame('incident', FirewallRule::first()->description);
        $this->get('/', ['REMOTE_ADDR' => '203.0.113.9'])->assertForbidden();
    }

    public function test_block_validates_input()
    {
        $this->artisan('firewall:block', ['ip' => 'nonsense'])->assertFailed();
        $this->artisan('firewall:block', ['ip' => '1.2.3.4', '--type' => 'bogus'])->assertFailed();
        $this->artisan('firewall:block', ['ip' => '1.2.3.4', '--expires' => 'yesterday'])->assertFailed();
        $this->artisan('firewall:block', ['ip' => '1.2.3.4', '--expires' => 'gibberish'])->assertFailed();

        $this->assertSame(0, FirewallRule::count());

        $this->artisan('firewall:block', ['ip' => '1.2.3.4'])->assertSuccessful();
        $this->artisan('firewall:block', ['ip' => '1.2.3.4'])->assertFailed();
    }

    public function test_block_with_expiry_stops_blocking_after_it_passes()
    {
        $this->artisan('firewall:block', ['ip' => '203.0.113.9', '--expires' => '+2 hours'])->assertSuccessful();

        $this->get('/', ['REMOTE_ADDR' => '203.0.113.9'])->assertForbidden();

        $this->travel(3)->hours();
        $this->app->forgetInstance(FirewallManager::class);

        $this->get('/', ['REMOTE_ADDR' => '203.0.113.9'])->assertOk();
    }

    public function test_unblock_removes_the_rule()
    {
        $this->artisan('firewall:block', ['ip' => '203.0.113.9'])->assertSuccessful();
        $this->get('/', ['REMOTE_ADDR' => '203.0.113.9'])->assertForbidden();

        $this->artisan('firewall:unblock', ['ip' => '203.0.113.9'])->assertSuccessful();
        $this->artisan('firewall:unblock', ['ip' => '203.0.113.9'])->assertFailed();

        $this->get('/', ['REMOTE_ADDR' => '203.0.113.9'])->assertOk();
    }

    public function test_list_shows_rules_and_filters()
    {
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '1.1.1.1']);
        FirewallRule::create(['rule_type' => 'whitelist', 'ip_or_range' => '2.2.2.2']);
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '3.3.3.3', 'is_active' => false]);

        $this->artisan('firewall:list', ['--type' => 'whitelist'])
            ->expectsOutputToContain('2.2.2.2')
            ->doesntExpectOutputToContain('1.1.1.1')
            ->assertSuccessful();

        $this->artisan('firewall:list', ['--active' => true])
            ->doesntExpectOutputToContain('3.3.3.3')
            ->assertSuccessful();
    }

    public function test_list_with_no_rules()
    {
        $this->artisan('firewall:list')->expectsOutputToContain('No rules found')->assertSuccessful();
    }

    public function test_status_summarises_the_firewall()
    {
        $this->log('1.1.1.1', now());

        $this->artisan('firewall:status')
            ->expectsOutputToContain('Blocks today')
            ->assertSuccessful();
    }

    public function test_status_fails_cleanly_without_tables()
    {
        Schema::drop('firewall_logs');

        $this->artisan('firewall:status')->assertFailed();
    }

    public function test_geoip_status_with_the_null_driver_reports_no_country()
    {
        config(['firewall.geoip.driver' => 'null']);

        $this->artisan('firewall:geoip-status')->expectsOutputToContain('Driver: null')->assertFailed();
    }

    public function test_geoip_status_succeeds_with_a_working_lookup()
    {
        Http::fake(['*' => Http::response(['countryCode' => 'US'])]);

        $this->artisan('firewall:geoip-status')->expectsOutputToContain('US')->assertSuccessful();
    }
}
