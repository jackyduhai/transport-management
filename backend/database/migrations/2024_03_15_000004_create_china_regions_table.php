<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 省份表
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('省份编码');
            $table->string('name', 50)->comment('省份名称');
            $table->timestamps();
        });

        // 城市表
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('城市编码');
            $table->string('name', 50)->comment('城市名称');
            $table->string('province_code', 20)->comment('所属省份编码');
            $table->timestamps();
            
            $table->index('province_code');
        });

        // 区县表
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 20)->unique()->comment('区县编码');
            $table->string('name', 50)->comment('区县名称');
            $table->string('city_code', 20)->comment('所属城市编码');
            $table->string('province_code', 20)->comment('所属省份编码');
            $table->timestamps();
            
            $table->index('city_code');
            $table->index('province_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
        Schema::dropIfExists('cities');
        Schema::dropIfExists('provinces');
    }
};
