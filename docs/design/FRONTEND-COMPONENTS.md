# 运费计算系统 - 前端组件设计文档

**版本**: v2.0  
**日期**: 2026-03-10  
**前端框架**: Vue 3 + Element Plus  
**状态管理**: Pinia  
**HTTP客户端**: Axios  
**后端API**: PHP 8.2 + Laravel 11 RESTful API

---

## 1. 技术选型

### 1.1 核心技术栈

| 技术 | 版本 | 用途 |
|------|------|------|
| Vue | 3.4.x | 渐进式JavaScript框架 |
| Element Plus | 2.5.x | UI组件库 |
| Pinia | 2.1.x | 状态管理 |
| Vue Router | 4.2.x | 路由管理 |
| Axios | 1.6.x | HTTP请求 |
| Vite | 5.0.x | 构建工具 |
| TypeScript | 5.3.x | 类型系统 |

### 1.2 目录结构

```
truck/frontend/
├── public/                    # 静态资源
├── src/
│   ├── api/                   # API接口定义
│   │   ├── auth.ts
│   │   ├── customer.ts
│   │   ├── product.ts
│   │   ├── order.ts
│   │   ├── rule.ts
│   │   ├── quotation.ts
│   │   └── report.ts
│   ├── assets/                # 资源文件
│   │   ├── styles/
│   │   └── images/
│   ├── components/            # 公共组件
│   │   ├── common/            # 通用组件
│   │   ├── business/          # 业务组件
│   │   └── layout/            # 布局组件
│   ├── composables/           # 组合式函数
│   ├── directives/            # 自定义指令
│   ├── layouts/               # 页面布局
│   ├── router/                # 路由配置
│   ├── stores/                # Pinia状态管理
│   │   ├── auth.ts
│   │   ├── app.ts
│   │   └── tagsView.ts
│   ├── types/                 # TypeScript类型定义
│   ├── utils/                 # 工具函数
│   │   ├── request.ts         # Axios封装
│   │   ├── storage.ts         # 本地存储
│   │   ├── format.ts          # 格式化工具
│   │   └── validate.ts        # 验证工具
│   ├── views/                 # 页面视图
│   │   ├── login/
│   │   ├── dashboard/
│   │   ├── customer/
│   │   ├── product/
│   │   ├── order/
│   │   ├── rule/
│   │   ├── quotation/
│   │   ├── report/
│   │   └── system/
│   ├── App.vue
│   └── main.ts
├── .env                       # 环境变量
├── .env.development
├── .env.production
├── package.json
├── tsconfig.json
├── vite.config.ts
└── index.html
```

---

## 2. 全局配置

### 2.1 Axios封装

```typescript
// src/utils/request.ts
import axios, { AxiosInstance, AxiosError, InternalAxiosRequestConfig, AxiosResponse } from 'axios'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useAuthStore } from '@/stores/auth'
import router from '@/router'

const request: AxiosInstance = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api/v1',
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json'
  }
})

// 请求拦截器
request.interceptors.request.use(
  (config: InternalAxiosRequestConfig) => {
    const authStore = useAuthStore()
    if (authStore.token) {
      config.headers.Authorization = `Bearer ${authStore.token}`
    }
    // 添加请求ID
    config.headers['X-Request-ID'] = generateUUID()
    return config
  },
  (error: AxiosError) => {
    return Promise.reject(error)
  }
)

// 响应拦截器
request.interceptors.response.use(
  (response: AxiosResponse) => {
    const { code, message, data } = response.data
    
    if (code === 200) {
      return data
    }
    
    // 业务错误处理
    ElMessage.error(message || '请求失败')
    return Promise.reject(new Error(message))
  },
  (error: AxiosError) => {
    const { response } = error
    
    if (response) {
      switch (response.status) {
        case 401:
          ElMessageBox.confirm('登录已过期，请重新登录', '提示', {
            confirmButtonText: '确定',
            showCancelButton: false,
            type: 'warning'
          }).then(() => {
            const authStore = useAuthStore()
            authStore.logout()
            router.push('/login')
          })
          break
        case 403:
          ElMessage.error('没有权限执行此操作')
          break
        case 404:
          ElMessage.error('请求的资源不存在')
          break
        case 422:
          // 验证错误，由具体页面处理
          return Promise.reject(response.data)
        case 500:
          ElMessage.error('服务器内部错误')
          break
        default:
          ElMessage.error(response.data?.message || '网络错误')
      }
    } else {
      ElMessage.error('网络连接失败')
    }
    
    return Promise.reject(error)
  }
)

function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, (c) => {
    const r = Math.random() * 16 | 0
    const v = c === 'x' ? r : (r & 0x3 | 0x8)
    return v.toString(16)
  })
}

export default request
```

### 2.2 类型定义

```typescript
// src/types/index.ts

// 通用响应类型
export interface ApiResponse<T = any> {
  code: number
  message: string
  data: T
  timestamp: string
  request_id: string
}

// 分页响应类型
export interface PaginatedResponse<T> {
  items: T[]
  meta: {
    current_page: number
    per_page: number
    total: number
    last_page: number
    from: number
    to: number
  }
  links: {
    first: string
    last: string
    prev: string | null
    next: string | null
  }
}

// 分页请求参数
export interface PaginationParams {
  page?: number
  per_page?: number
  sort?: string
  keyword?: string
}

// 用户类型
export interface User {
  id: string
  username: string
  email: string
  role: 'admin' | 'operator' | 'viewer'
  permissions: string[]
}

// 客户类型
export interface Customer {
  id: string
  customer_code: string
  customer_name: string
  contact_phone: string
  customer_level: 'vip' | 'regular' | 'new'
  region: string
  remark: string
  is_active: boolean
  addresses?: CustomerAddress[]
  created_at: string
  updated_at: string
}

export interface CustomerAddress {
  id: string
  address_name: string
  province: string
  city: string
  district: string
  detail_address: string
  is_default: boolean
}

// 产品类型
export interface Product {
  id: string
  product_code: string
  product_name: string
  sku: string
  category: string
  unit_weight: number
  unit_volume: number
  specification: string
  created_at: string
  updated_at: string
}

// 发货单类型
export interface Order {
  id: string
  order_no: string
  customer_id: string
  customer?: Customer
  province: string
  city: string
  district: string
  detail_address: string
  contact_name: string
  contact_phone: string
  total_weight: number
  total_volume: number
  total_quantity: number
  status: 'draft' | 'confirmed' | 'cancelled'
  items: OrderItem[]
  packaging_fee: number
  insurance_fee: number
  upstairs_fee: number
  other_fees: OtherFee[]
  remark: string
  creator_id: string
  creator?: User
  confirmed_at: string | null
  created_at: string
  updated_at: string
}

export interface OrderItem {
  id: string
  product_id: string
  product_name: string
  sku: string
  quantity: number
  unit_weight: number
  total_weight: number
  unit_volume: number
  total_volume: number
}

export interface OtherFee {
  fee_type: string
  fee_name: string
  amount: number
}

// 报价规则类型
export interface Rule {
  id: string
  rule_name: string
  rule_code: string
  priority: number
  status: 'active' | 'inactive'
  pricing_type: 'weight' | 'volume' | 'quantity'
  first_weight: number
  first_price: number
  continued_weight: number
  continued_price: number
  minimum_charge: number
  region_scope: string[]
  product_types: string[]
  weight_range_min: number
  weight_range_max: number | null
  customer_levels: string[]
  effective_date: string
  expiry_date: string | null
  remark: string
  created_at: string
  updated_at: string
}

// 报价单类型
export interface Quotation {
  id: string
  quotation_no: string
  order_id: string
  order?: Order
  rule_id: string
  rule?: Rule
  charge_weight: number
  actual_weight: number
  volume_weight: number
  freight_details: FreightDetails
  other_fees: OtherFee[]
  other_fees_total: number
  discount_amount: number
  freight_amount: number
  total_amount: number
  final_amount: number
  status: 'draft' | 'confirmed' | 'cancelled'
  version: number
  remark: string
  created_at: string
  updated_at: string
}

export interface FreightDetails {
  first_weight: number
  first_price: number
  continued_units: number
  continued_price: number
  subtotal: number
  minimum_charge: number
  final_freight: number
}
```

---

## 3. 页面组件设计

### 3.1 登录页面

```vue
<!-- src/views/login/index.vue -->
<template>
  <div class="login-container">
    <el-form
      ref="loginFormRef"
      :model="loginForm"
      :rules="loginRules"
      class="login-form"
    >
      <h2 class="title">运费计算系统</h2>
      
      <el-form-item prop="email">
        <el-input
          v-model="loginForm.email"
          placeholder="邮箱"
          prefix-icon="User"
        />
      </el-form-item>
      
      <el-form-item prop="password">
        <el-input
          v-model="loginForm.password"
          type="password"
          placeholder="密码"
          prefix-icon="Lock"
          show-password
          @keyup.enter="handleLogin"
        />
      </el-form-item>
      
      <el-form-item>
        <el-checkbox v-model="loginForm.remember">记住我</el-checkbox>
      </el-form-item>
      
      <el-form-item>
        <el-button
          type="primary"
          :loading="loading"
          class="login-button"
          @click="handleLogin"
        >
          登录
        </el-button>
      </el-form-item>
    </el-form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import type { FormInstance, FormRules } from 'element-plus'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const authStore = useAuthStore()
const loading = ref(false)
const loginFormRef = ref<FormInstance>()

const loginForm = reactive({
  email: '',
  password: '',
  remember: false
})

const loginRules: FormRules = {
  email: [
    { required: true, message: '请输入邮箱', trigger: 'blur' },
    { type: 'email', message: '邮箱格式不正确', trigger: 'blur' }
  ],
  password: [
    { required: true, message: '请输入密码', trigger: 'blur' },
    { min: 6, message: '密码长度不能少于6位', trigger: 'blur' }
  ]
}

const handleLogin = async () => {
  if (!loginFormRef.value) return
  
  await loginFormRef.value.validate(async (valid) => {
    if (valid) {
      loading.value = true
      try {
        await authStore.login(loginForm)
        ElMessage.success('登录成功')
        router.push('/')
      } finally {
        loading.value = false
      }
    }
  })
}
</script>

<style scoped lang="scss">
.login-container {
  min-height: 100vh;
  display: flex;
  justify-content: center;
  align-items: center;
  background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.login-form {
  width: 400px;
  padding: 40px;
  background: #fff;
  border-radius: 8px;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
}

.title {
  text-align: center;
  margin-bottom: 30px;
  color: #333;
}

.login-button {
  width: 100%;
}
</style>
```

### 3.2 布局组件

```vue
<!-- src/layouts/MainLayout.vue -->
<template>
  <el-container class="main-layout">
    <!-- 侧边栏 -->
    <el-aside width="220px" class="sidebar">
      <div class="logo">
        <span>运费计算系统</span>
      </div>
      <el-menu
        :default-active="activeMenu"
        router
        background-color="#304156"
        text-color="#bfcbd9"
        active-text-color="#409EFF"
      >
        <el-menu-item index="/dashboard">
          <el-icon><HomeFilled /></el-icon>
          <span>首页</span>
        </el-menu-item>
        
        <el-sub-menu index="/customer">
          <template #title>
            <el-icon><UserFilled /></el-icon>
            <span>客户管理</span>
          </template>
          <el-menu-item index="/customer/list">客户列表</el-menu-item>
          <el-menu-item index="/customer/address">地址管理</el-menu-item>
        </el-sub-menu>
        
        <el-menu-item index="/product">
          <el-icon><Box /></el-icon>
          <span>产品管理</span>
        </el-menu-item>
        
        <el-sub-menu index="/order">
          <template #title>
            <el-icon><Document /></el-icon>
            <span>发货单管理</span>
          </template>
          <el-menu-item index="/order/list">发货单列表</el-menu-item>
          <el-menu-item index="/order/create">新建发货单</el-menu-item>
        </el-sub-menu>
        
        <el-menu-item index="/rule">
          <el-icon><PriceTag /></el-icon>
          <span>报价规则</span>
        </el-menu-item>
        
        <el-menu-item index="/quotation">
          <el-icon><Money /></el-icon>
          <span>报价单管理</span>
        </el-menu-item>
        
        <el-menu-item index="/report">
          <el-icon><TrendCharts /></el-icon>
          <span>报表统计</span>
        </el-menu-item>
        
        <el-sub-menu index="/system" v-if="isAdmin">
          <template #title>
            <el-icon><Setting /></el-icon>
            <span>系统管理</span>
          </template>
          <el-menu-item index="/system/user">用户管理</el-menu-item>
          <el-menu-item index="/system/log">操作日志</el-menu-item>
        </el-sub-menu>
      </el-menu>
    </el-aside>
    
    <el-container>
      <!-- 顶部导航 -->
      <el-header class="header">
        <div class="header-left">
          <breadcrumb />
        </div>
        <div class="header-right">
          <el-dropdown @command="handleCommand">
            <span class="user-info">
              {{ authStore.user?.username }}
              <el-icon><ArrowDown /></el-icon>
            </span>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="profile">个人中心</el-dropdown-item>
                <el-dropdown-item command="password">修改密码</el-dropdown-item>
                <el-dropdown-item divided command="logout">退出登录</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </el-header>
      
      <!-- 标签页 -->
      <tags-view v-if="showTagsView" />
      
      <!-- 主内容区 -->
      <el-main class="main-content">
        <router-view v-slot="{ Component }">
          <transition name="fade-transform" mode="out-in">
            <component :is="Component" />
          </transition>
        </router-view>
      </el-main>
    </el-container>
  </el-container>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import Breadcrumb from '@/components/layout/Breadcrumb.vue'
import TagsView from '@/components/layout/TagsView.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const showTagsView = true

const activeMenu = computed(() => route.path)
const isAdmin = computed(() => authStore.user?.role === 'admin')

const handleCommand = (command: string) => {
  switch (command) {
    case 'logout':
      authStore.logout()
      router.push('/login')
      break
    case 'profile':
      router.push('/profile')
      break
    case 'password':
      router.push('/password')
      break
  }
}
</script>

<style scoped lang="scss">
.main-layout {
  min-height: 100vh;
}

.sidebar {
  background-color: #304156;
  
  .logo {
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 18px;
    font-weight: bold;
    border-bottom: 1px solid #1f2d3d;
  }
  
  .el-menu {
    border-right: none;
  }
}

.header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  background: #fff;
  box-shadow: 0 1px 4px rgba(0, 21, 41, 0.08);
}

.header-right {
  .user-info {
    cursor: pointer;
    color: #606266;
  }
}

.main-content {
  background: #f0f2f5;
  padding: 20px;
}

.fade-transform-enter-active,
.fade-transform-leave-active {
  transition: all 0.3s;
}

.fade-transform-enter-from {
  opacity: 0;
  transform: translateX(-20px);
}

.fade-transform-leave-to {
  opacity: 0;
  transform: translateX(20px);
}
</style>
```

### 3.3 客户列表页面

```vue
<!-- src/views/customer/CustomerList.vue -->
<template>
  <div class="customer-list">
    <!-- 搜索栏 -->
    <el-card class="search-card">
      <el-form :model="searchForm" inline>
        <el-form-item label="客户名称">
          <el-input
            v-model="searchForm.keyword"
            placeholder="请输入客户名称/编码"
            clearable
            @keyup.enter="handleSearch"
          />
        </el-form-item>
        <el-form-item label="客户等级">
          <el-select v-model="searchForm.customer_level" placeholder="全部" clearable>
            <el-option label="VIP客户" value="vip" />
            <el-option label="普通客户" value="regular" />
            <el-option label="新客户" value="new" />
          </el-select>
        </el-form-item>
        <el-form-item label="区域">
          <el-input v-model="searchForm.region" placeholder="请输入区域" clearable />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch">
            <el-icon><Search /></el-icon>搜索
          </el-button>
          <el-button @click="handleReset">重置</el-button>
        </el-form-item>
      </el-form>
    </el-card>
    
    <!-- 操作栏 -->
    <el-card class="table-card">
      <template #header>
        <div class="card-header">
          <span>客户列表</span>
          <el-button type="primary" @click="handleCreate">
            <el-icon><Plus /></el-icon>新建客户
          </el-button>
        </div>
      </template>
      
      <!-- 数据表格 -->
      <el-table
        v-loading="loading"
        :data="tableData"
        stripe
        border
        @selection-change="handleSelectionChange"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column prop="customer_code" label="客户编码" width="120" />
        <el-table-column prop="customer_name" label="客户名称" min-width="180" />
        <el-table-column prop="contact_phone" label="联系电话" width="140" />
        <el-table-column prop="customer_level" label="等级" width="100">
          <template #default="{ row }">
            <el-tag :type="getLevelType(row.customer_level)">
              {{ getLevelText(row.customer_level) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="region" label="区域" width="120" />
        <el-table-column prop="is_active" label="状态" width="80">
          <template #default="{ row }">
            <el-switch
              v-model="row.is_active"
              @change="(val) => handleStatusChange(row, val)"
            />
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="180">
          <template #default="{ row }">
            {{ formatDateTime(row.created_at) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-button type="primary" link @click="handleView(row)">详情</el-button>
            <el-button type="danger" link @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
      
      <!-- 分页 -->
      <div class="pagination">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.per_page"
          :total="pagination.total"
          :page-sizes="[10, 20, 50, 100]"
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="handleSizeChange"
          @current-change="handlePageChange"
        />
      </div>
    </el-card>
    
    <!-- 新建/编辑对话框 -->
    <customer-form-dialog
      v-model="dialogVisible"
      :type="dialogType"
      :data="currentRow"
      @success="handleSearch"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { getCustomerList, deleteCustomer, updateCustomerStatus } from '@/api/customer'
import type { Customer } from '@/types'
import CustomerFormDialog from './components/CustomerFormDialog.vue'

const loading = ref(false)
const tableData = ref<Customer[]>([])
const selectedRows = ref<Customer[]>([])
const dialogVisible = ref(false)
const dialogType = ref<'create' | 'edit'>('create')
const currentRow = ref<Customer | null>(null)

const searchForm = reactive({
  keyword: '',
  customer_level: '',
  region: ''
})

const pagination = reactive({
  page: 1,
  per_page: 20,
  total: 0
})

const fetchData = async () => {
  loading.value = true
  try {
    const res = await getCustomerList({
      ...searchForm,
      page: pagination.page,
      per_page: pagination.per_page
    })
    tableData.value = res.items
    pagination.total = res.meta.total
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  pagination.page = 1
  fetchData()
}

const handleReset = () => {
  searchForm.keyword = ''
  searchForm.customer_level = ''
  searchForm.region = ''
  handleSearch()
}

const handleCreate = () => {
  dialogType.value = 'create'
  currentRow.value = null
  dialogVisible.value = true
}

const handleEdit = (row: Customer) => {
  dialogType.value = 'edit'
  currentRow.value = row
  dialogVisible.value = true
}

const handleView = (row: Customer) => {
  // 跳转到详情页或使用抽屉组件
}

const handleDelete = async (row: Customer) => {
  try {
    await ElMessageBox.confirm('确定删除该客户吗？', '提示', {
      type: 'warning'
    })
    await deleteCustomer(row.id)
    ElMessage.success('删除成功')
    fetchData()
  } catch {
    // 用户取消
  }
}

const handleStatusChange = async (row: Customer, val: boolean) => {
  try {
    await updateCustomerStatus(row.id, val)
    ElMessage.success('状态更新成功')
  } catch {
    row.is_active = !val
  }
}

const handleSelectionChange = (rows: Customer[]) => {
  selectedRows.value = rows
}

const handleSizeChange = (val: number) => {
  pagination.per_page = val
  fetchData()
}

const handlePageChange = (val: number) => {
  pagination.page = val
  fetchData()
}

const getLevelType = (level: string) => {
  const map: Record<string, string> = {
    vip: 'danger',
    regular: 'success',
    new: 'info'
  }
  return map[level] || 'info'
}

const getLevelText = (level: string) => {
  const map: Record<string, string> = {
    vip: 'VIP',
    regular: '普通',
    new: '新客'
  }
  return map[level] || level
}

const formatDateTime = (date: string) => {
  return new Date(date).toLocaleString('zh-CN')
}

onMounted(fetchData)
</script>

<style scoped lang="scss">
.customer-list {
  .search-card {
    margin-bottom: 20px;
  }
  
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  
  .pagination {
    margin-top: 20px;
    display: flex;
    justify-content: flex-end;
  }
}
</style>
```

### 3.4 发货单创建页面

```vue
<!-- src/views/order/OrderCreate.vue -->
<template>
  <div class="order-create">
    <el-page-header title="返回" @back="$router.back()" content="新建发货单" />
    
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="120px"
      class="order-form"
    >
      <!-- 基本信息 -->
      <el-card title="基本信息">
        <el-row :gutter="20">
          <el-col :span="12">
            <el-form-item label="客户" prop="customer_id">
              <customer-select v-model="form.customer_id" @change="onCustomerChange" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="收货地址" prop="address">
              <address-cascader v-model="form.address" />
            </el-form-item>
          </el-col>
        </el-row>
        
        <el-row :gutter="20">
          <el-col :span="12">
            <el-form-item label="详细地址" prop="detail_address">
              <el-input v-model="form.detail_address" placeholder="请输入详细地址" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="联系人" prop="contact_name">
              <el-input v-model="form.contact_name" placeholder="请输入联系人" />
            </el-form-item>
          </el-col>
          <el-col :span="6">
            <el-form-item label="联系电话" prop="contact_phone">
              <el-input v-model="form.contact_phone" placeholder="请输入联系电话" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-card>
      
      <!-- 产品明细 -->
      <el-card title="产品明细" class="mt-20">
        <template #header>
          <div class="card-header">
            <span>产品明细</span>
            <el-button type="primary" @click="addItem">
              <el-icon><Plus /></el-icon>添加产品
            </el-button>
          </div>
        </template>
        
        <el-table :data="form.items" border>
          <el-table-column type="index" label="序号" width="60" />
          <el-table-column label="产品" min-width="200">
            <template #default="{ row, $index }">
              <el-form-item
                :prop="`items.${$index}.product_id`"
                :rules="rules.product_id"
                class="mb-0"
              >
                <product-select v-model="row.product_id" @change="(val) => onProductChange(row, val)" />
              </el-form-item>
            </template>
          </el-table-column>
          <el-table-column label="数量" width="150">
            <template #default="{ row, $index }">
              <el-form-item
                :prop="`items.${$index}.quantity`"
                :rules="rules.quantity"
                class="mb-0"
              >
                <el-input-number v-model="row.quantity" :min="1" :precision="0" />
              </el-form-item>
            </template>
          </el-table-column>
          <el-table-column label="单位重量(kg)" width="120">
            <template #default="{ row }">
              {{ row.unit_weight }}
            </template>
          </el-table-column>
          <el-table-column label="总重量(kg)" width="120">
            <template #default="{ row }">
              {{ calculateItemWeight(row) }}
            </template>
          </el-table-column>
          <el-table-column label="操作" width="100">
            <template #default="{ $index }">
              <el-button type="danger" link @click="removeItem($index)">删除</el-button>
            </template>
          </el-table-column>
        </el-table>
        
        <div class="summary">
          <el-descriptions :column="3" border>
            <el-descriptions-item label="总件数">{{ totalQuantity }}</el-descriptions-item>
            <el-descriptions-item label="总重量">{{ totalWeight }} kg</el-descriptions-item>
            <el-descriptions-item label="总体积">{{ totalVolume }} m³</el-descriptions-item>
          </el-descriptions>
        </div>
      </el-card>
      
      <!-- 其他费用 -->
      <el-card title="其他费用" class="mt-20">
        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item label="包装费">
              <el-input-number v-model="form.packaging_fee" :min="0" :precision="2" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="保险费">
              <el-input-number v-model="form.insurance_fee" :min="0" :precision="2" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="上楼费">
              <el-input-number v-model="form.upstairs_fee" :min="0" :precision="2" />
            </el-form-item>
          </el-col>
        </el-row>
        
        <el-form-item label="备注">
          <el-input
            v-model="form.remark"
            type="textarea"
            :rows="3"
            placeholder="请输入备注信息"
          />
        </el-form-item>
      </el-card>
      
      <!-- 操作按钮 -->
      <div class="actions">
        <el-button @click="$router.back()">取消</el-button>
        <el-button type="primary" @click="handleSubmit">保存</el-button>
        <el-button type="success" @click="handleSubmitAndCalculate">保存并计算运费</el-button>
      </div>
    </el-form>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage } from 'element-plus'
import type { FormInstance, FormRules } from 'element-plus'
import { createOrder } from '@/api/order'
import CustomerSelect from '@/components/business/CustomerSelect.vue'
import ProductSelect from '@/components/business/ProductSelect.vue'
import AddressCascader from '@/components/business/AddressCascader.vue'

const router = useRouter()
const formRef = ref<FormInstance>()

const form = reactive({
  customer_id: '',
  address: [],
  province: '',
  city: '',
  district: '',
  detail_address: '',
  contact_name: '',
  contact_phone: '',
  items: [] as OrderItem[],
  packaging_fee: 0,
  insurance_fee: 0,
  upstairs_fee: 0,
  remark: ''
})

const rules: FormRules = {
  customer_id: [{ required: true, message: '请选择客户', trigger: 'change' }],
  address: [{ required: true, message: '请选择地址', trigger: 'change' }],
  detail_address: [{ required: true, message: '请输入详细地址', trigger: 'blur' }],
  product_id: [{ required: true, message: '请选择产品', trigger: 'change' }],
  quantity: [{ required: true, message: '请输入数量', trigger: 'blur' }]
}

const totalQuantity = computed(() => {
  return form.items.reduce((sum, item) => sum + item.quantity, 0)
})

const totalWeight = computed(() => {
  return form.items.reduce((sum, item) => sum + (item.unit_weight * item.quantity), 0).toFixed(3)
})

const totalVolume = computed(() => {
  return form.items.reduce((sum, item) => sum + (item.unit_volume * item.quantity), 0).toFixed(6)
})

const addItem = () => {
  form.items.push({
    product_id: '',
    product_name: '',
    sku: '',
    quantity: 1,
    unit_weight: 0,
    total_weight: 0,
    unit_volume: 0,
    total_volume: 0
  })
}

const removeItem = (index: number) => {
  form.items.splice(index, 1)
}

const onCustomerChange = (customer: any) => {
  if (customer) {
    form.contact_name = customer.contact_name || ''
    form.contact_phone = customer.contact_phone || ''
  }
}

const onProductChange = (row: any, product: any) => {
  if (product) {
    row.product_name = product.product_name
    row.sku = product.sku
    row.unit_weight = product.unit_weight
    row.unit_volume = product.unit_volume
  }
}

const calculateItemWeight = (row: any) => {
  return (row.unit_weight * row.quantity).toFixed(3)
}

const handleSubmit = async () => {
  if (!formRef.value) return
  
  await formRef.value.validate(async (valid) => {
    if (valid) {
      try {
        const data = {
          ...form,
          province: form.address[0],
          city: form.address[1],
          district: form.address[2] || ''
        }
        await createOrder(data)
        ElMessage.success('保存成功')
        router.push('/order/list')
      } catch (error) {
        console.error(error)
      }
    }
  })
}

const handleSubmitAndCalculate = async () => {
  // 保存后跳转到计算页面
}
</script>

<style scoped lang="scss">
.order-create {
  padding: 20px;
  
  .order-form {
    margin-top: 20px;
  }
  
  .mt-20 {
    margin-top: 20px;
  }
  
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  
  .summary {
    margin-top: 20px;
  }
  
  .actions {
    margin-top: 30px;
    text-align: center;
  }
}
</style>
```

### 3.5 运费计算组件

```vue
<!-- src/views/calculation/CalculationPanel.vue -->
<template>
  <div class="calculation-panel">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>运费计算</span>
          <div>
            <el-button @click="handlePreview">预览计算</el-button>
            <el-button type="primary" @click="handleCalculate">确认计算</el-button>
          </div>
        </div>
      </template>
      
      <div v-if="!order" class="empty-state">
        <el-empty description="请选择发货单进行计算" />
      </div>
      
      <div v-else class="calculation-content">
        <!-- 发货单信息 -->
        <el-descriptions title="发货单信息" :column="4" border>
          <el-descriptions-item label="发货单号">{{ order.order_no }}</el-descriptions-item>
          <el-descriptions-item label="客户">{{ order.customer?.customer_name }}</el-descriptions-item>
          <el-descriptions-item label="目的地">{{ order.province }} {{ order.city }}</el-descriptions-item>
          <el-descriptions-item label="总重量">{{ order.total_weight }} kg</el-descriptions-item>
        </el-descriptions>
        
        <!-- 计费重量计算 -->
        <div class="section">
          <h4>计费重量计算</h4>
          <el-alert
            v-if="result"
            :title="`实际重量: ${result.actual_weight}kg, 体积重量: ${result.volume_weight}kg, 计费重量: ${result.charge_weight}kg`"
            type="info"
            :closable="false"
          />
        </div>
        
        <!-- 匹配规则 -->
        <div class="section">
          <h4>匹配报价规则</h4>
          <el-alert
            v-if="result?.applied_rule"
            :title="`已匹配规则: ${result.applied_rule.rule_name} (${result.applied_rule.rule_code})`"
            type="success"
            :closable="false"
          />
          <el-alert
            v-else-if="result && !result.applied_rule"
            title="未找到匹配的报价规则"
            type="error"
            :closable="false"
          />
        </div>
        
        <!-- 运费明细 -->
        <div class="section" v-if="result?.freight_details">
          <h4>运费明细</h4>
          <el-table :data="freightDetailsData" border>
            <el-table-column prop="label" label="项目" width="200" />
            <el-table-column prop="value" label="数值" />
          </el-table>
        </div>
        
        <!-- 其他费用 -->
        <div class="section" v-if="result?.other_fees?.length">
          <h4>其他费用</h4>
          <el-table :data="result.other_fees" border>
            <el-table-column prop="fee_name" label="费用名称" />
            <el-table-column prop="amount" label="金额">
              <template #default="{ row }">
                ¥{{ row.amount.toFixed(2) }}
              </template>
            </el-table-column>
          </el-table>
        </div>
        
        <!-- 费用汇总 -->
        <div class="section summary" v-if="result">
          <el-descriptions :column="2" border>
            <el-descriptions-item label="运费">¥{{ result.freight_details.final_freight.toFixed(2) }}</el-descriptions-item>
            <el-descriptions-item label="其他费用">¥{{ result.other_fees_total.toFixed(2) }}</el-descriptions-item>
            <el-descriptions-item label="合计" :span="2">
              <span class="total-amount">¥{{ result.total_amount.toFixed(2) }}</span>
            </el-descriptions-item>
          </el-descriptions>
        </div>
      </div>
    </el-card>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { ElMessage } from 'element-plus'
import { calculateFreight, previewCalculation } from '@/api/calculation'
import type { Order, CalculationResult } from '@/types'

const props = defineProps<{
  order: Order | null
}>()

const emit = defineEmits<{
  success: [result: CalculationResult]
}>()

const result = ref<CalculationResult | null>(null)

const freightDetailsData = computed(() => {
  if (!result.value?.freight_details) return []
  const d = result.value.freight_details
  return [
    { label: '首重', value: `${d.first_weight}kg` },
    { label: '首重价格', value: `¥${d.first_price.toFixed(2)}` },
    { label: '续重单位数', value: d.continued_units },
    { label: '续重费用', value: `¥${d.continued_price.toFixed(2)}` },
    { label: '小计', value: `¥${d.subtotal.toFixed(2)}` },
    { label: '最低收费', value: `¥${d.minimum_charge.toFixed(2)}` },
    { label: '最终运费', value: `¥${d.final_freight.toFixed(2)}` }
  ]
})

const handlePreview = async () => {
  if (!props.order) {
    ElMessage.warning('请先选择发货单')
    return
  }
  
  try {
    const res = await previewCalculation({ order_id: props.order.id })
    result.value = res
  } catch (error) {
    console.error(error)
  }
}

const handleCalculate = async () => {
  if (!props.order) {
    ElMessage.warning('请先选择发货单')
    return
  }
  
  try {
    const res = await calculateFreight({ order_id: props.order.id })
    result.value = res
    ElMessage.success('运费计算成功')
    emit('success', res)
  } catch (error) {
    console.error(error)
  }
}
</script>

<style scoped lang="scss">
.calculation-panel {
  .section {
    margin-top: 20px;
    
    h4 {
      margin-bottom: 10px;
      color: #606266;
    }
  }
  
  .summary {
    .total-amount {
      font-size: 24px;
      font-weight: bold;
      color: #f56c6c;
    }
  }
}
</style>
```

---

## 4. 业务组件

### 4.1 客户选择器

```vue
<!-- src/components/business/CustomerSelect.vue -->
<template>
  <el-select
    v-model="selectedValue"
    filterable
    remote
    reserve-keyword
    placeholder="请输入客户名称搜索"
    :remote-method="remoteSearch"
    :loading="loading"
    @change="handleChange"
  >
    <el-option
      v-for="item in options"
      :key="item.id"
      :label="item.customer_name"
      :value="item.id"
    >
      <div class="customer-option">
        <span class="name">{{ item.customer_name }}</span>
        <span class="code">{{ item.customer_code }}</span>
        <el-tag size="small" :type="getLevelType(item.customer_level)">
          {{ getLevelText(item.customer_level) }}
        </el-tag>
      </div>
    </el-option>
  </el-select>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { searchCustomers } from '@/api/customer'
import type { Customer } from '@/types'

const props = defineProps<{
  modelValue: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
  change: [customer: Customer | null]
}>()

const selectedValue = ref(props.modelValue)
const options = ref<Customer[]>([])
const loading = ref(false)

watch(() => props.modelValue, (val) => {
  selectedValue.value = val
})

const remoteSearch = async (query: string) => {
  if (query.length < 2) return
  
  loading.value = true
  try {
    const res = await searchCustomers({ keyword: query })
    options.value = res
  } finally {
    loading.value = false
  }
}

const handleChange = (val: string) => {
  emit('update:modelValue', val)
  const customer = options.value.find(item => item.id === val) || null
  emit('change', customer)
}

const getLevelType = (level: string) => {
  const map: Record<string, string> = {
    vip: 'danger',
    regular: 'success',
    new: 'info'
  }
  return map[level] || 'info'
}

const getLevelText = (level: string) => {
  const map: Record<string, string> = {
    vip: 'VIP',
    regular: '普通',
    new: '新客'
  }
  return map[level] || level
}
</script>

<style scoped lang="scss">
.customer-option {
  display: flex;
  align-items: center;
  gap: 10px;
  
  .name {
    flex: 1;
  }
  
  .code {
    color: #909399;
    font-size: 12px;
  }
}
</style>
```

### 4.2 产品选择器

```vue
<!-- src/components/business/ProductSelect.vue -->
<template>
  <el-select
    v-model="selectedValue"
    filterable
    remote
    reserve-keyword
    placeholder="请输入产品名称搜索"
    :remote-method="remoteSearch"
    :loading="loading"
    @change="handleChange"
  >
    <el-option
      v-for="item in options"
      :key="item.id"
      :label="item.product_name"
      :value="item.id"
    >
      <div class="product-option">
        <span class="name">{{ item.product_name }}</span>
        <span class="code">{{ item.product_code }}</span>
        <span class="weight">{{ item.unit_weight }}kg</span>
      </div>
    </el-option>
  </el-select>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { searchProducts } from '@/api/product'
import type { Product } from '@/types'

const props = defineProps<{
  modelValue: string
}>()

const emit = defineEmits<{
  'update:modelValue': [value: string]
  change: [product: Product | null]
}>()

const selectedValue = ref(props.modelValue)
const options = ref<Product[]>([])
const loading = ref(false)

watch(() => props.modelValue, (val) => {
  selectedValue.value = val
})

const remoteSearch = async (query: string) => {
  if (query.length < 2) return
  
  loading.value = true
  try {
    const res = await searchProducts({ keyword: query })
    options.value = res
  } finally {
    loading.value = false
  }
}

const handleChange = (val: string) => {
  emit('update:modelValue', val)
  const product = options.value.find(item => item.id === val) || null
  emit('change', product)
}
</script>

<style scoped lang="scss">
.product-option {
  display: flex;
  align-items: center;
  gap: 10px;
  
  .name {
    flex: 1;
  }
  
  .code {
    color: #909399;
    font-size: 12px;
  }
  
  .weight {
    color: #67c23a;
    font-size: 12px;
  }
}
</style>
```

---

## 5. 状态管理

### 5.1 认证状态

```typescript
// src/stores/auth.ts
import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import { login as loginApi, getUserInfo } from '@/api/auth'
import { setToken, removeToken, getToken } from '@/utils/storage'
import type { User, LoginForm } from '@/types'

export const useAuthStore = defineStore('auth', () => {
  // State
  const token = ref<string>(getToken() || '')
  const user = ref<User | null>(null)
  
  // Getters
  const isLoggedIn = computed(() => !!token.value)
  const permissions = computed(() => user.value?.permissions || [])
  
  // Actions
  const login = async (form: LoginForm) => {
    const res = await loginApi(form)
    token.value = res.access_token
    setToken(res.access_token)
    user.value = res.user
    return res
  }
  
  const fetchUserInfo = async () => {
    const res = await getUserInfo()
    user.value = res
    return res
  }
  
  const logout = () => {
    token.value = ''
    user.value = null
    removeToken()
  }
  
  const hasPermission = (permission: string) => {
    return permissions.value.includes(permission)
  }
  
  return {
    token,
    user,
    isLoggedIn,
    permissions,
    login,
    fetchUserInfo,
    logout,
    hasPermission
  }
})
```

### 5.2 应用状态

```typescript
// src/stores/app.ts
import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useAppStore = defineStore('app', () => {
  // State
  const sidebarCollapsed = ref(false)
  const showTagsView = ref(true)
  const theme = ref('light')
  
  // Actions
  const toggleSidebar = () => {
    sidebarCollapsed.value = !sidebarCollapsed.value
  }
  
  const setTheme = (newTheme: string) => {
    theme.value = newTheme
    document.documentElement.setAttribute('data-theme', newTheme)
  }
  
  return {
    sidebarCollapsed,
    showTagsView,
    theme,
    toggleSidebar,
    setTheme
  }
})
```

---

## 6. 路由配置

```typescript
// src/router/index.ts
import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import MainLayout from '@/layouts/MainLayout.vue'

const routes = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/login/index.vue'),
    meta: { public: true }
  },
  {
    path: '/',
    component: MainLayout,
    redirect: '/dashboard',
    children: [
      {
        path: 'dashboard',
        name: 'Dashboard',
        component: () => import('@/views/dashboard/index.vue'),
        meta: { title: '首页', icon: 'HomeFilled' }
      },
      {
        path: 'customer',
        name: 'Customer',
        redirect: '/customer/list',
        meta: { title: '客户管理', icon: 'UserFilled' },
        children: [
          {
            path: 'list',
            name: 'CustomerList',
            component: () => import('@/views/customer/CustomerList.vue'),
            meta: { title: '客户列表', permission: 'customer:read' }
          },
          {
            path: 'address',
            name: 'CustomerAddress',
            component: () => import('@/views/customer/AddressList.vue'),
            meta: { title: '地址管理', permission: 'customer:read' }
          }
        ]
      },
      {
        path: 'product',
        name: 'Product',
        component: () => import('@/views/product/ProductList.vue'),
        meta: { title: '产品管理', icon: 'Box', permission: 'product:read' }
      },
      {
        path: 'order',
        name: 'Order',
        redirect: '/order/list',
        meta: { title: '发货单管理', icon: 'Document' },
        children: [
          {
            path: 'list',
            name: 'OrderList',
            component: () => import('@/views/order/OrderList.vue'),
            meta: { title: '发货单列表', permission: 'order:read' }
          },
          {
            path: 'create',
            name: 'OrderCreate',
            component: () => import('@/views/order/OrderCreate.vue'),
            meta: { title: '新建发货单', permission: 'order:create' }
          },
          {
            path: 'detail/:id',
            name: 'OrderDetail',
            component: () => import('@/views/order/OrderDetail.vue'),
            meta: { title: '发货单详情', hidden: true }
          }
        ]
      },
      {
        path: 'rule',
        name: 'Rule',
        component: () => import('@/views/rule/RuleList.vue'),
        meta: { title: '报价规则', icon: 'PriceTag', permission: 'rule:read' }
      },
      {
        path: 'quotation',
        name: 'Quotation',
        component: () => import('@/views/quotation/QuotationList.vue'),
        meta: { title: '报价单管理', icon: 'Money', permission: 'quotation:read' }
      },
      {
        path: 'report',
        name: 'Report',
        component: () => import('@/views/report/ReportList.vue'),
        meta: { title: '报表统计', icon: 'TrendCharts', permission: 'report:read' }
      },
      {
        path: 'system',
        name: 'System',
        redirect: '/system/user',
        meta: { title: '系统管理', icon: 'Setting' },
        children: [
          {
            path: 'user',
            name: 'UserManagement',
            component: () => import('@/views/system/UserList.vue'),
            meta: { title: '用户管理', permission: 'user:read' }
          },
          {
            path: 'log',
            name: 'OperationLog',
            component: () => import('@/views/system/OperationLog.vue'),
            meta: { title: '操作日志', permission: 'log:read' }
          }
        ]
      }
    ]
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'NotFound',
    component: () => import('@/views/error/404.vue')
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior() {
    return { top: 0 }
  }
})

// 路由守卫
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  
  // 公开页面直接放行
  if (to.meta.public) {
    next()
    return
  }
  
  // 检查登录状态
  if (!authStore.isLoggedIn) {
    next('/login')
    return
  }
  
  // 获取用户信息
  if (!authStore.user) {
    try {
      await authStore.fetchUserInfo()
    } catch {
      authStore.logout()
      next('/login')
      return
    }
  }
  
  // 检查权限
  const requiredPermission = to.meta.permission as string
  if (requiredPermission && !authStore.hasPermission(requiredPermission)) {
    next('/403')
    return
  }
  
  next()
})

export default router
```

---

## 7. 环境配置

```bash
# .env.development
VITE_APP_TITLE=运费计算系统
VITE_API_BASE_URL=http://localhost:8000/api/v1
VITE_UPLOAD_URL=http://localhost:8000/api/v1/upload
```

```bash
# .env.production
VITE_APP_TITLE=运费计算系统
VITE_API_BASE_URL=/api/v1
VITE_UPLOAD_URL=/api/v1/upload
```

---

**文档结束**
