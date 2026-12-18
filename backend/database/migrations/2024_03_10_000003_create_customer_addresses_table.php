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
        
        Schema::create('customer_addresses', function (Blueprint $table) use ($driver) {
            if ($driver === 'sqlite') {
                $table->string('id', 36)->primary();
                $table->string('customer_id', 36)->index();
            } else {
                $table->char('id', 36)->primary();
                $table->char('customer_id', 36)->index();
            }
            
            $table->string('address_name', 50)->default('默认地址');
            $table->string('province', 50);
            $table->string('city', 50);
            $table->string('district', 50)->nullable();
            $table->string('detail_address', 255);
            $table->string('contact_name', 50)->nullable();
            $table->string('contact_phone', 20)->nullable();
            $table->boolean('is_default')->default(false);
            
            if ($driver === 'sqlite') {
                $table->dateTime('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
                $table->dateTime('updated_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            } else {
                $table->timestamps();
            }
            
            // 外键约束（MySQL）
            if ($driver === 'mysql') {
                $table->foreign('customer_id')
                    ->references('id')
                    ->on('customers')
                    ->onDelete('cascade');
            }
            
            // 索引
            $table->index(['province', 'city']);
        });
        
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `customer_addresses` COMMENT='客户地址表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
