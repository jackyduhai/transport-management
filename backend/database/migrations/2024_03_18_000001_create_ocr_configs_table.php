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
        Schema::create('ocr_configs', function (Blueprint $table) {
            $table->id();
            $table->string('engine', 50)->default('baidu')->comment('OCR引擎: baidu, tencent, aliyun');
            $table->text('api_key')->nullable()->comment('API密钥');
            $table->text('secret_key')->nullable()->comment('Secret密钥');
            $table->text('access_key_id')->nullable()->comment('阿里云AccessKey ID');
            $table->text('access_key_secret')->nullable()->comment('阿里云AccessKey Secret');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->timestamp('last_updated_at')->nullable()->comment('最后更新时间');
            $table->unsignedBigInteger('updated_by')->nullable()->comment('更新人ID');
            $table->timestamps();

            $table->index('engine');
            $table->index('is_active');
        });

        // 插入默认配置
        DB::table('ocr_configs')->insert([
            'engine' => 'baidu',
            'api_key' => null,
            'secret_key' => null,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ocr_configs');
    }
};
