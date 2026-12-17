<?php

namespace PratikDabhi\Firewall\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use PratikDabhi\Firewall\Models\FirewallRule;
use PratikDabhi\Firewall\Services\FirewallManager;
use PratikDabhi\Firewall\Services\GeoIPManager;
use PratikDabhi\Firewall\Services\GeoIPServiceInterface;
use Throwable;

class StatusCommand extends Command
{
    protected $signature = 'firewall:status';

    protected $description = 'Show the firewall state at a glance';

    public function handle(): int
    {
        $table = config('firewall.logging.table', 'firewall_logs');

        try {
            $activeRules = FirewallRule::getActiveRules()->flatten()->count();
            $logSize = DB::table($table)->count();
            $today = DB::table($table)->where('created_at', '>=', now()->startOfDay())->count()
                + (int) Cache::get(FirewallManager::suppressedCounterKey(), 0);
        } catch (Throwable $e) {
            $this->error('Could not read the firewall tables. Did you run the migrations?');

            return self::FAILURE;
        }

        $retention = config('firewall.logging.retention_days');
        $geo = app(GeoIPServiceInterface::class);

        $this->table(['Setting', 'Value'], [
            ['Enabled', config('firewall.enabled') ? 'yes' : 'no'],
            ['Active database rules', $activeRules],
            ['Blocks today', $today],
            ['Log entries', $logSize],
            ['Log retention', $retention ? "{$retention} days" : 'keep forever'],
            ['GeoIP driver', $geo instanceof GeoIPManager ? $geo->driverName() : $geo::class],
            ['Blocked countries', implode(', ', config('firewall.block_countries', [])) ?: '-'],
        ]);

        return self::SUCCESS;
    }
}
