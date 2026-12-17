<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use PratikDabhi\Firewall\Services\GeoIPServiceInterface;
use PratikDabhi\Firewall\Tests\TestCase;

class ResponseTest extends TestCase
{
    protected function defineRoutes($router)
    {
        $router->get('/', fn () => 'ok')->middleware('firewall');
    }

    public function test_rate_limit_returns_429_with_retry_after()
    {
        config(['firewall.rate_limit.max_attempts' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.5']);

        $this->get('/')->assertOk();
        $response = $this->get('/')->assertStatus(429);

        $this->assertGreaterThan(0, (int) $response->headers->get('Retry-After'));
    }

    public function test_rate_limit_json_response_returns_429_with_retry_after()
    {
        config(['firewall.rate_limit.max_attempts' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.6']);

        $this->getJson('/')->assertOk();
        $this->getJson('/')->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_rate_limit_can_be_disabled()
    {
        config([
            'firewall.rate_limit.enabled' => false,
            'firewall.rate_limit.max_attempts' => 1,
        ]);

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.7']);

        $this->get('/')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_blocked_json_response_does_not_reveal_the_rule()
    {
        config(['firewall.blacklist' => ['1.2.3.4']]);

        $this->withServerVariables(['REMOTE_ADDR' => '1.2.3.4'])
            ->getJson('/')
            ->assertStatus(403)
            ->assertJsonMissingPath('rule')
            ->assertJsonMissingPath('reason');
    }

    public function test_blocked_country_is_rejected()
    {
        config(['firewall.block_countries' => ['xx']]);

        $this->app->bind(GeoIPServiceInterface::class, fn () => new class implements GeoIPServiceInterface
        {
            public function getCountryCode(string $ip): ?string
            {
                return $ip === '203.0.113.1' ? 'XX' : 'YY';
            }
        });

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.1'])->get('/')->assertStatus(403);
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.2'])->get('/')->assertOk();
    }
}
