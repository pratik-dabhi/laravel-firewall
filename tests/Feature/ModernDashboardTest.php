<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PratikDabhi\Firewall\Support\Dashboard;
use PratikDabhi\Firewall\Tests\TestCase;

class ModernDashboardTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewFirewall', fn ($user = null) => true);
    }

    protected function tearDown(): void
    {
        Dashboard::nonceUsing(null);

        parent::tearDown();
    }

    private function modern(): void
    {
        config(['firewall.dashboard.design' => 'modern']);
    }

    private function seedLogs(): void
    {
        DB::table('firewall_logs')->insert([
            ['ip_address' => '203.0.113.7', 'method' => 'GET', 'path' => '/', 'action' => 'block', 'created_at' => now(), 'updated_at' => now()],
            ['ip_address' => '203.0.113.8', 'method' => 'GET', 'path' => '/', 'action' => 'ratelimit', 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function test_modern_is_the_default_design_of_the_shipped_config()
    {
        $shipped = require __DIR__.'/../../config/firewall.php';

        $this->assertSame('modern', $shipped['dashboard']['design']);

        config(['firewall.dashboard.design' => null]);
        $this->assertSame('classic', Dashboard::design());
        config(['firewall.dashboard' => []]);
        $this->assertSame('modern', Dashboard::design());
    }

    public function test_classic_can_still_be_selected()
    {
        config(['firewall.dashboard.design' => 'classic']);

        $this->get('/firewall')->assertOk()->assertSee('Rules Management')->assertDontSee('fw-shell', false);
    }

    public function test_modern_design_renders_the_new_shell()
    {
        $this->modern();
        $this->seedLogs();

        $html = $this->get('/firewall')->assertOk()->getContent();

        $this->assertStringContainsString('class="fw-shell"', $html);
        $this->assertStringContainsString('href="#fw-main"', $html);                // skip link
        $this->assertStringContainsString('<main class="fw-main" id="fw-main"', $html);
        $this->assertStringContainsString('data-fw-theme-toggle', $html);
        $this->assertStringContainsString('aria-label="Main navigation"', $html);
        $this->assertStringContainsString('lang="en"', $html);
        $this->assertStringContainsString('/firewall/assets/firewall.css?v=', $html);
        $this->assertStringContainsString('/firewall/assets/firewall.js?v=', $html);
        $this->assertMatchesRegularExpression('/<a class="fw-nav-link" href="[^"]+\/firewall"[^>]*aria-current="page"/', $html);
        $this->assertStringContainsString('Blocks today', $html);
    }

    public function test_navigation_lists_every_page()
    {
        $this->modern();

        $html = $this->get('/firewall')->getContent();

        $this->assertStringNotContainsString('aria-disabled="true"', $html);
        foreach (['firewall.logs', 'firewall.rules.index', 'firewall.system'] as $name) {
            $this->assertStringContainsString('href="'.route($name).'"', $html);
        }
    }

    public function test_navigation_marks_available_pages_only()
    {
        $items = collect(Dashboard::navigation())->keyBy('key');

        $this->assertTrue($items['overview']['available']);
        $this->assertTrue($items['logs']['available']);
        $this->assertTrue($items['rules']['available']);
        $this->assertTrue($items['system']['available']);
        $this->assertSame(['Overview', 'Logs', 'Rules', 'System'], $items->pluck('label')->values()->all());
    }

    public function test_empty_state_is_shown_without_logs()
    {
        $this->modern();

        $this->get('/firewall')->assertSee('Nothing blocked yet');
    }

    public function test_threats_are_listed_with_links_to_the_logs()
    {
        $this->modern();
        $this->seedLogs();

        $this->get('/firewall')->assertSee(route('firewall.logs', ['action' => 'ratelimit']), false);
    }

    public function test_pages_make_no_external_requests()
    {
        $this->modern();
        $this->seedLogs();
        $this->app['env'] = 'local';

        foreach (['/firewall', '/firewall/logs', '/firewall/rules', '/firewall/system', '/firewall/styleguide'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            preg_match_all('#(?:src|href|action)="(https?://[^"]+)"#', $html, $urls);
            $external = array_filter($urls[1], fn ($url) => ! str_starts_with($url, config('app.url')) && ! str_contains($url, 'localhost'));

            $this->assertSame([], array_values($external), "external URL on $path");
            $this->assertStringNotContainsString('@import', $html);
            $this->assertStringNotContainsString('fonts.googleapis', $html);
        }
    }

    public function test_pages_work_under_a_strict_content_security_policy()
    {
        $this->modern();
        $this->seedLogs();
        $this->app['env'] = 'local';

        foreach (['/firewall', '/firewall/styleguide'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();

            $this->assertDoesNotMatchRegularExpression('/\sstyle="/', $html, "inline style attribute on $path");
            $this->assertDoesNotMatchRegularExpression('/<style[\s>]/', $html, "style element on $path");
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/', $html, "inline script on $path");
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $html, "inline event handler on $path");
            $this->assertDoesNotMatchRegularExpression('/href="javascript:/i', $html);
        }
    }

    public function test_csp_nonce_is_added_to_the_asset_tags()
    {
        $this->modern();
        Dashboard::nonceUsing(fn () => 'abc123');

        $html = $this->get('/firewall')->getContent();

        $this->assertStringContainsString('nonce="abc123"', $html);
        $this->assertSame(2, substr_count($html, 'nonce="abc123"'));
    }

    public function test_no_nonce_attribute_without_a_callback()
    {
        $this->modern();

        $this->assertStringNotContainsString('nonce=', $this->get('/firewall')->getContent());
    }

    public function test_flash_messages_become_toasts()
    {
        $this->modern();

        $this->withSession(['success' => 'Rule added successfully.'])->get('/firewall')
            ->assertSee('fw-toast-success', false)->assertSee('Rule added successfully.');
    }

    public function test_the_modern_dashboard_is_still_gated()
    {
        $this->modern();
        Gate::define('viewFirewall', fn ($user = null) => false);

        $this->get('/firewall')->assertForbidden();
    }

    public function test_styleguide_exists_only_in_local()
    {
        $this->modern();

        $this->get('/firewall/styleguide')->assertNotFound();

        $this->app['env'] = 'local';

        $this->get('/firewall/styleguide')->assertOk()->assertSee('Components');
    }

    public function test_styleguide_renders_every_component()
    {
        $this->modern();
        $this->app['env'] = 'local';

        $html = $this->get('/firewall/styleguide')->assertOk()->getContent();

        foreach ([
            'fw-stat', 'fw-btn-primary', 'fw-btn-danger', 'fw-icon-btn', 'fw-badge-success', 'fw-field', 'fw-input', 'fw-select',
            'fw-table', 'fw-tabs', 'fw-filter', 'fw-chip', 'fw-chart', 'fw-bar-svg', 'fw-check-warning', 'fw-code', 'fw-empty',
            'fw-toast-danger', '<dialog id="sg-dialog"', 'fw-drawer', 'data-fw-copy="203.0.113.7"',
        ] as $needle) {
            $this->assertStringContainsString($needle, $html, "styleguide is missing $needle");
        }
    }

    public function test_icons_used_in_views_exist_in_the_sprite()
    {
        $sprite = file_get_contents(__DIR__.'/../../resources/views/partials/icons.blade.php');
        preg_match_all('/id="fw-i-([a-z-]+)"/', $sprite, $defined);

        $used = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/../../resources/views')) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                $source = file_get_contents($file->getPathname());
                preg_match_all('/<x-firewall::icon\s+name="([a-z-]+)"/', $source, $m);
                preg_match_all('/\sicon="([a-z-]+)"/', $source, $m2);
                $used = array_merge($used, $m[1], $m2[1]);
            }
        }
        $used = array_merge($used, array_column(Dashboard::navigation(), 'icon'));

        $this->assertSame([], array_values(array_diff(array_unique($used), $defined[1])), 'icons missing from the sprite');
    }

    public function test_every_translation_key_used_exists()
    {
        $keys = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(__DIR__.'/../../resources/views')) as $file) {
            if ($file->isFile() && str_ends_with($file->getFilename(), '.blade.php')) {
                preg_match_all('/firewall::dashboard\.([a-z_]+(?:\.[a-z_]+)*)/', file_get_contents($file->getPathname()), $m);
                $keys = array_merge($keys, $m[1]);
            }
        }

        $missing = [];
        foreach (array_unique($keys) as $key) {
            if (! trans()->has("firewall::dashboard.$key")) {
                $missing[] = $key;
            }
        }

        $this->assertSame([], $missing, 'missing translation keys');
        $this->assertNotEmpty($keys);
    }
}
