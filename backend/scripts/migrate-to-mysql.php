<?php
/**
 * SQLite to MySQL Migration Script
 * 
 * This script migrates data from SQLite to MySQL database.
 * Usage: php scripts/migrate-to-mysql.php
 */

require_once __DIR__ . '/../vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Events\Dispatcher;
use Illuminate\Container\Container;

// Configuration
$sqlitePath = __DIR__ . '/../database/database.sqlite';
$mysqlConfig = [
    'driver' => 'mysql',
    'host' => $_ENV['DB_HOST'] ?? '127.0.0.1',
    'port' => $_ENV['DB_PORT'] ?? '3306',
    'database' => $_ENV['DB_DATABASE'] ?? 'freight_calculation',
    'username' => $_ENV['DB_USERNAME'] ?? 'root',
    'password' => $_ENV['DB_PASSWORD'] ?? '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
];

// Initialize Eloquent
$capsule = new Capsule;
$capsule->addConnection([
    'driver' => 'sqlite',
    'database' => $sqlitePath,
], 'sqlite');

$capsule->addConnection($mysqlConfig, 'mysql');

$capsule->setEventDispatcher(new Dispatcher(new Container));
$capsule->setAsGlobal();
$capsule->bootEloquent();

// Tables to migrate
$tables = [
    'users',
    'customers',
    'customer_addresses',
    'products',
    'delivery_orders',
    'order_items',
    'pricing_rules',
    'quotations',
    'operation_logs',
    'personal_access_tokens',
];

echo "=== SQLite to MySQL Migration Tool ===\n\n";
echo "Source: SQLite ({$sqlitePath})\n";
echo "Target: MySQL ({$mysqlConfig['host']}:{$mysqlConfig['port']}/{$mysqlConfig['database']})\n\n";

// Check SQLite connection
try {
    $sqlite = $capsule->getConnection('sqlite');
    $sqlite->getPdo();
    echo "✓ SQLite connection successful\n";
} catch (Exception $e) {
    echo "✗ SQLite connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Check MySQL connection
try {
    $mysql = $capsule->getConnection('mysql');
    $mysql->getPdo();
    echo "✓ MySQL connection successful\n\n";
} catch (Exception $e) {
    echo "✗ MySQL connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

// Confirm migration
echo "WARNING: This will migrate all data from SQLite to MySQL.\n";
echo "Existing data in MySQL may be overwritten.\n";
echo "Press ENTER to continue or Ctrl+C to cancel...\n";
readline();

// Migrate each table
foreach ($tables as $table) {
    echo "Migrating table: {$table}...\n";
    
    try {
        // Get data from SQLite
        $data = $sqlite->table($table)->get();
        $count = $data->count();
        
        if ($count === 0) {
            echo "  - No data to migrate\n";
            continue;
        }
        
        // Clear MySQL table
        $mysql->table($table)->delete();
        
        // Insert data into MySQL
        $batchSize = 100;
        $batches = $data->chunk($batchSize);
        
        foreach ($batches as $batch) {
            $mysql->table($table)->insert($batch->toArray());
        }
        
        echo "  ✓ Migrated {$count} records\n";
        
    } catch (Exception $e) {
        echo "  ✗ Error: " . $e->getMessage() . "\n";
    }
}

echo "\n=== Migration Complete ===\n";
echo "Please verify the data in MySQL before using it in production.\n";
