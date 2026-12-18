<?php

namespace App\Services;

/**
 * Mock Database Service for development without database
 * Stores data in memory (session/json files)
 */
class MockDatabaseService
{
    private static $instance = null;
    private $data = [];
    private $dataDir;

    private function __construct()
    {
        $this->dataDir = __DIR__ . '/../../storage/app/mockdb';
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
        $this->loadData();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function loadData(): void
    {
        $tables = ['users', 'customers', 'customer_addresses', 'products', 'delivery_orders', 
                   'order_items', 'pricing_rules', 'quotations', 'quotation_histories', 'operation_logs'];
        
        foreach ($tables as $table) {
            $file = $this->dataDir . '/' . $table . '.json';
            if (file_exists($file)) {
                $this->data[$table] = json_decode(file_get_contents($file), true) ?: [];
            } else {
                $this->data[$table] = [];
            }
        }
    }

    private function saveData(string $table): void
    {
        $file = $this->dataDir . '/' . $table . '.json';
        file_put_contents($file, json_encode($this->data[$table], JSON_PRETTY_PRINT));
    }

    public function table(string $table)
    {
        return new MockQueryBuilder($this, $table);
    }

    public function getData(string $table): array
    {
        return $this->data[$table] ?? [];
    }

    public function setData(string $table, array $data): void
    {
        $this->data[$table] = $data;
        $this->saveData($table);
    }

    public function insert(string $table, array $data): string
    {
        if (!isset($data['id'])) {
            $data['id'] = $this->generateUuid();
        }
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        $this->data[$table][] = $data;
        $this->saveData($table);
        
        return $data['id'];
    }

    public function update(string $table, string $id, array $data): bool
    {
        foreach ($this->data[$table] as &$row) {
            if ($row['id'] === $id) {
                $row = array_merge($row, $data);
                $row['updated_at'] = date('Y-m-d H:i:s');
                $this->saveData($table);
                return true;
            }
        }
        return false;
    }

    public function delete(string $table, string $id): bool
    {
        $initialCount = count($this->data[$table]);
        $this->data[$table] = array_filter($this->data[$table], function($row) use ($id) {
            return $row['id'] !== $id;
        });
        $this->data[$table] = array_values($this->data[$table]);
        
        if (count($this->data[$table]) < $initialCount) {
            $this->saveData($table);
            return true;
        }
        return false;
    }

    public function find(string $table, string $id): ?array
    {
        foreach ($this->data[$table] as $row) {
            if ($row['id'] === $id) {
                return $row;
            }
        }
        return null;
    }

    public function findBy(string $table, string $column, $value): ?array
    {
        foreach ($this->data[$table] as $row) {
            if (isset($row[$column]) && $row[$column] === $value) {
                return $row;
            }
        }
        return null;
    }

    private function generateUuid(): string
    {
        return sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0, 0xffff), mt_rand(0, 0xffff),
            mt_rand(0, 0xffff),
            mt_rand(0, 0x0fff) | 0x4000,
            mt_rand(0, 0x3fff) | 0x8000,
            mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff)
        );
    }

    public function seed(): void
    {
        // Seed users
        if (empty($this->data['users'])) {
            $this->insert('users', [
                'username' => 'admin',
                'email' => 'admin@wesell.com',
                'password' => password_hash('admin123', PASSWORD_DEFAULT),
                'role' => 'admin',
                'is_active' => true,
            ]);
            $this->insert('users', [
                'username' => 'operator',
                'email' => 'operator@wesell.com',
                'password' => password_hash('operator123', PASSWORD_DEFAULT),
                'role' => 'operator',
                'is_active' => true,
            ]);
        }

        // Seed customers
        if (empty($this->data['customers'])) {
            $customerId = $this->insert('customers', [
                'customer_code' => 'C' . date('Ymd') . '0001',
                'customer_name' => '示例科技有限公司',
                'contact_phone' => '13800138001',
                'customer_level' => 'vip',
                'region' => '华东地区',
                'remark' => '重要客户',
                'is_active' => true,
            ]);

            $this->insert('customer_addresses', [
                'customer_id' => $customerId,
                'address_name' => '总部地址',
                'province' => '上海市',
                'city' => '上海市',
                'district' => '浦东新区',
                'detail_address' => '张江高科技园区科苑路88号',
                'contact_name' => '张经理',
                'contact_phone' => '13800138001',
                'is_default' => true,
            ]);
        }

        // Seed products
        if (empty($this->data['products'])) {
            $this->insert('products', [
                'product_code' => 'P' . date('Ymd') . '0001',
                'product_name' => '电子产品A型',
                'sku' => 'ELEC-A001',
                'category' => '电子产品',
                'unit_weight' => 2.5,
                'unit_volume' => 0.015,
                'is_active' => true,
            ]);
            $this->insert('products', [
                'product_code' => 'P' . date('Ymd') . '0002',
                'product_name' => '家居用品B型',
                'sku' => 'HOME-B002',
                'category' => '家居用品',
                'unit_weight' => 5.0,
                'unit_volume' => 0.08,
                'is_active' => true,
            ]);
        }

        // Seed pricing rules
        if (empty($this->data['pricing_rules'])) {
            $this->insert('pricing_rules', [
                'rule_name' => '华东地区标准运费',
                'rule_code' => 'RULE-' . date('Ymd') . '0001',
                'priority' => 10,
                'status' => 'active',
                'pricing_type' => 'weight',
                'first_weight' => 1.0,
                'first_price' => 15.00,
                'continued_weight' => 1.0,
                'continued_price' => 5.00,
                'minimum_charge' => 15.00,
                'region_scope' => json_encode(['上海市', '江苏省', '浙江省']),
                'effective_date' => date('Y-m-d'),
            ]);
        }

        // Seed quotations
        if (empty($this->data['quotations'])) {
            $quotationId = $this->insert('quotations', [
                'quotation_no' => 'BJ-' . date('Ymd') . '001',
                'customer_id' => '1',
                'customer_name' => '示例科技有限公司',
                'contact_person' => '张经理',
                'contact_phone' => '13800138001',
                'sales_person' => '销售一部',
                'charge_weight' => 150.5,
                'actual_weight' => 145.0,
                'freight_amount' => 500.00,
                'other_fees_total' => 100.00,
                'discount_amount' => 50.00,
                'total_amount' => 550.00,
                'final_amount' => 500.00,
                'status' => 'confirmed',
                'created_by' => 'admin',
            ]);

            // Seed quotation history
            $this->insert('quotation_histories', [
                'quotation_id' => $quotationId,
                'version' => 1,
                'operation_type' => 'create',
                'operation_data' => json_encode([
                    'quotation_no' => 'BJ-' . date('Ymd') . '001',
                    'customer_name' => '示例科技有限公司',
                    'total_amount' => 550.00,
                ]),
                'diff_data' => json_encode([]),
                'remark' => '初始创建',
                'operator' => json_encode(['name' => 'admin']),
                'operated_at' => date('Y-m-d H:i:s'),
            ]);

            $this->insert('quotation_histories', [
                'quotation_id' => $quotationId,
                'version' => 2,
                'operation_type' => 'update',
                'operation_data' => json_encode([
                    'quotation_no' => 'BJ-' . date('Ymd') . '001',
                    'customer_name' => '示例科技有限公司',
                    'total_amount' => 600.00,
                ]),
                'diff_data' => json_encode([
                    'total_amount' => ['old' => 550.00, 'new' => 600.00],
                ]),
                'remark' => '修改金额',
                'operator' => json_encode(['name' => 'admin']),
                'operated_at' => date('Y-m-d H:i:s', strtotime('+1 hour')),
            ]);
        }
    }
}

class MockQueryBuilder
{
    private $db;
    private $table;
    private $wheres = [];
    private $orderBy = [];
    private $limit = null;
    private $offset = null;

    public function __construct(MockDatabaseService $db, string $table)
    {
        $this->db = $db;
        $this->table = $table;
    }

    public function where(string $column, $operator = null, $value = null)
    {
        if ($value === null) {
            $value = $operator;
            $operator = '=';
        }
        $this->wheres[] = ['column' => $column, 'operator' => $operator, 'value' => $value];
        return $this;
    }

    public function whereNull(string $column)
    {
        $this->wheres[] = ['column' => $column, 'operator' => 'IS NULL', 'value' => null];
        return $this;
    }

    public function orderBy(string $column, string $direction = 'asc')
    {
        $this->orderBy[] = ['column' => $column, 'direction' => strtolower($direction)];
        return $this;
    }

    public function limit(int $limit)
    {
        $this->limit = $limit;
        return $this;
    }

    public function offset(int $offset)
    {
        $this->offset = $offset;
        return $this;
    }

    public function get(): array
    {
        $data = $this->db->getData($this->table);

        // Apply where clauses
        foreach ($this->wheres as $where) {
            $data = array_filter($data, function($row) use ($where) {
                if (!isset($row[$where['column']])) {
                    return $where['operator'] === 'IS NULL';
                }
                $value = $row[$where['column']];
                switch ($where['operator']) {
                    case '=': return $value == $where['value'];
                    case '!=': return $value != $where['value'];
                    case '>': return $value > $where['value'];
                    case '>=': return $value >= $where['value'];
                    case '<': return $value < $where['value'];
                    case '<=': return $value <= $where['value'];
                    case 'LIKE': return strpos($value, str_replace('%', '', $where['value'])) !== false;
                    case 'IS NULL': return $value === null;
                    default: return false;
                }
            });
        }

        // Apply order by
        foreach ($this->orderBy as $order) {
            usort($data, function($a, $b) use ($order) {
                $aVal = $a[$order['column']] ?? null;
                $bVal = $b[$order['column']] ?? null;
                if ($aVal === $bVal) return 0;
                $result = $aVal < $bVal ? -1 : 1;
                return $order['direction'] === 'desc' ? -$result : $result;
            });
        }

        // Apply limit and offset
        $data = array_values($data);
        if ($this->offset !== null) {
            $data = array_slice($data, $this->offset);
        }
        if ($this->limit !== null) {
            $data = array_slice($data, 0, $this->limit);
        }

        return $data;
    }

    public function first(): ?array
    {
        $results = $this->get();
        return $results[0] ?? null;
    }

    public function find(string $id): ?array
    {
        return $this->where('id', $id)->first();
    }

    public function count(): int
    {
        return count($this->get());
    }

    public function insert(array $data): string
    {
        return $this->db->insert($this->table, $data);
    }

    public function update(array $data): int
    {
        $rows = $this->get();
        $count = 0;
        foreach ($rows as $row) {
            if ($this->db->update($this->table, $row['id'], $data)) {
                $count++;
            }
        }
        return $count;
    }

    public function delete(): int
    {
        $rows = $this->get();
        $count = 0;
        foreach ($rows as $row) {
            if ($this->db->delete($this->table, $row['id'])) {
                $count++;
            }
        }
        return $count;
    }
}
