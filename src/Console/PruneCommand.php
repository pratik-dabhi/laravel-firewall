<?php

namespace PratikDabhi\Firewall\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneCommand extends Command
{
    protected $signature = 'firewall:prune {--days= : Delete logs older than this many days} {--dry-run : Only count, delete nothing}';

    protected $description = 'Delete old firewall log entries';

    public function handle(): int
    {
        $days = $this->option('days') ?? config('firewall.logging.retention_days');

        if ($days === null || $days === '') {
            $this->info('No retention period set. Pass --days or set logging.retention_days.');

            return self::SUCCESS;
        }

        if (! ctype_digit((string) $days) || (int) $days < 1) {
            $this->error('--days must be a positive whole number.');

            return self::FAILURE;
        }

        $cutoff = now()->subDays((int) $days);
        $table = config('firewall.logging.table', 'firewall_logs');
        $query = fn () => DB::table($table)->where('created_at', '<', $cutoff);

        if ($this->option('dry-run')) {
            $this->info("{$query()->count()} log entries older than {$days} days would be deleted.");

            return self::SUCCESS;
        }

        $deleted = 0;

        do {
            $ids = $query()->orderBy('id')->limit(1000)->pluck('id');
            $count = $ids->isEmpty() ? 0 : DB::table($table)->whereIn('id', $ids)->delete();
            $deleted += $count;
        } while ($count > 0);

        $this->info("Deleted {$deleted} log entries older than {$days} days.");

        return self::SUCCESS;
    }
}
