# 运费计算系统 - 前端开发规范（飞书UI标准）

## 1. 设计原则

### 1.1 飞书设计语言核心

飞书设计系统（Feishu Design）强调以下核心原则：

- **清晰 (Clarity)**: 信息层级清晰，用户能快速理解页面结构和功能
- **效率 (Efficiency)**: 减少用户操作步骤，提供快捷操作和智能填充
- **一致 (Consistency)**: 视觉风格、交互方式、组件行为保持一致
- **美观 (Beauty)**: 简洁现代的设计，合理的留白，和谐的色彩搭配

### 1.2 本系统遵循的设计原则

1. **以用户为中心**: 所有设计决策以提升用户体验为首要目标
2. **数据驱动**: 重要数据突出展示，操作反馈即时明确
3. **容错设计**: 提供撤销、确认等机制，防止误操作
4. **响应式适配**: 支持不同屏幕尺寸的优雅展示

## 2. 色彩系统

### 2.1 主色调

```css
:root {
  /* 品牌主色 - 飞书蓝 */
  --feishu-primary: #3370FF;
  --feishu-primary-hover: #2860E0;
  --feishu-primary-active: #1E4FC0;
  --feishu-primary-light: #E8F1FF;
  
  /* 辅助色 */
  --feishu-success: #34D399;      /* 成功 */
  --feishu-warning: #FBBF24;      /* 警告 */
  --feishu-danger: #F87171;       /* 危险/错误 */
  --feishu-info: #60A5FA;         /* 信息 */
}
```

### 2.2 中性色

```css
:root {
  /* 文字颜色 */
  --feishu-text-primary: #1F2329;     /* 主要文字 */
  --feishu-text-secondary: #646A73;   /* 次要文字 */
  --feishu-text-tertiary: #8F959E;    /* 辅助文字 */
  --feishu-text-disabled: #BBBFC4;    /* 禁用文字 */
  
  /* 背景颜色 */
  --feishu-bg-primary: #FFFFFF;       /* 主背景 */
  --feishu-bg-secondary: #F5F6F7;     /* 次背景 */
  --feishu-bg-tertiary: #EBECED;      /* 辅助背景 */
  
  /* 边框颜色 */
  --feishu-border-primary: #DEE0E3;   /* 主边框 */
  --feishu-border-secondary: #EBECED; /* 次边框 */
}
```

### 2.3 色彩使用规范

| 场景 | 颜色 | 示例 |
|------|------|------|
| 主要按钮 | --feishu-primary | 保存、提交、确认 |
| 成功状态 | --feishu-success | 操作成功提示 |
| 警告状态 | --feishu-warning | 需要确认的操作 |
| 危险操作 | --feishu-danger | 删除、取消 |
| 链接文字 | --feishu-primary | 可点击的文字链接 |
| 禁用状态 | --feishu-text-disabled | 不可操作的元素 |

## 3. 字体系统

### 3.1 字体族

```css
:root {
  /* 中文优先使用系统字体 */
  --feishu-font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", 
                        "PingFang SC", "Hiragino Sans GB", "Microsoft YaHei", 
                        "Helvetica Neue", Helvetica, Arial, sans-serif;
  
  /* 等宽字体（用于数字、代码） */
  --feishu-font-mono: "SF Mono", Monaco, "Cascadia Code", 
                      "Roboto Mono", Consolas, "Courier New", monospace;
}
```

### 3.2 字号规范

| 级别 | 字号 | 行高 | 字重 | 用途 |
|------|------|------|------|------|
| H1 | 24px | 36px | 600 | 页面标题 |
| H2 | 20px | 30px | 600 | 区块标题 |
| H3 | 18px | 28px | 500 | 卡片标题 |
| H4 | 16px | 24px | 500 | 小标题 |
| Body | 14px | 22px | 400 | 正文内容 |
| Small | 13px | 20px | 400 | 辅助说明 |
| Mini | 12px | 18px | 400 | 标签、备注 |

### 3.3 字体使用示例

```vue
<template>
  <div class="page-container">
    <!-- 页面标题 -->
    <h1 class="page-title">发货单管理</h1>
    
    <!-- 区块标题 -->
    <h2 class="section-title">基本信息</h2>
    
    <!-- 正文 -->
    <p class="body-text">请填写发货单的详细信息</p>
    
    <!-- 辅助文字 -->
    <span class="helper-text">支持 JPG、PNG 格式</span>
  </div>
</template>

<style scoped>
.page-title {
  font-size: 24px;
  line-height: 36px;
  font-weight: 600;
  color: var(--feishu-text-primary);
}

.section-title {
  font-size: 20px;
  line-height: 30px;
  font-weight: 600;
  color: var(--feishu-text-primary);
}

.body-text {
  font-size: 14px;
  line-height: 22px;
  font-weight: 400;
  color: var(--feishu-text-secondary);
}

.helper-text {
  font-size: 12px;
  line-height: 18px;
  font-weight: 400;
  color: var(--feishu-text-tertiary);
}
</style>
```

## 4. 间距系统

### 4.1 基础间距单位

以4px为基础单位，建立间距体系：

```css
:root {
  --feishu-space-1: 4px;
  --feishu-space-2: 8px;
  --feishu-space-3: 12px;
  --feishu-space-4: 16px;
  --feishu-space-5: 20px;
  --feishu-space-6: 24px;
  --feishu-space-8: 32px;
  --feishu-space-10: 40px;
  --feishu-space-12: 48px;
}
```

### 4.2 间距使用规范

| 场景 | 间距 | 说明 |
|------|------|------|
| 页面内边距 | 24px | 页面内容区左右边距 |
| 卡片内边距 | 20px | 卡片内部padding |
| 表单元素间距 | 16px | 表单项之间的间距 |
| 按钮间距 | 12px | 按钮组之间的间距 |
| 文字间距 | 8px | 文字元素之间的间距 |
| 紧凑间距 | 4px | 标签、图标等紧凑布局 |

## 5. 组件规范

### 5.1 按钮 (Button)

#### 5.1.1 按钮类型

```vue
<template>
  <!-- 主要按钮 - 用于主要操作 -->
  <el-button type="primary">保存</el-button>
  
  <!-- 次要按钮 - 用于次要操作 -->
  <el-button>取消</el-button>
  
  <!-- 文字按钮 - 用于低优先级操作 -->
  <el-button type="text">查看更多</el-button>
  
  <!-- 危险按钮 - 用于删除等危险操作 -->
  <el-button type="danger">删除</el-button>
</template>
```

#### 5.1.2 按钮尺寸

| 尺寸 | 高度 | 内边距 | 字号 | 用途 |
|------|------|--------|------|------|
| Large | 40px | 0 24px | 14px | 重要操作、弹窗确认 |
| Default | 32px | 0 16px | 14px | 常规操作 |
| Small | 28px | 0 12px | 13px | 表格内操作 |
| Mini | 24px | 0 8px | 12px | 标签、紧凑布局 |

#### 5.1.3 按钮状态

```vue
<template>
  <!-- 加载状态 -->
  <el-button type="primary" :loading="isLoading">提交中</el-button>
  
  <!-- 禁用状态 -->
  <el-button disabled>不可用</el-button>
  
  <!-- 图标按钮 -->
  <el-button type="primary" :icon="Plus">新增</el-button>
</template>
```

### 5.2 表单 (Form)

#### 5.2.1 表单布局

```vue
<template>
  <el-form 
    :model="form" 
    label-position="top"
    :label-width="formLabelWidth"
    class="feishu-form"
  >
    <el-row :gutter="24">
      <el-col :span="8">
        <el-form-item label="客户名称" required>
          <el-input v-model="form.customer_name" placeholder="请输入客户名称" />
        </el-form-item>
      </el-col>
      <el-col :span="8">
        <el-form-item label="联系电话">
          <el-input v-model="form.phone" placeholder="请输入联系电话" />
        </el-form-item>
      </el-col>
      <el-col :span="8">
        <el-form-item label="销售人员" required>
          <el-input v-model="form.sales_person" placeholder="请输入销售人员" />
        </el-form-item>
      </el-col>
    </el-row>
  </el-form>
</template>

<style scoped>
.feishu-form {
  .el-form-item {
    margin-bottom: 20px;
  }
  
  .el-form-item__label {
    font-size: 14px;
    font-weight: 500;
    color: var(--feishu-text-primary);
    margin-bottom: 8px;
  }
  
  .el-input__inner {
    height: 36px;
    border-radius: 6px;
    border: 1px solid var(--feishu-border-primary);
    
    &:focus {
      border-color: var(--feishu-primary);
    }
  }
}
</style>
```

#### 5.2.2 表单验证

```vue
<template>
  <el-form 
    :model="form" 
    :rules="rules"
    ref="formRef"
    class="feishu-form"
  >
    <el-form-item label="客户名称" prop="customer_name">
      <el-input v-model="form.customer_name" />
    </el-form-item>
  </el-form>
</template>

<script setup>
const rules = {
  customer_name: [
    { required: true, message: '请输入客户名称', trigger: 'blur' },
    { min: 2, max: 50, message: '长度在 2 到 50 个字符', trigger: 'blur' }
  ]
}
</script>
```

### 5.3 表格 (Table)

#### 5.3.1 表格样式

```vue
<template>
  <el-table 
    :data="tableData" 
    class="feishu-table"
    stripe
    highlight-current-row
  >
    <el-table-column type="index" width="50" label="序号" />
    <el-table-column prop="order_no" label="订单号" min-width="150" />
    <el-table-column prop="customer_name" label="客户名称" min-width="120" />
    <el-table-column prop="amount" label="金额" width="120" align="right">
      <template #default="{ row }">
        <span class="amount">¥{{ formatMoney(row.amount) }}</span>
      </template>
    </el-table-column>
    <el-table-column prop="status" label="状态" width="100">
      <template #default="{ row }">
        <el-tag :type="getStatusType(row.status)">
          {{ getStatusText(row.status) }}
        </el-tag>
      </template>
    </el-table-column>
    <el-table-column label="操作" width="150" fixed="right">
      <template #default="{ row }">
        <el-button type="text" @click="handleEdit(row)">编辑</el-button>
        <el-button type="text" class="danger" @click="handleDelete(row)">删除</el-button>
      </template>
    </el-table-column>
  </el-table>
</template>

<style scoped>
.feishu-table {
  border-radius: 8px;
  overflow: hidden;
  
  .el-table__header {
    th {
      background-color: var(--feishu-bg-secondary);
      font-weight: 600;
      color: var(--feishu-text-primary);
    }
  }
  
  .el-table__row {
    &:hover {
      background-color: var(--feishu-primary-light);
    }
  }
  
  .amount {
    font-family: var(--feishu-font-mono);
    font-weight: 500;
    color: var(--feishu-text-primary);
  }
}
</style>
```

### 5.4 卡片 (Card)

```vue
<template>
  <el-card class="feishu-card" shadow="never">
    <template #header>
      <div class="card-header">
        <span class="title">基本信息</span>
        <el-button type="text">编辑</el-button>
      </div>
    </template>
    <div class="card-content">
      <!-- 卡片内容 -->
    </div>
  </el-card>
</template>

<style scoped>
.feishu-card {
  border-radius: 8px;
  border: 1px solid var(--feishu-border-secondary);
  
  :deep(.el-card__header) {
    padding: 16px 20px;
    border-bottom: 1px solid var(--feishu-border-secondary);
    
    .card-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      
      .title {
        font-size: 16px;
        font-weight: 600;
        color: var(--feishu-text-primary);
      }
    }
  }
  
  :deep(.el-card__body) {
    padding: 20px;
  }
}
</style>
```

### 5.5 弹窗 (Dialog)

```vue
<template>
  <el-dialog
    v-model="visible"
    title="新增客户"
    width="600px"
    class="feishu-dialog"
    :close-on-click-modal="false"
    destroy-on-close
  >
    <div class="dialog-content">
      <!-- 弹窗内容 -->
    </div>
    <template #footer>
      <div class="dialog-footer">
        <el-button @click="visible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit">确定</el-button>
      </div>
    </template>
  </el-dialog>
</template>

<style scoped>
.feishu-dialog {
  :deep(.el-dialog__header) {
    padding: 20px 24px;
    border-bottom: 1px solid var(--feishu-border-secondary);
    
    .el-dialog__title {
      font-size: 18px;
      font-weight: 600;
      color: var(--feishu-text-primary);
    }
  }
  
  :deep(.el-dialog__body) {
    padding: 24px;
  }
  
  :deep(.el-dialog__footer) {
    padding: 16px 24px;
    border-top: 1px solid var(--feishu-border-secondary);
  }
}
</style>
```

## 6. 布局规范

### 6.1 页面布局

```vue
<template>
  <div class="page-layout">
    <!-- 页面头部 -->
    <div class="page-header">
      <h1 class="page-title">发货单管理</h1>
      <div class="page-actions">
        <el-button type="primary" :icon="Plus">新增发货单</el-button>
      </div>
    </div>
    
    <!-- 搜索区域 -->
    <div class="search-section">
      <el-form :model="searchForm" inline>
        <!-- 搜索表单 -->
      </el-form>
    </div>
    
    <!-- 数据表格 -->
    <div class="table-section">
      <el-table :data="tableData">
        <!-- 表格列 -->
      </el-table>
    </div>
    
    <!-- 分页 -->
    <div class="pagination-section">
      <el-pagination
        v-model:current-page="currentPage"
        v-model:page-size="pageSize"
        :total="total"
        layout="total, sizes, prev, pager, next, jumper"
      />
    </div>
  </div>
</template>

<style scoped>
.page-layout {
  padding: 24px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  
  .page-title {
    font-size: 24px;
    font-weight: 600;
    color: var(--feishu-text-primary);
  }
}

.search-section {
  background: var(--feishu-bg-primary);
  padding: 20px;
  border-radius: 8px;
  margin-bottom: 24px;
}

.table-section {
  background: var(--feishu-bg-primary);
  border-radius: 8px;
  padding: 20px;
  margin-bottom: 24px;
}

.pagination-section {
  display: flex;
  justify-content: flex-end;
}
</style>
```

### 6.2 响应式断点

```css
/* 移动端优先的响应式设计 */
:root {
  /* 断点定义 */
  --breakpoint-sm: 640px;   /* 手机横屏 */
  --breakpoint-md: 768px;   /* 平板 */
  --breakpoint-lg: 1024px;  /* 小型桌面 */
  --breakpoint-xl: 1280px;  /* 标准桌面 */
  --breakpoint-2xl: 1536px; /* 大屏幕 */
}

/* 响应式布局示例 */
.responsive-grid {
  display: grid;
  gap: 16px;
  
  /* 手机：单列 */
  grid-template-columns: 1fr;
  
  /* 平板：两列 */
  @media (min-width: 768px) {
    grid-template-columns: repeat(2, 1fr);
  }
  
  /* 桌面：三列 */
  @media (min-width: 1024px) {
    grid-template-columns: repeat(3, 1fr);
  }
  
  /* 大屏幕：四列 */
  @media (min-width: 1280px) {
    grid-template-columns: repeat(4, 1fr);
  }
}
```

## 7. 交互规范

### 7.1 动画与过渡

```css
:root {
  /* 动画时长 */
  --transition-fast: 150ms;
  --transition-normal: 250ms;
  --transition-slow: 350ms;
  
  /* 缓动函数 */
  --ease-out: cubic-bezier(0.33, 1, 0.68, 1);
  --ease-in-out: cubic-bezier(0.65, 0, 0.35, 1);
}

/* 淡入淡出 */
.fade-enter-active,
.fade-leave-active {
  transition: opacity var(--transition-normal) var(--ease-out);
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}

/* 滑动 */
.slide-up-enter-active,
.slide-up-leave-active {
  transition: all var(--transition-normal) var(--ease-out);
}

.slide-up-enter-from,
.slide-up-leave-to {
  opacity: 0;
  transform: translateY(10px);
}

/* 缩放 */
.zoom-enter-active,
.zoom-leave-active {
  transition: all var(--transition-fast) var(--ease-out);
}

.zoom-enter-from,
.zoom-leave-to {
  opacity: 0;
  transform: scale(0.95);
}
```

### 7.2 操作反馈

#### 7.2.1 加载状态

```vue
<template>
  <!-- 按钮加载 -->
  <el-button type="primary" :loading="isSubmitting">
    {{ isSubmitting ? '提交中...' : '提交' }}
  </el-button>
  
  <!-- 区域加载 -->
  <el-skeleton :rows="5" animated v-if="isLoading" />
  
  <!-- 全屏加载 -->
  <el-loading-spinner v-if="isPageLoading" />
</template>
```

#### 7.2.2 消息提示

```javascript
// 成功提示
ElMessage.success('操作成功')

// 错误提示
ElMessage.error('操作失败，请重试')

// 警告提示
ElMessage.warning('请确认后再继续')

// 信息提示
ElMessage.info('新消息提醒')
```

#### 7.2.3 确认对话框

```javascript
// 删除确认
ElMessageBox.confirm(
  '确定要删除该客户吗？删除后不可恢复。',
  '确认删除',
  {
    confirmButtonText: '确定删除',
    cancelButtonText: '取消',
    type: 'warning',
    confirmButtonClass: 'el-button--danger'
  }
).then(() => {
  // 执行删除
}).catch(() => {
  // 取消删除
})
```

### 7.3 表单交互

#### 7.3.1 自动保存

```vue
<script setup>
import { debounce } from 'lodash-es'

// 自动保存（防抖）
const autoSave = debounce(async (formData) => {
  try {
    await api.autoSave(formData)
    ElMessage.success('已自动保存')
  } catch (error) {
    console.error('自动保存失败', error)
  }
}, 3000)

// 监听表单变化
watch(form, (newVal) => {
  autoSave(newVal)
}, { deep: true })
</script>
```

#### 7.3.2 智能填充

```vue
<template>
  <el-form>
    <el-form-item label="客户">
      <el-select 
        v-model="form.customer_id"
        filterable
        remote
        :remote-method="searchCustomers"
        placeholder="搜索客户"
        @change="onCustomerChange"
      >
        <el-option 
          v-for="item in customerOptions" 
          :key="item.id" 
          :label="item.name" 
          :value="item.id" 
        />
      </el-select>
    </el-form-item>
    
    <!-- 自动填充的地址 -->
    <el-form-item label="地址">
      <region-selector v-model="form.address" />
    </el-form-item>
  </el-form>
</template>

<script setup>
// 客户选择后自动填充地址
const onCustomerChange = async (customerId) => {
  const customer = await api.getCustomerDetail(customerId)
  form.address = {
    province: customer.province,
    city: customer.city,
    district: customer.district,
    detail: customer.address_detail
  }
}
</script>
```

## 8. 图标系统

### 8.1 图标库

使用 Element Plus 内置图标和自定义图标：

```vue
<template>
  <!-- Element Plus 图标 -->
  <el-icon><Plus /></el-icon>
  <el-icon><Edit /></el-icon>
  <el-icon><Delete /></el-icon>
  <el-icon><Search /></el-icon>
  
  <!-- 自定义图标组件 -->
  <fs-icon name="freight" />
  <fs-icon name="delivery" />
</template>
```

### 8.2 图标尺寸

| 尺寸 | 大小 | 用途 |
|------|------|------|
| Small | 14px | 按钮内图标、表格操作 |
| Default | 16px | 常规使用 |
| Large | 20px | 导航菜单、重要标识 |
| Extra Large | 24px | 空状态、提示图标 |

## 9. 代码规范

### 9.1 文件命名

- **组件**: PascalCase（如 `CustomerList.vue`）
- **工具函数**: camelCase（如 `formatDate.js`）
- **样式文件**: kebab-case（如 `feishu-theme.css`）
- **常量**: UPPER_SNAKE_CASE（如 `API_BASE_URL.js`）

### 9.2 组件规范

```vue
<!-- 组件结构 -->
<template>
  <!-- 模板内容 -->
</template>

<script setup>
/**
 * 组件名称
 * @description 组件描述
 * @author 作者
 * @date 创建日期
 */

// 1. 导入（按类型分组）
import { ref, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { useUserStore } from '@/stores/user'

// 2. 组件选项（如果有）
defineOptions({
  name: 'ComponentName'
})

// 3. Props
const props = defineProps({
  title: {
    type: String,
    default: ''
  },
  data: {
    type: Array,
    required: true
  }
})

// 4. Emits
const emit = defineEmits(['update', 'delete'])

// 5. 响应式数据
const loading = ref(false)
const list = ref([])

// 6. 计算属性
const total = computed(() => list.value.length)

// 7. 方法
const fetchData = async () => {
  loading.value = true
  try {
    // 请求数据
  } finally {
    loading.value = false
  }
}

// 8. 生命周期
onMounted(() => {
  fetchData()
})
</script>

<style scoped>
/* 样式内容 */
</style>
```

### 9.3 注释规范

```javascript
/**
 * 计算运费
 * @param {Object} order - 订单对象
 * @param {string} order.province - 省份
 * @param {string} order.city - 城市
 * @param {number} order.weight - 重量(kg)
 * @param {string} order.vehicleType - 车型
 * @returns {Object} 运费计算结果
 * @returns {number} result.freight - 运费金额
 * @returns {number} result.otherFees - 其他费用
 * @returns {number} result.total - 总费用
 * @example
 * calculateFreight({
 *   province: '广东省',
 *   city: '深圳市',
 *   weight: 100,
 *   vehicleType: '4.2米'
 * })
 */
const calculateFreight = (order) => {
  // 实现代码
}
```

## 10. 性能优化

### 10.1 加载优化

```javascript
// 路由懒加载
const routes = [
  {
    path: '/customers',
    component: () => import('@/views/Customers.vue')
  }
]

// 组件异步加载
const AsyncComponent = defineAsyncComponent(() => 
  import('@/components/HeavyComponent.vue')
)
```

### 10.2 渲染优化

```vue
<script setup>
// 使用 v-memo 优化列表渲染
const list = ref([])

// 使用 computed 缓存计算结果
const filteredList = computed(() => {
  return list.value.filter(item => item.status === 'active')
})

// 使用 watchEffect 自动追踪依赖
watchEffect(() => {
  console.log('list变化了', list.value.length)
})
</script>

<template>
  <!-- 使用 key 优化列表 -->
  <div v-for="item in list" :key="item.id" v-memo="[item.status]">
    {{ item.name }}
  </div>
</template>
```

### 10.3 网络优化

```javascript
// 请求缓存
const cachedRequest = (url, options = {}) => {
  const cacheKey = `${url}_${JSON.stringify(options)}`
  const cached = sessionStorage.getItem(cacheKey)
  
  if (cached) {
    return Promise.resolve(JSON.parse(cached))
  }
  
  return fetch(url, options).then(res => {
    sessionStorage.setItem(cacheKey, JSON.stringify(res))
    return res
  })
}

// 防抖请求
const debouncedSearch = debounce((keyword) => {
  api.search(keyword)
}, 300)
```

## 11. 附录

### 11.1 推荐工具

- **IDE**: VS Code + Volar插件
- **浏览器**: Chrome DevTools
- **API测试**: Postman / Insomnia
- **设计工具**: Figma / Sketch

### 11.2 参考资源

- [Element Plus 文档](https://element-plus.org/)
- [Vue.js 风格指南](https://vuejs.org/style-guide/)
- [飞书设计规范](https://open.feishu.cn/document/uAjLw4CM/ukTMukTMukTM/reference/design-spec/design-overview)
- [Tailwind CSS 文档](https://tailwindcss.com/)
