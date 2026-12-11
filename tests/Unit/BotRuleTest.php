<?php

namespace PratikDabhi\Firewall\Tests\Unit;

use PratikDabhi\Firewall\Services\Rules\BotRule;
use PratikDabhi\Firewall\Tests\TestCase;

class BotRuleTest extends TestCase
{
    public function test_scanner_user_agent_is_blocked()
    {
        request()->headers->set('User-Agent', 'SQLMap/1.7');

        $this->assertTrue((new BotRule())->isBlocked('8.8.8.8', []));
    }

    public function test_browser_user_agent_is_allowed()
    {
        request()->headers->set('User-Agent', 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0');

        $this->assertFalse((new BotRule())->isBlocked('8.8.8.8', []));
    }
}
