<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$tables = ['users', 'customers', 'customer_departments', 'products', 'vehicle_types',
    'freight_rules', 'other_fee_rules', 'transport_cycles', 'orders', 'order_items',
    'quotations', 'quotation_histories', 'pricing_rules', 'order_merge_groups'];

foreach ($tables as $t) {
    try {
        echo str_pad($t, 26) . DB::table($t)->count() . PHP_EOL;
    } catch (\Exception $e) {
        echo str_pad($t, 26) . 'ERR: ' . substr($e->getMessage(), 0, 50) . PHP_EOL;
    }
}
