<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite 不支持单次修改中多个 dropColumn，需分别执行
        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('customer_level');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('sales_person', 50)->nullable()->comment('销售人员');
            $table->string('department', 50)->nullable()->comment('部门');
            $table->string('contact_person', 50)->nullable()->comment('联系人');
            $table->string('province', 50)->nullable()->comment('省');
            $table->string('city', 50)->nullable()->comment('市');
            $table->string('district', 50)->nullable()->comment('区');
            $table->string('detail_address', 255)->nullable()->comment('详细地址');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn('region');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->enum('customer_level', ['regular', 'vip', 'enterprise'])->default('regular');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->string('region', 50)->nullable();
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropColumn([
                'sales_person',
                'department',
                'contact_person',
                'province',
                'city',
                'district',
                'detail_address'
            ]);
        });
    }
};
