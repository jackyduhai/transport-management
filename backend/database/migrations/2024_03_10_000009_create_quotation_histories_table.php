<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->onDelete('cascade');
            $table->integer('version');
            $table->enum('operation_type', ['create', 'update', 'delete']);
            $table->json('operation_data');
            $table->json('diff_data');
            $table->foreignId('operated_by')->constrained('users');
            $table->timestamp('operated_at');
            $table->string('remark', 255)->nullable();
            $table->timestamps();

            $table->index(['quotation_id', 'version']);
            $table->index('operated_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_histories');
    }
};
