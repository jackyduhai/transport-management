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
        // 合并相关字段已在 create_orders_table 中统一定义
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'merge_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->uuid('customer_department_id')->nullable()->after('customer_name')->comment('关联客户部门');
                $table->string('merge_status', 20)->default('none')->after('image_recognized')->comment('合并状态');
                $table->uuid('merge_group_id')->nullable()->after('merge_status')->comment('关联合并组');

                $table->index('customer_department_id');
                $table->index('merge_status');
                $table->index('merge_group_id');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'merge_status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn(['customer_department_id', 'merge_status', 'merge_group_id']);
            });
        }
    }
};
