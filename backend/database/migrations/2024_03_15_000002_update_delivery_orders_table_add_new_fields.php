<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 字段已在 create_orders_table 中统一定义，此处保留迁移历史但跳过重复操作
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('status');
            });
        }

        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'confirmed_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('confirmed_at');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'status')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->enum('status', ['draft', 'confirmed', 'shipped', 'completed', 'cancelled'])->default('draft');
            });
        }

        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'confirmed_at')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->timestamp('confirmed_at')->nullable();
            });
        }
    }
};
