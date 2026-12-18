# 运费计算系统 - 项目开发文档

## 项目概述

### 项目简介
运费计算系统是一套面向物流运输企业的智能化运费管理解决方案。系统支持发货单管理、车型自定义、运费规则配置、自动费用计算、报价单管理等功能，帮助企业实现运费计算的自动化和标准化。

### 核心特性
- ✅ **本地OCR识别**: 基于开源方案（PaddleOCR/Tesseract）的本地图像识别
- ✅ **车型自定义**: 支持预设车型和自定义车型管理
- ✅ **单一计费规则**: 简化的单价/固定价计费体系
- ✅ **全局批量操作**: 支持批量打折、批量指定价格
- ✅ **免运费产品**: 支持标记特定产品运费为0元
- ✅ **飞书UI标准**: 100%遵循飞书设计规范
- ✅ **无状态限制**: 整个订单周期内数据随时可修改

### 技术栈

#### 后端
- **框架**: Laravel 10 (PHP 8.1+)
- **数据库**: MySQL 8.0 / SQLite (开发环境)
- **缓存**: Redis (可选)
- **OCR**: PaddleOCR / Tesseract / EasyOCR (本地部署)
- **导出**: Laravel Excel (Maatwebsite)

#### 前端
- **框架**: Vue.js 3 + Vite
- **UI组件库**: Element Plus
- **状态管理**: Pinia
- **路由**: Vue Router 4
- **图表**: ECharts
- **HTTP客户端**: Axios

## 项目结构

```
truck/
├── backend/                    # 后端代码
│   ├── app/
│   │   ├── Http/
│   │   │   ├── Controllers/    # 控制器
│   │   │   │   └── Api/        # API控制器
│   │   │   └── Middleware/     # 中间件
│   │   ├── Models/             # 数据模型
│   │   ├── Services/           # 业务服务
│   │   └── Providers/          # 服务提供者
│   ├── config/                 # 配置文件
│   ├── database/
│   │   ├── migrations/         # 数据库迁移
│   │   └── seeders/            # 数据填充
│   ├── routes/                 # 路由定义
│   └── storage/                # 存储目录
│       └── app/
│           └── ocr_scripts/    # OCR Python脚本
│
├── frontend/                   # 前端代码
│   ├── src/
│   │   ├── components/         # 公共组件
│   │   ├── views/              # 页面视图
│   │   ├── router/             # 路由配置
│   │   ├── stores/             # Pinia状态管理
│   │   └── styles/             # 样式文件
│   ├── package.json
│   └── vite.config.js
│
└── docs/                       # 项目文档
    ├── prd/                    # 产品需求文档
    ├── design/                 # 设计文档
    ├── api/                    # API文档
    └── development/            # 开发文档
```

## 功能模块

### 已完成功能

| 模块 | 功能 | 状态 |
|-----|------|------|
| 用户管理 | 登录/登出/角色与权限控制 | ✅ 已完成 |
| 客户管理 | CRUD/地址管理/省市区联动/部门 | ✅ 已完成 |
| 车型管理 | 预设车型/自定义车型 | ✅ 已完成 |
| 发货单管理 | 照片OCR识别/手动录入/免运费标记 | ✅ 已完成 |
| 运费规则 | 区域×车型矩阵/多种计费/批量操作 | ✅ 已完成 |
| 其他费用 | 内置费用/自定义费用/多种计费方式 | ✅ 已完成 |
| 报价单管理 | 自动生成/随时修改/历史版本/发票状态 | ✅ 已完成 |
| 合并计费 | 同客户多单合并/金额预览/合并记录 | ✅ 已完成 |
| 回执单对比 | 运输单号/收货日期/及时率/货损 | ✅ 已完成 |
| 运输周期 | 按省市配置运期/预计到达日期 | ✅ 已完成 |
| 报表统计 | 数据可视化/多维度分析 | ✅ 已完成 |
| 数据导出 | Excel导出/异步任务 | ✅ 已完成 |
| 系统设置 | 参数配置/日志/备份/同步日志/OCR密钥 | ✅ 已完成 |

> 部分页面（车型、运费规则 V4、其他费用 V2、客户、员工、计量单位）目前以浏览器
> `localStorage` 为主要数据源，后端接口作为同步副本，详见项目根目录 README 的「已知限制」。

### 后续可改进方向

| 方向 | 说明 | 优先级 |
|-----|------|--------|
| 存储统一 | 把依赖 localStorage 的模块改为服务端存储 | P1 |
| OCR 多引擎 | 腾讯云/阿里云 OCR 目前仅有占位实现 | P2 |
| 队列化 | 异步任务默认 sync 驱动，生产建议 Redis + worker | P2 |
| 依赖升级 | Laravel 10 与 dompdf 存在已知安全公告 | P1 |
| 移动端适配 | 响应式优化/H5页面 | P3 |

## 快速开始

### 环境要求

#### 后端环境
- PHP >= 8.1
- Composer >= 2.0
- MySQL >= 8.0 或 SQLite
- Python >= 3.8 (用于OCR)
- Redis (可选)

#### 前端环境
- Node.js >= 16.0
- npm >= 8.0 或 yarn >= 1.22

### 安装步骤

#### 1. 克隆项目
```bash
git clone <repository-url>
cd truck
```

#### 2. 后端安装
```bash
cd backend

# 安装PHP依赖
composer install

# 复制环境配置
cp .env.example .env

# 生成应用密钥
php artisan key:generate

# 配置数据库连接（编辑 .env 文件）
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=truck_system
DB_USERNAME=root
DB_PASSWORD=your_password

# 运行数据库迁移
php artisan migrate

# 填充初始数据
php artisan db:seed

# 创建存储链接
php artisan storage:link
```

#### 3. 安装OCR依赖
```bash
# 安装PaddleOCR（推荐）
pip install paddleocr paddlepaddle

# 或安装Tesseract
# Ubuntu/Debian
sudo apt-get install tesseract-ocr tesseract-ocr-chi-sim

# 或安装EasyOCR
pip install easyocr
```

#### 4. 前端安装
```bash
cd ../frontend

# 安装依赖
npm install

# 开发环境运行
npm run dev

# 生产环境构建
npm run build
```

#### 5. 启动服务
```bash
# 后端（在 backend 目录）
php artisan serve

# 前端（在 frontend 目录）
npm run dev
```

访问 http://localhost:5173 即可使用系统。

## 开发规范

### 代码规范
- 遵循 PSR-12 编码规范（PHP）
- 遵循 ESLint + Prettier 配置（JavaScript/Vue）
- 使用语义化版本控制（SemVer）

### Git提交规范
```
<type>(<scope>): <subject>

<body>

<footer>
```

类型（type）:
- feat: 新功能
- fix: 修复
- docs: 文档
- style: 格式
- refactor: 重构
- test: 测试
- chore: 构建/工具

### 分支管理
- main: 生产分支
- develop: 开发分支
- feature/*: 功能分支
- hotfix/*: 紧急修复分支

## 文档索引

| 文档 | 路径 | 说明 |
|-----|------|------|
| 产品需求文档 | `docs/prd/PRD-003-Freight-Calculation-System-v3.md` | 详细需求说明 |
| 技术架构设计 | `docs/design/ARCHITECTURE.md` | 系统整体架构设计 |
| 数据库设计 | `docs/design/DATABASE-DESIGN.md` | 数据模型与表结构 |
| API接口规范 | `docs/api/API-STANDARDS.md` | RESTful API规范 |
| 前端开发规范 | `docs/design/FRONTEND-STANDARDS.md` | 飞书UI标准与组件规范 |
| 部署文档 | `docs/DEPLOYMENT.md` | 部署指南 |

### 文档说明

- **产品需求文档 (PRD)**: 包含系统所有功能需求的详细说明，是开发的主要依据
- **技术架构设计**: 描述系统的整体架构、技术选型、目录结构和核心服务设计
- **数据库设计文档**: 详细的ER图、表结构设计、字段说明和索引策略
- **API接口规范**: RESTful API设计规范、端点定义、请求/响应格式
- **前端开发规范**: 飞书UI标准、色彩系统、组件规范、代码规范

## 贡献指南

1. Fork 项目
2. 创建功能分支 (`git checkout -b feature/amazing-feature`)
3. 提交更改 (`git commit -m 'feat: add amazing feature'`)
4. 推送到分支 (`git push origin feature/amazing-feature`)
5. 创建 Pull Request

## 许可证

[MIT License](LICENSE)

## 联系方式

- 项目负责人: [Name]
- 邮箱: [email@example.com]
- 项目地址: [Repository URL]

---

**最后更新**: 2026-03-11
**文档版本**: v1.0
