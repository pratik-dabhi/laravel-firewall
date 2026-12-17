<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Tests\TestCase;

class RulesPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Gate::define('viewFirewall', fn ($user = null) => true);
        config(['firewall.dashboard.design' => 'modern']);
    }

    private function rule(string $ip, array $extra = []): FirewallRule
    {
        return FirewallRule::create(array_merge(['rule_type' => 'blacklist', 'ip_or_range' => $ip], $extra));
    }

    public function test_page_lists_rules_with_status_expiry_and_hits()
    {
        $a = $this->rule('203.0.113.7', ['description' => 'scanner', 'expires_at' => now()->addHours(2)]);
        $this->rule('203.0.113.8', ['is_active' => false]);
        $this->rule('203.0.113.9', ['expires_at' => now()->subHour()]);
        DB::table('firewall_logs')->insert(['ip_address' => '203.0.113.7', 'method' => 'GET', 'path' => '/', 'action' => 'block', 'rule_id' => $a->id, 'created_at' => now(), 'updated_at' => now()]);

        $html = $this->get('/firewall/rules')->assertOk()->getContent();

        $this->assertStringContainsString('<caption class="fw-sr-only">Firewall rules</caption>', $html);
        $this->assertStringContainsString('scanner', $html);
        $this->assertStringContainsString('Active', $html);
        $this->assertStringContainsString('Disabled', $html);
        $this->assertStringContainsString('Expired', $html);
        $this->assertStringContainsString('Your IP: 127.0.0.1', $html);
        $this->assertStringContainsString('aria-label="Delete 203.0.113.7"', $html);
        $this->assertStringContainsString('aria-label="Disable 203.0.113.7"', $html);
        $this->assertStringContainsString('aria-label="Enable 203.0.113.8"', $html);
        $this->assertMatchesRegularExpression('#<a class="fw-nav-link" href="[^"]+/firewall/rules"[^>]*aria-current="page"#', $html);
    }

    public function test_page_is_not_available_in_the_classic_design()
    {
        config(['firewall.dashboard.design' => 'classic']);

        $this->get('/firewall/rules')->assertNotFound();
    }

    public function test_filters_by_type_status_and_search()
    {
        $this->rule('198.18.0.5', ['description' => 'scanner']);
        $this->rule('198.51.100.0/24', ['rule_type' => 'cidr']);
        $this->rule('192.0.2.1', ['rule_type' => 'whitelist', 'is_active' => false]);
        $this->rule('192.0.2.2', ['expires_at' => now()->subDay()]);

        $this->get('/firewall/rules?type=cidr')->assertSee('198.51.100.0/24')->assertDontSee('198.18.0.5');
        $this->get('/firewall/rules?status=disabled')->assertSee('192.0.2.1')->assertDontSee('198.18.0.5');
        $this->get('/firewall/rules?status=expired')->assertSee('192.0.2.2')->assertDontSee('198.18.0.5');
        $this->get('/firewall/rules?status=active')->assertSee('198.18.0.5')->assertDontSee('192.0.2.2')->assertDontSee('192.0.2.1');
        $this->get('/firewall/rules?search=scanner')->assertSee('198.18.0.5')->assertDontSee('198.51.100.0/24');
        $this->get('/firewall/rules?search=198.51')->assertSee('198.51.100.0/24');
    }

    public function test_search_treats_like_wildcards_literally_and_ignores_garbage()
    {
        $this->rule('198.18.0.5');

        $this->get('/firewall/rules?search=%25')->assertOk()->assertDontSee('198.18.0.5');
        $this->get('/firewall/rules?search[]=x&type[]=y&status[]=z')->assertOk()->assertSee('198.18.0.5');
        $this->get('/firewall/rules?type=nonsense&status=nonsense')->assertOk()->assertSee('198.18.0.5');
    }

    public function test_tabs_show_counts_and_keep_the_other_filters()
    {
        $this->rule('198.18.0.5');
        $this->rule('203.0.113.8');
        $this->rule('198.51.100.0/24', ['rule_type' => 'cidr']);

        $html = str_replace('&amp;', '&', $this->get('/firewall/rules?status=active')->getContent());

        $this->assertStringContainsString('rules?status=active&type=cidr', $html);
        $this->assertMatchesRegularExpression('#All\s*<span class="fw-badge">3</span>#', $html);
    }

    public function test_pagination_is_25_per_page()
    {
        foreach (range(1, 30) as $i) {
            $this->rule("10.0.0.$i");
        }

        $this->get('/firewall/rules')->assertSee('Showing 1 to 25 of 30');
        $this->get('/firewall/rules?page=2')->assertSee('Showing 26 to 30 of 30');
    }

    public function test_empty_states()
    {
        $this->get('/firewall/rules')->assertSee('No rules yet');

        $this->rule('203.0.113.7');
        $this->get('/firewall/rules?search=zzz')->assertSee('No rules match these filters');
    }

    public function test_add_and_import_forms_exist_as_drawers_and_as_plain_pages()
    {
        $html = $this->get('/firewall/rules')->getContent();
        $this->assertStringContainsString('<dialog id="fw-add"', $html);
        $this->assertStringContainsString('<dialog id="fw-import"', $html);
        $this->assertStringContainsString('data-fw-open="fw-add"', $html);
        $this->assertStringContainsString('href="'.route('firewall.rules.index', ['new' => 1]).'"', $html);

        $plain = $this->get('/firewall/rules?new=1')->getContent();
        $this->assertStringContainsString('action="'.route('firewall.rules.store').'"', $plain);
        $this->assertStringNotContainsString('<dialog id="fw-add"', $plain);

        $this->get('/firewall/rules?import=1')->assertSee('name="entries"', false)->assertDontSee('<dialog id="fw-import"', false);
    }

    public function test_add_form_defaults_to_blacklist_even_when_the_last_listed_rule_is_a_whitelist()
    {
        $this->rule('203.0.113.7', ['rule_type' => 'whitelist']);

        $html = $this->get('/firewall/rules')->getContent();

        $this->assertMatchesRegularExpression('#<option value="blacklist" selected>#', $html);
        $this->assertDoesNotMatchRegularExpression('#<option value="whitelist" selected>#', $html);
    }

    public function test_adding_a_rule_with_errors_shows_the_form_again_with_the_message()
    {
        $response = $this->from('/firewall/rules')->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => 'nope']);
        $response->assertRedirect('/firewall/rules');

        $this->followingRedirects()->from('/firewall/rules')->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => 'nope'])
            ->assertSee('aria-invalid="true"', false)->assertSee('value="nope"', false);
    }

    public function test_adding_a_rule_that_blocks_your_own_address_is_refused()
    {
        foreach ([['blacklist', '127.0.0.1'], ['cidr', '127.0.0.0/8']] as [$type, $value]) {
            $this->from('/firewall/rules')->post('/firewall/rules', ['rule_type' => $type, 'ip_or_range' => $value])
                ->assertSessionHasErrors('self_block');
        }
        $this->assertDatabaseCount('firewall_rules', 0);

        $this->followingRedirects()->from('/firewall/rules')->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '127.0.0.1'])
            ->assertSee('would block your own address (127.0.0.1)')->assertSee('name="confirm_self"', false);
    }

    public function test_your_own_address_can_be_blocked_after_confirming_and_whitelisted_freely()
    {
        $this->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '127.0.0.1', 'confirm_self' => '1'])->assertSessionHasNoErrors();
        $this->post('/firewall/rules', ['rule_type' => 'whitelist', 'ip_or_range' => '127.0.0.0/8'])->assertSessionHasNoErrors();
        $this->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '203.0.113.7'])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('firewall_rules', 3);
    }

    public function test_the_self_block_guard_also_covers_editing()
    {
        $rule = $this->rule('203.0.113.7');

        $this->put('/firewall/rules/'.$rule->id, ['rule_type' => 'blacklist', 'ip_or_range' => '127.0.0.1'])->assertSessionHasErrors('self_block');
        $this->assertSame('203.0.113.7', $rule->fresh()->ip_or_range);
    }

    public function test_the_classic_design_keeps_allowing_it()
    {
        config(['firewall.dashboard.design' => 'classic']);

        $this->post('/firewall/rules', ['rule_type' => 'blacklist', 'ip_or_range' => '127.0.0.1'])->assertSessionHasNoErrors();
    }

    public function test_edit_page_and_update_redirect_back_to_the_rules_page()
    {
        $rule = $this->rule('203.0.113.7', ['description' => 'old']);

        $this->get('/firewall/rules/'.$rule->id.'/edit')->assertOk()->assertSee('Edit rule #'.$rule->id)->assertSee('value="203.0.113.7"', false)->assertSee('class="fw-shell"', false);

        $this->put('/firewall/rules/'.$rule->id, ['rule_type' => 'blacklist', 'ip_or_range' => '203.0.113.9', 'description' => 'new'])
            ->assertRedirect(route('firewall.rules.index'));
        $this->assertSame('203.0.113.9', $rule->fresh()->ip_or_range);
    }

    public function test_single_rule_actions_still_work()
    {
        $rule = $this->rule('203.0.113.7');

        $this->patch('/firewall/rules/'.$rule->id.'/toggle')->assertRedirect();
        $this->assertFalse($rule->fresh()->is_active);

        $this->delete('/firewall/rules/'.$rule->id)->assertRedirect();
        $this->assertDatabaseCount('firewall_rules', 0);
    }

    public function test_bulk_disable_enable_and_delete()
    {
        $a = $this->rule('203.0.113.1');
        $b = $this->rule('203.0.113.2');
        $c = $this->rule('203.0.113.3');

        $this->post('/firewall/rules/bulk', ['action' => 'disable', 'ids' => [$a->id, $b->id]])->assertSessionHas('success', '2 rules disabled.');
        $this->assertFalse($a->fresh()->is_active);
        $this->assertTrue($c->fresh()->is_active);

        $this->post('/firewall/rules/bulk', ['action' => 'enable', 'ids' => [$a->id]])->assertSessionHas('success', '1 rule enabled.');
        $this->assertTrue($a->fresh()->is_active);

        $this->post('/firewall/rules/bulk', ['action' => 'delete', 'ids' => [$a->id, $b->id, 99999]])->assertSessionHas('success', '2 rules deleted.');
        $this->assertDatabaseCount('firewall_rules', 1);
    }

    public function test_bulk_changes_take_effect_for_the_firewall_immediately()
    {
        $rule = $this->rule('203.0.113.1');
        $this->assertCount(1, FirewallRule::getActiveRules()->get('blacklist'));

        $this->post('/firewall/rules/bulk', ['action' => 'disable', 'ids' => [$rule->id]]);

        $this->assertCount(0, FirewallRule::getActiveRules()->get('blacklist', collect()));
    }

    public function test_bulk_validation()
    {
        $this->post('/firewall/rules/bulk', ['action' => 'delete'])->assertSessionHasErrors('ids');
        $this->post('/firewall/rules/bulk', ['action' => 'nuke', 'ids' => [1]])->assertSessionHasErrors('action');
        $this->post('/firewall/rules/bulk', ['action' => 'delete', 'ids' => ['abc']])->assertSessionHasErrors('ids.0');
        $this->post('/firewall/rules/bulk', ['action' => 'delete', 'ids' => range(1, 501)])->assertSessionHasErrors('ids');
    }

    public function test_bulk_is_gated_and_requires_csrf_protection_via_web_middleware()
    {
        Gate::define('viewFirewall', fn ($user = null) => false);

        $this->post('/firewall/rules/bulk', ['action' => 'delete', 'ids' => [1]])->assertForbidden();
        $this->get('/firewall/rules')->assertForbidden();
    }

    public function test_rows_have_bulk_checkboxes_and_the_confirm_dialog()
    {
        $this->rule('203.0.113.7');

        $html = $this->get('/firewall/rules')->getContent();

        $this->assertStringContainsString('name="ids[]"', $html);
        $this->assertStringContainsString('data-fw-select-all', $html);
        $this->assertStringContainsString('data-fw-confirm="Delete the selected rules (:count)?', $html);
        $this->assertStringContainsString('<dialog id="fw-confirm"', $html);
        $this->assertStringContainsString('<strong data-fw-bulk-count>0</strong>', $html);
    }

    public function test_page_is_escaped_and_csp_clean()
    {
        $this->rule('203.0.113.7', ['description' => '<script>alert(1)</script>']);

        $html = $this->get('/firewall/rules')->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        foreach (['/firewall/rules', '/firewall/rules?new=1', '/firewall/rules?import=1'] as $url) {
            $page = $this->get($url)->getContent();
            $this->assertDoesNotMatchRegularExpression('/\sstyle="/', $page, $url);
            $this->assertDoesNotMatchRegularExpression('/\son[a-z]+="/', $page, $url);
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\ssrc=)[^>]*>/', $page, $url);
        }
    }

    public function test_overview_links_to_the_rules_page_now_that_it_exists()
    {
        $html = $this->get('/firewall')->getContent();

        $this->assertStringContainsString('href="'.route('firewall.rules.index').'"', $html);
        $this->assertStringNotContainsString('<span class="fw-nav-link" aria-disabled="true">'."\n".'                                <svg class="fw-icon" aria-hidden="true" focusable="false"><use href="#fw-i-sliders"', $html);
    }

    public function test_rules_page_makes_a_bounded_number_of_queries()
    {
        foreach (range(1, 25) as $i) {
            $this->rule("10.0.0.$i");
        }

        DB::enableQueryLog();
        $this->get('/firewall/rules')->assertOk();
        $queries = collect(DB::getQueryLog())->filter(fn ($q) => ! str_contains($q['query'], 'pragma_') && ! str_contains($q['query'], 'sqlite_master'));

        $this->assertLessThanOrEqual(8, $queries->count(), $queries->pluck('query')->implode("\n"));
    }
}
