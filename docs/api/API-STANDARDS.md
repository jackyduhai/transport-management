# 运费计算系统 - 后端API规范文档

## 1. API设计原则

### 1.1 RESTful API设计

- **资源导向**: URL表示资源，使用名词而非动词
- **HTTP方法**: 使用标准HTTP方法表示操作
  - `GET`: 获取资源
  - `POST`: 创建资源
  - `PUT`: 完整更新资源
  - `PATCH`: 部分更新资源
  - `DELETE`: 删除资源
- **状态码**: 使用标准HTTP状态码表示请求结果

### 1.2 版本控制

API版本通过URL路径标识：

```
/api/v1/customers
/api/v1/orders
```

### 1.3 响应格式

所有API响应使用统一的JSON格式：

```json
{
  "success": true,
  "message": "操作成功",
  "data": {},
  "meta": {
    "timestamp": "2024-03-20T10:30:00Z",
    "request_id": "req_123456789"
  }
}
```

**错误响应格式：**

```json
{
  "success": false,
  "message": "验证失败",
  "errors": {
    "field_name": ["错误信息1", "错误信息2"]
  },
  "code": "VALIDATION_ERROR",
  "meta": {
    "timestamp": "2024-03-20T10:30:00Z",
    "request_id": "req_123456789"
  }
}
```

## 2. HTTP状态码

| 状态码 | 含义 | 使用场景 |
|--------|------|----------|
| 200 | OK | 请求成功 |
| 201 | Created | 资源创建成功 |
| 204 | No Content | 删除成功，无返回内容 |
| 400 | Bad Request | 请求参数错误 |
| 401 | Unauthorized | 未认证或Token过期 |
| 403 | Forbidden | 无权限访问 |
| 404 | Not Found | 资源不存在 |
| 422 | Unprocessable Entity | 验证失败 |
| 429 | Too Many Requests | 请求过于频繁 |
| 500 | Internal Server Error | 服务器内部错误 |

## 3. 认证与授权

### 3.1 认证方式

使用Bearer Token认证：

```http
Authorization: Bearer <token>
```

### 3.2 Token获取

**登录获取Token：**

```http
POST /api/v1/auth/login
Content-Type: application/json

{
  "username": "admin",
  "password": "password123"
}
```

**响应：**

```json
{
  "success": true,
  "message": "登录成功",
  "data": {
    "token": "eyJhbGciOiJIUzI1NiIs...",
    "token_type": "Bearer",
    "expires_in": 7200,
    "user": {
      "id": 1,
      "username": "admin",
      "name": "管理员",
      "roles": ["admin"]
    }
  }
}
```

### 3.3 Token刷新

```http
POST /api/v1/auth/refresh
Authorization: Bearer <token>
```

### 3.4 登出

```http
POST /api/v1/auth/logout
Authorization: Bearer <token>
```

## 4. 分页规范

### 4.1 请求参数

| 参数 | 类型 | 必填 | 默认值 | 说明 |
|------|------|------|--------|------|
| page | integer | 否 | 1 | 页码 |
| per_page | integer | 否 | 20 | 每页数量（最大100） |
| sort | string | 否 | id | 排序字段 |
| order | string | 否 | desc | 排序方向（asc/desc） |

### 4.2 响应格式

```json
{
  "success": true,
  "data": {
    "items": [...],
    "pagination": {
      "total": 100,
      "per_page": 20,
      "current_page": 1,
      "last_page": 5,
      "from": 1,
      "to": 20
    }
  }
}
```

### 4.3 使用示例

```http
GET /api/v1/customers?page=2&per_page=15&sort=created_at&order=desc
```

## 5. 搜索与过滤

### 5.1 搜索参数

使用`q`参数进行全文搜索：

```http
GET /api/v1/customers?q=张三
```

### 5.2 字段过滤

使用字段名作为参数进行精确过滤：

```http
GET /api/v1/orders?status=pending&customer_id=123
```

### 5.3 范围过滤

使用`_from`和`_to`后缀进行范围过滤：

```http
GET /api/v1/orders?created_at_from=2024-01-01&created_at_to=2024-12-31
GET /api/v1/orders?amount_from=100&amount_to=1000
```

### 5.4 多值过滤

使用逗号分隔多个值：

```http
GET /api/v1/orders?status=pending,processing
```

## 6. 排序规范

### 6.1 单字段排序

```http
GET /api/v1/customers?sort=name&order=asc
```

### 6.2 多字段排序

```http
GET /api/v1/customers?sort=created_at,name&order=desc,asc
```

## 7. 字段选择

使用`fields`参数指定返回字段：

```http
GET /api/v1/customers?fields=id,name,phone
```

## 8. 包含关联资源

使用`include`参数加载关联资源：

```http
GET /api/v1/orders/123?include=customer,items
```

响应：

```json
{
  "success": true,
  "data": {
    "id": 123,
    "order_no": "SO20240320001",
    "customer": {
      "id": 1,
      "name": "张三"
    },
    "items": [
      {
        "id": 1,
        "product_name": "商品A",
        "quantity": 10
      }
    ]
  }
}
```

## 9. API端点详细规范

### 9.1 认证模块

#### 9.1.1 用户登录

```http
POST /api/v1/auth/login
```

**请求体：**

```json
{
  "username": "string, required, max:50",
  "password": "string, required, min:6, max:32"
}
```

**响应：**

```json
{
  "success": true,
  "message": "登录成功",
  "data": {
    "token": "string",
    "token_type": "Bearer",
    "expires_in": 7200,
    "user": {
      "id": 1,
      "username": "admin",
      "name": "管理员",
      "email": "admin@example.com",
      "phone": "13800138000",
      "avatar": "https://example.com/avatar.jpg",
      "roles": ["admin"],
      "permissions": ["customer:view", "customer:create", "order:view"]
    }
  }
}
```

#### 9.1.2 获取当前用户信息

```http
GET /api/v1/auth/me
```

#### 9.1.3 修改密码

```http
PUT /api/v1/auth/password
```

**请求体：**

```json
{
  "old_password": "string, required",
  "new_password": "string, required, min:6, max:32",
  "new_password_confirmation": "string, required, same:new_password"
}
```

### 9.2 客户管理模块

#### 9.2.1 获取客户列表

```http
GET /api/v1/customers
```

**查询参数：**

| 参数 | 类型 | 说明 |
|------|------|------|
| q | string | 搜索关键词（名称、电话） |
| sales_person | string | 销售人员 |
| province | string | 省份 |
| city | string | 城市 |
| status | string | 状态（active/inactive） |

**响应：**

```json
{
  "success": true,
  "data": {
    "items": [
      {
        "id": 1,
        "name": "张三贸易公司",
        "phone": "13800138000",
        "sales_person": "李四",
        "department": "销售一部",
        "contact_person": "王五",
        "province": "广东省",
        "city": "深圳市",
        "district": "南山区",
        "address_detail": "科技园南路88号",
        "status": "active",
        "remark": "重要客户",
        "created_at": "2024-03-20T10:00:00Z",
        "updated_at": "2024-03-20T10:00:00Z"
      }
    ],
    "pagination": {
      "total": 100,
      "per_page": 20,
      "current_page": 1,
      "last_page": 5
    }
  }
}
```

#### 9.2.2 创建客户

```http
POST /api/v1/customers
```

**请求体：**

```json
{
  "name": "string, required, max:100",
  "phone": "string, max:20",
  "sales_person": "string, required, max:50",
  "department": "string, max:50",
  "contact_person": "string, max:50",
  "province": "string, required, max:50",
  "city": "string, required, max:50",
  "district": "string, max:50",
  "address_detail": "string, max:200",
  "remark": "string, max:500"
}
```

#### 9.2.3 获取客户详情

```http
GET /api/v1/customers/{id}
```

#### 9.2.4 更新客户

```http
PUT /api/v1/customers/{id}
```

#### 9.2.5 删除客户

```http
DELETE /api/v1/customers/{id}
```

### 9.3 发货单管理模块

#### 9.3.1 获取发货单列表

```http
GET /api/v1/delivery-orders
```

**查询参数：**

| 参数 | 类型 | 说明 |
|------|------|------|
| q | string | 搜索关键词 |
| customer_id | integer | 客户ID |
| status | string | 状态 |
| date_from | date | 开始日期 |
| date_to | date | 结束日期 |

**响应：**

```json
{
  "success": true,
  "data": {
    "items": [
      {
        "id": 1,
        "order_no": "SO20240320001",
        "source_order_no": "PO123456",
        "customer_id": 1,
        "customer_name": "张三贸易公司",
        "delivery_date": "2024-03-20",
        "sales_person": "李四",
        "department": "销售一部",
        "contact_person": "王五",
        "contact_phone": "13800138000",
        "vehicle_type": "4.2米",
        "vehicle_type_remark": "",
        "province": "广东省",
        "city": "深圳市",
        "district": "南山区",
        "address_detail": "科技园南路88号",
        "freight_amount": 500.00,
        "other_fee_amount": 100.00,
        "total_amount": 600.00,
        "remark": "",
        "created_by": 1,
        "created_at": "2024-03-20T10:00:00Z",
        "updated_at": "2024-03-20T10:00:00Z",
        "items": [
          {
            "id": 1,
            "product_name": "商品A",
            "specification": "规格A",
            "unit": "件",
            "quantity": 10,
            "weight": 100.00,
            "volume": 2.50,
            "freight_amount": 500.00,
            "is_free_shipping": false,
            "remark": ""
          }
        ],
        "other_fees": [
          {
            "id": 1,
            "fee_type": "卸货费",
            "calculation_type": "per_trip",
            "unit_price": 50.00,
            "quantity": 2,
            "amount": 100.00,
            "remark": ""
          }
        ]
      }
    ],
    "pagination": {
      "total": 100,
      "per_page": 20,
      "current_page": 1,
      "last_page": 5
    }
  }
}
```

#### 9.3.2 创建发货单

```http
POST /api/v1/delivery-orders
```

**请求体：**

```json
{
  "source_order_no": "string, max:50",
  "customer_id": "integer, required",
  "delivery_date": "date, required, format:Y-m-d",
  "sales_person": "string, required, max:50",
  "department": "string, max:50",
  "contact_person": "string, max:50",
  "contact_phone": "string, max:20",
  "vehicle_type": "string, required, max:50",
  "vehicle_type_remark": "string, max:100",
  "province": "string, required, max:50",
  "city": "string, required, max:50",
  "district": "string, max:50",
  "address_detail": "string, required, max:200",
  "remark": "string, max:500",
  "items": [
    {
      "product_name": "string, required, max:100",
      "specification": "string, max:100",
      "unit": "string, max:20",
      "quantity": "numeric, required, min:0",
      "weight": "numeric, min:0",
      "volume": "numeric, min:0",
      "is_free_shipping": "boolean",
      "remark": "string, max:200"
    }
  ],
  "other_fees": [
    {
      "fee_type": "string, required, max:50",
      "calculation_type": "string, required, in:per_trip,per_weight,per_batch,custom",
      "unit_price": "numeric, required, min:0",
      "quantity": "numeric, required, min:0",
      "custom_unit": "string, max:20",
      "remark": "string, max:200"
    }
  ]
}
```

#### 9.3.3 获取发货单详情

```http
GET /api/v1/delivery-orders/{id}
```

#### 9.3.4 更新发货单

```http
PUT /api/v1/delivery-orders/{id}
```

#### 9.3.5 删除发货单

```http
DELETE /api/v1/delivery-orders/{id}
```

#### 9.3.6 计算运费

```http
POST /api/v1/delivery-orders/calculate-freight
```

**请求体：**

```json
{
  "customer_id": 1,
  "province": "广东省",
  "city": "深圳市",
  "district": "南山区",
  "vehicle_type": "4.2米",
  "items": [
    {
      "weight": 100,
      "volume": 2.5,
      "quantity": 10
    }
  ]
}
```

**响应：**

```json
{
  "success": true,
  "data": {
    "freight_amount": 500.00,
    "calculation_details": {
      "rule_id": 1,
      "rule_name": "深圳-4.2米",
      "base_price": 500.00,
      "unit_price": 0,
      "calculation_type": "fixed"
    }
  }
}
```

### 9.4 OCR识别模块

#### 9.4.1 上传并识别图片

```http
POST /api/v1/ocr/recognize
Content-Type: multipart/form-data
```

**请求参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| image | file | 是 | 图片文件（jpg/png，最大10MB） |

**响应：**

```json
{
  "success": true,
  "message": "本地识别成功",
  "data": {
    "image_url": "https://example.com/storage/delivery_orders/ocr/2024/03/20/xxx.jpg",
    "image_path": "delivery_orders/ocr/2024/03/20/xxx.jpg",
    "recognition_result": {
      "delivery_order": {
        "delivery_date": "2024-03-20",
        "source_order_no": "PO123456",
        "sales_person": "李四",
        "department": "销售一部",
        "contact_person": "王五",
        "contact_phone": "13800138000",
        "vehicle_type": "4.2米",
        "province": "广东省",
        "city": "深圳市",
        "district": "南山区",
        "address_detail": "科技园南路88号"
      },
      "items": [
        {
          "product_name": "商品A",
          "specification": "规格A",
          "unit": "件",
          "quantity": "10",
          "weight": "100",
          "volume": "2.5"
        }
      ]
    },
    "validation": {
      "valid": true,
      "confidence": 0.85,
      "missing_fields": [],
      "needs_calibration": false
    },
    "engine": "paddle",
    "needs_calibration": false
  }
}
```

#### 9.4.2 重新识别

```http
POST /api/v1/ocr/{path}/re-recognize
```

**路径参数：**

- `path`: 图片路径（URL编码）

#### 9.4.3 获取OCR引擎状态

```http
GET /api/v1/ocr/status
```

**响应：**

```json
{
  "success": true,
  "data": {
    "engine": "paddle",
    "available": true,
    "version": "2.6.0",
    "supported_languages": ["ch", "en"],
    "gpu_available": false
  }
}
```

#### 9.4.4 保存校准结果

```http
POST /api/v1/ocr/save-calibrated
```

**请求体：**

```json
{
  "image_path": "string, required",
  "calibrated_data": {
    "delivery_order": {
      "delivery_date": "2024-03-20",
      "source_order_no": "PO123456",
      "sales_person": "李四",
      "department": "销售一部",
      "contact_person": "王五",
      "contact_phone": "13800138000",
      "vehicle_type": "4.2米",
      "province": "广东省",
      "city": "深圳市",
      "district": "南山区",
      "address_detail": "科技园南路88号"
    },
    "items": [
      {
        "product_name": "商品A",
        "specification": "规格A",
        "unit": "件",
        "quantity": 10,
        "weight": 100,
        "volume": 2.5
      }
    ]
  }
}
```

### 9.5 报价规则模块

#### 9.5.1 获取运费规则列表

```http
GET /api/v1/pricing-rules
```

**查询参数：**

| 参数 | 类型 | 说明 |
|------|------|------|
| province | string | 省份 |
| city | string | 城市 |
| vehicle_type | string | 车型 |

#### 9.5.2 创建运费规则

```http
POST /api/v1/pricing-rules
```

**请求体：**

```json
{
  "province": "string, required, max:50",
  "city": "string, required, max:50",
  "district": "string, max:50",
  "vehicle_type": "string, required, max:50",
  "is_special_vehicle": "boolean",
  "base_price": "numeric, min:0",
  "unit_price": "numeric, min:0",
  "calculation_type": "string, required, in:fixed,weight,volume",
  "min_charge": "numeric, min:0",
  "is_bulk_discount": "boolean",
  "bulk_discount_rate": "numeric, min:0, max:1",
  "is_fixed_price": "boolean",
  "fixed_price": "numeric, min:0",
  "effective_date": "date",
  "expiry_date": "date",
  "remark": "string, max:500"
}
```

#### 9.5.3 批量更新运费规则

```http
PUT /api/v1/pricing-rules/bulk-update
```

**请求体：**

```json
{
  "rule_ids": [1, 2, 3],
  "updates": {
    "is_bulk_discount": true,
    "bulk_discount_rate": 0.9
  }
}
```

### 9.6 报价单模块

#### 9.6.1 获取报价单列表

```http
GET /api/v1/quotations
```

#### 9.6.2 创建报价单

```http
POST /api/v1/quotations
```

**请求体：**

```json
{
  "delivery_order_id": "integer, required",
  "quotation_date": "date, required",
  "valid_until": "date",
  "remark": "string, max:500"
}
```

#### 9.6.3 获取报价单详情

```http
GET /api/v1/quotations/{id}
```

#### 9.6.4 更新报价单

```http
PUT /api/v1/quotations/{id}
```

#### 9.6.5 获取修改历史

```http
GET /api/v1/quotations/{id}/histories
```

**响应：**

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "quotation_id": 123,
      "operation_type": "update",
      "operation_content": {
        "freight_amount": {
          "old": 500.00,
          "new": 550.00
        }
      },
      "remark": "客户要求调整运费",
      "created_by": 1,
      "created_by_name": "管理员",
      "created_at": "2024-03-20T10:00:00Z"
    }
  ]
}
```

### 9.7 数据导出模块

#### 9.7.1 导出客户数据

```http
POST /api/v1/exports/customers
```

**请求体：**

```json
{
  "format": "xlsx",
  "ids": [1, 2, 3],
  "filters": {
    "status": "active"
  }
}
```

**响应：**

```json
{
  "success": true,
  "data": {
    "download_url": "https://example.com/exports/customers_20240320.xlsx",
    "expires_at": "2024-03-20T12:00:00Z"
  }
}
```

#### 9.7.2 导出发货单

```http
POST /api/v1/exports/delivery-orders
```

#### 9.7.3 导出报价单PDF

```http
POST /api/v1/exports/quotations/pdf
```

### 9.8 报表统计模块

#### 9.8.1 获取仪表盘数据

```http
GET /api/v1/reports/dashboard
```

**响应：**

```json
{
  "success": true,
  "data": {
    "today_orders": 15,
    "today_amount": 8500.00,
    "month_orders": 320,
    "month_amount": 156000.00,
    "pending_orders": 8,
    "customer_count": 150,
    "recent_orders": [...],
    "freight_trend": {
      "labels": ["3-14", "3-15", "3-16", "3-17", "3-18", "3-19", "3-20"],
      "data": [5000, 6200, 4800, 7100, 5500, 6800, 8500]
    }
  }
}
```

#### 9.8.2 获取运费趋势

```http
GET /api/v1/reports/freight-trend
```

**查询参数：**

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| start_date | date | 是 | 开始日期 |
| end_date | date | 是 | 结束日期 |
| group_by | string | 否 | 分组方式（day/week/month） |

#### 9.8.3 获取区域分布

```http
GET /api/v1/reports/region-distribution
```

#### 9.8.4 获取客户排行

```http
GET /api/v1/reports/customer-ranking
```

### 9.9 地区数据模块

#### 9.9.1 获取省份列表

```http
GET /api/v1/regions/provinces
```

**响应：**

```json
{
  "success": true,
  "data": [
    {
      "code": "440000",
      "name": "广东省"
    }
  ]
}
```

#### 9.9.2 获取城市列表

```http
GET /api/v1/regions/cities?province_code=440000
```

#### 9.9.3 获取区县列表

```http
GET /api/v1/regions/districts?city_code=440300
```

#### 9.9.4 搜索地区

```http
GET /api/v1/regions/search?q=深圳
```

## 10. 错误代码

| 错误代码 | 说明 | HTTP状态码 |
|----------|------|------------|
| AUTH_INVALID_CREDENTIALS | 用户名或密码错误 | 401 |
| AUTH_TOKEN_EXPIRED | Token已过期 | 401 |
| AUTH_TOKEN_INVALID | Token无效 | 401 |
| AUTH_UNAUTHORIZED | 未授权访问 | 403 |
| VALIDATION_ERROR | 参数验证失败 | 422 |
| RESOURCE_NOT_FOUND | 资源不存在 | 404 |
| RESOURCE_CONFLICT | 资源冲突 | 409 |
| RATE_LIMIT_EXCEEDED | 请求过于频繁 | 429 |
| INTERNAL_ERROR | 服务器内部错误 | 500 |
| OCR_ENGINE_ERROR | OCR引擎错误 | 500 |
| CALCULATION_ERROR | 运费计算错误 | 500 |

## 11. 限流规则

| 接口类型 | 限制 | 时间窗口 |
|----------|------|----------|
| 登录接口 | 10次 | 1分钟 |
| 普通接口 | 60次 | 1分钟 |
| 导出接口 | 10次 | 1分钟 |
| OCR识别 | 30次 | 1分钟 |

## 12. 附录

### 12.1 日期时间格式

- **日期**: `YYYY-MM-DD` (如: 2024-03-20)
- **时间**: `HH:mm:ss` (如: 14:30:00)
- **日期时间**: `YYYY-MM-DDTHH:mm:ssZ` (ISO 8601, UTC)

### 12.2 金额格式

- 所有金额字段以**元**为单位
- 保留2位小数
- 示例: `500.00`, `1234.56`

### 12.3 枚举值定义

#### 订单状态

| 值 | 说明 |
|----|------|
| draft | 草稿 |
| pending | 待处理 |
| processing | 处理中 |
| completed | 已完成 |
| cancelled | 已取消 |

#### 计费类型

| 值 | 说明 |
|----|------|
| fixed | 固定价 |
| weight | 按重量计费 |
| volume | 按体积计费 |

#### 其他费用计算类型

| 值 | 说明 |
|----|------|
| per_trip | 按次计费 |
| per_weight | 按重量计费 |
| per_batch | 按批次计费 |
| custom | 自定义单位 |

### 12.4 参考文档

- [RESTful API设计指南](https://restfulapi.net/)
- [HTTP状态码定义](https://developer.mozilla.org/zh-CN/docs/Web/HTTP/Status)
- [JSON Schema](https://json-schema.org/)
