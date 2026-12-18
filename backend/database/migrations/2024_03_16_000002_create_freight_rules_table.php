<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('freight_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('region_code', 20)->comment('区域代码');
            $table->string('region_name', 50)->comment('区域名称');
            $table->enum('region_level', ['province', 'city', 'district'])->comment('区域级别');
            $table->foreignUuid('vehicle_type_id')->constrained('vehicle_types')->comment('车型ID');
            $table->enum('pricing_type', ['unit_price', 'fixed_price'])->default('unit_price')->comment('计费类型：单价/固定价');
            $table->decimal('price', 10, 2)->default(0)->comment('价格');
            $table->string('currency', 10)->default('CNY')->comment('货币');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->date('effective_date')->nullable()->comment('生效日期');
            $table->date('expiry_date')->nullable()->comment('失效日期');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['region_code', 'vehicle_type_id']);
            $table->index('is_active');
            $table->index('effective_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('freight_rules');
    }
};
