<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Tests\TestCase;

class FirewallMiddlewareTest extends TestCase
{
    protected function defineRoutes($router)
    {
        $router->get('/', function () {
            return 'ok';
        })->middleware('firewall');
    }

    public function test_allowed_ip_passes_through()
    {
        $this->get('/', ['REMOTE_ADDR' => '127.0.0.1'])
            ->assertStatus(200)
            ->assertSee('ok');
    }

    public function test_blocked_ip_gets_403()
    {
        config(['firewall.blacklist' => ['1.2.3.4']]);

        $this->get('/', ['REMOTE_ADDR' => '1.2.3.4'])->assertStatus(403);
    }

    public function test_rate_limited_ip_gets_429_after_threshold()
    {
        config(['firewall.rate_limit.max_attempts' => 3]);
        config(['firewall.rate_limit.decay_seconds' => 60]);

        for ($i = 0; $i < 3; $i++) {
            $this->get('/', ['REMOTE_ADDR' => '10.0.0.1'])->assertStatus(200);
        }

        $this->get('/', ['REMOTE_ADDR' => '10.0.0.1'])->assertStatus(429);
    }

    public function test_bot_user_agent_gets_403()
    {
        $this->withServerVariables([
            'HTTP_USER_AGENT' => 'sqlmap/1.0',
            'REMOTE_ADDR' => '10.0.0.2',
        ])->get('/')->assertStatus(403);
    }

    public function test_database_rules_are_enforced()
    {
        // Setup DB
        $this->artisan('migrate');

        FirewallRule::create([
            'rule_type' => 'blacklist',
            'ip_or_range' => '5.5.5.5',
        ]);

        $this->get('/', ['REMOTE_ADDR' => '5.5.5.5'])->assertStatus(403);
    }
}
