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
        Schema::create('customer_departments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_id')->comment('关联客户');
            $table->string('name', 100)->comment('部门名称');
            $table->string('contact_person', 50)->nullable()->comment('联系人');
            $table->string('contact_phone', 20)->nullable()->comment('联系电话');
            $table->string('sales_person_id', 50)->nullable()->comment('销售人员ID');
            $table->string('sales_person', 50)->nullable()->comment('销售人员名称');
            $table->string('province', 50)->nullable()->comment('省');
            $table->string('province_code', 20)->nullable()->comment('省份代码');
            $table->string('city', 50)->nullable()->comment('市');
            $table->string('city_code', 20)->nullable()->comment('城市代码');
            $table->string('district', 50)->nullable()->comment('区');
            $table->string('district_code', 20)->nullable()->comment('区县代码');
            $table->string('detail_address', 255)->nullable()->comment('详细地址');
            $table->boolean('is_default')->default(false)->comment('是否默认部门');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_id');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_departments');
    }
};
