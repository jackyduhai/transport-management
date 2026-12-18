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
        Schema::create('order_merge_group_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('merge_group_id')->comment('关联合并组');
            $table->uuid('order_id')->comment('关联发货单');
            $table->string('order_no', 50)->comment('发货单号');
            $table->uuid('customer_department_id')->nullable()->comment('订单所属部门');
            $table->string('department_name', 100)->nullable()->comment('部门名称');
            $table->decimal('weight', 12, 3)->default(0)->comment('重量');
            $table->integer('quantity')->default(0)->comment('件数');
            $table->decimal('volume', 12, 6)->default(0)->comment('体积');
            $table->integer('sequence')->default(0)->comment('组内序号');
            $table->timestamps();

            $table->index('merge_group_id');
            $table->index('order_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_merge_group_items');
    }
};
