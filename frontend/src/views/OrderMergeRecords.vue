<template>
  <div class="order-merge-records-page">
    <el-card class="page-header" shadow="never">
      <template #header>
        <div class="header-content">
          <div>
            <h2 class="page-title">合并计费记录</h2>
            <p class="page-subtitle">查看和管理已合并的计费组</p>
          </div>
          <el-button @click="handleExport">
            <el-icon><Download /></el-icon>导出Excel
          </el-button>
          <el-button type="primary" @click="goToMerge">
            <el-icon><Plus /></el-icon>
            新建合并
          </el-button>
        </div>
      </template>
    </el-card>

    <el-card class="filter-card" shadow="never">
      <el-form :inline="true" :model="filterForm" class="filter-form">
        <el-form-item label="客户">
          <el-select
            v-model="filterForm.customer_id"
            placeholder="请选择客户"
            clearable
            filterable
            style="width: 200px"
            @change="handleSearch"
          >
            <el-option
              v-for="customer in customers"
              :key="customer.id"
              :label="customer.customer_name"
              :value="customer.id"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="关键词">
          <el-input
            v-model="filterForm.keyword"
            placeholder="合并单号/客户名称"
            clearable
            style="width: 200px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>

        <el-form-item label="状态">
          <el-select
            v-model="filterForm.status"
            placeholder="全部状态"
            clearable
            style="width: 140px"
            @change="handleSearch"
          >
            <el-option label="待确认" value="pending" />
            <el-option label="已确认" value="confirmed" />
            <el-option label="已开票" value="invoiced" />
          </el-select>
        </el-form-item>

        <el-form-item>
          <el-button type="primary" @click="handleSearch">
            <el-icon><Search /></el-icon>查询
          </el-button>
          <el-button @click="resetFilter">
            <el-icon><Refresh /></el-icon>重置
          </el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card shadow="never" v-loading="loading">
      <el-table :data="mergeGroups" border>
        <el-table-column prop="merge_no" label="合并单号" min-width="160" />
        <el-table-column prop="customer_name" label="客户名称" min-width="140" />
        <el-table-column label="包含订单" width="100" align="center">
          <template #default="{ row }">
            <el-button type="primary" link @click="showDetail(row)">
              {{ row.items?.length || 0 }} 单
            </el-button>
          </template>
        </el-table-column>
        <el-table-column prop="total_weight" label="总重量" width="110" align="right">
          <template #default="{ row }">
            {{ row.total_weight || 0 }} kg
          </template>
        </el-table-column>
        <el-table-column prop="freight_amount" label="运费" width="110" align="right">
          <template #default="{ row }">
            ¥ {{ formatMoney(row.freight_amount) }}
          </template>
        </el-table-column>
        <el-table-column prop="total_amount" label="合计金额" width="120" align="right">
          <template #default="{ row }">
            <span style="color: #f56c6c; font-weight: 600;">
              ¥ {{ formatMoney(row.total_amount) }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="100">
          <template #default="{ row }">
            <el-tag :type="getStatusType(row.status)">
              {{ getStatusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="创建时间" width="160">
          <template #default="{ row }">
            {{ row.created_at ? formatDateTime(row.created_at) : '-' }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="180" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="showDetail(row)">
              详情
            </el-button>
            <el-button type="primary" link size="small" @click="viewQuotation(row)">
              报价单
            </el-button>
            <el-button
              v-if="row.status !== 'invoiced'"
              type="danger"
              link
              size="small"
              @click="cancelMerge(row)"
            >
              取消
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <div class="pagination-wrapper">
        <el-pagination
          v-model:current-page="pagination.page"
          v-model:page-size="pagination.pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="pagination.total"
          layout="total, sizes, prev, pager, next"
          @size-change="handleSizeChange"
          @current-change="handlePageChange"
        />
      </div>
    </el-card>

    <!-- 详情弹窗 -->
    <el-dialog
      v-model="detailVisible"
      title="合并计费详情"
      width="700px"
    >
      <div v-if="currentGroup" class="detail-content">
        <div class="detail-section">
          <h4>基本信息</h4>
          <div class="detail-row">
            <span>合并单号</span>
            <span>{{ currentGroup.merge_no }}</span>
          </div>
          <div class="detail-row">
            <span>客户</span>
            <span>{{ currentGroup.customer_name }}</span>
          </div>
          <div class="detail-row">
            <span>合并地址</span>
            <span>{{ getFullAddress(currentGroup) }}</span>
          </div>
          <div class="detail-row">
            <span>创建时间</span>
            <span>{{ currentGroup.created_at ? formatDateTime(currentGroup.created_at) : '-' }}</span>
          </div>
        </div>

        <el-divider />

        <div class="detail-section">
          <h4>包含的原始发货单</h4>
          <el-table :data="currentGroup.items" border size="small">
            <el-table-column label="发货单号" min-width="140">
              <template #default="{ row }">
                {{ formatOrderNo(row.order_no) }}
              </template>
            </el-table-column>
            <el-table-column prop="department_name" label="部门" width="120" />
            <el-table-column prop="weight" label="重量" width="100" align="right" />
            <el-table-column prop="quantity" label="件数" width="80" align="right" />
          </el-table>
        </div>

        <el-divider />

        <div class="detail-section">
          <h4>计费信息</h4>
          <div class="detail-row">
            <span>运费</span>
            <span>¥ {{ formatMoney(currentGroup.freight_amount) }}</span>
          </div>
          <div class="detail-row">
            <span>其他费用</span>
            <span>¥ {{ formatMoney(currentGroup.other_fees_total) }}</span>
          </div>
          <div class="detail-row total">
            <span>合计金额</span>
            <span>¥ {{ formatMoney(currentGroup.total_amount) }}</span>
          </div>
        </div>
      </div>

      <template #footer>
        <el-button @click="detailVisible = false">关闭</el-button>
        <el-button
          v-if="currentGroup?.status !== 'invoiced'"
          type="danger"
          @click="cancelMerge(currentGroup); detailVisible = false"
        >
          取消合并
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, onActivated } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh, Plus, Download } from '@element-plus/icons-vue'
import axios from 'axios'
import { exportToExcel } from '../utils/excelExport.js'
import { formatOrderNo } from '../utils/orderNo.js'
import { fetchMergeGroups, cancelMergeGroup } from '../composables/useOrderMerge.js'

const router = useRouter()

const loading = ref(false)
const detailVisible = ref(false)
const currentGroup = ref(null)

const customers = ref([])
const mergeGroups = ref([])

const filterForm = reactive({
  customer_id: '',
  keyword: '',
  status: '',
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0,
})

// 获取客户列表
const fetchCustomers = async () => {
  try {
    const response = await axios.get('/api/customers', { params: { per_page: 1000 } })
    if (response.data?.success) {
      customers.value = response.data.data?.data || response.data.data || []
    }
  } catch (error) {
    console.error('获取客户列表失败:', error)
    const stored = localStorage.getItem('customers')
    if (stored) {
      customers.value = JSON.parse(stored)
    }
  }
}

// 加载合并组
const loadMergeGroups = async () => {
  loading.value = true
  try {
    const params = {
      customer_id: filterForm.customer_id,
      keyword: filterForm.keyword,
      status: filterForm.status,
      page: pagination.page,
      per_page: pagination.pageSize,
    }

    const response = await axios.get('/api/order-merge-groups', { params })
    if (response.data?.success) {
      const data = response.data.data
      mergeGroups.value = Array.isArray(data.data) ? data.data : []
      pagination.total = data.total || 0
    }
  } catch (error) {
    console.error('获取合并计费记录失败:', error)
    mergeGroups.value = await fetchMergeGroups(filterForm)
    pagination.total = mergeGroups.value.length
  } finally {
    loading.value = false
  }
}

// 搜索
const handleSearch = () => {
  pagination.page = 1
  loadMergeGroups()
}

// 重置
const resetFilter = () => {
  filterForm.customer_id = ''
  filterForm.keyword = ''
  filterForm.status = ''
  pagination.page = 1
  loadMergeGroups()
}

// 导出合并记录
const handleExport = () => {
  const columns = [
    { key: 'merge_no', label: '合并单号', width: 22 },
    { key: 'customer_name', label: '客户名称', width: 18 },
    { key: 'items_count', label: '包含订单', width: 12, formatter: (_, row) => row.items?.length || 0 },
    { key: 'total_weight', label: '总重量(kg)', width: 14, formatter: v => v || 0 },
    { key: 'freight_amount', label: '运费(元)', width: 14, formatter: v => formatMoney(v) },
    { key: 'total_amount', label: '合计金额(元)', width: 16, formatter: v => formatMoney(v) },
    { key: 'status', label: '状态', width: 12, formatter: v => getStatusText(v) },
    { key: 'created_at', label: '创建时间', width: 20, formatter: v => v ? formatDateTime(v) : '-' },
  ]
  const now = new Date()
  const dateStr = `${now.getFullYear()}${String(now.getMonth() + 1).padStart(2, '0')}${String(now.getDate()).padStart(2, '0')}`
  exportToExcel(mergeGroups.value, columns, `合并计费记录_${dateStr}`)
}

// 分页
const handleSizeChange = (size) => {
  pagination.pageSize = size
  pagination.page = 1
  loadMergeGroups()
}

const handlePageChange = (page) => {
  pagination.page = page
  loadMergeGroups()
}

// 显示详情
const showDetail = (row) => {
  currentGroup.value = row
  detailVisible.value = true
}

// 查看报价单
const viewQuotation = (row) => {
  if (row.quotation_id) {
    router.push({ path: '/quotation-list', query: { id: row.quotation_id } })
  } else {
    ElMessage.warning('该合并组尚未生成报价单')
  }
}

// 取消合并
const cancelMerge = (row) => {
  ElMessageBox.confirm(
    `确定取消合并单号 ${row.merge_no} 吗？取消后原始发货单将恢复为未合并状态。`,
    '取消合并',
    {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning',
    }
  ).then(async () => {
    const success = await cancelMergeGroup(row.id)
    if (success) {
      ElMessage.success('取消合并成功')
      loadMergeGroups()
    } else {
      ElMessage.error('取消合并失败')
    }
  }).catch(() => {})
}

// 跳转新建合并
const goToMerge = () => {
  router.push('/order-merge')
}

// 状态样式
const getStatusType = (status) => {
  const map = {
    pending: 'warning',
    confirmed: 'success',
    invoiced: 'info',
  }
  return map[status] || 'info'
}

const getStatusText = (status) => {
  const map = {
    pending: '待确认',
    confirmed: '已确认',
    invoiced: '已开票',
  }
  return map[status] || status
}

// 获取完整地址
const getFullAddress = (row) => {
  if (!row) return '-'
  const parts = []
  if (row.province) parts.push(row.province)
  if (row.city) parts.push(row.city)
  if (row.district) parts.push(row.district)
  if (row.detail_address) parts.push(row.detail_address)
  return parts.join('') || '-'
}

// 格式化金额
const formatMoney = (value) => {
  if (value === undefined || value === null) return '0.00'
  return parseFloat(value).toFixed(2)
}

// 格式化日期时间（使用原生 Date 方法，避免 dayjs 构建问题）
// 后端返回的字符串带 Z 后缀（UTC），直接用本地时区方法会因时区偏移导致时间错位
// （如 UTC+8 下 13:54:34 会显示成 21:54:34），因此使用 getUTC* 系列方法保持与原值一致
const formatDateTime = (value) => {
  if (!value) return '-'
  const d = new Date(value)
  if (isNaN(d.getTime())) return '-'
  const pad = (n) => String(n).padStart(2, '0')
  return `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())} ${pad(d.getUTCHours())}:${pad(d.getUTCMinutes())}:${pad(d.getUTCSeconds())}`
}

onMounted(() => {
  fetchCustomers()
  loadMergeGroups()
})

// keep-alive 缓存页面：每次进入时刷新合并记录
onActivated(() => {
  loadMergeGroups()
})
</script>

<style scoped>
.order-merge-records-page {
  padding: 20px;
}

.page-header {
  margin-bottom: 20px;
}

.page-header .header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.page-title {
  margin: 0;
  font-size: 18px;
  font-weight: 600;
}

.page-subtitle {
  margin: 8px 0 0;
  color: #909399;
  font-size: 13px;
}

.filter-card {
  margin-bottom: 20px;
}

.pagination-wrapper {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}

.detail-content {
  padding: 0 8px;
}

.detail-section {
  margin-bottom: 16px;
}

.detail-section h4 {
  margin: 0 0 12px;
  font-size: 14px;
  color: #303133;
}

.detail-row {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  border-bottom: 1px solid #f0f0f0;
  font-size: 14px;
  color: #606266;
}

.detail-row:last-child {
  border-bottom: none;
}

.detail-row.total {
  font-size: 16px;
  font-weight: 600;
  color: #f56c6c;
  border-top: 2px solid #e4e7ed;
  margin-top: 8px;
}

.detail-row.total span:last-child {
  color: #f56c6c;
}
</style>
