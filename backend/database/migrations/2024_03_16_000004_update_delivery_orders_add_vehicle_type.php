<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // vehicle_type_id 字段已在 create_orders_table 中统一定义
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'vehicle_type_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->foreignUuid('vehicle_type_id')->nullable()->after('customer_id')->constrained('vehicle_types')->comment('车型ID');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'vehicle_type_id')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropForeign(['vehicle_type_id']);
                $table->dropColumn('vehicle_type_id');
            });
        }
    }
};
