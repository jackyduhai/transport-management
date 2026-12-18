# 运费计算系统 - 数据库设计文档

## 1. 数据库概述

### 1.1 数据库选型

- **生产环境**: MySQL 8.0
  - 支持事务、外键约束
  - 高性能、高并发
  - 完善的主从复制机制
  
- **开发环境**: SQLite
  - 轻量级、无需安装
  - 便于单元测试和本地开发
  - 通过兼容层实现与MySQL的无缝切换

### 1.2 命名规范

- **表名**: 小写、复数形式、下划线分隔（如 `delivery_orders`）
- **字段名**: 小写、下划线分隔（如 `customer_name`）
- **主键**: 统一使用 `id`（自增整数）
- **外键**: `{表名}_id`（如 `customer_id`）
- **时间戳**: `created_at`, `updated_at`
- **软删除**: `deleted_at`（可为null）

### 1.3 字符集与排序规则

```sql
-- MySQL配置
DEFAULT CHARSET=utf8mb4
COLLATE=utf8mb4_unicode_ci
```

## 2. 实体关系图 (ER Diagram)

```
┌─────────────────────────────────────────────────────────────────────────────────────┐
│                              数据库实体关系图                                          │
└─────────────────────────────────────────────────────────────────────────────────────┘

┌──────────────┐       ┌──────────────────┐       ┌──────────────────┐
│    users     │       │    customers     │       │customer_addresses│
├──────────────┤       ├──────────────────┤       ├──────────────────┤
│ id (PK)      │       │ id (PK)          │       │ id (PK)          │
│ username     │       │ name             │       │ customer_id (FK) │
│ password     │       │ phone            │       │ province         │
│ name         │       │ sales_person     │       │ city             │
│ email        │       │ department       │       │ district         │
│ phone        │       │ contact_person   │       │ address_detail   │
│ avatar       │       │ province         │       │ is_default       │
│ status       │       │ city             │       │ created_at       │
│ created_at   │       │ district         │       │ updated_at       │
│ updated_at   │       │ address_detail   │       └──────────────────┘
└──────────────┘       │ remark           │                │
        │              │ status           │                │
        │              │ created_at       │                │
        │              │ updated_at       │                │
        │              └──────────────────┘                │
        │                        │                         │
        │                        │ 1:N                     │
        │                        ▼                         │
        │              ┌──────────────────┐                │
        │              │  delivery_orders │                │
        │              ├──────────────────┤                │
        │              │ id (PK)          │                │
        │              │ order_no (UQ)    │                │
        │              │ source_order_no  │                │
        │              │ customer_id (FK) │◄───────────────┘
        │              │ delivery_date    │
        │              │ sales_person     │
        │              │ department       │
        │              │ contact_person   │
        │              │ contact_phone    │
        │              │ vehicle_type     │
        │              │ vehicle_type_remark│
        │              │ province         │
        │              │ city             │
        │              │ district         │
        │              │ address_detail   │
        │              │ freight_amount   │
        │              │ other_fee_amount │
        │              │ total_amount     │
        │              │ remark           │
        │              │ created_by (FK)  │◄──────────────┐
        │              │ created_at       │               │
        │              │ updated_at       │               │
        │              └──────────────────┘               │
        │                        │                        │
        │                        │ 1:N                    │
        │                        ▼                        │
        │              ┌──────────────────┐               │
        │              │   order_items    │               │
        │              ├──────────────────┤               │
        │              │ id (PK)          │               │
        │              │ delivery_order_id│               │
        │              │ product_name     │               │
        │              │ specification    │               │
        │              │ unit             │               │
        │              │ quantity         │               │
        │              │ weight           │               │
        │              │ volume           │               │
        │              │ freight_amount   │               │
        │              │ is_free_shipping │               │
        │              │ remark           │               │
        │              │ created_at       │               │
        │              │ updated_at       │               │
        │              └──────────────────┘               │
        │                                                 │
        │              ┌──────────────────┐               │
        │              │  order_other_fees│               │
        │              ├──────────────────┤               │
        │              │ id (PK)          │               │
        │              │ delivery_order_id│               │
        │              │ fee_type         │               │
        │              │ calculation_type │               │
        │              │ unit_price       │               │
        │              │ quantity         │               │
        │              │ custom_unit      │               │
        │              │ amount           │               │
        │              │ remark           │               │
        │              │ created_at       │               │
        │              │ updated_at       │               │
        │              └──────────────────┘               │
        │                                                 │
        │                                                 │
        │              ┌──────────────────┐               │
        └─────────────►│   quotations     │               │
                       ├──────────────────┤               │
                       │ id (PK)          │               │
                       │ quotation_no (UQ)│               │
                       │ delivery_order_id│               │
                       │ customer_id      │               │
                       │ quotation_date   │               │
                       │ valid_until      │               │
                       │ freight_amount   │               │
                       │ other_fee_amount │               │
                       │ total_amount     │               │
                       │ remark           │               │
                       │ created_by (FK)  │◄──────────────┘
                       │ created_at       │
                       │ updated_at       │
                       └──────────────────┘
                                │
                                │ 1:N
                                ▼
                       ┌──────────────────┐
                       │quotation_histories│
                       ├──────────────────┤
                       │ id (PK)          │
                       │ quotation_id (FK)│
                       │ operation_type   │
                       │ operation_content│
                       │ remark           │
                       │ created_by (FK)  │
                       │ created_at       │
                       └──────────────────┘

┌──────────────────┐    ┌──────────────────┐    ┌──────────────────┐
│  pricing_rules   │    │  vehicle_types   │    │  other_fee_rules │
├──────────────────┤    ├──────────────────┤    ├──────────────────┤
│ id (PK)          │    │ id (PK)          │    │ id (PK)          │
│ province         │    │ name             │    │ name             │
│ city             │    │ code             │    │ fee_type         │
│ district         │    │ is_preset        │    │ calculation_type │
│ vehicle_type     │    │ capacity         │    │ unit_price       │
│ is_special_vehicle│   │ description      │    │ custom_unit      │
│ base_price       │    │ status           │    │ min_quantity     │
│ unit_price       │    │ created_at       │    │ max_quantity     │
│ calculation_type │    │ updated_at       │    │ status           │
│ min_charge       │    └──────────────────┘    │ created_at       │
│ is_bulk_discount │                             │ updated_at       │
│ bulk_discount_rate│                            └──────────────────┘
│ is_fixed_price   │
│ fixed_price      │
│ effective_date   │
│ expiry_date      │
│ remark           │
│ created_at       │
│ updated_at       │
└──────────────────┘

┌──────────────────┐    ┌──────────────────┐    ┌──────────────────┐
│    provinces     │    │      cities      │    │    districts     │
├──────────────────┤    ├──────────────────┤    ├──────────────────┤
│ code (PK)        │    │ code (PK)        │    │ code (PK)        │
│ name             │    │ province_code(FK)│    │ city_code (FK)   │
│ created_at       │    │ name             │    │ name             │
│ updated_at       │    │ created_at       │    │ created_at       │
└──────────────────┘    │ updated_at       │    │ updated_at       │
                        └──────────────────┘    └──────────────────┘

┌──────────────────┐
│ operation_logs   │
├──────────────────┤
│ id (PK)          │
│ user_id (FK)     │
│ operation_type   │
│ operation_module │
│ operation_desc   │
│ request_data     │
│ response_data    │
│ ip_address       │
│ user_agent       │
│ created_at       │
└──────────────────┘
```

## 3. 数据表详细设计

### 3.1 用户表 (users)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| username | VARCHAR | 50 | 是 | - | 用户名，唯一 |
| password | VARCHAR | 255 | 是 | - | 加密密码 |
| name | VARCHAR | 50 | 是 | - | 显示名称 |
| email | VARCHAR | 100 | 否 | NULL | 邮箱 |
| phone | VARCHAR | 20 | 否 | NULL | 电话 |
| avatar | VARCHAR | 255 | 否 | NULL | 头像URL |
| status | TINYINT | 1 | 是 | 1 | 状态：1启用，0禁用 |
| remember_token | VARCHAR | 100 | 否 | NULL | 记住我Token |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- UNIQUE KEY `uk_username` (`username`)
- INDEX `idx_status` (`status`)

### 3.2 客户表 (customers)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| name | VARCHAR | 100 | 是 | - | 客户名称 |
| phone | VARCHAR | 20 | 否 | NULL | 联系电话 |
| sales_person | VARCHAR | 50 | 是 | - | 销售人员 |
| department | VARCHAR | 50 | 否 | NULL | 所属部门 |
| contact_person | VARCHAR | 50 | 否 | NULL | 联系人 |
| province | VARCHAR | 50 | 是 | - | 省份 |
| city | VARCHAR | 50 | 是 | - | 城市 |
| district | VARCHAR | 50 | 否 | NULL | 区县 |
| address_detail | VARCHAR | 200 | 否 | NULL | 详细地址 |
| remark | TEXT | - | 否 | NULL | 备注 |
| status | TINYINT | 1 | 是 | 1 | 状态：1启用，0禁用 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- INDEX `idx_name` (`name`)
- INDEX `idx_sales_person` (`sales_person`)
- INDEX `idx_province_city` (`province`, `city`)
- INDEX `idx_status` (`status`)

### 3.3 发货单表 (delivery_orders)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| order_no | VARCHAR | 50 | 是 | - | 系统订单号，唯一 |
| source_order_no | VARCHAR | 50 | 否 | NULL | 源订单号 |
| customer_id | BIGINT UNSIGNED | - | 是 | - | 客户ID，外键 |
| delivery_date | DATE | - | 是 | - | 发货日期 |
| sales_person | VARCHAR | 50 | 是 | - | 销售人员 |
| department | VARCHAR | 50 | 否 | NULL | 部门 |
| contact_person | VARCHAR | 50 | 否 | NULL | 联系人 |
| contact_phone | VARCHAR | 20 | 否 | NULL | 联系电话 |
| vehicle_type | VARCHAR | 50 | 是 | - | 车型 |
| vehicle_type_remark | VARCHAR | 100 | 否 | NULL | 车型备注 |
| province | VARCHAR | 50 | 是 | - | 省份 |
| city | VARCHAR | 50 | 是 | - | 城市 |
| district | VARCHAR | 50 | 否 | NULL | 区县 |
| address_detail | VARCHAR | 200 | 是 | - | 详细地址 |
| freight_amount | DECIMAL | 10,2 | 是 | 0.00 | 运费金额 |
| other_fee_amount | DECIMAL | 10,2 | 是 | 0.00 | 其他费用 |
| total_amount | DECIMAL | 10,2 | 是 | 0.00 | 总金额 |
| remark | TEXT | - | 否 | NULL | 备注 |
| created_by | BIGINT UNSIGNED | - | 是 | - | 创建人ID |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- UNIQUE KEY `uk_order_no` (`order_no`)
- INDEX `idx_customer_id` (`customer_id`)
- INDEX `idx_delivery_date` (`delivery_date`)
- INDEX `idx_created_at` (`created_at`)
- INDEX `idx_province_city` (`province`, `city`)

### 3.4 发货单明细表 (order_items)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| delivery_order_id | BIGINT UNSIGNED | - | 是 | - | 发货单ID，外键 |
| product_name | VARCHAR | 100 | 是 | - | 产品名称 |
| specification | VARCHAR | 100 | 否 | NULL | 规格 |
| unit | VARCHAR | 20 | 否 | NULL | 单位 |
| quantity | DECIMAL | 10,2 | 是 | 0 | 数量 |
| weight | DECIMAL | 10,2 | 否 | NULL | 重量(kg) |
| volume | DECIMAL | 10,2 | 否 | NULL | 体积(m³) |
| freight_amount | DECIMAL | 10,2 | 是 | 0.00 | 运费金额 |
| is_free_shipping | TINYINT | 1 | 是 | 0 | 是否免运费：1是，0否 |
| remark | VARCHAR | 200 | 否 | NULL | 备注 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- INDEX `idx_delivery_order_id` (`delivery_order_id`)

### 3.5 发货单其他费用表 (order_other_fees)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| delivery_order_id | BIGINT UNSIGNED | - | 是 | - | 发货单ID，外键 |
| fee_type | VARCHAR | 50 | 是 | - | 费用类型 |
| calculation_type | VARCHAR | 20 | 是 | - | 计算类型：per_trip/weight/batch/custom |
| unit_price | DECIMAL | 10,2 | 是 | 0.00 | 单价 |
| quantity | DECIMAL | 10,2 | 是 | 0 | 数量 |
| custom_unit | VARCHAR | 20 | 否 | NULL | 自定义单位 |
| amount | DECIMAL | 10,2 | 是 | 0.00 | 金额 |
| remark | VARCHAR | 200 | 否 | NULL | 备注 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- INDEX `idx_delivery_order_id` (`delivery_order_id`)

### 3.6 报价单表 (quotations)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| quotation_no | VARCHAR | 50 | 是 | - | 报价单号，唯一 |
| delivery_order_id | BIGINT UNSIGNED | - | 是 | - | 发货单ID，外键 |
| customer_id | BIGINT UNSIGNED | - | 是 | - | 客户ID，外键 |
| quotation_date | DATE | - | 是 | - | 报价日期 |
| valid_until | DATE | - | 否 | NULL | 有效期至 |
| freight_amount | DECIMAL | 10,2 | 是 | 0.00 | 运费金额 |
| other_fee_amount | DECIMAL | 10,2 | 是 | 0.00 | 其他费用 |
| total_amount | DECIMAL | 10,2 | 是 | 0.00 | 总金额 |
| remark | TEXT | - | 否 | NULL | 备注 |
| created_by | BIGINT UNSIGNED | - | 是 | - | 创建人ID |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- UNIQUE KEY `uk_quotation_no` (`quotation_no`)
- INDEX `idx_delivery_order_id` (`delivery_order_id`)
- INDEX `idx_customer_id` (`customer_id`)
- INDEX `idx_quotation_date` (`quotation_date`)

### 3.7 报价单历史表 (quotation_histories)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| quotation_id | BIGINT UNSIGNED | - | 是 | - | 报价单ID，外键 |
| operation_type | VARCHAR | 20 | 是 | - | 操作类型：create/update/delete |
| operation_content | JSON | - | 否 | NULL | 操作内容（变更前后值） |
| remark | VARCHAR | 500 | 否 | NULL | 备注 |
| created_by | BIGINT UNSIGNED | - | 是 | - | 操作人ID |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |

**索引：**
- PRIMARY KEY (`id`)
- INDEX `idx_quotation_id` (`quotation_id`)
- INDEX `idx_created_at` (`created_at`)

### 3.8 运费规则表 (pricing_rules)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| province | VARCHAR | 50 | 是 | - | 省份 |
| city | VARCHAR | 50 | 是 | - | 城市 |
| district | VARCHAR | 50 | 否 | NULL | 区县 |
| vehicle_type | VARCHAR | 50 | 是 | - | 车型 |
| is_special_vehicle | TINYINT | 1 | 是 | 0 | 是否特殊车型：1是，0否 |
| base_price | DECIMAL | 10,2 | 是 | 0.00 | 基础价格 |
| unit_price | DECIMAL | 10,2 | 是 | 0.00 | 单价 |
| calculation_type | VARCHAR | 20 | 是 | fixed | 计费类型：fixed/weight/volume |
| min_charge | DECIMAL | 10,2 | 是 | 0.00 | 最低收费 |
| is_bulk_discount | TINYINT | 1 | 是 | 0 | 是否批量折扣：1是，0否 |
| bulk_discount_rate | DECIMAL | 3,2 | 否 | NULL | 折扣率(0-1) |
| is_fixed_price | TINYINT | 1 | 是 | 0 | 是否固定价：1是，0否 |
| fixed_price | DECIMAL | 10,2 | 否 | NULL | 固定价格 |
| effective_date | DATE | - | 否 | NULL | 生效日期 |
| expiry_date | DATE | - | 否 | NULL | 失效日期 |
| remark | VARCHAR | 500 | 否 | NULL | 备注 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- INDEX `idx_province_city` (`province`, `city`)
- INDEX `idx_vehicle_type` (`vehicle_type`)
- INDEX `idx_calculation_type` (`calculation_type`)
- INDEX `idx_effective_date` (`effective_date`)

### 3.9 车型表 (vehicle_types)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| name | VARCHAR | 50 | 是 | - | 车型名称 |
| code | VARCHAR | 20 | 是 | - | 车型编码，唯一 |
| is_preset | TINYINT | 1 | 是 | 1 | 是否预设：1是，0否（自定义） |
| capacity | VARCHAR | 50 | 否 | NULL | 载重/容积说明 |
| description | VARCHAR | 200 | 否 | NULL | 描述 |
| status | TINYINT | 1 | 是 | 1 | 状态：1启用，0禁用 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- UNIQUE KEY `uk_code` (`code`)
- INDEX `idx_status` (`status`)

### 3.10 其他费用规则表 (other_fee_rules)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| name | VARCHAR | 50 | 是 | - | 规则名称 |
| fee_type | VARCHAR | 50 | 是 | - | 费用类型：卸货费/送货费等 |
| calculation_type | VARCHAR | 20 | 是 | - | 计算类型 |
| unit_price | DECIMAL | 10,2 | 是 | 0.00 | 单价 |
| custom_unit | VARCHAR | 20 | 否 | NULL | 自定义单位 |
| min_quantity | DECIMAL | 10,2 | 否 | NULL | 最小数量 |
| max_quantity | DECIMAL | 10,2 | 否 | NULL | 最大数量 |
| status | TINYINT | 1 | 是 | 1 | 状态：1启用，0禁用 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`id`)
- INDEX `idx_fee_type` (`fee_type`)
- INDEX `idx_status` (`status`)

### 3.11 省份表 (provinces)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| code | VARCHAR | 20 | 是 | - | 行政区划代码，主键 |
| name | VARCHAR | 50 | 是 | - | 省份名称 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`code`)
- INDEX `idx_name` (`name`)

### 3.12 城市表 (cities)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| code | VARCHAR | 20 | 是 | - | 行政区划代码，主键 |
| province_code | VARCHAR | 20 | 是 | - | 省份代码，外键 |
| name | VARCHAR | 50 | 是 | - | 城市名称 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`code`)
- INDEX `idx_province_code` (`province_code`)
- INDEX `idx_name` (`name`)

### 3.13 区县表 (districts)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| code | VARCHAR | 20 | 是 | - | 行政区划代码，主键 |
| city_code | VARCHAR | 20 | 是 | - | 城市代码，外键 |
| name | VARCHAR | 50 | 是 | - | 区县名称 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |
| updated_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 更新时间 |

**索引：**
- PRIMARY KEY (`code`)
- INDEX `idx_city_code` (`city_code`)
- INDEX `idx_name` (`name`)

### 3.14 操作日志表 (operation_logs)

| 字段名 | 类型 | 长度 | 必填 | 默认值 | 说明 |
|--------|------|------|------|--------|------|
| id | BIGINT UNSIGNED | - | 是 | 自增 | 主键 |
| user_id | BIGINT UNSIGNED | - | 否 | NULL | 用户ID |
| operation_type | VARCHAR | 50 | 是 | - | 操作类型 |
| operation_module | VARCHAR | 50 | 是 | - | 操作模块 |
| operation_desc | VARCHAR | 255 | 是 | - | 操作描述 |
| request_data | JSON | - | 否 | NULL | 请求数据 |
| response_data | JSON | - | 否 | NULL | 响应数据 |
| ip_address | VARCHAR | 45 | 否 | NULL | IP地址 |
| user_agent | VARCHAR | 255 | 否 | NULL | 用户代理 |
| created_at | TIMESTAMP | - | 是 | CURRENT_TIMESTAMP | 创建时间 |

**索引：**
- PRIMARY KEY (`id`)
- INDEX `idx_user_id` (`user_id`)
- INDEX `idx_operation_module` (`operation_module`)
- INDEX `idx_created_at` (`created_at`)

## 4. 数据库关系说明

### 4.1 外键约束

| 主表 | 从表 | 外键字段 | 级联操作 |
|------|------|----------|----------|
| customers | delivery_orders | customer_id | RESTRICT |
| users | delivery_orders | created_by | RESTRICT |
| delivery_orders | order_items | delivery_order_id | CASCADE |
| delivery_orders | order_other_fees | delivery_order_id | CASCADE |
| delivery_orders | quotations | delivery_order_id | RESTRICT |
| customers | quotations | customer_id | RESTRICT |
| users | quotations | created_by | RESTRICT |
| quotations | quotation_histories | quotation_id | CASCADE |
| provinces | cities | province_code | RESTRICT |
| cities | districts | city_code | RESTRICT |

### 4.2 数据完整性规则

1. **客户删除限制**: 存在关联发货单的客户不允许删除
2. **发货单级联删除**: 删除发货单时，自动删除关联的明细和费用记录
3. **报价单历史保留**: 删除报价单时，保留历史记录用于审计
4. **地区数据保护**: 省份、城市、区县数据不允许删除（系统基础数据）

## 5. 性能优化策略

### 5.1 索引策略

- **主键索引**: 所有表使用自增ID作为主键
- **唯一索引**: 订单号、报价单号等唯一标识字段
- **外键索引**: 所有外键字段建立索引
- **查询索引**: 常用查询条件字段建立组合索引
- **时间索引**: created_at等时间字段建立索引，支持时间范围查询

### 5.2 分区策略（MySQL）

对于大数据量的表，建议按时间分区：

```sql
-- 发货单表按月分区示例
CREATE TABLE delivery_orders (
    -- 字段定义
) PARTITION BY RANGE (YEAR(delivery_date) * 100 + MONTH(delivery_date)) (
    PARTITION p202401 VALUES LESS THAN (202402),
    PARTITION p202402 VALUES LESS THAN (202403),
    PARTITION p202403 VALUES LESS THAN (202404),
    -- ...
    PARTITION pfuture VALUES LESS THAN MAXVALUE
);
```

### 5.3 查询优化

- 避免SELECT *，只查询需要的字段
- 使用JOIN代替子查询
- 大数据量分页使用游标分页（cursor-based）
- 复杂统计查询使用物化视图或缓存

## 6. 数据迁移与备份

### 6.1 SQLite到MySQL迁移

```bash
# 导出SQLite数据
sqlite3 database.sqlite .dump > dump.sql

# 转换SQL语法（使用脚本处理差异）
python convert_sqlite_to_mysql.py dump.sql > mysql_dump.sql

# 导入MySQL
mysql -u root -p truck < mysql_dump.sql
```

### 6.2 备份策略

- **每日全量备份**: 凌晨2点执行
- **实时增量备份**: 使用MySQL binlog
- **备份保留**: 保留最近30天的备份
- **异地备份**: 重要备份存储到异地

## 7. 附录

### 7.1 数据类型对照表

| MySQL | SQLite | 说明 |
|-------|--------|------|
| BIGINT UNSIGNED | INTEGER | 自增主键 |
| VARCHAR(n) | TEXT | 字符串 |
| TEXT | TEXT | 长文本 |
| DECIMAL(10,2) | REAL | 金额 |
| TINYINT | INTEGER | 布尔值/状态 |
| TIMESTAMP | TEXT | 时间戳 |
| DATE | TEXT | 日期 |
| JSON | TEXT | JSON数据 |

### 7.2 初始化SQL脚本

详见 `truck/backend/database/migrations/` 目录下的迁移文件。

### 7.3 测试数据

详见 `truck/backend/database/seeders/` 目录下的数据填充文件。
