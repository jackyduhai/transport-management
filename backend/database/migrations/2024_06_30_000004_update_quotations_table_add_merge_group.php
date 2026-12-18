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
        // merge_group_id 字段已在 create_quotations_table 中统一定义
        if (Schema::hasTable('quotations') && !Schema::hasColumn('quotations', 'merge_group_id')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->uuid('merge_group_id')->nullable()->after('order_id')->comment('关联合并计费组');
                $table->index('merge_group_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('quotations') && Schema::hasColumn('quotations', 'merge_group_id')) {
            Schema::table('quotations', function (Blueprint $table) {
                $table->dropColumn('merge_group_id');
            });
        }
    }
};
