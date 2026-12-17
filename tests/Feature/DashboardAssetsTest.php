<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use PratikDabhi\Firewall\Support\Dashboard;
use PratikDabhi\Firewall\Tests\TestCase;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DashboardAssetsTest extends TestCase
{
    private function open(): void
    {
        Gate::define('viewFirewall', fn ($user = null) => true);
    }

    public function test_assets_are_behind_the_dashboard_gate()
    {
        $this->get('/firewall/assets/firewall.css')->assertForbidden();
        $this->get('/firewall/assets/firewall.js')->assertForbidden();
    }

    public function test_css_and_js_are_served_with_the_right_headers()
    {
        $this->open();

        $css = $this->get('/firewall/assets/firewall.css')->assertOk();
        $this->assertStringContainsString('text/css', $css->headers->get('Content-Type'));
        $this->assertSame('nosniff', $css->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('private', $css->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=31536000', $css->headers->get('Cache-Control'));
        $this->assertNotEmpty($css->headers->get('ETag'));
        $this->assertStringContainsString('--fw-accent', $css->getContent());

        $js = $this->get('/firewall/assets/firewall.js')->assertOk();
        $this->assertStringContainsString('javascript', $js->headers->get('Content-Type'));
    }

    public function test_matching_etag_returns_not_modified()
    {
        $this->open();

        $etag = $this->get('/firewall/assets/firewall.css')->headers->get('ETag');

        $this->get('/firewall/assets/firewall.css', ['If-None-Match' => $etag])->assertStatus(304);
    }

    public function test_only_allow_listed_files_exist()
    {
        $this->open();

        foreach (['composer.json', 'firewall.php', 'firewall.css.map', 'FIREWALL.CSS', '..%2F..%2Fcomposer.json', '%2e%2e%2fcomposer.json', 'x.php', '.env'] as $name) {
            $this->get('/firewall/assets/'.$name)->assertNotFound();
        }
    }

    public function test_asset_urls_carry_a_version_that_changes_with_the_content()
    {
        $url = Dashboard::asset('firewall.css');

        $this->assertStringContainsString('/firewall/assets/firewall.css', $url);
        $this->assertStringContainsString('v='.Dashboard::assetVersion('firewall.css'), $url);
        $this->assertSame(10, strlen(Dashboard::assetVersion('firewall.css')));
    }

    public function test_unknown_asset_names_are_rejected_when_building_urls()
    {
        $this->expectException(NotFoundHttpException::class);

        Dashboard::asset('secrets.txt');
    }

    public function test_a_published_copy_takes_precedence()
    {
        $directory = public_path('vendor/firewall');
        @mkdir($directory, 0777, true);
        file_put_contents($directory.'/firewall.css', '/* published */');

        try {
            $this->assertStringContainsString('vendor/firewall/firewall.css', Dashboard::asset('firewall.css'));
            $this->assertStringNotContainsString('/firewall/assets/', Dashboard::asset('firewall.css'));
        } finally {
            @unlink($directory.'/firewall.css');
            @rmdir($directory);
            @rmdir(dirname($directory));
        }
    }

    public function test_assets_can_be_published()
    {
        $this->assertArrayHasKey('firewall-assets', ServiceProvider::$publishGroups);
        $this->assertArrayHasKey('firewall-lang', ServiceProvider::$publishGroups);
    }
}
