<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('firewall_logs', function (Blueprint $table) {
            $table->string('reason', 64)->nullable()->index();
            $table->string('rule', 64)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->unsignedBigInteger('rule_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('firewall_logs')) {
            return;
        }

        Schema::table('firewall_logs', function (Blueprint $table) {
            $table->dropIndex(['reason']);
            $table->dropIndex(['rule_id']);
            $table->dropColumn(['reason', 'rule', 'country_code', 'rule_id']);
        });
    }
};
