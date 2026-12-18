<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 运输周期字段已在 create_quotations_table 中统一定义
        if (Schema::hasTable('quotations') && !Schema::hasColumn('quotations', 'transport_cycle_days')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->integer('transport_cycle_days')->nullable()->after('final_amount')->comment('运输周期（天）');
                $table->date('estimated_arrival_date')->nullable()->after('transport_cycle_days')->comment('预计到达日期');
                $table->index('estimated_arrival_date');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('quotations') && Schema::hasColumn('quotations', 'transport_cycle_days')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->dropColumn(['transport_cycle_days', 'estimated_arrival_date']);
            });
        }
    }
};
