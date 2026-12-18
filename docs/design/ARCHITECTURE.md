# 运费计算系统 - 技术架构设计文档

## 1. 系统架构概述

### 1.1 架构设计原则

- **分层架构**：采用经典的三层架构（表现层、业务逻辑层、数据访问层），确保关注点分离
- **模块化设计**：功能模块独立开发、独立部署、独立扩展
- **前后端分离**：前端专注于用户交互，后端专注于业务逻辑和数据处理
- **可扩展性**：支持水平扩展，应对业务增长
- **高可用性**：关键组件冗余设计，确保系统稳定运行

### 1.2 技术选型理由

| 技术 | 选型 | 理由 |
|------|------|------|
| 后端框架 | Laravel 10 | 成熟的PHP框架，丰富的生态，快速开发，良好的安全性 |
| 数据库 | MySQL 8.0 | 稳定可靠，支持复杂查询，良好的事务支持 |
| 前端框架 | Vue.js 3 | 渐进式框架，响应式设计，组件化开发，性能优秀 |
| UI组件库 | Element Plus | 企业级UI组件库，与Vue3完美集成，飞书风格 |
| OCR引擎 | PaddleOCR | 开源免费，本地部署，中文识别准确率高 |
| 缓存 | Redis | 高性能缓存，支持多种数据结构，提升系统响应速度 |
| 消息队列 | Redis/Database | 轻量级队列实现，满足当前业务需求 |

### 1.3 系统整体架构图

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              客户端层 (Client Layer)                          │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Web浏览器   │  │   移动端H5   │  │   小程序    │  │   桌面端    │     │
│  └──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              网关层 (Gateway Layer)                           │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                         Nginx / Apache                              │   │
│  │  • 负载均衡  • SSL终止  • 静态资源服务  • 反向代理                      │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              应用层 (Application Layer)                       │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                         前端应用 (Vue.js 3)                          │   │
│  │  • Element Plus UI  • Pinia状态管理  • Vue Router  • Axios          │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
│                                      │                                      │
│                                      ▼                                      │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                         后端API (Laravel 10)                         │   │
│  │  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐   │   │
│  │  │  认证模块    │ │  客户管理    │ │  发货单管理  │ │  报价管理    │   │   │
│  │  └─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘   │   │
│  │  ┌─────────────┐ ┌─────────────┐ ┌─────────────┐ ┌─────────────┐   │   │
│  │  │  运费计算    │ │  OCR识别    │ │  数据导出    │ │  报表统计    │   │   │
│  │  └─────────────┘ └─────────────┘ └─────────────┘ └─────────────┘   │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              服务层 (Service Layer)                           │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │  Freight     │  │  LocalOCR    │  │  Export      │  │  Report      │     │
│  │  Calculation │  │  Service     │  │  Service     │  │  Service     │     │
│  └──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────────────────────┘
                                      │
                                      ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│                              数据层 (Data Layer)                              │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   MySQL      │  │   Redis      │  │   Storage    │  │   Log        │     │
│  │  主数据库     │  │   缓存       │  │   文件存储   │  │   日志       │     │
│  └──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘     │
└─────────────────────────────────────────────────────────────────────────────┘
```

## 2. 后端架构设计

### 2.1 目录结构

```
truck/backend/
├── app/
│   ├── Console/                    # 命令行工具
│   │   └── Commands/               # 自定义Artisan命令
│   ├── Exceptions/                 # 异常处理
│   ├── Http/
│   │   ├── Controllers/            # 控制器
│   │   │   └── Api/                # API控制器
│   │   │       ├── AuthController.php
│   │   │       ├── CustomerController.php
│   │   │       ├── DeliveryOrderController.php
│   │   │       ├── PricingRuleController.php
│   │   │       ├── QuotationController.php
│   │   │       ├── OcrController.php
│   │   │       ├── ExportController.php
│   │   │       └── ReportController.php
│   │   ├── Middleware/             # 中间件
│   │   │   ├── CheckPermission.php
│   │   │   └── CheckRole.php
│   │   └── Requests/               # 表单请求验证
│   ├── Models/                     # Eloquent模型
│   │   ├── User.php
│   │   ├── Customer.php
│   │   ├── CustomerAddress.php
│   │   ├── Product.php
│   │   ├── DeliveryOrder.php
│   │   ├── OrderItem.php
│   │   ├── PricingRule.php
│   │   ├── Quotation.php
│   │   ├── QuotationHistory.php
│   │   ├── Province.php
│   │   ├── City.php
│   │   ├── District.php
│   │   └── OperationLog.php
│   ├── Providers/                  # 服务提供者
│   │   ├── AppServiceProvider.php
│   │   ├── AuthServiceProvider.php
│   │   ├── EventServiceProvider.php
│   │   └── RouteServiceProvider.php
│   ├── Services/                   # 业务服务层
│   │   ├── FreightCalculationService.php
│   │   ├── LocalOcrService.php
│   │   ├── ExportService.php
│   │   └── ReportService.php
│   └── Traits/                     # 复用Trait
│       └── HasDatabaseCompatibility.php
├── bootstrap/                      # 应用启动
├── config/                         # 配置文件
├── database/
│   ├── factories/                  # 模型工厂
│   ├── migrations/                 # 数据库迁移
│   └── seeders/                    # 数据填充
├── public/                         # 公共入口
├── resources/                      # 资源文件
├── routes/                         # 路由定义
│   └── api.php                     # API路由
├── storage/                        # 存储目录
│   ├── app/                        # 应用存储
│   │   └── ocr_scripts/            # OCR脚本
│   ├── framework/                  # 框架存储
│   └── logs/                       # 日志文件
└── tests/                          # 测试文件
```

### 2.2 核心服务层设计

#### 2.2.1 运费计算服务 (FreightCalculationService)

```php
/**
 * 运费计算服务
 * 
 * 职责：
 * 1. 根据客户地址匹配运费规则
 * 2. 根据车型计算基础运费
 * 3. 计算其他费用（卸货费、送货费等）
 * 4. 应用全局批量操作（折扣、固定价）
 * 5. 返回完整的费用明细
 */
class FreightCalculationService
{
    /**
     * 计算订单总费用
     * 
     * @param DeliveryOrder $order 发货单
     * @return array 费用明细
     */
    public function calculate(DeliveryOrder $order): array;
    
    /**
     * 根据地址匹配运费规则
     * 
     * @param string $province 省
     * @param string $city 市
     * @param string $district 区
     * @param string $vehicleType 车型
     * @return PricingRule|null 匹配的规则
     */
    public function matchPricingRule(
        string $province, 
        string $city, 
        string $district,
        string $vehicleType
    ): ?PricingRule;
    
    /**
     * 计算其他费用
     * 
     * @param array $items 订单明细
     * @param array $otherFeeRules 其他费用规则
     * @return array 其他费用明细
     */
    public function calculateOtherFees(array $items, array $otherFeeRules): array;
}
```

#### 2.2.2 本地OCR服务 (LocalOcrService)

```php
/**
 * 本地OCR识别服务
 * 
 * 职责：
 * 1. 调用本地OCR引擎识别图片
 * 2. 解析识别结果为结构化数据
 * 3. 验证识别结果完整性
 * 4. 提供人工校准接口
 */
class LocalOcrService
{
    /**
     * 识别发货单图片
     * 
     * @param string $imagePath 图片路径
     * @return array 识别结果
     */
    public function recognize(string $imagePath): array;
    
    /**
     * 解析识别结果
     * 
     * @param array $rawResult 原始识别结果
     * @return array 结构化数据
     */
    public function parseRecognitionResult(array $rawResult): array;
    
    /**
     * 验证识别结果
     * 
     * @param array $data 识别数据
     * @return array 验证结果
     */
    public function validateRecognitionResult(array $data): array;
}
```

#### 2.2.3 导出服务 (ExportService)

```php
/**
 * 数据导出服务
 * 
 * 职责：
 * 1. 支持Excel格式导出
 * 2. 支持PDF格式导出
 * 3. 支持大数据量分批次导出
 * 4. 提供导出模板定制
 */
class ExportService
{
    /**
     * 导出Excel
     * 
     * @param string $type 导出类型
     * @param array $data 导出数据
     * @param array $options 导出选项
     * @return string 文件路径
     */
    public function exportExcel(string $type, array $data, array $options = []): string;
    
    /**
     * 导出PDF
     * 
     * @param string $type 导出类型
     * @param array $data 导出数据
     * @param array $options 导出选项
     * @return string 文件路径
     */
    public function exportPdf(string $type, array $data, array $options = []): string;
}
```

### 2.3 中间件设计

#### 2.3.1 权限检查中间件 (CheckPermission)

```php
/**
 * 权限检查中间件
 * 
 * 功能：
 * 1. 验证用户是否已登录
 * 2. 检查用户是否有指定权限
 * 3. 记录操作日志
 */
class CheckPermission
{
    public function handle($request, Closure $next, $permission);
}
```

#### 2.3.2 角色检查中间件 (CheckRole)

```php
/**
 * 角色检查中间件
 * 
 * 功能：
 * 1. 验证用户是否已登录
 * 2. 检查用户是否属于指定角色
 * 3. 支持多角色检查（逗号分隔）
 */
class CheckRole
{
    public function handle($request, Closure $next, ...$roles);
}
```

### 2.4 数据库兼容层设计

为支持SQLite（开发）和MySQL（生产）双环境，设计了数据库兼容层：

```php
/**
 * 数据库兼容Trait
 * 
 * 功能：
 * 1. 自动检测数据库类型
 * 2. 提供兼容的SQL语法
 * 3. 处理数据类型差异
 */
trait HasDatabaseCompatibility
{
    /**
     * 获取当前数据库类型
     */
    protected function getDatabaseType(): string;
    
    /**
     * 获取兼容的日期函数
     */
    protected function getDateFormat(string $column): string;
    
    /**
     * 获取兼容的JSON查询语法
     */
    protected function jsonContains(string $column, string $value): string;
}
```

## 3. 前端架构设计

### 3.1 目录结构

```
truck/frontend/
├── public/                         # 静态资源
│   └── favicon.ico
├── src/
│   ├── api/                        # API接口
│   │   ├── auth.js                 # 认证接口
│   │   ├── customer.js             # 客户接口
│   │   ├── deliveryOrder.js        # 发货单接口
│   │   ├── pricingRule.js          # 报价规则接口
│   │   ├── quotation.js            # 报价单接口
│   │   ├── ocr.js                  # OCR接口
│   │   ├── export.js               # 导出接口
│   │   └── report.js               # 报表接口
│   ├── assets/                     # 资源文件
│   │   ├── images/                 # 图片资源
│   │   └── styles/                 # 样式文件
│   │       ├── feishu-theme.css    # 飞书主题
│   │       └── variables.scss      # SCSS变量
│   ├── components/                 # 公共组件
│   │   ├── OcrUpload.vue           # OCR上传组件
│   │   ├── RegionSelector.vue      # 省市区选择器
│   │   ├── FreightCalculator.vue   # 运费计算器
│   │   ├── DataTable.vue           # 数据表格
│   │   ├── SearchForm.vue          # 搜索表单
│   │   └── Pagination.vue          # 分页组件
│   ├── composables/                # 组合式函数
│   │   ├── useAuth.js              # 认证逻辑
│   │   ├── usePermission.js        # 权限控制
│   │   ├── useTable.js             # 表格逻辑
│   │   └── useForm.js              # 表单逻辑
│   ├── directives/                 # 自定义指令
│   │   ├── permission.js           # 权限指令
│   │   └── debounce.js             # 防抖指令
│   ├── layouts/                    # 布局组件
│   │   └── DefaultLayout.vue       # 默认布局
│   ├── router/                     # 路由配置
│   │   └── index.js                # 路由定义
│   ├── stores/                     # Pinia状态管理
│   │   ├── user.js                 # 用户状态
│   │   ├── app.js                  # 应用状态
│   │   └── permission.js           # 权限状态
│   ├── utils/                      # 工具函数
│   │   ├── request.js              # Axios封装
│   │   ├── auth.js                 # 认证工具
│   │   ├── validate.js             # 验证工具
│   │   ├── format.js               # 格式化工具
│   │   └── storage.js              # 存储工具
│   ├── views/                      # 页面视图
│   │   ├── Login.vue               # 登录页
│   │   ├── Layout.vue              # 布局页
│   │   ├── Dashboard.vue           # 仪表盘
│   │   ├── Customers.vue           # 客户管理
│   │   ├── DeliveryOrderCreate.vue # 创建发货单
│   │   ├── Orders.vue              # 发货单列表
│   │   ├── Quotations.vue          # 报价单管理
│   │   ├── Rules.vue               # 报价规则
│   │   ├── Reports.vue             # 报表统计
│   │   └── Profile.vue             # 个人中心
│   ├── App.vue                     # 根组件
│   └── main.js                     # 入口文件
├── index.html                      # HTML模板
├── package.json                    # 依赖配置
├── vite.config.js                  # Vite配置
└── tailwind.config.js              # Tailwind配置
```

### 3.2 状态管理设计

使用Pinia进行状态管理，按功能模块划分：

#### 3.2.1 用户状态 (stores/user.js)

```javascript
/**
 * 用户状态管理
 * 
 * State:
 * - token: 认证令牌
 * - userInfo: 用户信息
 * - permissions: 权限列表
 * - roles: 角色列表
 * 
 * Actions:
 * - login: 登录
 * - logout: 登出
 * - getInfo: 获取用户信息
 * - updateInfo: 更新用户信息
 */
export const useUserStore = defineStore('user', {
  state: () => ({
    token: localStorage.getItem('token') || '',
    userInfo: null,
    permissions: [],
    roles: []
  }),
  
  actions: {
    async login(credentials) { /* ... */ },
    async logout() { /* ... */ },
    async getInfo() { /* ... */ }
  }
})
```

#### 3.2.2 应用状态 (stores/app.js)

```javascript
/**
 * 应用状态管理
 * 
 * State:
 * - sidebar: 侧边栏状态
 * - theme: 主题配置
 * - settings: 应用设置
 * - cachedViews: 缓存页面
 */
export const useAppStore = defineStore('app', {
  state: () => ({
    sidebar: {
      opened: true
    },
    theme: {
      primaryColor: '#3370FF',
      darkMode: false
    },
    settings: {
      title: '运费计算系统',
      logo: '/logo.png'
    },
    cachedViews: []
  })
})
```

### 3.3 路由设计

```javascript
/**
 * 路由配置
 * 
 * 路由结构：
 * /login - 登录页（公开）
 * / - 布局页
 *   ├── /dashboard - 仪表盘
 *   ├── /customers - 客户管理
 *   ├── /orders - 发货单管理
 *   │   └── /orders/create - 创建发货单
 *   ├── /quotations - 报价单管理
 *   ├── /rules - 报价规则
 *   └── /reports - 报表统计
 */
const routes = [
  {
    path: '/login',
    component: Login,
    meta: { public: true }
  },
  {
    path: '/',
    component: Layout,
    children: [
      {
        path: 'dashboard',
        component: Dashboard,
        meta: { title: '仪表盘', icon: 'Dashboard' }
      },
      {
        path: 'customers',
        component: Customers,
        meta: { title: '客户管理', icon: 'User', permission: 'customer:view' }
      },
      {
        path: 'orders',
        component: Orders,
        meta: { title: '发货单管理', icon: 'Document', permission: 'order:view' }
      },
      {
        path: 'orders/create',
        component: DeliveryOrderCreate,
        meta: { title: '创建发货单', hidden: true }
      }
      // ... 其他路由
    ]
  }
]
```

### 3.4 API封装

```javascript
/**
 * Axios封装
 * 
 * 功能：
 * 1. 统一配置baseURL
 * 2. 请求拦截器：添加token
 * 3. 响应拦截器：统一错误处理
 * 4. 请求取消支持
 */
import axios from 'axios'

const service = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL,
  timeout: 30000
})

// 请求拦截器
service.interceptors.request.use(
  config => {
    const token = localStorage.getItem('token')
    if (token) {
      config.headers['Authorization'] = `Bearer ${token}`
    }
    return config
  },
  error => Promise.reject(error)
)

// 响应拦截器
service.interceptors.response.use(
  response => {
    const res = response.data
    if (!res.success) {
      // 统一错误处理
      ElMessage.error(res.message || '请求失败')
      return Promise.reject(new Error(res.message))
    }
    return res.data
  },
  error => {
    // 处理HTTP错误
    if (error.response?.status === 401) {
      // Token过期，跳转登录
      router.push('/login')
    }
    return Promise.reject(error)
  }
)
```

## 4. 数据库架构设计

### 4.1 数据库选型

- **开发环境**: SQLite（轻量、无需安装、便于测试）
- **生产环境**: MySQL 8.0（高性能、事务支持、主从复制）

### 4.2 核心表结构

详见 [DATABASE-DESIGN.md](./DATABASE-DESIGN.md)

### 4.3 数据流图

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              数据流图 (Data Flow)                             │
└─────────────────────────────────────────────────────────────────────────────┘

用户操作
    │
    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ 1. 客户管理                                                                  │
│    用户 ──► 创建/编辑客户 ──► customers表                                    │
│                      │                                                      │
│                      ▼                                                      │
│              customer_addresses表（客户地址）                                │
└─────────────────────────────────────────────────────────────────────────────┘
    │
    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ 2. 发货单创建                                                                │
│    用户 ──► 选择客户 ──► 自动填充地址                                        │
│         │                                                               │
│         ├──► 上传照片 ──► OCR识别 ──► 自动填充字段                          │
│         │           │                                                   │
│         │           └──► 人工校准 ──► 确认数据                              │
│         │                                                               │
│         └──► 手动录入 ──► delivery_orders表                                │
│                      │                                                      │
│                      ├──► order_items表（发货明细）                          │
│                      │                                                      │
│                      └──► 触发运费计算                                       │
└─────────────────────────────────────────────────────────────────────────────┘
    │
    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ 3. 运费计算                                                                  │
│    系统 ──► 读取客户地址                                                      │
│         │                                                               │
│         ├──► 匹配pricing_rules表（区域+车型）                               │
│         │    │                                                          │
│         │    └──► 应用批量折扣/固定价                                        │
│         │                                                               │
│         ├──► 计算其他费用（other_fee_rules表）                               │
│         │                                                               │
│         └──► 保存计算结果到delivery_orders表                                 │
└─────────────────────────────────────────────────────────────────────────────┘
    │
    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ 4. 报价单生成                                                                │
│    用户 ──► 选择发货单 ──► 生成quotations表                                  │
│                      │                                                      │
│                      ├──► 记录历史到quotation_histories表                    │
│                      │                                                      │
│                      └──► 支持随时修改（无状态限制）                          │
└─────────────────────────────────────────────────────────────────────────────┘
    │
    ▼
┌─────────────────────────────────────────────────────────────────────────────┐
│ 5. 数据导出与报表                                                            │
│    用户 ──► 选择导出格式（Excel/PDF）                                        │
│         │                                                               │
│         ├──► 报表统计 ──► 聚合查询 ──► ECharts可视化                         │
│         │                                                               │
│         └──► 操作日志 ──► operation_logs表                                  │
└─────────────────────────────────────────────────────────────────────────────┘
```

## 5. 安全架构设计

### 5.1 认证与授权

- **认证方式**: JWT Token (Laravel Sanctum)
- **Token存储**: LocalStorage + HttpOnly Cookie（可选）
- **Token刷新**: 自动刷新机制
- **权限控制**: RBAC（基于角色的访问控制）

### 5.2 数据安全

- **密码加密**: Bcrypt算法
- **敏感数据**: 数据库字段级加密
- **传输安全**: HTTPS/TLS 1.3
- **SQL注入**: 参数化查询（Eloquent ORM）
- **XSS防护**: 输入过滤、输出转义

### 5.3 接口安全

- **频率限制**: 60次/分钟（登录接口10次/分钟）
- **CORS配置**: 白名单域名
- **请求签名**: 敏感接口可选
- **日志审计**: 记录所有操作日志

## 6. 部署架构设计

### 6.1 单机部署

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              单机部署架构                                     │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                         服务器 (Ubuntu/CentOS)                       │   │
│  │  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐              │   │
│  │  │    Nginx     │  │  PHP-FPM     │  │   MySQL      │              │   │
│  │  │   (80/443)   │  │   (9000)     │  │   (3306)     │              │   │
│  │  └──────────────┘  └──────────────┘  └──────────────┘              │   │
│  │         │                 │                 │                      │   │
│  │         └─────────────────┴─────────────────┘                      │   │
│  │                              │                                      │   │
│  │                    ┌─────────┴─────────┐                           │   │
│  │                    │   Laravel应用    │                           │   │
│  │                    │  /var/www/truck  │                           │   │
│  │                    └─────────────────┘                           │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
```

### 6.2 容器化部署（推荐）

```yaml
# docker-compose.yml
version: '3.8'
services:
  nginx:
    image: nginx:alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./nginx.conf:/etc/nginx/nginx.conf
      - ./backend/public:/var/www/public
  
  php:
    image: php:8.1-fpm
    volumes:
      - ./backend:/var/www
    environment:
      - DB_HOST=mysql
      - DB_DATABASE=truck
  
  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: secret
      MYSQL_DATABASE: truck
    volumes:
      - mysql_data:/var/lib/mysql
  
  redis:
    image: redis:alpine
    volumes:
      - redis_data:/data

volumes:
  mysql_data:
  redis_data:
```

## 7. 监控与日志

### 7.1 日志系统

- **应用日志**: Laravel Log（按日期分割）
- **错误日志**: Sentry集成（可选）
- **访问日志**: Nginx Access Log
- **操作日志**: operation_logs表（业务操作审计）

### 7.2 监控指标

- **系统监控**: CPU、内存、磁盘、网络
- **应用监控**: QPS、响应时间、错误率
- **业务监控**: 订单量、计算次数、导出次数

## 8. 扩展性设计

### 8.1 水平扩展

- **应用层**: 无状态设计，支持多实例部署
- **数据库层**: 读写分离、分库分表（未来）
- **缓存层**: Redis Cluster

### 8.2 功能扩展

- **插件机制**: 预留扩展接口
- **配置化**: 业务规则配置化，减少代码修改
- **多租户**: 预留租户字段，支持SaaS化

## 9. 开发规范

### 9.1 代码规范

- **PHP**: PSR-12标准
- **JavaScript**: ESLint + Prettier
- **命名规范**: 驼峰命名法（camelCase）
- **注释规范**: PHPDoc / JSDoc

### 9.2 Git工作流

- **分支模型**: Git Flow
- **提交规范**: Conventional Commits
- **代码审查**: Pull Request + Code Review

### 9.3 文档规范

- **API文档**: OpenAPI/Swagger
- **代码文档**: 自动生成的PHPDoc
- **用户文档**: Markdown格式

## 10. 附录

### 10.1 技术栈版本

| 技术 | 版本 | 说明 |
|------|------|------|
| PHP | 8.1+ | 最低8.1，推荐8.2 |
| Laravel | 10.x | 长期支持版本 |
| MySQL | 8.0+ | 最低8.0 |
| Vue.js | 3.3+ | 组合式API |
| Element Plus | 2.4+ | Vue3版本 |
| Node.js | 18+ | 最低18 LTS |

### 10.2 外部依赖

- **OCR引擎**: PaddleOCR 2.6+ / Tesseract 5.0+
- **Python**: 3.8+（OCR服务依赖）
- **Nginx**: 1.20+（生产环境）

### 10.3 参考文档

- [Laravel官方文档](https://laravel.com/docs/10.x)
- [Vue.js官方文档](https://vuejs.org/)
- [Element Plus文档](https://element-plus.org/)
- [飞书设计规范](https://open.feishu.cn/document/uAjLw4CM/ukTMukTMukTM/reference/design-spec/design-overview)
