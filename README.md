# 运费计算系统（Freight Calculation System）

面向冷链/专线物流的运费计算与报价管理平台：以「区域 × 车型」矩阵配置运价，自动计算发货单运费与其他附加费，支持发货单图片 OCR 录入、报价单版本管理、合并计费与回执单跟踪。

## 目录

- [系统截图](#系统截图)
- [技术栈](#技术栈)
- [目录结构](#目录结构)
- [核心业务能力](#核心业务能力)
- [快速开始](#快速开始)
- [测试](#测试)
- [API 概览](#api-概览)
- [已知限制](#已知限制)
- [许可](#许可)

## 系统截图

### 数据看板

按月统计订单量、运费总额、其他费用、合计金额、总重量与客户数，含运费趋势折线与区域分布环形图。

![数据看板](docs/screenshots/01-dashboard.png)

### 发货单管理

支持图片 OCR 识别录入与手动录入；按发货单号、客户、销售、省市区、联系人、发货日期区间多条件检索。

![发货单管理](docs/screenshots/02-orders.png)

### 运费规则配置

按「区域 × 车型」矩阵配置运价，支持阶梯单价、阶梯固定价与一口价。

![运费规则](docs/screenshots/09-freight-rules.png)

### 报价管理

由发货单自动生成报价单，带版本号与变更历史，支持重算、批量发票状态与 Excel 导出。

![报价单列表](docs/screenshots/04-quotation-list.png)

### 客户管理

![客户管理](docs/screenshots/07-customers.png)

### 合并计费

同一客户的多张发货单合并为一个计费组，合并前可预览金额。

![合并计费](docs/screenshots/05-order-merge.png)

### 回执单对比

登记运输单号、收货日期与货损情况，自动比对预计与实到达时间。

![回执单对比](docs/screenshots/06-receipt.png)

### 运输周期

按省市配置运期天数，用于推算预计到达日期与交付及时率。

![运输周期](docs/screenshots/11-transport-cycles.png)

### 登录

![登录页](docs/screenshots/00-login.png)

> 完整 15 张截图（含车型管理、其他费用、数据导出、系统设置等）见 [docs/SCREENSHOTS.md](docs/SCREENSHOTS.md)。

## 技术栈

| 层 | 技术 |
| --- | --- |
| 前端 | Vue 3 + Vite 5 + Element Plus + Pinia + Vue Router + ECharts |
| 后端 | Laravel 10 + Sanctum（Token 认证）+ PHPUnit 10 |
| 数据库 | SQLite（默认，开箱可用）/ MySQL（生产可选） |
| OCR | 百度 OCR（云端）/ 本地 OCR 服务，密钥加密存储 |

## 目录结构

```
backend/                 Laravel 后端 API
├── app/
│   ├── Http/Controllers/Api/    19 个业务控制器
│   ├── Http/Middleware/         认证、角色与权限校验
│   ├── Models/                  21 个 Eloquent 模型
│   ├── Services/                运费计算、OCR、缓存、导出等核心服务
│   ├── Jobs/                    导出与 OCR 异步任务
│   └── Exports/                 Excel 导出
├── config/                      应用、数据库、CORS、Sanctum 配置
├── database/
│   ├── migrations/              32 个迁移
│   └── seeders/                 8 个初始数据填充器
├── routes/api.php               API 路由定义
├── tests/Feature/               接口测试
└── scripts/                     初始化与数据迁移脚本

frontend/                Vue 3 前端
├── src/
│   ├── api/                     15 个接口模块
│   ├── views/                   页面组件
│   ├── components/              区域选择、OCR 上传等业务组件
│   ├── composables/             运费计算、车型、费用规则等逻辑复用
│   ├── stores/                  Pinia 状态
│   └── router/                  路由与权限守卫
└── vite.config.js               构建与开发代理配置

docs/                    项目文档
├── SCREENSHOTS.md               全部界面截图
├── screenshots/                 截图文件（PNG）
├── prd/                         产品需求文档（v1 ~ v4 演进）
├── design/                      架构、数据库、前端规范
└── api/                         API 规范
```

## 核心业务能力

1. **运费规则配置**：按「车型 → 区域 → 计费方式 → 价格」四层建模，支持阶梯单价、阶梯固定价、固定价格三种计费方式，支持批量打折与批量调价、待生效变更。
2. **发货单管理**：手动录入或图片 OCR 识别录入，自动匹配运费规则计算运费，自动汇总重量/体积/数量，支持多批次图片合并识别。
3. **运费计算引擎**（`FreightCalculationService`）：区域编码标准化（支持中文名与 2/4/6 位简码）→ 区县/市/省三级向上匹配 → 车型有效性校验与默认车型回退 → 免运费产品重量扣除 → 单价/固定价计算 → 其他费用叠加。
4. **报价单管理**：由发货单自动生成，带版本号与变更差异记录，支持重算、批量发票状态管理、Excel 导出。
5. **其他费用规则**：按次/按重量/按数量/按批次/阶梯五种计费方式，支持按区域配置差异化定价。
6. **运输周期**：按省市配置运期天数，用于推算预计到达日期与交付及时率。
7. **合并计费**：同一客户多张发货单合并为计费组，预览合并后金额。
8. **回执单对比**：登记运输单号、收货日期与货损情况，自动计算交付及时率。
9. **系统与权限**：用户/角色/权限管理、操作日志、数据备份、单位管理、报表看板。

## 快速开始

### 环境要求

- PHP >= 8.1（含 `sqlite3`、`mbstring`、`openssl`、`fileinfo` 扩展）
- Composer 2.x
- Node.js >= 18
- MySQL 8.0（可选，默认使用 SQLite）

### 后端

```bash
cd backend
composer install

copy .env.example .env      # Windows；Linux/macOS 用 cp
php artisan key:generate

# 初始化数据库（SQLite 无需额外配置）
touch database/database.sqlite
php artisan migrate --seed

php artisan serve           # 默认 http://localhost:8000
```

默认账号（由 `UserSeeder` 创建）：

| 账号 | 密码 | 角色 |
| --- | --- | --- |
| `admin` | `admin123` | 管理员（全部权限） |
| `operator` | `operator123` | 操作员（客户/产品/订单/报价） |
| `viewer` | `viewer123` | 只读 |

想先看有数据的界面，可导入演示数据（会在近 90 天内生成发货单、报价单、运费规则、运输周期等）：

```bash
php scripts/make-demo-data.php
```

> 该脚本会清空并重建订单、报价单与规则类数据，**请勿在生产库执行**。

使用 MySQL 时，在 `.env` 中启用：

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=freight_calculation
DB_USERNAME=root
DB_PASSWORD=your_password
```

### 前端

```bash
cd frontend
npm install
npm run dev                 # 默认 http://localhost:5174，已配置 /api 代理到 8000
npm run build               # 生产构建，产物在 dist/
```

生产环境将 `VITE_API_BASE_URL` 指向后端地址，或按 `frontend/vite.config.js` 的代理规则由 Nginx 反向代理。

### OCR 配置

登录系统后进入「系统设置 → OCR密钥管理」，选择引擎（百度/腾讯云/阿里云）并填入 API Key 与 Secret Key。密钥在入库时自动加密（`Crypt`），接口返回时脱敏展示。也可直接在 `.env` 中配置 `OCR_BAIDU_API_KEY` / `OCR_BAIDU_SECRET_KEY`。

## 测试

仓库内置 15 个功能测试（认证、发货单、报价单），使用 SQLite 内存库，不依赖本地数据库：

```bash
cd backend
composer install          # 不加 --no-dev，确保 phpunit 被安装
vendor/bin/phpunit
```

已验证结果：

```
OK (15 tests, 49 assertions)
```

> 注意：
> - 若 `vendor/` 是用 `composer install --no-dev` 安装的，`vendor/bin/phpunit` 不会存在，需重新执行不带 `--no-dev` 的安装。
> - 当前锁定的 Laravel 10 与 dompdf 版本存在已知安全公告，`composer update` 时 Composer 默认会阻止安装。生产部署前请评估并升级，本地仅跑测试可用 `--no-security-blocking` 绕过。

## API 概览

认证：除 `POST /api/login` 外，所有接口需携带 `Authorization: Bearer <token>`。

| 模块 | 主要端点 |
| --- | --- |
| 认证 | `POST /api/login`、`GET /api/user`、`POST /api/logout` |
| 客户 | `/api/customers`（含部门 `/customers/{id}/departments`） |
| 发货单 | `/api/delivery-orders`、`/api/delivery-orders/calculate-freight`、`/api/delivery-orders/batch-calculate` |
| 运费规则 | `/api/freight-rules`、`/matrix`、`/batch-discount`、`/batch-set-price`、`/export` |
| 其他费用规则 | `/api/other-fee-rules` |
| 运输周期 | `/api/transport-cycles`、`/lookup`、`/batch-update` |
| 车型 | `/api/vehicle-types` |
| 报价单 | `/api/quotations`、`/{id}/history`、`/{id}/recalculate`、`/batch-invoice` |
| 合并计费 | `/api/order-merge-groups`、`/available-orders`、`/preview` |
| 回执对比 | `GET/PUT /api/receipt-comparison/{id}` |
| OCR | `/api/ocr/upload-and-recognize`、`/re-recognize`、`/save-calibrated`、`/delete-image`、`/status` |
| 导出 | `/api/export/customers|products|delivery-orders|quotations`、`/export/async` |
| 报表 | `/api/reports/dashboard|freight-trend|region-distribution|customer-ranking` |
| 地区数据 | `/api/regions/provinces|cities|districts` |
| 系统管理 | `/api/users`、`/api/ocr-config`、`/api/monitoring/*`（仅管理员） |

完整清单：`php artisan route:list --path=api`（当前 111 条路由）。

## 已知限制

- 部分前端页面（车型、运费规则 V4、其他费用规则 V2、客户、员工、计量单位）以浏览器 `localStorage` 为主要数据源，后端接口作为同步副本；多人协作场景下需以数据库为准，建议后续统一改为服务端存储。
- 腾讯云、阿里云 OCR 的连接测试为占位实现，仅百度 OCR 具备完整识别链路。
- 导出与 OCR 异步任务默认使用 `sync` 队列驱动，生产环境建议切换为 Redis 并启动 worker。

## 许可

MIT