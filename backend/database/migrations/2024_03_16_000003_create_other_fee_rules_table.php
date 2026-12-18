<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('other_fee_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('fee_code', 50)->unique()->comment('费用代码');
            $table->string('fee_name', 50)->comment('费用名称');
            $table->enum('pricing_type', ['per_time', 'per_weight', 'per_quantity', 'per_batch'])->comment('计费方式：按次/按重量/按数量/按批次');
            $table->decimal('unit_price', 10, 2)->default(0)->comment('单价');
            $table->string('unit', 20)->nullable()->comment('单位');
            $table->boolean('is_preset')->default(false)->comment('是否预设');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->integer('sort_order')->default(0)->comment('排序');
            $table->timestamps();
            $table->softDeletes();

            $table->index('fee_code');
            $table->index('is_preset');
            $table->index('is_active');
            $table->index('sort_order');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('other_fee_rules');
    }
};
