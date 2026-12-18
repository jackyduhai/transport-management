<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // SQLite 不支持单次修改中多个 dropColumn / renameColumn，需分别执行
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('sku');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->renameColumn('product_name', 'goods_name');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->integer('pieces')->default(1)->comment('件数');
            $table->string('main_unit', 20)->nullable()->comment('主计量');
            $table->string('batch_no', 50)->nullable()->comment('批号');
            $table->string('location', 50)->nullable()->comment('货位');
            $table->boolean('is_heat_preservation')->default(false)->comment('是否保温');
            $table->boolean('is_chartered')->default(false)->comment('是否包车');
            $table->boolean('is_dangerous')->default(false)->comment('是否危险品');
            $table->text('item_remark')->nullable()->comment('明细备注');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn([
                'pieces',
                'main_unit',
                'batch_no',
                'location',
                'is_heat_preservation',
                'is_chartered',
                'is_dangerous',
                'item_remark'
            ]);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->renameColumn('goods_name', 'product_name');
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->string('sku', 50)->nullable();
        });
    }
};
