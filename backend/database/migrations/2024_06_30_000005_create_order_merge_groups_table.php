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
        Schema::create('order_merge_groups', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('merge_no', 50)->unique()->comment('合并单号');
            $table->uuid('customer_id')->comment('关联客户');
            $table->string('customer_name', 100)->comment('客户名称');
            $table->uuid('customer_department_id')->nullable()->comment('合并目标部门');
            $table->string('province', 50)->nullable()->comment('省');
            $table->string('province_code', 20)->nullable()->comment('省份代码');
            $table->string('city', 50)->nullable()->comment('市');
            $table->string('city_code', 20)->nullable()->comment('城市代码');
            $table->string('district', 50)->nullable()->comment('区');
            $table->string('district_code', 20)->nullable()->comment('区县代码');
            $table->string('detail_address', 255)->nullable()->comment('详细地址');
            $table->decimal('total_weight', 12, 3)->default(0)->comment('合并总重量');
            $table->integer('total_quantity')->default(0)->comment('合并总件数');
            $table->decimal('total_volume', 12, 6)->default(0)->comment('合并总体积');
            $table->string('vehicle_type_id', 50)->nullable()->comment('计费车型');
            $table->string('vehicle_type_name', 100)->nullable()->comment('计费车型名称');
            $table->decimal('freight_amount', 12, 2)->default(0)->comment('运费');
            $table->decimal('other_fees_total', 12, 2)->default(0)->comment('其他费用合计');
            $table->decimal('total_amount', 12, 2)->default(0)->comment('合计金额');
            $table->uuid('quotation_id')->nullable()->comment('关联统一报价单');
            $table->string('status', 20)->default('pending')->comment('状态');
            $table->string('match_type', 20)->default('manual')->comment('匹配类型');
            $table->text('remark')->nullable()->comment('备注');
            $table->uuid('creator_id')->nullable()->comment('创建人');
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_id');
            $table->index('status');
            $table->index('quotation_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_merge_groups');
    }
};
