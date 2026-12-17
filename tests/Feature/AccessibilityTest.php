<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Tests\TestCase;

/**
 * Structural accessibility checks that need no browser. They do not replace
 * a manual keyboard and screen reader pass, which is recorded in the pull request.
 */
class AccessibilityTest extends TestCase
{
    private const PAGES = ['/firewall', '/firewall/logs', '/firewall/rules', '/firewall/rules?new=1', '/firewall/rules?import=1', '/firewall/system', '/firewall/styleguide'];

    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewFirewall', fn ($user = null) => true);
        config(['firewall.dashboard.design' => 'modern']);
        $this->app['env'] = 'local';

        FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '198.18.0.1', 'description' => 'x']);
        DB::table('firewall_logs')->insert(['ip_address' => '203.0.113.7', 'method' => 'GET', 'path' => '/', 'action' => 'block', 'reason' => 'bot_detected', 'created_at' => now(), 'updated_at' => now()]);
    }

    protected function tearDown(): void
    {
        $this->app['env'] = 'testing';

        parent::tearDown();
    }

    private function dom(string $url): \DOMDocument
    {
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="utf-8"?>'.$this->get($url)->assertOk()->getContent());

        return $dom;
    }

    private function xpath(\DOMDocument $dom, string $query): \DOMNodeList
    {
        return (new \DOMXPath($dom))->query($query);
    }

    public function test_every_page_has_the_landmarks_a_skip_link_and_one_h1()
    {
        foreach (self::PAGES as $url) {
            $dom = $this->dom($url);

            $this->assertSame(1, $this->xpath($dom, '//h1')->length, "$url: exactly one h1");
            $this->assertSame(1, $this->xpath($dom, '//main')->length, "$url: main");
            $this->assertGreaterThanOrEqual(1, $this->xpath($dom, '//header')->length, "$url: header");
            $this->assertGreaterThanOrEqual(1, $this->xpath($dom, '//nav[@aria-label]')->length, "$url: labelled nav");
            $this->assertSame('#fw-main', $this->xpath($dom, '(//a)[1]')->item(0)->getAttribute('href'), "$url: skip link first");
            $this->assertNotSame('', $this->xpath($dom, '/html')->item(0)->getAttribute('lang'), "$url: lang");
            $this->assertNotSame('', trim($this->xpath($dom, '//title')->item(0)->textContent), "$url: title");
        }
    }

    public function test_ids_are_unique_and_references_resolve()
    {
        foreach (self::PAGES as $url) {
            $dom = $this->dom($url);
            $ids = [];

            foreach ($this->xpath($dom, '//*[@id]') as $node) {
                $id = $node->getAttribute('id');
                $this->assertArrayNotHasKey($id, $ids, "$url: duplicate id $id");
                $ids[$id] = true;
            }

            foreach (['for', 'aria-labelledby', 'aria-describedby', 'aria-controls', 'form'] as $attribute) {
                foreach ($this->xpath($dom, "//*[@$attribute]") as $node) {
                    foreach (preg_split('/\s+/', trim($node->getAttribute($attribute))) as $target) {
                        $this->assertArrayHasKey($target, $ids, "$url: $attribute=\"$target\" points nowhere");
                    }
                }
            }
        }
    }

    public function test_every_form_control_has_an_accessible_name()
    {
        foreach (self::PAGES as $url) {
            $dom = $this->dom($url);

            foreach ($this->xpath($dom, '//input[not(@type="hidden")] | //select | //textarea') as $control) {
                $id = $control->getAttribute('id');
                $named = $control->getAttribute('aria-label') !== ''
                    || ($id !== '' && $this->xpath($dom, "//label[@for='$id']")->length > 0);

                $this->assertTrue($named, "$url: unnamed control ".$control->getAttribute('name'));
            }
        }
    }

    public function test_every_button_and_link_has_text_or_a_label()
    {
        foreach (self::PAGES as $url) {
            $dom = $this->dom($url);

            foreach ($this->xpath($dom, '//button | //a[@href]') as $node) {
                $name = trim($node->textContent) !== '' || $node->getAttribute('aria-label') !== '' || $node->getAttribute('title') !== '';
                $this->assertTrue($name, "$url: unnamed ".$node->nodeName.' '.$node->getAttribute('class'));
            }
        }
    }

    public function test_tables_have_captions_and_scoped_headers()
    {
        foreach (self::PAGES as $url) {
            $dom = $this->dom($url);

            foreach ($this->xpath($dom, '//table') as $table) {
                $this->assertGreaterThan(0, (new \DOMXPath($dom))->query('.//caption', $table)->length, "$url: table caption");
                foreach ((new \DOMXPath($dom))->query('.//th', $table) as $th) {
                    $this->assertContains($th->getAttribute('scope'), ['col', 'row'], "$url: th scope");
                }
            }
        }
    }

    public function test_icons_are_hidden_from_assistive_tech_unless_labelled()
    {
        foreach (self::PAGES as $url) {
            $dom = $this->dom($url);

            foreach ($this->xpath($dom, '//svg[@class and contains(concat(" ", normalize-space(@class), " "), " fw-icon ")]') as $svg) {
                $this->assertTrue($svg->getAttribute('aria-hidden') === 'true' || $svg->getAttribute('role') === 'img', "$url: icon neither hidden nor labelled");
            }
        }
    }

    public function test_images_in_the_page_are_not_used_for_meaning()
    {
        foreach (self::PAGES as $url) {
            $this->assertSame(0, $this->xpath($this->dom($url), '//img[not(@alt)]')->length, "$url: img without alt");
        }
    }

    public function test_status_is_never_colour_only()
    {
        foreach (['/firewall/rules', '/firewall/system'] as $url) {
            $dom = $this->dom($url);

            foreach ($this->xpath($dom, '//*[contains(@class, "fw-badge-success") or contains(@class, "fw-badge-danger") or contains(@class, "fw-badge-warning")]') as $badge) {
                $this->assertNotSame('', trim($badge->textContent), "$url: badge without text");
            }
        }
    }

    public function test_dialogs_are_named_and_closable()
    {
        $dom = $this->dom('/firewall/rules');

        foreach ($this->xpath($dom, '//dialog') as $dialog) {
            $this->assertNotSame('', $dialog->getAttribute('aria-labelledby'), 'dialog '.$dialog->getAttribute('id').' needs a name');
            $this->assertGreaterThan(0, (new \DOMXPath($dom))->query('.//*[@data-fw-close]', $dialog)->length, 'dialog '.$dialog->getAttribute('id').' needs a close control');
        }
    }

    public function test_live_regions_exist_for_toasts_bulk_count_and_import_preview()
    {
        $this->assertStringContainsString('aria-live="polite"', $this->get('/firewall')->getContent());
        $this->assertStringContainsString('aria-live="polite"><strong data-fw-bulk-count>', $this->get('/firewall/rules')->getContent());
        $this->assertStringContainsString('data-fw-import-preview aria-live="polite"', $this->get('/firewall/rules?import=1')->getContent());
    }

    public function test_css_keeps_focus_motion_and_touch_target_rules()
    {
        $css = file_get_contents(__DIR__.'/../../resources/dist/firewall.css');

        $this->assertStringContainsString(':focus-visible', $css);
        $this->assertStringContainsString('prefers-reduced-motion: reduce', $css);
        $this->assertMatchesRegularExpression('/pointer: coarse.*min-height: 44px/s', $css);
        $this->assertDoesNotMatchRegularExpression('/outline:\s*(none|0)\s*;/', preg_replace('/:focus-visible[^}]*\}/', '', $css) ?? '', 'never remove outlines outside :focus-visible rules');
    }

    public function test_the_help_dialog_lists_the_shortcuts_the_script_implements()
    {
        $html = $this->get('/firewall')->getContent();
        $js = file_get_contents(__DIR__.'/../../resources/dist/firewall.js');

        $this->assertStringContainsString('id="fw-help"', $html);
        foreach (['g o', 'g l', 'g r', 'g s', '/', '?'] as $keys) {
            $this->assertStringContainsString('<kbd>'.explode(' ', $keys)[0].'</kbd>', $html);
        }
        foreach (['data-fw-nav', "event.key === '/'", "event.key === '?'", "o: 'overview'", "s: 'system'"] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
    }

    public function test_dashboard_pages_return_403_without_the_gate_in_both_designs()
    {
        Gate::define('viewFirewall', fn ($user = null) => false);

        foreach (['modern', 'classic'] as $design) {
            config(['firewall.dashboard.design' => $design]);

            foreach (['/firewall', '/firewall/logs'] as $url) {
                $this->get($url)->assertForbidden();
            }
        }

        config(['firewall.dashboard.design' => 'modern']);
        foreach (['/firewall/rules', '/firewall/system', '/firewall/assets/firewall.css'] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    public function test_a_published_classic_view_is_still_honoured()
    {
        config(['firewall.dashboard.design' => 'classic']);
        $directory = resource_path('views/vendor/firewall');
        @mkdir($directory, 0777, true);
        file_put_contents($directory.'/dashboard.blade.php', 'CUSTOMISED CLASSIC DASHBOARD');
        // Laravel registers this override path at boot only when the folder already exists.
        view()->getFinder()->prependNamespace('firewall', $directory);

        try {
            $this->get('/firewall')->assertOk()->assertSee('CUSTOMISED CLASSIC DASHBOARD');

            config(['firewall.dashboard.design' => 'modern']);
            $this->get('/firewall')->assertOk()->assertDontSee('CUSTOMISED CLASSIC DASHBOARD')->assertSee('fw-shell', false);
        } finally {
            @unlink($directory.'/dashboard.blade.php');
            @rmdir($directory);
            @rmdir(dirname($directory));
        }
    }
}
