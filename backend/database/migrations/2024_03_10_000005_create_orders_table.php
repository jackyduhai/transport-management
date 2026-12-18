<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('customer_id');
            $table->string('customer_name', 100)->nullable()->comment('客户名称');
            $table->uuid('customer_department_id')->nullable()->comment('关联客户部门');
            $table->uuid('vehicle_type_id')->nullable()->comment('车型ID');
            $table->string('order_no', 20)->unique();
            $table->date('delivery_date')->nullable()->comment('发货日期');
            $table->string('sales_person', 50)->nullable()->comment('销售');
            $table->string('source_order_no', 50)->nullable()->comment('订单号');
            $table->string('customer_short_name', 50)->nullable()->comment('客户简称');
            $table->string('customer_contact', 50)->nullable()->comment('客户联系人');
            $table->string('province', 50)->nullable()->comment('省');
            $table->string('province_code', 20)->nullable()->comment('省编码');
            $table->string('city', 50)->nullable()->comment('市');
            $table->string('city_code', 20)->nullable()->comment('市编码');
            $table->string('district', 50)->nullable()->comment('区');
            $table->string('district_code', 20)->nullable()->comment('区编码');
            $table->string('detail_address', 255)->nullable()->comment('详细地址');
            $table->string('contact_name', 50)->nullable()->comment('联系人');
            $table->string('contact_phone', 20)->nullable()->comment('联系电话');
            $table->decimal('total_weight', 10, 3)->default(0);
            $table->decimal('total_volume', 10, 6)->default(0);
            $table->integer('total_quantity')->default(0);
            $table->decimal('freight_amount', 12, 2)->default(0)->comment('商品运费');
            $table->decimal('other_fees_amount', 12, 2)->default(0)->comment('其他费用合计');
            $table->decimal('packaging_fee', 10, 2)->default(0);
            $table->decimal('insurance_fee', 10, 2)->default(0);
            $table->decimal('upstairs_fee', 10, 2)->default(0);
            $table->json('custom_fees')->nullable()->comment('自定义费用');
            $table->json('other_fees_detail')->nullable()->comment('其他费用明细');
            $table->text('remark')->nullable();
            $table->uuid('creator_id')->nullable();
            $table->string('image_url', 255)->nullable()->comment('识别图片URL');
            $table->boolean('image_recognized')->default(false)->comment('是否已识别');
            $table->string('merge_status', 20)->default('none')->comment('合并状态');
            $table->uuid('merge_group_id')->nullable()->comment('关联合并组');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('customer_id')->references('id')->on('customers');
            $table->index('order_no');
            $table->index('merge_status');
            $table->index('merge_group_id');
            $table->index('customer_department_id');
            $table->index(['province', 'city']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
