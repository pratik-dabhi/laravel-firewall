<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Indexes for the dashboard: blocks per day and reason, and the history of one IP.
 * Additive and safe to skip: the dashboard works without them, only slower on big tables.
 */
return new class extends Migration
{
    private function table(): string
    {
        return config('firewall.logging.table', 'firewall_logs');
    }

    public function up(): void
    {
        $table = $this->table();

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            if (Schema::hasColumn($table, 'reason')) {
                $blueprint->index(['created_at', 'reason'], 'firewall_logs_created_reason_index');
            }

            $blueprint->index(['ip_address', 'created_at'], 'firewall_logs_ip_created_index');
        });
    }

    public function down(): void
    {
        $table = $this->table();

        if (! Schema::hasTable($table)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($table) {
            if (Schema::hasColumn($table, 'reason')) {
                $blueprint->dropIndex('firewall_logs_created_reason_index');
            }

            $blueprint->dropIndex('firewall_logs_ip_created_index');
        });
    }
};
