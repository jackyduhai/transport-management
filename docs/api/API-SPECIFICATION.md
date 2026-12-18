# 运费计算系统 - API接口规范

**版本**: v2.0  
**日期**: 2026-03-10  
**协议**: RESTful API  
**数据格式**: JSON  
**认证方式**: Laravel Sanctum Token  
**后端框架**: PHP 8.2 + Laravel 11  

---

## 1. 接口设计原则

### 1.1 RESTful规范

| 操作 | HTTP方法 | URL示例 | 说明 |
|------|----------|---------|------|
| 创建 | POST | /api/v1/orders | 创建资源 |
| 查询列表 | GET | /api/v1/orders | 获取资源列表 |
| 查询详情 | GET | /api/v1/orders/{id} | 获取单个资源 |
| 更新 | PUT/PATCH | /api/v1/orders/{id} | 更新资源 |
| 删除 | DELETE | /api/v1/orders/{id} | 删除资源 |

### 1.2 响应格式

**成功响应**:
```json
{
  "code": 200,
  "message": "success",
  "data": { },
  "timestamp": "2026-03-10T10:30:00+08:00",
  "request_id": "req_abc123"
}
```

**错误响应**:
```json
{
  "code": 422,
  "message": "请求参数错误",
  "errors": {
    "customer_name": ["客户名称不能为空"],
    "contact_phone": ["手机号格式不正确"]
  },
  "timestamp": "2026-03-10T10:30:00+08:00",
  "request_id": "req_abc123"
}
```

### 1.3 HTTP状态码

| 状态码 | 含义 | 说明 |
|--------|------|------|
| 200 | OK | 请求成功 |
| 201 | Created | 创建成功 |
| 204 | No Content | 删除成功 |
| 400 | Bad Request | 请求格式错误 |
| 401 | Unauthorized | 未认证 |
| 403 | Forbidden | 无权限 |
| 404 | Not Found | 资源不存在 |
| 422 | Unprocessable Entity | 验证失败 |
| 500 | Internal Server Error | 服务器错误 |

### 1.4 通用请求头

```
Authorization: Bearer {access_token}
Content-Type: application/json
Accept: application/json
X-Request-ID: {uuid}
X-Locale: zh-CN
```

### 1.5 分页参数

| 参数 | 类型 | 默认值 | 说明 |
|------|------|--------|------|
| page | integer | 1 | 页码 |
| per_page | integer | 20 | 每页数量 (max: 100) |
| sort | string | -created_at | 排序字段，-表示降序 |
| keyword | string | - | 搜索关键词 |

**分页响应**:
```json
{
  "code": 200,
  "data": {
    "items": [ ],
    "meta": {
      "current_page": 1,
      "per_page": 20,
      "total": 100,
      "last_page": 5,
      "from": 1,
      "to": 20
    },
    "links": {
      "first": "/api/v1/orders?page=1",
      "last": "/api/v1/orders?page=5",
      "prev": null,
      "next": "/api/v1/orders?page=2"
    }
  }
}
```

---

## 2. 认证模块

### 2.1 用户登录

**Endpoint**: `POST /api/v1/auth/login`

**请求体**:
```json
{
  "email": "admin@example.com",
  "password": "password",
  "remember": true
}
```

**响应**:
```json
{
  "code": 200,
  "data": {
    "access_token": "1|laravel_sanctum_token...",
    "token_type": "Bearer",
    "expires_at": "2026-03-11T10:30:00+08:00",
    "user": {
      "id": "550e8400-e29b-41d4-a716-446655440000",
      "username": "admin",
      "email": "admin@example.com",
      "role": "admin",
      "permissions": ["order:create", "order:read", "order:update"]
    }
  }
}
```

### 2.2 刷新Token

**Endpoint**: `POST /api/v1/auth/refresh`

**请求头**:
```
Authorization: Bearer {current_token}
```

### 2.3 登出

**Endpoint**: `POST /api/v1/auth/logout`

### 2.4 获取当前用户信息

**Endpoint**: `GET /api/v1/auth/me`

---

## 3. 客户管理模块

### 3.1 客户列表

**Endpoint**: `GET /api/v1/customers`

**查询参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| keyword | string | 客户名称/编码搜索 |
| customer_level | string | 客户等级筛选 (vip/regular/new) |
| region | string | 区域筛选 |
| is_active | boolean | 是否启用 |

**响应**:
```json
{
  "code": 200,
  "data": {
    "items": [
      {
        "id": "550e8400-e29b-41d4-a716-446655440001",
        "customer_code": "C001",
        "customer_name": "张三贸易有限公司",
        "contact_phone": "13800138001",
        "customer_level": "vip",
        "region": "华北",
        "is_active": true,
        "created_at": "2026-01-15T08:00:00+08:00"
      }
    ],
    "meta": {
      "current_page": 1,
      "per_page": 20,
      "total": 50
    }
  }
}
```

### 3.2 创建客户

**Endpoint**: `POST /api/v1/customers`

**请求体**:
```json
{
  "customer_code": "C004",
  "customer_name": "赵六运输有限公司",
  "contact_phone": "13800138004",
  "customer_level": "regular",
  "region": "西南",
  "remark": "重要客户"
}
```

**验证规则**:
```php
// Laravel Validation Rules
[
    'customer_code' => 'required|string|max:20|unique:customers',
    'customer_name' => 'required|string|max:100',
    'contact_phone' => 'nullable|string|max:20',
    'customer_level' => 'required|in:vip,regular,new',
    'region' => 'nullable|string|max:50',
    'remark' => 'nullable|string|max:500',
]
```

### 3.3 更新客户

**Endpoint**: `PUT /api/v1/customers/{id}`

### 3.4 删除客户

**Endpoint**: `DELETE /api/v1/customers/{id}`

**说明**: 软删除，保留历史数据

### 3.5 获取客户详情

**Endpoint**: `GET /api/v1/customers/{id}`

**响应**:
```json
{
  "code": 200,
  "data": {
    "id": "550e8400-e29b-41d4-a716-446655440001",
    "customer_code": "C001",
    "customer_name": "张三贸易有限公司",
    "contact_phone": "13800138001",
    "customer_level": "vip",
    "region": "华北",
    "remark": "",
    "is_active": true,
    "addresses": [
      {
        "id": "550e8400-e29b-41d4-a716-446655440010",
        "address_name": "总部地址",
        "province": "北京市",
        "city": "北京市",
        "district": "朝阳区",
        "detail_address": "建国路88号",
        "is_default": true
      }
    ],
    "created_at": "2026-01-15T08:00:00+08:00",
    "updated_at": "2026-03-10T10:00:00+08:00"
  }
}
```

### 3.6 客户地址管理

| 操作 | 方法 | 端点 |
|------|------|------|
| 获取地址列表 | GET | /api/v1/customers/{id}/addresses |
| 添加地址 | POST | /api/v1/customers/{id}/addresses |
| 更新地址 | PUT | /api/v1/customers/{id}/addresses/{address_id} |
| 删除地址 | DELETE | /api/v1/customers/{id}/addresses/{address_id} |
| 设置默认地址 | PUT | /api/v1/customers/{id}/addresses/{address_id}/default |

---

## 4. 产品管理模块

### 4.1 产品列表

**Endpoint**: `GET /api/v1/products`

**查询参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| keyword | string | 产品名称/编码搜索 |
| category | string | 分类筛选 |

### 4.2 创建产品

**Endpoint**: `POST /api/v1/products`

**请求体**:
```json
{
  "product_code": "P004",
  "product_name": "电子产品D",
  "sku": "SKU004",
  "category": "电子",
  "unit_weight": 3.5,
  "unit_volume": 0.018,
  "specification": "规格说明"
}
```

**验证规则**:
```php
[
    'product_code' => 'required|string|max:20|unique:products',
    'product_name' => 'required|string|max:100',
    'sku' => 'nullable|string|max:50',
    'category' => 'nullable|string|max:50',
    'unit_weight' => 'required|numeric|min:0|decimal:3',
    'unit_volume' => 'required|numeric|min:0|decimal:6',
]
```

### 4.3 更新产品

**Endpoint**: `PUT /api/v1/products/{id}`

### 4.4 删除产品

**Endpoint**: `DELETE /api/v1/products/{id}`

---

## 5. 发货单管理模块

### 5.1 发货单列表

**Endpoint**: `GET /api/v1/orders`

**查询参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| keyword | string | 单号/客户名称搜索 |
| customer_id | string | 客户ID筛选 |
| status | string | 状态筛选 (draft/confirmed/cancelled) |
| province | string | 省份筛选 |
| start_date | date | 开始日期 (Y-m-d) |
| end_date | date | 结束日期 (Y-m-d) |

**响应**:
```json
{
  "code": 200,
  "data": {
    "items": [
      {
        "id": "550e8400-e29b-41d4-a716-446655440100",
        "order_no": "SO202403001",
        "customer": {
          "id": "550e8400-e29b-41d4-a716-446655440001",
          "customer_name": "张三贸易有限公司"
        },
        "province": "北京市",
        "city": "北京市",
        "total_weight": 125.5,
        "total_quantity": 35,
        "status": "draft",
        "creator": {
          "id": "550e8400-e29b-41d4-a716-446655440000",
          "username": "admin"
        },
        "created_at": "2026-03-10T08:00:00+08:00"
      }
    ],
    "meta": {
      "current_page": 1,
      "per_page": 20,
      "total": 100
    }
  }
}
```

### 5.2 创建发货单

**Endpoint**: `POST /api/v1/orders`

**请求体**:
```json
{
  "customer_id": "550e8400-e29b-41d4-a716-446655440001",
  "province": "北京市",
  "city": "北京市",
  "district": "朝阳区",
  "detail_address": "建国路88号SOHO现代城",
  "contact_name": "张三",
  "contact_phone": "13800138001",
  "items": [
    {
      "product_id": "550e8400-e29b-41d4-a716-446655440200",
      "quantity": 10
    },
    {
      "product_id": "550e8400-e29b-41d4-a716-446655440201",
      "quantity": 20
    }
  ],
  "packaging_fee": 50.00,
  "insurance_fee": 30.00,
  "other_fees": [
    {
      "fee_type": "upstairs",
      "fee_name": "上楼费",
      "amount": 20.00
    }
  ],
  "remark": "易碎品，轻拿轻放"
}
```

**验证规则**:
```php
[
    'customer_id' => 'required|string|exists:customers,id',
    'province' => 'required|string|max:50',
    'city' => 'required|string|max:50',
    'district' => 'nullable|string|max:50',
    'detail_address' => 'required|string|max:255',
    'contact_name' => 'nullable|string|max:50',
    'contact_phone' => 'nullable|string|max:20',
    'items' => 'required|array|min:1',
    'items.*.product_id' => 'required|string|exists:products,id',
    'items.*.quantity' => 'required|integer|min:1',
    'packaging_fee' => 'nullable|numeric|min:0|decimal:2',
    'insurance_fee' => 'nullable|numeric|min:0|decimal:2',
]
```

### 5.3 更新发货单

**Endpoint**: `PUT /api/v1/orders/{id}`

**约束**: 仅草稿状态可编辑

### 5.4 删除发货单

**Endpoint**: `DELETE /api/v1/orders/{id}`

**约束**: 仅草稿状态可删除

### 5.5 获取发货单详情

**Endpoint**: `GET /api/v1/orders/{id}`

**响应**:
```json
{
  "code": 200,
  "data": {
    "id": "550e8400-e29b-41d4-a716-446655440100",
    "order_no": "SO202403001",
    "customer": {
      "id": "550e8400-e29b-41d4-a716-446655440001",
      "customer_code": "C001",
      "customer_name": "张三贸易有限公司",
      "contact_phone": "13800138001"
    },
    "province": "北京市",
    "city": "北京市",
    "district": "朝阳区",
    "detail_address": "建国路88号SOHO现代城A座1201",
    "contact_name": "张三",
    "contact_phone": "13800138001",
    "total_weight": 125.5,
    "total_volume": 0.625,
    "total_quantity": 35,
    "status": "draft",
    "items": [
      {
        "id": "550e8400-e29b-41d4-a716-446655440300",
        "product_id": "550e8400-e29b-41d4-a716-446655440200",
        "product_name": "电子产品A",
        "sku": "SKU001",
        "quantity": 10,
        "unit_weight": 5.0,
        "total_weight": 50.0,
        "unit_volume": 0.025,
        "total_volume": 0.25
      }
    ],
    "packaging_fee": 50.00,
    "insurance_fee": 30.00,
    "upstairs_fee": 0.00,
    "other_fees": [],
    "remark": "易碎品，轻拿轻放",
    "creator": {
      "id": "550e8400-e29b-41d4-a716-446655440000",
      "username": "admin"
    },
    "created_at": "2026-03-10T08:00:00+08:00",
    "updated_at": "2026-03-10T08:30:00+08:00"
  }
}
```

### 5.6 确认发货单

**Endpoint**: `POST /api/v1/orders/{id}/confirm`

**响应**:
```json
{
  "code": 200,
  "message": "发货单确认成功",
  "data": {
    "id": "550e8400-e29b-41d4-a716-446655440100",
    "status": "confirmed",
    "confirmed_at": "2026-03-10T10:30:00+08:00"
  }
}
```

### 5.7 作废发货单

**Endpoint**: `POST /api/v1/orders/{id}/cancel`

**请求体**:
```json
{
  "reason": "客户取消订单"
}
```

### 5.8 批量导入发货单

**Endpoint**: `POST /api/v1/orders/batch-import`

**Content-Type**: `multipart/form-data`

**请求参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| file | File | Excel文件 (.xlsx) |

**响应**:
```json
{
  "code": 200,
  "data": {
    "total": 100,
    "success": 98,
    "failed": 2,
    "errors": [
      {
        "row": 5,
        "message": "客户编码不存在: C999"
      },
      {
        "row": 12,
        "message": "产品编码不存在: P999"
      }
    ]
  }
}
```

---

## 6. 报价规则管理模块

### 6.1 报价规则列表

**Endpoint**: `GET /api/v1/rules`

**查询参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| keyword | string | 规则名称/编码搜索 |
| status | string | 状态筛选 (active/inactive) |
| pricing_type | string | 计价类型筛选 |

### 6.2 创建报价规则

**Endpoint**: `POST /api/v1/rules`

**请求体**:
```json
{
  "rule_name": "北京同城标准",
  "rule_code": "RULE-BJ-001",
  "priority": 10,
  "pricing_type": "weight",
  "first_weight": 10,
  "first_price": 15.00,
  "continued_weight": 5,
  "continued_price": 3.00,
  "minimum_charge": 50.00,
  "region_scope": ["北京市"],
  "product_types": [],
  "weight_range_min": 0,
  "weight_range_max": null,
  "customer_levels": [],
  "effective_date": "2026-03-01",
  "expiry_date": null,
  "remark": "北京市内配送标准价格"
}
```

### 6.3 更新报价规则

**Endpoint**: `PUT /api/v1/rules/{id}`

### 6.4 删除报价规则

**Endpoint**: `DELETE /api/v1/rules/{id}`

**说明**: 软删除

### 6.5 测试报价规则

**Endpoint**: `POST /api/v1/rules/{id}/test`

**请求体**:
```json
{
  "province": "北京市",
  "city": "北京市",
  "product_type": "电子",
  "weight": 50,
  "volume": 0.25,
  "customer_level": "vip"
}
```

**响应**:
```json
{
  "code": 200,
  "data": {
    "matched": true,
    "rule": {
      "id": "550e8400-e29b-41d4-a716-446655440400",
      "rule_name": "北京同城标准",
      "priority": 10
    },
    "calculation": {
      "charge_weight": 50,
      "first_weight": 10,
      "first_price": 15.00,
      "continued_weight": 40,
      "continued_units": 8,
      "continued_price": 24.00,
      "subtotal": 39.00,
      "minimum_charge": 50.00,
      "final_freight": 50.00
    }
  }
}
```

---

## 7. 运费计算模块

### 7.1 计算运费

**Endpoint**: `POST /api/v1/calculation/calculate`

**请求体**:
```json
{
  "order_id": "550e8400-e29b-41d4-a716-446655440100"
}
```

**响应**:
```json
{
  "code": 200,
  "data": {
    "order_id": "550e8400-e29b-41d4-a716-446655440100",
    "quotation_id": "550e8400-e29b-41d4-a716-446655440500",
    "quotation_no": "QT202403001",
    "charge_weight": 125.5,
    "actual_weight": 125.5,
    "volume_weight": 125.0,
    "applied_rule": {
      "id": "550e8400-e29b-41d4-a716-446655440400",
      "rule_name": "北京同城标准",
      "rule_code": "RULE-BJ-001"
    },
    "freight_details": {
      "first_weight": 10,
      "first_price": 15.00,
      "continued_units": 24,
      "continued_price": 72.00,
      "subtotal": 87.00,
      "minimum_charge": 50.00,
      "final_freight": 87.00
    },
    "other_fees": [
      {
        "fee_type": "packaging",
        "fee_name": "包装费",
        "amount": 50.00
      },
      {
        "fee_type": "insurance",
        "fee_name": "保险费",
        "amount": 30.00
      }
    ],
    "other_fees_total": 80.00,
    "total_amount": 167.00,
    "final_amount": 167.00,
    "calculation_time": "2026-03-10T10:30:00+08:00"
  }
}
```

### 7.2 预览计算

**Endpoint**: `POST /api/v1/calculation/preview`

**说明**: 不保存数据，仅预览计算结果

### 7.3 批量计算

**Endpoint**: `POST /api/v1/calculation/batch`

**请求体**:
```json
{
  "order_ids": [
    "550e8400-e29b-41d4-a716-446655440100",
    "550e8400-e29b-41d4-a716-446655440101"
  ]
}
```

**响应**:
```json
{
  "code": 200,
  "data": {
    "total": 2,
    "success": 2,
    "failed": 0,
    "results": [
      {
        "order_id": "550e8400-e29b-41d4-a716-446655440100",
        "success": true,
        "quotation_id": "550e8400-e29b-41d4-a716-446655440500",
        "freight_amount": 87.00,
        "total_amount": 167.00
      }
    ]
  }
}
```

---

## 8. 报价单管理模块

### 8.1 报价单列表

**Endpoint**: `GET /api/v1/quotations`

### 8.2 生成报价单

**Endpoint**: `POST /api/v1/quotations`

**请求体**:
```json
{
  "order_id": "550e8400-e29b-41d4-a716-446655440100",
  "remark": ""
}
```

### 8.3 更新报价单

**Endpoint**: `PUT /api/v1/quotations/{id}`

**约束**: 修改已确认报价单会生成新版本

**请求体**:
```json
{
  "discount_amount": 10.00,
  "remark": "老客户优惠"
}
```

### 8.4 确认报价单

**Endpoint**: `POST /api/v1/quotations/{id}/confirm`

### 8.5 作废报价单

**Endpoint**: `POST /api/v1/quotations/{id}/cancel`

### 8.6 获取报价单详情

**Endpoint**: `GET /api/v1/quotations/{id}`

### 8.7 获取报价单历史版本

**Endpoint**: `GET /api/v1/quotations/{id}/history`

### 8.8 导出报价单

**Endpoint**: `GET /api/v1/quotations/{id}/export`

**查询参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| format | string | 导出格式: excel/pdf |

**响应**: 文件下载

---

## 9. 报表统计模块

### 9.1 运费统计

**Endpoint**: `GET /api/v1/reports/freight-statistics`

**查询参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| start_date | date | 开始日期 |
| end_date | date | 结束日期 |
| group_by | string | 分组方式: day/week/month/customer |

**响应**:
```json
{
  "code": 200,
  "data": {
    "summary": {
      "total_orders": 150,
      "total_freight": 12500.00,
      "total_other_fees": 3500.00,
      "total_amount": 16000.00,
      "average_freight": 83.33
    },
    "details": [
      {
        "group_key": "2026-03-01",
        "order_count": 10,
        "freight_amount": 850.00,
        "other_fees": 200.00,
        "total_amount": 1050.00
      }
    ]
  }
}
```

### 9.2 客户运费统计

**Endpoint**: `GET /api/v1/reports/customer-statistics`

### 9.3 规则使用统计

**Endpoint**: `GET /api/v1/reports/rule-statistics`

---

## 10. 系统管理模块

### 10.1 用户管理

| 操作 | 方法 | 端点 |
|------|------|------|
| 用户列表 | GET | /api/v1/admin/users |
| 创建用户 | POST | /api/v1/admin/users |
| 更新用户 | PUT | /api/v1/admin/users/{id} |
| 禁用用户 | POST | /api/v1/admin/users/{id}/disable |
| 启用用户 | POST | /api/v1/admin/users/{id}/enable |

### 10.2 操作日志

**Endpoint**: `GET /api/v1/admin/operation-logs`

**查询参数**:
| 参数 | 类型 | 说明 |
|------|------|------|
| module | string | 模块筛选 |
| action | string | 操作类型筛选 |
| operator_id | string | 操作人筛选 |
| start_date | date | 开始日期 |
| end_date | date | 结束日期 |

---

## 11. 错误码定义

| 错误码 | 说明 | HTTP状态码 |
|--------|------|------------|
| 200 | 成功 | 200 |
| 400 | 请求参数错误 | 400 |
| 401 | 未认证 | 401 |
| 403 | 无权限 | 403 |
| 404 | 资源不存在 | 404 |
| 422 | 验证失败 | 422 |
| 500 | 服务器内部错误 | 500 |

**业务错误码** (在message中体现):
- `ORDER_NOT_EDITABLE`: 订单不可编辑
- `ORDER_NOT_FOUND`: 订单不存在
- `RULE_NOT_MATCHED`: 无匹配的报价规则
- `CUSTOMER_NOT_FOUND`: 客户不存在

---

## 12. Laravel API Resource 示例

```php
<?php
// app/Http/Resources/OrderResource.php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'order_no' => $this->order_no,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'province' => $this->province,
            'city' => $this->city,
            'district' => $this->district,
            'detail_address' => $this->detail_address,
            'contact_name' => $this->contact_name,
            'contact_phone' => $this->contact_phone,
            'total_weight' => (float) $this->total_weight,
            'total_volume' => (float) $this->total_volume,
            'total_quantity' => $this->total_quantity,
            'status' => $this->status,
            'items' => OrderItemResource::collection($this->whenLoaded('items')),
            'packaging_fee' => (float) $this->packaging_fee,
            'insurance_fee' => (float) $this->insurance_fee,
            'upstairs_fee' => (float) $this->upstairs_fee,
            'other_fees' => $this->other_fees,
            'remark' => $this->remark,
            'creator' => new UserResource($this->whenLoaded('creator')),
            'confirmed_at' => $this->confirmed_at?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
```

---

## 13. Laravel FormRequest 示例

```php
<?php
// app/Http/Requests/Order/CreateOrderRequest.php

namespace App\Http\Requests\Order;

use Illuminate\Foundation\Http\FormRequest;

class CreateOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('order:create');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'customer_id' => 'required|string|exists:customers,id',
            'province' => 'required|string|max:50',
            'city' => 'required|string|max:50',
            'district' => 'nullable|string|max:50',
            'detail_address' => 'required|string|max:255',
            'contact_name' => 'nullable|string|max:50',
            'contact_phone' => 'nullable|string|max:20',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|string|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'packaging_fee' => 'nullable|numeric|min:0|decimal:2',
            'insurance_fee' => 'nullable|numeric|min:0|decimal:2',
            'upstairs_fee' => 'nullable|numeric|min:0|decimal:2',
            'other_fees' => 'nullable|array',
            'other_fees.*.fee_type' => 'required_with:other_fees|string|max:50',
            'other_fees.*.fee_name' => 'required_with:other_fees|string|max:50',
            'other_fees.*.amount' => 'required_with:other_fees|numeric|min:0|decimal:2',
            'remark' => 'nullable|string|max:500',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'customer_id' => '客户',
            'province' => '省份',
            'city' => '城市',
            'detail_address' => '详细地址',
            'items' => '产品明细',
            'items.*.product_id' => '产品',
            'items.*.quantity' => '数量',
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_id.required' => '请选择客户',
            'customer_id.exists' => '选择的客户不存在',
            'items.required' => '请添加至少一个产品',
            'items.min' => '请添加至少一个产品',
        ];
    }
}
```

---

**文档结束**
