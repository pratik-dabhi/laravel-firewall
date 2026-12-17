<?php

namespace PratikDabhi\Firewall\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Writes queued firewall log rows. A failure here is reported, never thrown,
 * so a database problem can not turn into an error for the visitor.
 */
class LogWriter
{
    /** Columns added in 3.1; dropped from rows until the migration has run. */
    public const ENRICHED = ['reason', 'rule', 'country_code', 'rule_id'];

    protected static array $columnCache = [];

    public function write(array $rows): void
    {
        if ($rows === []) {
            return;
        }

        try {
            $table = config('firewall.logging.table', 'firewall_logs');
            $rows = $this->compatible($table, $rows);

            $modelClass = config('firewall.logging.model');

            if ($modelClass && class_exists($modelClass)) {
                $modelClass::insert($rows);
            } else {
                DB::table($table)->insert($rows);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    protected function compatible(string $table, array $rows): array
    {
        $key = $table.'|'.config('database.default');

        static::$columnCache[$key] ??= Schema::hasColumn($table, 'reason');

        if (static::$columnCache[$key]) {
            return $rows;
        }

        return array_map(fn (array $row) => array_diff_key($row, array_flip(self::ENRICHED)), $rows);
    }

    public static function flushColumnCache(): void
    {
        static::$columnCache = [];
    }
}
