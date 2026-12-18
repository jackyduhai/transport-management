<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transport_cycles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('province_code', 20)->comment('省份代码');
            $table->string('province_name', 50)->comment('省份名称');
            $table->string('city_code', 20)->comment('城市代码');
            $table->string('city_name', 50)->comment('城市名称');
            $table->integer('cycle_days')->default(1)->comment('运输周期（天）');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->string('remark', 255)->nullable()->comment('备注');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['province_code', 'city_code'], 'uk_transport_cycles_province_city');
            $table->index('city_code');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transport_cycles');
    }
};
