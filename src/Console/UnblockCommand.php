<?php

namespace PratikDabhi\Firewall\Console;

use Illuminate\Console\Command;
use PratikDabhi\Firewall\Models\FirewallRule;

class UnblockCommand extends Command
{
    protected $signature = 'firewall:unblock {ip : IP address or CIDR range of the rule}';

    protected $description = 'Remove a firewall rule from the command line';

    public function handle(): int
    {
        $ip = (string) $this->argument('ip');
        $rules = FirewallRule::where('ip_or_range', $ip)->get();

        if ($rules->isEmpty()) {
            $this->error("No rule found for {$ip}.");

            return self::FAILURE;
        }

        $rules->each->delete();

        $this->info("Removed {$rules->count()} rule(s) for {$ip}.");

        return self::SUCCESS;
    }
}
