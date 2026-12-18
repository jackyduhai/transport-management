<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('customer_code', 20)->unique();
            $table->string('customer_name', 100);
            $table->string('contact_phone', 20)->nullable();
            $table->enum('customer_level', ['regular', 'vip', 'enterprise'])->default('regular');
            $table->string('region', 50)->nullable();
            $table->text('remark')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->index('customer_code');
            $table->index('customer_level');
            $table->index('region');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customers');
    }
};
