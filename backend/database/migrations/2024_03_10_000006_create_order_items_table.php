<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id');
            $table->string('product_name', 100);
            $table->string('sku', 50)->nullable();
            $table->integer('quantity')->default(0);
            $table->decimal('unit_weight', 10, 3)->default(0);
            $table->decimal('total_weight', 10, 3)->default(0);
            $table->decimal('unit_volume', 10, 6)->default(0);
            $table->decimal('total_volume', 10, 6)->default(0);
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('orders')->onDelete('cascade');
            $table->index('order_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
