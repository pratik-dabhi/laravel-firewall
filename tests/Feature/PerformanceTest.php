<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PHPUnit\Framework\Attributes\Group;
use PratikDabhi\Firewall\Tests\TestCase;

/**
 * The modern pages must stay fast on a big log table (SQLite, 100,000 rows).
 * Limits are generous so a slow CI runner does not make them flaky; the real
 * guard is the query count, which does not depend on the machine.
 */
#[Group('performance')]
class PerformanceTest extends TestCase
{
    private const ROWS = 100_000;

    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewFirewall', fn ($user = null) => true);
        config(['firewall.dashboard.design' => 'modern']);

        $reasons = ['bot_detected', 'rate_limit', 'blacklist', 'country_block'];
        $now = now();
        $batch = [];

        foreach (range(1, self::ROWS) as $i) {
            $at = $now->copy()->subSeconds(($i * 7) % (14 * 86400))->toDateTimeString();
            $batch[] = [
                'ip_address' => '203.0.'.($i % 250).'.'.($i % 200 + 1), 'method' => 'GET', 'path' => '/wp-login.php?i='.$i,
                'action' => $i % 4 === 1 ? 'ratelimit' : 'block', 'reason' => $reasons[$i % 4], 'country_code' => 'US',
                'created_at' => $at, 'updated_at' => $at,
            ];

            if (count($batch) === 500) {
                DB::table('firewall_logs')->insert($batch);
                $batch = [];
            }
        }
    }

    private function measure(string $url): array
    {
        DB::enableQueryLog();
        $start = microtime(true);
        $this->get($url)->assertOk();
        $ms = (microtime(true) - $start) * 1000;

        $queries = collect(DB::getQueryLog())->filter(fn ($q) => ! str_contains($q['query'], 'pragma_') && ! str_contains($q['query'], 'sqlite_master'));
        DB::flushQueryLog();

        fwrite(STDERR, sprintf("\n[perf] %-28s %6.0f ms  %2d queries", $url, $ms, $queries->count()));

        return [$ms, $queries->count()];
    }

    public function test_overview_on_100k_rows()
    {
        [$ms, $queries] = $this->measure('/firewall');
        $this->assertLessThanOrEqual(11, $queries);
        $this->assertLessThan(1500, $ms);

        [$cached] = $this->measure('/firewall');
        $this->assertLessThan(1500, $cached);
    }

    public function test_logs_and_filters_on_100k_rows()
    {
        foreach (['/firewall/logs', '/firewall/logs?per_page=100&page=40', '/firewall/logs?reason=bot_detected&country=US', '/firewall/logs?search=203.0.1&from='.now()->subDays(3)->toDateString()] as $url) {
            [$ms, $queries] = $this->measure($url);

            $this->assertLessThanOrEqual(12, $queries, $url);
            $this->assertLessThan(2500, $ms, $url);
        }
    }

    public function test_system_page_on_100k_rows()
    {
        [$ms, $queries] = $this->measure('/firewall/system');

        $this->assertLessThanOrEqual(14, $queries);
        $this->assertLessThan(2000, $ms);
    }
}
