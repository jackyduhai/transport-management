<?php
/**
 * Database Initialization Script
 * Creates tables and seed data for SQLite database
 */

require_once __DIR__ . '/../vendor/autoload.php';

$dbPath = __DIR__ . '/../database/database.sqlite';

if (!file_exists($dbPath)) {
    echo "Error: Database file not found at {$dbPath}\n";
    exit(1);
}

$pdo = new PDO("sqlite:{$dbPath}");
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

echo "=== Database Initialization ===\n\n";

// Create tables
$tables = [
    'users' => "CREATE TABLE IF NOT EXISTS users (
        id VARCHAR(36) PRIMARY KEY,
        username VARCHAR(50) UNIQUE NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        role VARCHAR(20) DEFAULT 'operator',
        is_active INTEGER DEFAULT 1,
        permissions TEXT,
        last_login_at DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME
    )",
    'customers' => "CREATE TABLE IF NOT EXISTS customers (
        id VARCHAR(36) PRIMARY KEY,
        customer_code VARCHAR(20) UNIQUE NOT NULL,
        customer_name VARCHAR(100) NOT NULL,
        contact_phone VARCHAR(20),
        customer_level VARCHAR(20) DEFAULT 'regular',
        region VARCHAR(50),
        remark TEXT,
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME
    )",
    'customer_addresses' => "CREATE TABLE IF NOT EXISTS customer_addresses (
        id VARCHAR(36) PRIMARY KEY,
        customer_id VARCHAR(36) NOT NULL,
        address_name VARCHAR(50) DEFAULT '默认地址',
        province VARCHAR(50) NOT NULL,
        city VARCHAR(50) NOT NULL,
        district VARCHAR(50),
        detail_address VARCHAR(255) NOT NULL,
        contact_name VARCHAR(50),
        contact_phone VARCHAR(20),
        is_default INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
    'products' => "CREATE TABLE IF NOT EXISTS products (
        id VARCHAR(36) PRIMARY KEY,
        product_code VARCHAR(20) UNIQUE NOT NULL,
        product_name VARCHAR(100) NOT NULL,
        sku VARCHAR(50),
        category VARCHAR(50),
        unit_weight DECIMAL(10,3) DEFAULT 0,
        unit_volume DECIMAL(10,6) DEFAULT 0,
        specification TEXT,
        is_active INTEGER DEFAULT 1,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME
    )",
    'delivery_orders' => "CREATE TABLE IF NOT EXISTS delivery_orders (
        id VARCHAR(36) PRIMARY KEY,
        customer_id VARCHAR(36) NOT NULL,
        order_no VARCHAR(20) UNIQUE NOT NULL,
        province VARCHAR(50) NOT NULL,
        city VARCHAR(50) NOT NULL,
        district VARCHAR(50),
        detail_address VARCHAR(255) NOT NULL,
        contact_name VARCHAR(50),
        contact_phone VARCHAR(20),
        total_weight DECIMAL(10,3) DEFAULT 0,
        total_volume DECIMAL(10,6) DEFAULT 0,
        total_quantity INTEGER DEFAULT 0,
        status VARCHAR(20) DEFAULT 'draft',
        packaging_fee DECIMAL(10,2) DEFAULT 0,
        insurance_fee DECIMAL(10,2) DEFAULT 0,
        upstairs_fee DECIMAL(10,2) DEFAULT 0,
        other_fees TEXT,
        remark TEXT,
        creator_id VARCHAR(36),
        confirmed_at DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME
    )",
    'order_items' => "CREATE TABLE IF NOT EXISTS order_items (
        id VARCHAR(36) PRIMARY KEY,
        order_id VARCHAR(36) NOT NULL,
        product_id VARCHAR(36) NOT NULL,
        product_name VARCHAR(100) NOT NULL,
        sku VARCHAR(50),
        quantity INTEGER DEFAULT 0,
        unit_weight DECIMAL(10,3) DEFAULT 0,
        total_weight DECIMAL(10,3) DEFAULT 0,
        unit_volume DECIMAL(10,6) DEFAULT 0,
        total_volume DECIMAL(10,6) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
    'pricing_rules' => "CREATE TABLE IF NOT EXISTS pricing_rules (
        id VARCHAR(36) PRIMARY KEY,
        rule_name VARCHAR(100) NOT NULL,
        rule_code VARCHAR(50) UNIQUE NOT NULL,
        priority INTEGER DEFAULT 0,
        status VARCHAR(20) DEFAULT 'active',
        pricing_type VARCHAR(20) DEFAULT 'weight',
        first_weight DECIMAL(10,3) DEFAULT 0,
        first_price DECIMAL(10,2) DEFAULT 0,
        continued_weight DECIMAL(10,3) DEFAULT 0,
        continued_price DECIMAL(10,2) DEFAULT 0,
        minimum_charge DECIMAL(10,2) DEFAULT 0,
        region_scope TEXT,
        product_types TEXT,
        customer_levels TEXT,
        weight_range_min DECIMAL(10,3) DEFAULT 0,
        weight_range_max DECIMAL(10,3),
        effective_date DATE,
        expiry_date DATE,
        remark TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME
    )",
    'quotations' => "CREATE TABLE IF NOT EXISTS quotations (
        id VARCHAR(36) PRIMARY KEY,
        order_id VARCHAR(36) NOT NULL,
        quotation_no VARCHAR(20) UNIQUE NOT NULL,
        rule_id VARCHAR(36),
        charge_weight DECIMAL(10,3) DEFAULT 0,
        actual_weight DECIMAL(10,3) DEFAULT 0,
        volume_weight DECIMAL(10,3) DEFAULT 0,
        freight_details TEXT,
        other_fees TEXT,
        other_fees_total DECIMAL(10,2) DEFAULT 0,
        discount_amount DECIMAL(10,2) DEFAULT 0,
        freight_amount DECIMAL(10,2) DEFAULT 0,
        total_amount DECIMAL(10,2) DEFAULT 0,
        final_amount DECIMAL(10,2) DEFAULT 0,
        status VARCHAR(20) DEFAULT 'draft',
        version INTEGER DEFAULT 1,
        remark TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        deleted_at DATETIME
    )",
    'operation_logs' => "CREATE TABLE IF NOT EXISTS operation_logs (
        id VARCHAR(36) PRIMARY KEY,
        operator_id VARCHAR(36),
        module VARCHAR(50) NOT NULL,
        action VARCHAR(50) NOT NULL,
        target_type VARCHAR(50),
        target_id VARCHAR(36),
        old_values TEXT,
        new_values TEXT,
        ip_address VARCHAR(45),
        user_agent TEXT,
        remark TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )",
];

foreach ($tables as $name => $sql) {
    echo "Creating table: {$name}...\n";
    try {
        $pdo->exec($sql);
        echo "  ✓ Created successfully\n";
    } catch (PDOException $e) {
        echo "  ✗ Error: " . $e->getMessage() . "\n";
    }
}

// Create indexes
$indexes = [
    "CREATE INDEX IF NOT EXISTS idx_customers_code ON customers(customer_code)",
    "CREATE INDEX IF NOT EXISTS idx_customers_level ON customers(customer_level)",
    "CREATE INDEX IF NOT EXISTS idx_customers_region ON customers(region)",
    "CREATE INDEX IF NOT EXISTS idx_customers_active ON customers(is_active)",
    "CREATE INDEX IF NOT EXISTS idx_addresses_customer ON customer_addresses(customer_id)",
    "CREATE INDEX IF NOT EXISTS idx_addresses_region ON customer_addresses(province, city)",
    "CREATE INDEX IF NOT EXISTS idx_products_code ON products(product_code)",
    "CREATE INDEX IF NOT EXISTS idx_products_category ON products(category)",
    "CREATE INDEX IF NOT EXISTS idx_orders_customer ON delivery_orders(customer_id)",
    "CREATE INDEX IF NOT EXISTS idx_orders_no ON delivery_orders(order_no)",
    "CREATE INDEX IF NOT EXISTS idx_orders_status ON delivery_orders(status)",
    "CREATE INDEX IF NOT EXISTS idx_orders_region ON delivery_orders(province, city)",
    "CREATE INDEX IF NOT EXISTS idx_items_order ON order_items(order_id)",
    "CREATE INDEX IF NOT EXISTS idx_items_product ON order_items(product_id)",
    "CREATE INDEX IF NOT EXISTS idx_rules_code ON pricing_rules(rule_code)",
    "CREATE INDEX IF NOT EXISTS idx_rules_status ON pricing_rules(status)",
    "CREATE INDEX IF NOT EXISTS idx_quotations_order ON quotations(order_id)",
    "CREATE INDEX IF NOT EXISTS idx_quotations_no ON quotations(quotation_no)",
    "CREATE INDEX IF NOT EXISTS idx_quotations_status ON quotations(status)",
    "CREATE INDEX IF NOT EXISTS idx_logs_module ON operation_logs(module)",
    "CREATE INDEX IF NOT EXISTS idx_logs_action ON operation_logs(action)",
    "CREATE INDEX IF NOT EXISTS idx_logs_created ON operation_logs(created_at)",
];

echo "\nCreating indexes...\n";
foreach ($indexes as $sql) {
    try {
        $pdo->exec($sql);
    } catch (PDOException $e) {
        echo "Index error: " . $e->getMessage() . "\n";
    }
}
echo "  ✓ Indexes created\n";

// Seed data
echo "\nSeeding data...\n";

// Admin user
$adminId = bin2hex(random_bytes(18));
$password = password_hash('admin123', PASSWORD_BCRYPT);
$pdo->exec("INSERT OR IGNORE INTO users (id, username, email, password, role, is_active) VALUES 
    ('{$adminId}', 'admin', 'admin@wesell.com', '{$password}', 'admin', 1)");
echo "  ✓ Created admin user (admin / admin123)\n";

// Operator user
$operatorId = bin2hex(random_bytes(18));
$password = password_hash('operator123', PASSWORD_BCRYPT);
$pdo->exec("INSERT OR IGNORE INTO users (id, username, email, password, role, is_active) VALUES 
    ('{$operatorId}', 'operator', 'operator@wesell.com', '{$password}', 'operator', 1)");
echo "  ✓ Created operator user (operator / operator123)\n";

// Sample customer
$customerId = bin2hex(random_bytes(18));
$customerCode = 'C' . date('Ymd') . '0001';
$pdo->exec("INSERT OR IGNORE INTO customers (id, customer_code, customer_name, contact_phone, customer_level, region, remark, is_active) VALUES 
    ('{$customerId}', '{$customerCode}', '示例科技有限公司', '13800138001', 'vip', '华东地区', '重要客户', 1)");

// Sample address
$addressId = bin2hex(random_bytes(18));
$pdo->exec("INSERT OR IGNORE INTO customer_addresses (id, customer_id, address_name, province, city, district, detail_address, contact_name, contact_phone, is_default) VALUES 
    ('{$addressId}', '{$customerId}', '总部地址', '上海市', '上海市', '浦东新区', '张江高科技园区科苑路88号', '张经理', '13800138001', 1)");
echo "  ✓ Created sample customer with address\n";

// Sample products
$products = [
    ['P' . date('Ymd') . '0001', '电子产品A型', 'ELEC-A001', '电子产品', 2.5, 0.015],
    ['P' . date('Ymd') . '0002', '家居用品B型', 'HOME-B002', '家居用品', 5.0, 0.08],
    ['P' . date('Ymd') . '0003', '服装C型', 'CLOTH-C003', '服装', 0.8, 0.005],
];

foreach ($products as $i => $product) {
    $productId = bin2hex(random_bytes(18));
    $pdo->exec("INSERT OR IGNORE INTO products (id, product_code, product_name, sku, category, unit_weight, unit_volume, is_active) VALUES 
        ('{$productId}', '{$product[0]}', '{$product[1]}', '{$product[2]}', '{$product[3]}', {$product[4]}, {$product[5]}, 1)");
}
echo "  ✓ Created " . count($products) . " sample products\n";

// Sample pricing rule
$ruleId = bin2hex(random_bytes(18));
$ruleCode = 'RULE-' . date('Ymd') . '0001';
$regionScope = json_encode(['上海市', '江苏省', '浙江省']);
$pdo->exec("INSERT OR IGNORE INTO pricing_rules (id, rule_name, rule_code, priority, status, pricing_type, first_weight, first_price, continued_weight, continued_price, minimum_charge, region_scope, effective_date) VALUES 
    ('{$ruleId}', '华东地区标准运费', '{$ruleCode}', 10, 'active', 'weight', 1.0, 15.00, 1.0, 5.00, 15.00, '{$regionScope}', date('now'))");
echo "  ✓ Created sample pricing rule\n";

echo "\n=== Database Initialization Complete ===\n";
echo "You can now start the development server.\n";
