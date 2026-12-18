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
        
        Schema::create('pricing_rules', function (Blueprint $table) use ($driver) {
            if ($driver === 'sqlite') {
                $table->string('id', 36)->primary();
            } else {
                $table->char('id', 36)->primary();
            }
            
            $table->string('rule_name', 100);
            $table->string('rule_code', 50)->unique();
            $table->integer('priority')->default(0);
            
            if ($driver === 'sqlite') {
                $table->string('status', 20)->default('active');
                $table->string('pricing_type', 20)->default('weight');
            } else {
                $table->enum('status', ['active', 'inactive'])->default('active');
                $table->enum('pricing_type', ['weight', 'volume', 'quantity'])->default('weight');
            }
            
            $table->decimal('first_weight', 10, 3)->default(0);
            $table->decimal('first_price', 10, 2)->default(0);
            $table->decimal('continued_weight', 10, 3)->default(0);
            $table->decimal('continued_price', 10, 2)->default(0);
            $table->decimal('minimum_charge', 10, 2)->default(0);
            
            if ($driver === 'sqlite') {
                $table->text('region_scope')->nullable();
                $table->text('product_types')->nullable();
                $table->text('customer_levels')->nullable();
            } else {
                $table->json('region_scope')->nullable();
                $table->json('product_types')->nullable();
                $table->json('customer_levels')->nullable();
            }
            
            $table->decimal('weight_range_min', 10, 3)->default(0);
            $table->decimal('weight_range_max', 10, 3)->nullable();
            $table->date('effective_date');
            $table->date('expiry_date')->nullable();
            $table->text('remark')->nullable();
            
            if ($driver === 'sqlite') {
                $table->dateTime('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
                $table->dateTime('updated_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            } else {
                $table->timestamps();
            }
            
            $table->softDeletes();
            
            // 索引
            $table->index('rule_code');
            $table->index('priority');
            $table->index('status');
            $table->index('pricing_type');
            $table->index('effective_date');
        });
        
        if ($driver === 'mysql') {
            DB::statement("ALTER TABLE `pricing_rules` COMMENT='报价规则表'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pricing_rules');
    }
};
