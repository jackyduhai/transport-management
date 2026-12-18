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
        
        Schema::create('products', function (Blueprint $table) use ($driver) {
            if ($driver === 'sqlite') {
                $table->string('id', 36)->primary();
            } else {
                $table->char('id', 36)->primary();
            }
            
            $table->string('product_code', 20)->unique();
            $table->string('product_name', 100);
            $table->string('sku', 50)->nullable();
            $table->string('category', 50)->nullable();
            $table->decimal('unit_weight', 10, 3)->default(0);
            $table->decimal('unit_volume', 10, 6)->default(0);
            $table->text('specification')->nullable();
            $table->boolean('is_active')->default(true);
            
            if ($driver === 'sqlite') {
                $table->dateTime('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
                $table->dateTime('updated_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            } else {
                $table->timestamps();
            }
            
            $table->softDeletes();
            
            // 索引
            $table->index('product_code');
            $table->index('category');
            $table->index('is_active');
        });
        
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `products` COMMENT='产品表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
