<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && !Schema::hasColumn('orders', 'transport_no')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('transport_no', 50)->nullable()->after('source_order_no')->comment('运输单号');
                $table->date('receipt_date')->nullable()->after('delivery_date')->comment('收货日期');
                $table->dateTime('receipt_time')->nullable()->after('receipt_date')->comment('回执时间');
                $table->boolean('is_on_time')->default(false)->after('receipt_time')->comment('是否及时');
                $table->boolean('is_damaged')->default(false)->after('is_on_time')->comment('是否货损');
                $table->boolean('has_receipt')->default(false)->after('is_damaged')->comment('是否有回执');
                $table->text('not_on_time_reason')->nullable()->after('has_receipt')->comment('不及时原因');

                $table->index('transport_no');
                $table->index('receipt_date');
                $table->index('is_on_time');
                $table->index('is_damaged');
                $table->index('has_receipt');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'transport_no')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn([
                    'transport_no',
                    'receipt_date',
                    'receipt_time',
                    'is_on_time',
                    'is_damaged',
                    'has_receipt',
                    'not_on_time_reason',
                ]);
            });
        }
    }
};
