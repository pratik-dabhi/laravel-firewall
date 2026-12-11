<?php

namespace PratikDabhi\Firewall\Tests\Feature;

use PratikDabhi\Firewall\Tests\TestCase;

class DashboardDisabledTest extends TestCase
{
    protected function getEnvironmentSetUp($app)
    {
        parent::getEnvironmentSetUp($app);

        $app['config']->set('firewall.dashboard.enabled', false);
    }

    public function test_dashboard_routes_are_not_registered()
    {
        $this->get('/firewall')->assertNotFound();
        $this->get('/firewall/logs')->assertNotFound();
    }
}
