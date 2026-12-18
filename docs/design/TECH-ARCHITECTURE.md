# 运费计算系统 - 技术架构设计文档

**版本**: v2.0  
**日期**: 2026-03-10  
**技术栈**: PHP 8.2 + MySQL 8.0 + Laravel 11  
**状态**: 定稿  

---

## 1. 架构设计原则

### 1.1 核心原则

- **高内聚低耦合**: 模块间通过标准接口通信，降低依赖
- **可扩展性**: 支持业务规则变化，易于添加新功能
- **可维护性**: 代码结构清晰，文档完善，便于维护
- **性能优先**: 核心计算路径优化，确保响应速度
- **安全可靠**: 数据安全，权限控制，操作审计

### 1.2 技术选型原则

- **成熟稳定**: 优先选择社区活跃、文档完善的技术栈
- **团队熟悉**: 考虑团队技术储备和学习成本
- **生态丰富**: 选择有丰富插件和工具支持的方案
- **易于部署**: 支持传统LAMP/LEMP部署，降低运维成本

---

## 2. 总体架构

### 2.1 架构全景图

```
┌─────────────────────────────────────────────────────────────────────────────┐
│                              客户端层 (Client Layer)                         │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Web App    │  │   Mobile     │  │   Desktop    │  │   第三方系统  │     │
│  │   (Vue3)     │  │   (H5)       │  │   (Electron) │  │   (API)      │     │
│  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘  └──────┬───────┘     │
└─────────┼─────────────────┼─────────────────┼─────────────────┼─────────────┘
          │                 │                 │                 │
          └─────────────────┴────────┬────────┴─────────────────┘
                                     │
                              ┌──────▼──────┐
                              │   Nginx     │  ← 负载均衡/反向代理/静态资源
                              │   (Gateway) │
                              └──────┬──────┘
                                     │
┌────────────────────────────────────┼─────────────────────────────────────────┐
│                           应用服务层 (Application Layer)                     │
│                                    │                                         │
│  ┌─────────────────────────────────┼─────────────────────────────────────┐   │
│  │                     PHP-FPM (PHP 8.2)                               │   │
│  │  ┌───────────────────────────────────────────────────────────────┐  │   │
│  │  │                    Laravel 11 Application                      │  │   │
│  │  │  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐         │  │   │
│  │  │  │   HTTP   │  │  Console │  │  Queue   │  │ Schedule │         │  │   │
│  │  │  │  Layer   │  │ Commands │  │ Workers  │  │  Tasks   │         │  │   │
│  │  │  └────┬─────┘  └────┬─────┘  └────┬─────┘  └────┬─────┘         │  │   │
│  │  │       │             │             │             │                │  │   │
│  │  │  ┌────▼─────────────▼─────────────▼─────────────▼────────────┐  │   │
│  │  │  │                   Service Layer                           │  │   │
│  │  │  │  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐    │  │   │
│  │  │  │  │  Auth    │  │  Order   │  │  Rule    │  │  Calc    │    │  │   │
│  │  │  │  │ Service  │  │ Service  │  │ Service  │  │ Service  │    │  │   │
│  │  │  │  └──────────┘ └──────────┘ └──────────┘ └──────────┘    │  │   │
│  │  │  └─────────────────────────────────────────────────────────┘  │   │
│  │  │       │             │             │             │                │   │
│  │  │  ┌────▼─────────────▼─────────────▼─────────────▼────────────┐  │   │
│  │  │  │                   Repository Layer                        │  │   │
│  │  │  │  ┌──────────┐ ┌──────────┐ ┌──────────┐ ┌──────────┐    │  │   │
│  │  │  │  │  User    │  │  Order   │  │  Rule    │  │  Calc    │    │  │   │
│  │  │  │  │   Repo   │  │   Repo   │  │   Repo   │  │   Repo   │    │  │   │
│  │  │  │  └──────────┘ └──────────┘ └──────────┘ └──────────┘    │  │   │
│  │  │  └─────────────────────────────────────────────────────────┘  │   │
│  │  └───────────────────────────────────────────────────────────────┘  │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
│                                                                             │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                     Redis (Cache/Queue/Session)                     │   │
│  │                     缓存/消息队列/会话管理                          │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
                                     │
┌────────────────────────────────────┼─────────────────────────────────────────┐
│                           数据存储层 (Data Layer)                            │
│                                    │                                         │
│  ┌─────────────────────────────────┼─────────────────────────────────────┐   │
│  │                     MySQL 8.0 (Primary)                             │   │
│  │                     主数据库/读写分离                               │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
│                                                                             │
│  ┌─────────────────────────────────┐  ┌─────────────────────────────────┐   │
│  │         Redis Cache             │  │      Elasticsearch (可选)       │   │
│  │    热点数据/计算缓存/会话       │  │      全文搜索/日志分析          │   │
│  └─────────────────────────────────┘  └─────────────────────────────────┘   │
│                                                                             │
│  ┌─────────────────────────────────────────────────────────────────────┐   │
│  │                     File Storage (Local/OSS)                        │   │
│  │                     文件存储/导出文件/备份                          │   │
│  └─────────────────────────────────────────────────────────────────────┘   │
└─────────────────────────────────────────────────────────────────────────────┘
                                     │
┌────────────────────────────────────┼─────────────────────────────────────────┐
│                           基础设施层 (Infrastructure Layer)                  │
│                                    │                                         │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   Docker     │  │   Nginx      │  │  Supervisor  │  │  phpMyAdmin  │     │
│  │  (Container) │  │  (WebServer) │  │(QueueWorker) │  │   (DB Admin) │     │
│  └──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘     │
│                                                                             │
│  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐  ┌──────────────┐     │
│  │   GitLab CI  │  │   Sentry     │  │   Grafana    │  │   Promtail   │     │
│  │    (CI/CD)   │  │    (APM)     │  │ (Monitoring) │  │  (Logging)   │     │
│  └──────────────┘  └──────────────┘  └──────────────┘  └──────────────┘     │
```

### 2.2 技术栈详情

| 层级 | 技术选型 | 版本 | 说明 |
|------|----------|------|------|
| **Web服务器** | Nginx | 1.24+ | 反向代理、负载均衡、静态资源 |
| **PHP运行** | PHP-FPM | 8.2+ | FastCGI进程管理 |
| **后端框架** | Laravel | 11.x | MVC框架、ORM、队列、缓存 |
| **数据库** | MySQL | 8.0+ | 主数据库，支持JSON字段 |
| **缓存** | Redis | 7.0+ | 缓存、队列、会话 |
| **搜索引擎** | Elasticsearch | 8.x | 可选，全文搜索 |
| **消息队列** | Redis Queue | - | Laravel内置队列驱动 |
| **任务调度** | Laravel Schedule | - | 定时任务 |
| **前端框架** | Vue 3 | 3.4+ | 组合式API、TypeScript |
| **UI组件** | Element Plus | 2.5+ | 企业级UI组件库 |
| **构建工具** | Vite | 5.x | 快速构建、热更新 |

---

## 3. 后端架构设计

### 3.1 目录结构

```
truck-backend/
├── app/
│   ├── Console/
│   │   ├── Commands/              # Artisan命令
│   │   └── Kernel.php             # 调度器
│   ├── Exceptions/
│   │   └── Handler.php            # 异常处理
│   ├── Http/
│   │   ├── Controllers/           # 控制器
│   │   │   ├── Api/               # API控制器
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── CustomerController.php
│   │   │   │   ├── OrderController.php
│   │   │   │   ├── RuleController.php
│   │   │   │   ├── QuotationController.php
│   │   │   │   └── CalculationController.php
│   │   │   └── Controller.php
│   │   ├── Middleware/            # 中间件
│   │   │   ├── Authenticate.php
│   │   │   ├── CheckPermission.php
│   │   │   ├── LogOperation.php
│   │   │   └── SetLocale.php
│   │   ├── Requests/              # 表单请求验证
│   │   │   ├── Auth/
│   │   │   ├── Customer/
│   │   │   ├── Order/
│   │   │   └── Rule/
│   │   └── Resources/             # API资源转换
│   │       ├── CustomerResource.php
│   │       ├── OrderResource.php
│   │       └── QuotationResource.php
│   ├── Models/                    # Eloquent模型
│   │   ├── User.php
│   │   ├── Customer.php
│   │   ├── CustomerAddress.php
│   │   ├── Product.php
│   │   ├── DeliveryOrder.php
│   │   ├── OrderItem.php
│   │   ├── QuotationRule.php
│   │   ├── Quotation.php
│   │   ├── OperationLog.php
│   │   └── Traits/
│   │       ├── HasUuid.php
│   │       ├── SoftDeletes.php
│   │       └── HasOperationLog.php
│   ├── Services/                  # 业务逻辑层
│   │   ├── AuthService.php
│   │   ├── CustomerService.php
│   │   ├── OrderService.php
│   │   ├── RuleService.php
│   │   ├── CalculationService.php
│   │   └── QuotationService.php
│   ├── Repositories/              # 数据访问层
│   │   ├── BaseRepository.php
│   │   ├── CustomerRepository.php
│   │   ├── OrderRepository.php
│   │   ├── RuleRepository.php
│   │   └── QuotationRepository.php
│   ├── Jobs/                      # 队列任务
│   │   ├── CalculateFreightJob.php
│   │   ├── GenerateQuotationPdfJob.php
│   │   └── SendNotificationJob.php
│   ├── Events/                    # 事件
│   │   ├── OrderCreated.php
│   │   ├── OrderConfirmed.php
│   │   └── QuotationGenerated.php
│   ├── Listeners/                 # 监听器
│   │   ├── LogOrderOperation.php
│   │   └── SendOrderNotification.php
│   ├── Providers/
│   │   ├── AppServiceProvider.php
│   │   ├── AuthServiceProvider.php
│   │   ├── EventServiceProvider.php
│   │   └── RepositoryServiceProvider.php
│   └── Helpers/                   # 辅助函数
│       ├── functions.php
│       └── constants.php
├── bootstrap/
├── config/                        # 配置文件
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── queue.php
│   └── logging.php
├── database/
│   ├── factories/                 # 模型工厂
│   ├── migrations/                # 数据库迁移
│   │   ├── 2024_01_01_000000_create_users_table.php
│   │   ├── 2024_01_01_000001_create_customers_table.php
│   │   ├── 2024_01_01_000002_create_products_table.php
│   │   ├── 2024_01_01_000003_create_delivery_orders_table.php
│   │   ├── 2024_01_01_000004_create_quotation_rules_table.php
│   │   └── 2024_01_01_000005_create_quotations_table.php
│   └── seeders/                   # 数据填充
│       ├── DatabaseSeeder.php
│       ├── UserSeeder.php
│       └── RuleSeeder.php
├── public/                        # 入口文件
├── resources/
│   ├── lang/                      # 语言文件
│   └── views/                     # 视图模板
├── routes/
│   ├── api.php                    # API路由
│   └── web.php                    # Web路由
├── storage/                       # 存储目录
├── tests/                         # 测试
│   ├── Feature/                   # 功能测试
│   └── Unit/                      # 单元测试
├── .env.example
├── artisan
├── composer.json
└── phpunit.xml
```

### 3.2 分层架构

#### 3.2.1 Controller层

```php
<?php
// app/Http/Controllers/Api/OrderController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\CreateOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService
    ) {}

    /**
     * 发货单列表
     */
    public function index(Request $request): JsonResponse
    {
        $orders = $this->orderService->getList($request->all());
        return $this->success([
            'items' => OrderResource::collection($orders->items()),
            'pagination' => [
                'page' => $orders->currentPage(),
                'pageSize' => $orders->perPage(),
                'total' => $orders->total(),
                'totalPages' => $orders->lastPage(),
            ]
        ]);
    }

    /**
     * 创建发货单
     */
    public function store(CreateOrderRequest $request): JsonResponse
    {
        $order = $this->orderService->create($request->validated());
        return $this->success(new OrderResource($order), '发货单创建成功', 201);
    }

    /**
     * 发货单详情
     */
    public function show(string $id): JsonResponse
    {
        $order = $this->orderService->findById($id);
        return $this->success(new OrderResource($order));
    }

    /**
     * 更新发货单
     */
    public function update(UpdateOrderRequest $request, string $id): JsonResponse
    {
        $order = $this->orderService->update($id, $request->validated());
        return $this->success(new OrderResource($order), '发货单更新成功');
    }

    /**
     * 删除发货单
     */
    public function destroy(string $id): JsonResponse
    {
        $this->orderService->delete($id);
        return $this->success(null, '发货单删除成功', 204);
    }

    /**
     * 确认发货单
     */
    public function confirm(string $id): JsonResponse
    {
        $order = $this->orderService->confirm($id);
        return $this->success(new OrderResource($order), '发货单确认成功');
    }
}
```

#### 3.2.2 Service层

```php
<?php
// app/Services/CalculationService.php

namespace App\Services;

use App\Models\DeliveryOrder;
use App\Models\Quotation;
use App\Models\QuotationRule;
use App\Repositories\OrderRepository;
use App\Repositories\RuleRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CalculationService
{
    public function __construct(
        private readonly OrderRepository $orderRepository,
        private readonly RuleRepository $ruleRepository
    ) {}

    /**
     * 计算运费
     */
    public function calculate(string $orderId): Quotation
    {
        return DB::transaction(function () use ($orderId) {
            // 1. 获取发货单
            $order = $this->orderRepository->findById($orderId);
            
            // 2. 匹配报价规则
            $rule = $this->matchRule($order);
            
            if (!$rule) {
                throw new \RuntimeException('未找到匹配的报价规则');
            }

            // 3. 计算计费重量
            $chargeWeight = $this->calculateChargeWeight($order);

            // 4. 计算运费
            $freightDetails = $this->calculateFreight($chargeWeight, $rule);

            // 5. 计算其他费用
            $otherFees = $this->calculateOtherFees($order);

            // 6. 生成报价单
            $quotation = new Quotation([
                'order_id' => $orderId,
                'rule_id' => $rule->id,
                'charge_weight' => $chargeWeight,
                'freight_amount' => $freightDetails['final_freight'],
                'freight_details' => $freightDetails,
                'other_fees' => $otherFees,
                'total_amount' => $freightDetails['final_freight'] + collect($otherFees)->sum('amount'),
                'status' => 'draft',
                'version' => 1,
            ]);

            $quotation->save();

            Log::info('运费计算完成', [
                'order_id' => $orderId,
                'quotation_id' => $quotation->id,
                'amount' => $quotation->total_amount
            ]);

            return $quotation;
        });
    }

    /**
     * 匹配报价规则
     */
    private function matchRule(DeliveryOrder $order): ?QuotationRule
    {
        $rules = $this->ruleRepository->getActiveRules();

        foreach ($rules as $rule) {
            if ($this->isRuleMatch($order, $rule)) {
                return $rule;
            }
        }

        return null;
    }

    /**
     * 检查规则是否匹配
     */
    private function isRuleMatch(DeliveryOrder $order, QuotationRule $rule): bool
    {
        // 检查区域范围
        if (!empty($rule->region_scope)) {
            if (!in_array($order->province, $rule->region_scope)) {
                return false;
            }
        }

        // 检查产品类型
        if (!empty($rule->product_types)) {
            $orderProductTypes = $order->items->pluck('product.category')->unique();
            if (!$orderProductTypes->intersect($rule->product_types)->count()) {
                return false;
            }
        }

        // 检查重量范围
        if ($rule->weight_range_min && $order->total_weight < $rule->weight_range_min) {
            return false;
        }
        if ($rule->weight_range_max && $order->total_weight > $rule->weight_range_max) {
            return false;
        }

        // 检查客户等级
        if (!empty($rule->customer_levels)) {
            if (!in_array($order->customer->customer_level, $rule->customer_levels)) {
                return false;
            }
        }

        return true;
    }

    /**
     * 计算计费重量
     */
    private function calculateChargeWeight(DeliveryOrder $order): float
    {
        $actualWeight = $order->total_weight;
        $volumeWeight = $order->total_volume * 200; // 体积系数

        return max($actualWeight, $volumeWeight);
    }

    /**
     * 计算运费
     */
    private function calculateFreight(float $chargeWeight, QuotationRule $rule): array
    {
        // 首重费用
        $firstPrice = $rule->first_price;

        // 续重费用
        $continuedWeight = max(0, $chargeWeight - $rule->first_weight);
        $continuedUnits = ceil($continuedWeight / $rule->continued_weight);
        $continuedPrice = $continuedUnits * $rule->continued_price;

        // 小计
        $subtotal = $firstPrice + $continuedPrice;

        // 最低收费
        $finalFreight = max($subtotal, $rule->minimum_charge);

        return [
            'charge_weight' => $chargeWeight,
            'first_weight' => $rule->first_weight,
            'first_price' => $firstPrice,
            'continued_weight' => $continuedWeight,
            'continued_units' => $continuedUnits,
            'continued_price' => $continuedPrice,
            'subtotal' => $subtotal,
            'minimum_charge' => $rule->minimum_charge,
            'final_freight' => $finalFreight,
        ];
    }

    /**
     * 计算其他费用
     */
    private function calculateOtherFees(DeliveryOrder $order): array
    {
        $fees = [];

        if ($order->packaging_fee > 0) {
            $fees[] = [
                'fee_type' => 'packaging',
                'fee_name' => '包装费',
                'amount' => $order->packaging_fee,
            ];
        }

        if ($order->insurance_fee > 0) {
            $fees[] = [
                'fee_type' => 'insurance',
                'fee_name' => '保险费',
                'amount' => $order->insurance_fee,
            ];
        }

        if ($order->upstairs_fee > 0) {
            $fees[] = [
                'fee_type' => 'upstairs',
                'fee_name' => '上楼费',
                'amount' => $order->upstairs_fee,
            ];
        }

        foreach ($order->other_fees ?? [] as $fee) {
            $fees[] = $fee;
        }

        return $fees;
    }
}
```

#### 3.2.3 Repository层

```php
<?php
// app/Repositories/BaseRepository.php

namespace App\Repositories;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\LengthAwarePaginator;

abstract class BaseRepository
{
    protected Model $model;

    public function __construct(Model $model)
    {
        $this->model = $model;
    }

    /**
     * 获取所有记录
     */
    public function all(array $columns = ['*']): Collection
    {
        return $this->model->all($columns);
    }

    /**
     * 分页查询
     */
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $query = $this->buildQuery($filters);
        return $query->paginate($perPage);
    }

    /**
     * 根据ID查找
     */
    public function findById(string $id, array $relations = []): ?Model
    {
        $query = $this->model->newQuery();
        
        if (!empty($relations)) {
            $query->with($relations);
        }

        return $query->find($id);
    }

    /**
     * 创建记录
     */
    public function create(array $data): Model
    {
        return $this->model->create($data);
    }

    /**
     * 更新记录
     */
    public function update(string $id, array $data): Model
    {
        $record = $this->findById($id);
        $record->update($data);
        return $record->fresh();
    }

    /**
     * 删除记录
     */
    public function delete(string $id): bool
    {
        return $this->model->destroy($id);
    }

    /**
     * 构建查询
     */
    abstract protected function buildQuery(array $filters): Builder;
}
```

#### 3.2.4 Model层

```php
<?php
// app/Models/DeliveryOrder.php

namespace App\Models;

use App\Models\Traits\HasOperationLog;
use App\Models\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeliveryOrder extends Model
{
    use HasFactory, HasUuid, SoftDeletes, HasOperationLog;

    protected $table = 'delivery_orders';

    protected $primaryKey = 'id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'order_no',
        'customer_id',
        'creator_id',
        'province',
        'city',
        'district',
        'detail_address',
        'contact_name',
        'contact_phone',
        'total_weight',
        'total_volume',
        'total_quantity',
        'status',
        'packaging_fee',
        'insurance_fee',
        'upstairs_fee',
        'other_fees',
        'remark',
        'confirmed_at',
    ];

    protected $casts = [
        'total_weight' => 'decimal:3',
        'total_volume' => 'decimal:6',
        'packaging_fee' => 'decimal:2',
        'insurance_fee' => 'decimal:2',
        'upstairs_fee' => 'decimal:2',
        'other_fees' => 'json',
        'confirmed_at' => 'datetime',
    ];

    /**
     * 状态常量
     */
    const STATUS_DRAFT = 'draft';
    const STATUS_CONFIRMED = 'confirmed';
    const STATUS_CANCELLED = 'cancelled';

    /**
     * 客户
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    /**
     * 创建人
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * 明细
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    /**
     * 报价单
     */
    public function quotations(): HasMany
    {
        return $this->hasMany(Quotation::class, 'order_id');
    }

    /**
     * 是否草稿
     */
    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    /**
     * 是否已确认
     */
    public function isConfirmed(): bool
    {
        return $this->status === self::STATUS_CONFIRMED;
    }

    /**
     * 是否可编辑
     */
    public function isEditable(): bool
    {
        return $this->isDraft();
    }
}
```

### 3.3 中间件

```php
<?php
// app/Http/Middleware/CheckPermission.php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!$request->user() || !$request->user()->hasPermission($permission)) {
            return response()->json([
                'code' => 403,
                'message' => '无权限访问',
            ], 403);
        }

        return $next($request);
    }
}
```

### 3.4 路由配置

```php
<?php
// routes/api.php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CalculationController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\QuotationController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\RuleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// 认证路由
Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/refresh', [AuthController::class, 'refresh']);

// 需要认证的路由
Route::middleware('auth:sanctum')->group(function () {
    // 认证
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);

    // 客户管理
    Route::apiResource('customers', CustomerController::class);
    Route::get('customers/{customer}/addresses', [CustomerController::class, 'addresses']);
    Route::post('customers/{customer}/addresses', [CustomerController::class, 'addAddress']);

    // 产品管理
    Route::apiResource('products', ProductController::class);

    // 发货单管理
    Route::apiResource('orders', OrderController::class);
    Route::post('orders/{order}/confirm', [OrderController::class, 'confirm']);
    Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
    Route::post('orders/batch-import', [OrderController::class, 'batchImport']);

    // 报价规则
    Route::apiResource('rules', RuleController::class);
    Route::post('rules/{rule}/test', [RuleController::class, 'test']);

    // 运费计算
    Route::post('calculation/calculate', [CalculationController::class, 'calculate']);
    Route::post('calculation/preview', [CalculationController::class, 'preview']);
    Route::post('calculation/batch', [CalculationController::class, 'batch']);

    // 报价单
    Route::apiResource('quotations', QuotationController::class);
    Route::post('quotations/{quotation}/confirm', [QuotationController::class, 'confirm']);
    Route::post('quotations/{quotation}/cancel', [QuotationController::class, 'cancel']);
    Route::get('quotations/{quotation}/history', [QuotationController::class, 'history']);
    Route::get('quotations/{quotation}/export', [QuotationController::class, 'export']);

    // 报表
    Route::get('reports/freight-statistics', [ReportController::class, 'freightStatistics']);
    Route::get('reports/customer-statistics', [ReportController::class, 'customerStatistics']);
});
```

---

## 4. 前端架构设计

### 4.1 技术栈

| 技术 | 版本 | 说明 |
|------|------|------|
| Vue | 3.4+ | 渐进式框架 |
| TypeScript | 5.x | 类型安全 |
| Element Plus | 2.5+ | UI组件库 |
| Pinia | 2.x | 状态管理 |
| Vue Router | 4.x | 路由管理 |
| Axios | 1.x | HTTP客户端 |
| Vite | 5.x | 构建工具 |
| ECharts | 5.x | 图表库 |

### 4.2 目录结构

```
truck-frontend/
├── public/
├── src/
│   ├── api/                     # API接口
│   │   ├── auth.ts
│   │   ├── customer.ts
│   │   ├── order.ts
│   │   ├── rule.ts
│   │   ├── quotation.ts
│   │   └── request.ts           # Axios封装
│   ├── assets/                  # 静态资源
│   │   ├── images/
│   │   └── styles/
│   │       ├── variables.scss
│   │       └── index.scss
│   ├── components/              # 组件
│   │   ├── common/              # 通用组件
│   │   │   ├── AppTable/
│   │   │   ├── AppForm/
│   │   │   ├── AppSearch/
│   │   │   └── AppDialog/
│   │   └── business/            # 业务组件
│   │       ├── CustomerSelect/
│   │       ├── ProductSelect/
│   │       ├── AddressCascader/
│   │       ├── OrderItemsTable/
│   │       ├── FeeDetails/
│   │       └── StatusTag/
│   ├── composables/             # 组合式函数
│   │   ├── useTable.ts
│   │   ├── useForm.ts
│   │   └── usePermission.ts
│   ├── directives/              # 自定义指令
│   ├── layouts/                 # 布局
│   │   ├── DefaultLayout/
│   │   └── AuthLayout/
│   ├── router/                  # 路由
│   │   └── index.ts
│   ├── stores/                  # Pinia状态
│   │   ├── user.ts
│   │   ├── app.ts
│   │   └── dict.ts
│   ├── types/                   # 类型定义
│   │   ├── api.ts
│   │   ├── model.ts
│   │   └── common.ts
│   ├── utils/                   # 工具函数
│   │   ├── format.ts
│   │   ├── validate.ts
│   │   └── storage.ts
│   ├── views/                   # 页面
│   │   ├── login/
│   │   ├── dashboard/
│   │   ├── customers/
│   │   ├── orders/
│   │   ├── rules/
│   │   └── quotations/
│   ├── App.vue
│   └── main.ts
├── .env
├── .env.development
├── .env.production
├── index.html
├── package.json
├── tsconfig.json
└── vite.config.ts
```

### 4.3 API请求封装

```typescript
// src/api/request.ts

import axios, { AxiosError, AxiosInstance, AxiosRequestConfig, AxiosResponse } from 'axios';
import { ElMessage } from 'element-plus';
import { useUserStore } from '@/stores/user';

interface ApiResponse<T = any> {
  code: number;
  message: string;
  data: T;
  timestamp: string;
}

class Request {
  private instance: AxiosInstance;

  constructor() {
    this.instance = axios.create({
      baseURL: import.meta.env.VITE_API_BASE_URL,
      timeout: 30000,
      headers: {
        'Content-Type': 'application/json',
      },
    });

    this.setupInterceptors();
  }

  private setupInterceptors(): void {
    // 请求拦截器
    this.instance.interceptors.request.use(
      (config) => {
        const userStore = useUserStore();
        if (userStore.token) {
          config.headers.Authorization = `Bearer ${userStore.token}`;
        }
        return config;
      },
      (error) => Promise.reject(error)
    );

    // 响应拦截器
    this.instance.interceptors.response.use(
      (response: AxiosResponse<ApiResponse>) => {
        const { data } = response;
        
        if (data.code !== 200) {
          ElMessage.error(data.message || '请求失败');
          return Promise.reject(new Error(data.message));
        }

        return data.data;
      },
      (error: AxiosError<ApiResponse>) => {
        const { response } = error;
        
        if (response) {
          const { status, data } = response;
          
          switch (status) {
            case 401:
              ElMessage.error('登录已过期，请重新登录');
              useUserStore().logout();
              break;
            case 403:
              ElMessage.error('无权限访问');
              break;
            case 404:
              ElMessage.error('资源不存在');
              break;
            case 500:
              ElMessage.error('服务器内部错误');
              break;
            default:
              ElMessage.error(data?.message || '网络错误');
          }
        } else {
          ElMessage.error('网络连接失败');
        }

        return Promise.reject(error);
      }
    );
  }

  public get<T = any>(url: string, config?: AxiosRequestConfig): Promise<T> {
    return this.instance.get(url, config);
  }

  public post<T = any>(url: string, data?: any, config?: AxiosRequestConfig): Promise<T> {
    return this.instance.post(url, data, config);
  }

  public put<T = any>(url: string, data?: any, config?: AxiosRequestConfig): Promise<T> {
    return this.instance.put(url, data, config);
  }

  public patch<T = any>(url: string, data?: any, config?: AxiosRequestConfig): Promise<T> {
    return this.instance.patch(url, data, config);
  }

  public delete<T = any>(url: string, config?: AxiosRequestConfig): Promise<T> {
    return this.instance.delete(url, config);
  }
}

export const request = new Request();
```

---

## 5. 部署架构

### 5.1 生产环境部署

```
┌─────────────────────────────────────────────────────────────────┐
│                         负载均衡层                               │
│                      Nginx (Load Balancer)                      │
└─────────────────────────────┬───────────────────────────────────┘
                              │
        ┌─────────────────────┼─────────────────────┐
        │                     │                     │
┌───────▼────────┐   ┌────────▼────────┐   ┌────────▼────────┐
│  Web Server 1  │   │  Web Server 2   │   │  Web Server 3   │
│  Nginx + PHP   │   │  Nginx + PHP    │   │  Nginx + PHP    │
└───────┬────────┘   └────────┬────────┘   └────────┬────────┘
        │                     │                     │
        └─────────────────────┼─────────────────────┘
                              │
┌─────────────────────────────▼───────────────────────────────────┐
│                      数据层                                      │
│  ┌─────────────────┐  ┌─────────────────┐  ┌─────────────────┐  │
│  │   MySQL 8.0     │  │     Redis       │  │  File Storage   │  │
│  │  (Master-Slave) │  │  (Cache/Queue)  │  │   (Shared)      │  │
│  └─────────────────┘  └─────────────────┘  └─────────────────┘  │
└─────────────────────────────────────────────────────────────────┘
```

### 5.2 Docker Compose配置

```yaml
# docker-compose.yml
version: '3.8'

services:
  nginx:
    image: nginx:1.24-alpine
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./docker/nginx/nginx.conf:/etc/nginx/nginx.conf
      - ./docker/nginx/conf.d:/etc/nginx/conf.d
      - ./truck-frontend/dist:/var/www/html
    depends_on:
      - php
    networks:
      - truck-network

  php:
    build:
      context: ./docker/php
      dockerfile: Dockerfile
    volumes:
      - ./truck-backend:/var/www/truck-backend
      - ./docker/php/php.ini:/usr/local/etc/php/php.ini
    environment:
      - APP_ENV=production
      - DB_HOST=mysql
      - DB_PORT=3306
      - REDIS_HOST=redis
    depends_on:
      - mysql
      - redis
    networks:
      - truck-network

  mysql:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: ${DB_ROOT_PASSWORD}
      MYSQL_DATABASE: truck_db
      MYSQL_USER: truck_user
      MYSQL_PASSWORD: ${DB_PASSWORD}
    volumes:
      - mysql-data:/var/lib/mysql
      - ./docker/mysql/my.cnf:/etc/mysql/my.cnf
    ports:
      - "3306:3306"
    networks:
      - truck-network

  redis:
    image: redis:7-alpine
    volumes:
      - redis-data:/data
    ports:
      - "6379:6379"
    networks:
      - truck-network

  queue-worker:
    build:
      context: ./docker/php
      dockerfile: Dockerfile
    command: php artisan queue:work --sleep=3 --tries=3
    volumes:
      - ./truck-backend:/var/www/truck-backend
    depends_on:
      - mysql
      - redis
    networks:
      - truck-network

  scheduler:
    build:
      context: ./docker/php
      dockerfile: Dockerfile
    command: php artisan schedule:work
    volumes:
      - ./truck-backend:/var/www/truck-backend
    depends_on:
      - mysql
      - redis
    networks:
      - truck-network

volumes:
  mysql-data:
  redis-data:

networks:
  truck-network:
    driver: bridge
```

---

## 6. 性能优化

### 6.1 后端优化

| 优化点 | 方案 | 预期效果 |
|--------|------|----------|
| 数据库查询 | Eloquent eager loading | 减少N+1查询 |
| 缓存策略 | Redis缓存热点数据 | 降低数据库压力 |
| 计算缓存 | 运费计算结果缓存 | 加速重复计算 |
| 队列异步 | 导出/通知异步处理 | 提高响应速度 |
| 数据库索引 | 合理添加索引 | 加速查询 |
| 分页优化 | Cursor分页大数据 | 避免深分页问题 |

### 6.2 前端优化

| 优化点 | 方案 | 预期效果 |
|--------|------|----------|
| 代码分割 | 路由懒加载 | 减少首屏加载 |
| 组件缓存 | keep-alive | 减少重复渲染 |
| 数据缓存 | SWR策略 | 减少API请求 |
| 虚拟滚动 | 大数据表格 | 提升渲染性能 |

---

## 7. 安全设计

### 7.1 安全措施

| 层面 | 措施 | 实现 |
|------|------|------|
| 认证 | JWT Token | Laravel Sanctum |
| 授权 | RBAC权限控制 | 中间件检查 |
| 输入验证 | 表单请求验证 | FormRequest |
| SQL注入 | 参数化查询 | Eloquent ORM |
| XSS防护 | 输出转义 | Blade模板 |
| CSRF防护 | Token验证 | Laravel内置 |
| 敏感数据 | 加密存储 | AES加密 |
| 操作审计 | 日志记录 | 中间件记录 |

---

**文档结束**
