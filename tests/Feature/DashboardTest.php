<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use Illuminate\Support\Facades\Gate;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Tests\TestCase;

class DashboardTest extends TestCase
{
    private function allowDashboard(): void
    {
        Gate::define('viewFirewall', fn ($user = null) => true);
    }

    private function addRule(string $value, string $type = 'blacklist')
    {
        return $this->from('/firewall')->post('/firewall/rules', [
            'rule_type' => $type,
            'ip_or_range' => $value,
        ]);
    }

    public function test_dashboard_is_closed_by_default_outside_local()
    {
        $rule = FirewallRule::create(['rule_type' => 'blacklist', 'ip_or_range' => '5.5.5.5']);

        $this->get('/firewall')->assertForbidden();
        $this->get('/firewall/logs')->assertForbidden();
        $this->addRule('6.6.6.6', 'whitelist')->assertForbidden();
        $this->delete("/firewall/rules/{$rule->id}")->assertForbidden();

        $this->assertSame(1, FirewallRule::count());
    }

    public function test_dashboard_is_open_in_local_when_no_gate_is_defined()
    {
        $this->app['env'] = 'local';

        $this->get('/firewall')->assertOk();
        $this->get('/firewall/logs')->assertOk();
    }

    public function test_gate_grants_access()
    {
        $this->allowDashboard();

        $this->get('/firewall')->assertOk();
        $this->get('/firewall/logs')->assertOk();
    }

    public function test_gate_denies_access_even_in_local()
    {
        $this->app['env'] = 'local';
        Gate::define('viewFirewall', fn ($user = null) => false);

        $this->get('/firewall')->assertForbidden();
    }

    public function test_valid_addresses_and_ranges_are_saved()
    {
        $this->allowDashboard();

        foreach (['1.2.3.4', '10.0.0.0/8', '2001:db8::1', '2001:db8::/32'] as $value) {
            $this->addRule($value)->assertSessionHasNoErrors();
        }

        $this->assertSame(4, FirewallRule::count());
    }

    public function test_invalid_addresses_are_rejected()
    {
        $this->allowDashboard();

        foreach (['hello', '10.0.0.0/abc', '10.0.0.0/33', '2001:db8::/129', '1.2.3.4/'] as $value) {
            $this->addRule($value)->assertSessionHasErrors('ip_or_range');
        }

        $this->assertSame(0, FirewallRule::count());
    }

    public function test_duplicate_rule_shows_an_error_instead_of_crashing()
    {
        $this->allowDashboard();

        $this->addRule('1.2.3.4')->assertSessionHasNoErrors();
        $this->addRule('1.2.3.4')->assertRedirect('/firewall')->assertSessionHasErrors('ip_or_range');

        $this->get('/firewall')->assertSee('already exists');
    }
}
