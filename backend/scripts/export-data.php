<?php
/**
 * Data Export Script
 * 
 * This script exports data from the database to JSON or CSV format.
 * Usage: php scripts/export-data.php [table] [format] [output]
 */

require_once __DIR__ . '/../vendor/autoload.php';

// Parse arguments
$table = $argv[1] ?? 'all';
$format = $argv[2] ?? 'json';
$output = $argv[3] ?? null;

// Initialize database
$dbPath = __DIR__ . '/../database/database.sqlite';
if (!file_exists($dbPath)) {
    echo "Error: Database not found at {$dbPath}\n";
    exit(1);
}

$pdo = new PDO("sqlite:{$dbPath}");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Tables to export
$tables = $table === 'all' ? [
    'users',
    'customers',
    'customer_addresses',
    'products',
    'delivery_orders',
    'order_items',
    'pricing_rules',
    'quotations',
    'operation_logs',
] : [$table];

$exportData = [];

foreach ($tables as $t) {
    echo "Exporting table: {$t}...\n";
    
    try {
        $stmt = $pdo->query("SELECT * FROM {$t}");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $exportData[$t] = $data;
        echo "  ✓ Exported " . count($data) . " records\n";
    } catch (PDOException $e) {
        echo "  ✗ Error: " . $e->getMessage() . "\n";
    }
}

// Generate output
if ($format === 'json') {
    $json = json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    if ($output) {
        file_put_contents($output, $json);
        echo "\n✓ Data exported to: {$output}\n";
    } else {
        echo "\n" . $json . "\n";
    }
} elseif ($format === 'csv') {
    foreach ($exportData as $tableName => $records) {
        if (empty($records)) {
            continue;
        }
        
        $filename = $output ? str_replace('.csv', "_{$tableName}.csv", $output) : "{$tableName}.csv";
        $fp = fopen($filename, 'w');
        
        // Write headers
        fputcsv($fp, array_keys($records[0]));
        
        // Write data
        foreach ($records as $record) {
            fputcsv($fp, $record);
        }
        
        fclose($fp);
        echo "✓ Exported {$tableName} to: {$filename}\n";
    }
} else {
    echo "Error: Unsupported format '{$format}'. Use 'json' or 'csv'.\n";
    exit(1);
}

echo "\n=== Export Complete ===\n";
