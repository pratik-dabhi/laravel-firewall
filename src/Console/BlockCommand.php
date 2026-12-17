<?php

namespace PratikDabhi\Firewall\Console;

use Illuminate\Console\Command;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Support\IpRange;
use Throwable;

class BlockCommand extends Command
{
    protected $signature = 'firewall:block {ip : IP address or CIDR range}
                            {--type=blacklist : blacklist, whitelist or cidr}
                            {--description= : Note shown in the dashboard}
                            {--expires= : When the rule ends, e.g. "+2 hours"}';

    protected $description = 'Add a firewall rule from the command line';

    public function handle(): int
    {
        $ip = (string) $this->argument('ip');
        $type = (string) $this->option('type');

        if (! IpRange::isValid($ip)) {
            $this->error("{$ip} is not a valid IPv4/IPv6 address or CIDR range.");

            return self::FAILURE;
        }

        if (! in_array($type, ['blacklist', 'whitelist', 'cidr'], true)) {
            $this->error('--type must be blacklist, whitelist or cidr.');

            return self::FAILURE;
        }

        $expires = null;

        if ($this->option('expires')) {
            try {
                $expires = now()->modify((string) $this->option('expires'));
            } catch (Throwable $e) {
                $expires = null;
            }

            if (! $expires || $expires->isPast()) {
                $this->error('--expires must describe a time in the future, e.g. "+2 hours".');

                return self::FAILURE;
            }
        }

        if (FirewallRule::where('ip_or_range', $ip)->exists()) {
            $this->error("A rule for {$ip} already exists.");

            return self::FAILURE;
        }

        $rule = FirewallRule::create([
            'rule_type' => $type,
            'ip_or_range' => $ip,
            'description' => $this->option('description'),
            'expires_at' => $expires,
        ]);

        $this->info("Rule #{$rule->id} added: {$type} {$ip}".($expires ? " until {$expires->toDateTimeString()}" : '').'.');

        return self::SUCCESS;
    }
}
