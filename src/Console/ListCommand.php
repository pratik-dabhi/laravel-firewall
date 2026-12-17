<?php

namespace PratikDabhi\Firewall\Console;

use Illuminate\Console\Command;
use PratikDabhi\Firewall\Models\FirewallRule;

class ListCommand extends Command
{
    protected $signature = 'firewall:list {--type= : Only this rule type} {--active : Only active, unexpired rules}';

    protected $description = 'List database firewall rules';

    public function handle(): int
    {
        $query = FirewallRule::query()->orderBy('id');

        if ($type = $this->option('type')) {
            $query->where('rule_type', $type);
        }

        $rules = $query->get();

        if ($this->option('active')) {
            $rules = $rules->filter(fn (FirewallRule $rule) => $rule->is_active && ! $rule->isExpired());
        }

        if ($rules->isEmpty()) {
            $this->info('No rules found.');

            return self::SUCCESS;
        }

        $this->table(
            ['ID', 'Type', 'IP / Range', 'Active', 'Expires', 'Description'],
            $rules->map(fn (FirewallRule $rule) => [
                $rule->id,
                $rule->rule_type,
                $rule->ip_or_range,
                $rule->is_active ? 'yes' : 'no',
                $rule->expires_at?->toDateTimeString() ?? '-',
                $rule->description ?? '-',
            ])->all()
        );

        return self::SUCCESS;
    }
}
