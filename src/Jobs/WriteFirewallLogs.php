<?php

namespace PratikDabhi\Firewall\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use PratikDabhi\Firewall\Services\LogWriter;

class WriteFirewallLogs implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public function __construct(public array $rows) {}

    public function handle(LogWriter $writer): void
    {
        $writer->write($this->rows);
    }
}
