<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "== 发货单日期分布 ==\n";
foreach (DB::table('orders')->select('order_no', 'delivery_date', 'customer_name', 'total_freight')->limit(20)->get() as $r) {
    echo str_pad($r->order_no ?? '-', 22) . str_pad($r->delivery_date ?? '-', 14)
        . str_pad(mb_substr($r->customer_name ?? '-', 0, 12), 16) . ($r->total_freight ?? '-') . PHP_EOL;
}

echo "\n== 报价单日期分布 ==\n";
foreach (DB::table('quotations')->select('quotation_no', 'created_at', 'total_amount')->limit(20)->get() as $r) {
    echo str_pad($r->quotation_no ?? '-', 22) . str_pad($r->created_at ?? '-', 22) . ($r->total_amount ?? '-') . PHP_EOL;
}

echo "\n== 客户 ==\n";
foreach (DB::table('customers')->select('id', 'name', 'contact_person')->limit(10)->get() as $r) {
    echo str_pad($r->name ?? '-', 24) . ($r->contact_person ?? '-') . PHP_EOL;
}

echo "\n== 当前时间: " . date('Y-m-d H:i:s') . " ==\n";
