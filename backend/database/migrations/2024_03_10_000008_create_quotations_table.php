<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $driver = DB::getDriverName();
        
        Schema::create('quotations', function (Blueprint $table) use ($driver) {
            if ($driver === 'sqlite') {
                $table->string('id', 36)->primary();
                $table->string('order_id', 36)->nullable()->index();
                $table->string('merge_group_id', 36)->nullable()->index();
                $table->string('rule_id', 36)->nullable()->index();
                $table->string('customer_id', 36)->nullable()->index();
            } else {
                $table->char('id', 36)->primary();
                $table->char('order_id', 36)->nullable()->index();
                $table->char('merge_group_id', 36)->nullable()->index();
                $table->char('rule_id', 36)->nullable()->index();
                $table->char('customer_id', 36)->nullable()->index();
            }
            
            $table->string('quotation_no', 20)->unique();
            $table->string('customer_name', 100)->nullable()->comment('客户名称');
            $table->string('sales_person', 50)->nullable()->comment('销售');
            $table->string('contact_name', 50)->nullable()->comment('联系人');
            $table->string('contact_phone', 20)->nullable()->comment('联系电话');
            $table->string('province', 50)->nullable()->comment('省');
            $table->string('province_code', 20)->nullable()->comment('省编码');
            $table->string('city', 50)->nullable()->comment('市');
            $table->string('city_code', 20)->nullable()->comment('市编码');
            $table->string('district', 50)->nullable()->comment('区');
            $table->string('district_code', 20)->nullable()->comment('区编码');
            $table->string('detail_address', 255)->nullable()->comment('详细地址');
            $table->string('vehicle_type_id', 36)->nullable()->comment('车型ID');
            $table->string('vehicle_type_name', 100)->nullable()->comment('车型名称');
            $table->string('goods_name', 255)->nullable()->comment('商品名称');
            $table->string('source_order_no', 50)->nullable()->comment('订单号');
            $table->date('delivery_date')->nullable()->comment('发货日期');
            $table->date('invoice_date')->nullable()->comment('开票日期');
            $table->string('invoice_status', 20)->default('uninvoiced')->comment('发票状态');
            
            $table->decimal('charge_weight', 10, 3)->default(0);
            $table->decimal('actual_weight', 10, 3)->default(0);
            $table->decimal('volume_weight', 10, 3)->default(0);
            
            if ($driver === 'sqlite') {
                $table->text('freight_details')->nullable();
                $table->text('other_fees')->nullable();
            } else {
                $table->json('freight_details')->nullable();
                $table->json('other_fees')->nullable();
            }
            
            $table->decimal('other_fees_total', 10, 2)->default(0);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('freight_amount', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2)->default(0);
            $table->decimal('final_amount', 10, 2)->default(0);
            $table->integer('transport_cycle_days')->nullable()->comment('运输周期天数');
            $table->date('estimated_arrival_date')->nullable()->comment('预计到达日期');
            
            if ($driver === 'sqlite') {
                $table->string('status', 20)->default('draft');
            } else {
                $table->enum('status', ['draft', 'confirmed', 'cancelled'])->default('draft');
            }
            
            $table->integer('version')->default(1);
            $table->text('remark')->nullable();
            $table->string('created_by', 36)->nullable();
            
            if ($driver === 'sqlite') {
                $table->dateTime('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
                $table->dateTime('updated_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            } else {
                $table->timestamps();
            }
            
            $table->softDeletes();
            
            // 索引
            $table->index('quotation_no');
            $table->index('status');
            $table->index('invoice_status');
            $table->index('version');
            $table->index('created_at');
        });
        
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `quotations` COMMENT='报价单表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
