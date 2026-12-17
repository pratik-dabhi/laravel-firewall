<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Support\SetupChecks;
use PratikDabhi\Firewall\Tests\TestCase;

class SystemPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewFirewall', fn ($user = null) => true);
        config(['firewall.dashboard.design' => 'modern']);
    }

    private function checks(): array
    {
        SetupChecks::flush();

        return collect((new SetupChecks(fn () => DB::table('firewall_logs'), request()))->all())->keyBy('key')->all();
    }

    private function log(string $ip, $at = null): void
    {
        DB::table('firewall_logs')->insert(['ip_address' => $ip, 'method' => 'GET', 'path' => '/', 'action' => 'block', 'created_at' => $at ?? now(), 'updated_at' => $at ?? now()]);
    }

    public function test_system_page_shows_counts_and_grouped_settings()
    {
        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '203.0.113.7']);
        $this->log('203.0.113.7');
        config(['firewall.rate_limit.max_attempts' => 42, 'firewall.dashboard.design' => 'modern']);

        $html = $this->get('/firewall/system')->assertOk()->getContent();

        foreach (['Setup checks', 'At a glance', 'Database rules', 'Log entries', 'Rate limit', 'GeoIP', 'firewall.rate_limit.max_attempts', '>42<', 'FIREWALL_GEOIP_DRIVER', 'FIREWALL_LOG_RETENTION_DAYS', 'config/firewall.php'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertMatchesRegularExpression('#<a class="fw-nav-link" href="[^"]+/firewall/system"[^>]*aria-current="page"#', $html);
    }

    public function test_secrets_are_never_printed()
    {
        config(['firewall.geoip.ip_api.key' => 'SUPER-SECRET-KEY-123']);

        $html = $this->get('/firewall/system')->getContent();

        $this->assertStringNotContainsString('SUPER-SECRET-KEY-123', $html);
        $this->assertStringContainsString('IP_API_KEY', $html);
        $this->assertMatchesRegularExpression('#IP_API_KEY#', $html);
    }

    public function test_page_is_gated_and_modern_only_and_csp_clean()
    {
        $html = $this->get('/firewall/system')->getContent();
        $this->assertDoesNotMatchRegularExpression('/\sstyle="/', $html);
        $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/', $html);

        config(['firewall.dashboard.design' => 'classic']);
        $this->get('/firewall/system')->assertNotFound();

        config(['firewall.dashboard.design' => 'modern']);
        Gate::define('viewFirewall', fn ($user = null) => false);
        $this->get('/firewall/system')->assertForbidden();
    }

    public function test_migration_check()
    {
        $this->assertSame('ok', $this->checks()['migrations']['state']);

        Schema::table('firewall_rules', fn ($t) => $t->dropIndex(['expires_at']));
        Schema::table('firewall_rules', fn ($t) => $t->dropColumn('expires_at'));

        $check = $this->checks()['migrations'];
        $this->assertSame('warning', $check['state']);
        $this->assertStringContainsString('firewall_rules.expires_at', $check['params']['missing']);

        Schema::table('firewall_rules', fn ($t) => $t->timestamp('expires_at')->nullable()->index()); // so the migration can roll back
    }

    public function test_gate_check()
    {
        $this->app['env'] = 'local';
        $this->assertSame('info', $this->checks()['gate']['state']);

        $this->app['env'] = 'production';

        Gate::define('viewFirewall', fn ($user = null) => true);
        $this->assertSame('warning', $this->checks()['gate']['state']);

        SetupChecks::flush();
        Gate::define('viewFirewall', fn ($user) => $user !== null);
        $this->assertSame('ok', $this->checks()['gate']['state']);

        $this->app['env'] = 'testing'; // rolling migrations back asks for confirmation in production
    }

    public function test_proxy_check_warns_when_forwarded_for_is_ignored()
    {
        $request = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '203.0.113.7']);
        $check = collect((new SetupChecks(fn () => DB::table('firewall_logs'), $request))->all())->keyBy('key')['proxies'];

        $this->assertSame('warning', $check['state']);
        $this->assertSame('10.0.0.1', $check['params']['ip']);

        $plain = Request::create('/', 'GET', [], [], [], ['REMOTE_ADDR' => '10.0.0.1']);
        $this->assertSame('ok', collect((new SetupChecks(fn () => DB::table('firewall_logs'), $plain))->all())->keyBy('key')['proxies']['state']);
    }

    public function test_proxy_check_notes_when_nearly_all_logs_share_one_ip()
    {
        foreach (range(1, 60) as $i) {
            $this->log($i <= 58 ? '10.0.0.1' : "10.0.0.$i");
        }

        $check = $this->checks()['proxies'];

        $this->assertSame('info', $check['state']);
        $this->assertSame('10.0.0.1', $check['params']['ip']);
    }

    public function test_middleware_heartbeat()
    {
        $this->assertSame('warning', $this->checks()['middleware']['state']);

        SetupChecks::flush();
        $this->get('/firewall');
        $this->assertSame('warning', $this->checks()['middleware']['state'], 'dashboard routes do not use the firewall middleware');

        Route::middleware('firewall')->get('/protected', fn () => 'ok');
        $this->get('/protected')->assertOk();

        SetupChecks::flush();
        $this->assertSame('ok', $this->checks()['middleware']['state']);
    }

    public function test_retention_check()
    {
        config(['firewall.logging.retention_days' => 30]);
        $this->log('1.1.1.1', now()->subDays(5));
        $this->assertSame('ok', $this->checks()['retention']['state']);

        SetupChecks::flush();
        $this->log('1.1.1.2', now()->subDays(90));
        $stale = $this->checks()['retention'];
        $this->assertSame('warning', $stale['state']);
        $this->assertSame('stale', $stale['params']['reason']);

        SetupChecks::flush();
        config(['firewall.logging.retention_days' => 0]);
        $this->assertSame('info', $this->checks()['retention']['state']);
    }

    public function test_geoip_cache_and_queue_checks()
    {
        $this->assertSame('ok', $this->checks()['geoip']['state']);

        config(['firewall.block_countries' => ['US'], 'firewall.geoip.driver' => 'ip-api', 'firewall.geoip.ip_api.key' => null]);
        SetupChecks::flush();
        $this->assertSame('warning', $this->checks()['geoip']['state']);

        config(['firewall.geoip.ip_api.key' => 'k']);
        SetupChecks::flush();
        $this->assertSame('ok', $this->checks()['geoip']['state']);

        $this->app['env'] = 'production';
        config(['firewall.rate_limit.enabled' => true, 'cache.default' => 'array']);
        SetupChecks::flush();
        $this->assertSame('warning', $this->checks()['cache']['state']);

        config(['firewall.logging.queue.enabled' => true, 'queue.default' => 'sync']);
        SetupChecks::flush();
        $this->assertSame('warning', $this->checks()['queue']['state']);

        config(['queue.default' => 'database', 'queue.connections.database' => ['driver' => 'database']]);
        SetupChecks::flush();
        $this->assertSame('ok', $this->checks()['queue']['state']);

        $this->app['env'] = 'testing';
    }

    public function test_overview_lists_only_what_needs_attention_and_links_to_the_system_page()
    {
        $html = $this->get('/firewall')->getContent();

        $this->assertStringContainsString('Setup checks', $html);
        $this->assertStringContainsString('Firewall middleware', $html);
        $this->assertStringNotContainsString('Database migrations', $html);
        $this->assertStringContainsString('href="'.route('firewall.system').'"', $html);
        $this->assertStringContainsString('<span class="fw-sr-only">Warning: </span>', $html);
    }

    public function test_checks_are_cached_for_a_minute()
    {
        $this->assertSame('warning', $this->checks()['middleware']['state']);

        Cache::put(SetupChecks::HEARTBEAT_KEY, time());
        $cached = collect((new SetupChecks(fn () => DB::table('firewall_logs')))->all())->keyBy('key');

        $this->assertSame('warning', $cached['middleware']['state']);
    }

    public function test_a_broken_cache_never_breaks_the_heartbeat()
    {
        Cache::shouldReceive('has')->andThrow(new \RuntimeException('down'));

        SetupChecks::heartbeat();

        $this->assertTrue(true);
    }

    public function test_index_migration_adds_and_removes_the_indexes()
    {
        $names = fn () => collect(Schema::getIndexes('firewall_logs'))->pluck('name')->all();

        $this->assertContains('firewall_logs_created_reason_index', $names());
        $this->assertContains('firewall_logs_ip_created_index', $names());

        $migration = require __DIR__.'/../../database/migrations/2027_01_03_000000_add_overview_indexes_to_firewall_logs_table.php';
        $migration->down();

        $this->assertNotContains('firewall_logs_created_reason_index', $names());
        $this->assertNotContains('firewall_logs_ip_created_index', $names());

        $migration->up();
        $this->assertContains('firewall_logs_ip_created_index', $names());
    }

    public function test_flash_messages_come_from_the_language_file()
    {
        app('translator')->addLines(['dashboard.flash.rule_added' => 'Regel hinzugefügt.'], 'en', 'firewall');

        $this->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '203.0.113.7'])->assertSessionHas('success', 'Regel hinzugefügt.');
    }

    public function test_translation_files_can_be_published_and_overridden()
    {
        $this->assertArrayHasKey('firewall-lang', ServiceProvider::$publishGroups);

        app('translator')->addLines(['dashboard.nav.logs' => 'Protokolle'], 'en', 'firewall');

        $this->get('/firewall')->assertSee('Protokolle');
    }
}
