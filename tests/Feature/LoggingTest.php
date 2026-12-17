<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use PratikDabhi\Firewall\Events\AttackDetected;
use PratikDabhi\Firewall\Jobs\WriteFirewallLogs;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Services\GeoIPServiceInterface;
use PratikDabhi\Firewall\Services\LogWriter;
use PratikDabhi\Firewall\Tests\TestCase;

class LoggingTest extends TestCase
{
    protected function defineRoutes($router)
    {
        $router->get('/', fn () => 'ok')->middleware('firewall');
    }

    private function hit(string $ip = '1.2.3.4')
    {
        return $this->get('/', ['REMOTE_ADDR' => $ip]);
    }

    public function test_log_row_stores_reason_and_rule()
    {
        config(['firewall.blacklist' => ['1.2.3.4']]);

        $this->hit()->assertForbidden();

        $row = DB::table('firewall_logs')->first();
        $this->assertSame('blacklist', $row->reason);
        $this->assertSame('BlacklistRule', $row->rule);
        $this->assertNull($row->rule_id);
    }

    public function test_log_row_links_the_database_rule_that_blocked()
    {
        $rule = FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '1.2.3.4']);

        $this->hit()->assertForbidden();

        $this->assertSame($rule->id, (int) DB::table('firewall_logs')->value('rule_id'));
    }

    public function test_country_code_is_logged_for_country_blocks()
    {
        config(['firewall.block_countries' => ['XX']]);
        $this->app->bind(GeoIPServiceInterface::class, fn () => new class implements GeoIPServiceInterface
        {
            public function getCountryCode(string $ip): ?string
            {
                return 'xx';
            }
        });
        $this->app->forgetInstance(FirewallManager::class);

        $this->hit()->assertForbidden();

        $row = DB::table('firewall_logs')->first();
        $this->assertSame('country_block', $row->reason);
        $this->assertSame('XX', $row->country_code);
    }

    public function test_repeat_blocks_in_one_window_write_one_row_but_fire_every_event()
    {
        Event::fake([AttackDetected::class]);
        config(['firewall.blacklist' => ['1.2.3.4']]);

        for ($i = 0; $i < 5; $i++) {
            $this->hit()->assertForbidden();
            $this->app->forgetInstance(FirewallManager::class);
        }

        $this->assertSame(1, DB::table('firewall_logs')->count());
        Event::assertDispatchedTimes(AttackDetected::class, 5);
        $this->assertSame(4, (int) Cache::get(FirewallManager::suppressedCounterKey()));
    }

    public function test_throttle_can_be_disabled()
    {
        config(['firewall.blacklist' => ['1.2.3.4'], 'firewall.logging.throttle.enabled' => false]);

        for ($i = 0; $i < 3; $i++) {
            $this->hit();
            $this->app->forgetInstance(FirewallManager::class);
        }

        $this->assertSame(3, DB::table('firewall_logs')->count());
    }

    public function test_different_ips_are_logged_separately()
    {
        config(['firewall.blacklist' => ['1.2.3.4', '5.6.7.8']]);

        $this->hit('1.2.3.4');
        $this->app->forgetInstance(FirewallManager::class);
        $this->hit('5.6.7.8');

        $this->assertSame(2, DB::table('firewall_logs')->count());
    }

    public function test_event_is_not_dispatched_when_logging_is_off()
    {
        Event::fake([AttackDetected::class]);
        config(['firewall.blacklist' => ['1.2.3.4'], 'firewall.logging.enabled' => false]);

        $this->hit()->assertForbidden();

        Event::assertNotDispatched(AttackDetected::class);
        $this->assertSame(0, DB::table('firewall_logs')->count());
    }

    public function test_event_carries_reason_and_rule()
    {
        Event::fake([AttackDetected::class]);
        config(['firewall.blacklist' => ['1.2.3.4']]);

        $this->hit();

        Event::assertDispatched(AttackDetected::class, fn ($e) => $e->ip === '1.2.3.4'
            && $e->reason === 'blacklist' && $e->rule === 'BlacklistRule' && $e->path === '/');
    }

    public function test_database_failure_does_not_break_the_response()
    {
        config(['firewall.blacklist' => ['1.2.3.4'], 'firewall.logging.table' => 'missing_table']);

        $this->hit()->assertForbidden();

        config(['firewall.logging.table' => 'firewall_logs']); // the migrations roll back against this table
    }

    public function test_rows_fall_back_to_old_columns_until_migrated()
    {
        Schema::create('fw_plain', function ($table) {
            $table->id();
            $table->string('ip_address');
            $table->text('user_agent')->nullable();
            $table->string('method');
            $table->string('path');
            $table->string('action');
            $table->timestamps();
        });
        LogWriter::flushColumnCache();
        config(['firewall.logging.table' => 'fw_plain', 'firewall.blacklist' => ['1.2.3.4']]);

        $this->hit()->assertForbidden();

        $this->assertSame(1, DB::table('fw_plain')->count());
        LogWriter::flushColumnCache();
        config(['firewall.logging.table' => 'firewall_logs']);
    }

    public function test_queue_option_dispatches_a_job()
    {
        Queue::fake();
        config(['firewall.blacklist' => ['1.2.3.4'], 'firewall.logging.queue.enabled' => true]);

        $this->hit()->assertForbidden();

        Queue::assertPushed(WriteFirewallLogs::class);
        $this->assertSame(0, DB::table('firewall_logs')->count());
    }

    public function test_queued_job_writes_the_rows()
    {
        config(['firewall.blacklist' => ['1.2.3.4'], 'firewall.logging.queue.enabled' => true, 'queue.default' => 'sync']);

        $this->hit()->assertForbidden();

        $this->assertSame(1, DB::table('firewall_logs')->count());
    }
}
