<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

foreach (['orders', 'order_items', 'quotations', 'customers', 'freight_rules', 'other_fee_rules', 'transport_cycles', 'products'] as $t) {
    echo "\n===== $t =====\n";
    foreach (DB::select("PRAGMA table_info($t)") as $c) {
        echo str_pad($c->name, 30) . str_pad($c->type, 16) . ($c->notnull ? 'NOT NULL ' : '') . ($c->dflt_value !== null ? 'default=' . $c->dflt_value : '') . PHP_EOL;
    }
}
