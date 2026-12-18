# 界面截图

> 截图取自本地运行的实例，数据为演示数据（`backend/scripts/make-demo-data.php` 生成）。
> 分辨率 1600×900（2 倍缩放），浏览器 Microsoft Edge，系统时间 2026-12。

## 能力与页面总览

| 菜单 | 路由 | 作用 |
| --- | --- | --- |
| 数据看板 | `/dashboard` | 订单量、运费、其他费用、重量、客户数的月度统计与趋势/区域图表 |
| 发货单管理 | `/orders` | 发货单的 OCR 录入、手动录入、多条件检索、编辑与删除 |
| 报价管理 | `/quotations`、`/quotation-list` | 报价单生成、版本历史、重算、发票状态、导出 |
| 合并计费 | `/order-merge`、`/order-merge-records` | 同客户多单合并、金额预览、合并记录 |
| 回执单对比 | `/receipt-comparison` | 运输单号、收货日期、及时率与货损登记 |
| 客户管理 | `/customers` | 客户档案、联系人、地址、部门与销售归属 |
| 数据导出 | `/data-export` | 客户/产品/发货单/报价单的 Excel 导出 |
| 报价规则 · 车型管理 | `/vehicle-types` | 常温车、保温车、冷藏车、专车等车型维护 |
| 报价规则 · 运费规则 | `/freight-rules` | 区域 × 车型运价矩阵，阶梯单价/阶梯固定价/一口价 |
| 报价规则 · 其他费用 | `/other-fee-rules` | 按次/按重量/按数量/按批次计费的附加费 |
| 报价规则 · 运输周期 | `/transport-cycles` | 省市运期天数，用于预计到达日期与及时率 |
| 系统设置 | `/system-settings` | 员工、角色、权限、单位、参数、日志、备份、OCR 密钥 |

## 登录

![登录页](screenshots/00-login.png)

## 数据看板

按月统计的订单量、运费总额、其他费用、合计金额、总重量与客户数，并带运费趋势折线与区域分布环形图。

![数据看板](screenshots/01-dashboard.png)

## 发货单管理

支持图片 OCR 识别录入与手动录入；列表按发货单号、客户、销售、省市区、联系人、发货日期区间多条件检索。

![发货单管理](screenshots/02-orders.png)

## 报价管理

![报价管理](screenshots/03-quotations.png)

![报价单列表](screenshots/04-quotation-list.png)

## 合并计费

同一客户的多张发货单合并为一个计费组，合并前可预览金额。

![合并计费](screenshots/05-order-merge.png)

## 回执单对比

登记运输单号、收货日期与货损情况，自动比对预计与实到达时间。

![回执单对比](screenshots/06-receipt.png)

## 客户管理

![客户管理](screenshots/07-customers.png)

## 报价规则

### 车型管理

![车型管理](screenshots/10-vehicle-types.png)

### 运费规则

按「区域 × 车型」矩阵配置运价，支持阶梯单价、阶梯固定价与一口价。

![运费规则](screenshots/09-freight-rules.png)

### 其他费用

![其他费用规则](screenshots/12-other-fee.png)

### 运输周期

按省市配置运期天数，用于推算预计到达日期与交付及时率。

![运输周期](screenshots/11-transport-cycles.png)

## 数据导出

![数据导出](screenshots/13-data-export.png)

## 系统设置

![系统设置](screenshots/14-system-settings.png)

---

## 如何重新生成截图

截图本身已随仓库提供（`docs/screenshots/`）。若需在改动界面后重新生成，
截图用的自动化脚本依赖本机浏览器，未包含在仓库中。大致流程：

1. 启动后端 `cd backend && php artisan serve`（:8000）
2. 启动前端 `cd frontend && npm run dev`（:5174）
3. 可选：导入演示数据 `php backend/scripts/make-demo-data.php`
4. 用任意浏览器自动化工具（如 Playwright）以 `admin / admin123` 登录，依次访问下表路由并截图。

| 文件 | 路由 |
| --- | --- |
| `00-login.png` | `/login` |
| `01-dashboard.png` | `/dashboard` |
| `02-orders.png` | `/orders` |
| `03-quotations.png` | `/quotations` |
| `04-quotation-list.png` | `/quotation-list` |
| `05-order-merge.png` | `/order-merge` |
| `06-receipt.png` | `/receipt-comparison` |
| `07-customers.png` | `/customers` |
| `08-rules.png` | `/rules` |
| `09-freight-rules.png` | `/freight-rules` |
| `10-vehicle-types.png` | `/vehicle-types` |
| `11-transport-cycles.png` | `/transport-cycles` |
| `12-other-fee.png` | `/other-fee-rules` |
| `13-data-export.png` | `/data-export` |
| `14-system-settings.png` | `/system-settings` |

> 注意：数据看板与部分规则页以浏览器 `localStorage` 为主数据源，
> 若截图时数据为空，需要先把后端数据写入 `localStorage`（见「已知限制」）。
