<?php

namespace PratikDabhi\Firewall\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttackDetected
{
    use Dispatchable, SerializesModels;

    public $ip;

    public $action;

    public $reason;

    public $rule;

    public $path;

    public function __construct(string $ip, string $action, ?string $reason, ?string $rule, string $path)
    {
        $this->ip = $ip;
        $this->action = $action;
        $this->reason = $reason;
        $this->rule = $rule;
        $this->path = $path;
    }
}
