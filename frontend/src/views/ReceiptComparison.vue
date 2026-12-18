<template>
  <div class="receipt-comparison-page">
    <el-card class="page-header" shadow="never">
      <template #header>
        <div class="header-content">
          <div>
            <h2 class="page-title">回执单对比</h2>
            <p class="page-subtitle">核对发货单回执信息，统计交付及时率</p>
          </div>
        </div>
      </template>
    </el-card>

    <!-- 筛选区域 -->
    <el-card class="search-card filter-card" shadow="never">
      <div class="search-bar">
        <div class="search-row">
          <el-form :inline="true" :model="filterForm" class="filter-form">
            <el-form-item label="发货日期">
              <el-date-picker
                v-model="filterForm.date_range"
                type="daterange"
                range-separator="至"
                start-placeholder="开始日期"
                end-placeholder="结束日期"
                value-format="YYYY-MM-DD"
                @change="handleSearch"
              />
            </el-form-item>
            <el-form-item label="收货单位">
              <el-input
                v-model="filterForm.customer_name"
                placeholder="客户名称"
                clearable
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="运输单号">
              <el-input
                v-model="filterForm.transport_no"
                placeholder="运输单号"
                clearable
                @keyup.enter="handleSearch"
              />
            </el-form-item>
          </el-form>
        </div>

        <div class="search-row">
          <el-form :inline="true" :model="filterForm" class="filter-form">
            <el-form-item label="收货日期">
              <el-date-picker
                v-model="filterForm.receipt_date_range"
                type="daterange"
                range-separator="至"
                start-placeholder="开始日期"
                end-placeholder="结束日期"
                value-format="YYYY-MM-DD"
                @change="handleSearch"
              />
            </el-form-item>
            <el-form-item label="运期" class="range-item">
              <el-input-number
                v-model="filterForm.transport_cycle_from"
                placeholder="最小"
                :min="0"
                :controls="false"
                @change="handleSearch"
              />
              <span class="range-separator">-</span>
              <el-input-number
                v-model="filterForm.transport_cycle_to"
                placeholder="最大"
                :min="0"
                :controls="false"
                @change="handleSearch"
              />
            </el-form-item>
            <el-form-item label="是否及时">
              <el-select v-model="filterForm.is_on_time" placeholder="全部" clearable @change="handleSearch">
                <el-option label="是" :value="true" />
                <el-option label="否" :value="false" />
              </el-select>
            </el-form-item>
            <el-form-item label="是否货损">
              <el-select v-model="filterForm.is_damaged" placeholder="全部" clearable @change="handleSearch">
                <el-option label="是" :value="true" />
                <el-option label="否" :value="false" />
              </el-select>
            </el-form-item>
            <el-form-item label="是否有回执">
              <el-select v-model="filterForm.has_receipt" placeholder="全部" clearable @change="handleSearch">
                <el-option label="是" :value="true" />
                <el-option label="否" :value="false" />
              </el-select>
            </el-form-item>
          </el-form>
        </div>

        <div class="search-row">
          <el-form :inline="true" :model="filterForm" class="filter-form">
            <el-form-item label="及时率(%)" class="range-item">
              <el-input-number
                v-model="filterForm.on_time_rate_from"
                placeholder="最小"
                :min="0"
                :controls="false"
                @change="handleSearch"
              />
              <span class="range-separator">-</span>
              <el-input-number
                v-model="filterForm.on_time_rate_to"
                placeholder="最大"
                :min="0"
                :controls="false"
                @change="handleSearch"
              />
            </el-form-item>
            <el-form-item label="备注">
              <el-input
                v-model="filterForm.remark"
                placeholder="备注关键词"
                clearable
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="回执时间">
              <el-date-picker
                v-model="filterForm.receipt_time_range"
                type="datetimerange"
                range-separator="至"
                start-placeholder="开始时间"
                end-placeholder="结束时间"
                value-format="YYYY-MM-DD HH:mm:ss"
                @change="handleSearch"
              />
            </el-form-item>
          </el-form>
        </div>

        <div class="search-row">
          <el-form :inline="true" :model="filterForm" class="filter-form">
            <el-form-item label="地址" class="address-item">
              <el-cascader
                v-model="filterForm.region"
                :options="regionOptions"
                :props="{ value: 'code', label: 'name', children: 'children', checkStrictly: true }"
                placeholder="省/市/区"
                clearable
                @change="handleRegionChange"
              />
              <el-input
                v-model="filterForm.address_keyword"
                placeholder="详细地址关键词"
                clearable
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item class="search-btns">
              <el-button type="primary" @click="handleSearch">
                <el-icon><Search /></el-icon>查询
              </el-button>
              <el-button @click="resetFilter">
                <el-icon><Refresh /></el-icon>重置
              </el-button>
            </el-form-item>
          </el-form>
        </div>
      </div>
    </el-card>

    <!-- 数据表格 -->
    <el-card shadow="never" v-loading="loading">
      <template #header>
        <div class="card-header">
          <span>回执单对比列表</span>
          <div class="header-actions">
            <el-button size="small" @click="handleExport">
              <el-icon><Download /></el-icon>导出Excel
            </el-button>
            <el-tag type="info">共 {{ total }} 条</el-tag>
          </div>
        </div>
      </template>

      <el-table :data="tableData" border stripe height="600">
        <el-table-column prop="delivery_date" label="日期" width="110" />
        <el-table-column prop="customer_name" label="收货单位" min-width="140" show-overflow-tooltip />
        <el-table-column prop="charge_weight" label="重量(kg)" width="100" align="right" />
        <el-table-column prop="transport_no" label="运输单号" min-width="130">
          <template #default="{ row }">
            <el-input v-if="isEditing(row)" v-model="editForm.transport_no" size="small" />
            <span v-else>{{ row.transport_no || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="receipt_date" label="收货日期" width="130">
          <template #default="{ row }">
            <el-date-picker
              v-if="isEditing(row)"
              v-model="editForm.receipt_date"
              type="date"
              value-format="YYYY-MM-DD"
              size="small"
              style="width: 100%"
              @change="handleReceiptDateChange"
            />
            <span v-else>{{ row.receipt_date || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="transport_cycle_days" label="运期(天)" width="90" align="center" />
        <el-table-column prop="is_on_time" label="是否及时" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-if="isEditing(row)"
              v-model="editForm.is_on_time"
              active-text="是"
              inactive-text="否"
              inline-prompt
              size="small"
            />
            <el-tag v-else :type="row.is_on_time ? 'success' : 'danger'" size="small">
              {{ row.is_on_time ? '是' : '否' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="is_damaged" label="是否货损" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-if="isEditing(row)"
              v-model="editForm.is_damaged"
              active-text="是"
              inactive-text="否"
              inline-prompt
              size="small"
            />
            <el-tag v-else :type="row.is_damaged ? 'danger' : 'success'" size="small">
              {{ row.is_damaged ? '是' : '否' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="has_receipt" label="是否有回执" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-if="isEditing(row)"
              v-model="editForm.has_receipt"
              active-text="是"
              inactive-text="否"
              inline-prompt
              size="small"
            />
            <el-tag v-else :type="row.has_receipt ? 'success' : 'info'" size="small">
              {{ row.has_receipt ? '是' : '否' }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="on_time_rate" label="顾客交付及时率" width="130" align="right">
          <template #default="{ row }">
            <span v-if="row.on_time_rate !== null" :class="row.on_time_rate >= 100 ? 'rate-on-time' : 'rate-late'">
              {{ row.on_time_rate }}%
            </span>
            <span v-else>-</span>
          </template>
        </el-table-column>
        <el-table-column prop="not_on_time_reason" label="不及时原因" min-width="140">
          <template #default="{ row }">
            <el-input v-if="isEditing(row)" v-model="editForm.not_on_time_reason" size="small" />
            <span v-else>{{ row.not_on_time_reason || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="remark" label="备注" min-width="120">
          <template #default="{ row }">
            <el-input v-if="isEditing(row)" v-model="editForm.remark" size="small" />
            <span v-else>{{ row.remark || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="receipt_time" label="回执时间" width="150">
          <template #default="{ row }">
            <el-date-picker
              v-if="isEditing(row)"
              v-model="editForm.receipt_time"
              type="datetime"
              value-format="YYYY-MM-DD HH:mm:ss"
              size="small"
              style="width: 100%"
            />
            <span v-else>{{ row.receipt_time || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column label="地址" min-width="180" show-overflow-tooltip>
          <template #default="{ row }">
            {{ row.address || '-' }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120" fixed="right">
          <template #default="{ row }">
            <template v-if="isEditing(row)">
              <el-button type="primary" link size="small" @click="handleSave(row)">保存</el-button>
              <el-button link size="small" @click="handleCancel">取消</el-button>
            </template>
            <template v-else>
              <el-button type="primary" link size="small" @click="handleEdit(row)">编辑</el-button>
            </template>
          </template>
        </el-table-column>
      </el-table>

      <div class="pagination-wrapper">
        <el-pagination
          v-model:current-page="currentPage"
          v-model:page-size="pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="total"
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Search, Refresh, Download } from '@element-plus/icons-vue'
import dayjs from 'dayjs'
import { exportToExcel } from '@/utils/excelExport.js'
import { getReceiptComparisons, updateReceiptComparison } from '@/composables/useReceiptComparison'
import { getRegionTree } from '@/composables/useRegionSelect'

const loading = ref(false)
const tableData = ref([])
const total = ref(0)
const currentPage = ref(1)
const pageSize = ref(20)
const editingId = ref(null)
const editForm = reactive({})
const regionOptions = ref([])

const filterForm = reactive({
  date_range: [],
  customer_name: '',
  transport_no: '',
  receipt_date_range: [],
  transport_cycle_from: undefined,
  transport_cycle_to: undefined,
  is_on_time: undefined,
  is_damaged: undefined,
  has_receipt: undefined,
  on_time_rate_from: undefined,
  on_time_rate_to: undefined,
  remark: '',
  receipt_time_range: [],
  region: [],
  address_keyword: '',
})

const fetchData = async () => {
  loading.value = true
  try {
    const params = {
      page: currentPage.value,
      per_page: pageSize.value,
      customer_name: filterForm.customer_name || undefined,
      transport_no: filterForm.transport_no || undefined,
      transport_cycle_from: filterForm.transport_cycle_from || undefined,
      transport_cycle_to: filterForm.transport_cycle_to || undefined,
      is_on_time: filterForm.is_on_time !== undefined ? (filterForm.is_on_time ? 1 : 0) : undefined,
      is_damaged: filterForm.is_damaged !== undefined ? (filterForm.is_damaged ? 1 : 0) : undefined,
      has_receipt: filterForm.has_receipt !== undefined ? (filterForm.has_receipt ? 1 : 0) : undefined,
      on_time_rate_from: filterForm.on_time_rate_from || undefined,
      on_time_rate_to: filterForm.on_time_rate_to || undefined,
      remark: filterForm.remark || undefined,
      address_keyword: filterForm.address_keyword || undefined,
    }

    if (filterForm.date_range && filterForm.date_range.length === 2) {
      params.date_from = filterForm.date_range[0]
      params.date_to = filterForm.date_range[1]
    }

    if (filterForm.receipt_date_range && filterForm.receipt_date_range.length === 2) {
      params.receipt_date_from = filterForm.receipt_date_range[0]
      params.receipt_date_to = filterForm.receipt_date_range[1]
    }

    if (filterForm.receipt_time_range && filterForm.receipt_time_range.length === 2) {
      params.receipt_time_from = filterForm.receipt_time_range[0]
      params.receipt_time_to = filterForm.receipt_time_range[1]
    }

    if (filterForm.region && filterForm.region.length > 0) {
      params.province_code = filterForm.region[0] || undefined
      params.city_code = filterForm.region[1] || undefined
      params.district_code = filterForm.region[2] || undefined
    }

    Object.keys(params).forEach(key => {
      if (params[key] === undefined || params[key] === '') {
        delete params[key]
      }
    })

    const result = await getReceiptComparisons(params)
    tableData.value = result.data || []
    total.value = result.total || 0
  } catch (error) {
    console.error('获取回执单对比列表失败:', error)
    ElMessage.error('获取列表失败: ' + (error.response?.data?.message || error.message))
    tableData.value = []
    total.value = 0
  } finally {
    loading.value = false
  }
}

const handleSearch = () => {
  currentPage.value = 1
  fetchData()
}

const handleSizeChange = (size) => {
  pageSize.value = size
  fetchData()
}

const handleCurrentChange = (page) => {
  currentPage.value = page
  fetchData()
}

const resetFilter = () => {
  Object.keys(filterForm).forEach(key => {
    if (Array.isArray(filterForm[key])) {
      filterForm[key] = []
    } else {
      filterForm[key] = undefined
    }
  })
  filterForm.customer_name = ''
  filterForm.transport_no = ''
  filterForm.remark = ''
  filterForm.address_keyword = ''
  currentPage.value = 1
  fetchData()
}

// 导出回执单对比
const handleExport = () => {
  const columns = [
    { key: 'delivery_date', label: '发货日期', width: 14 },
    { key: 'customer_name', label: '收货单位', width: 18 },
    { key: 'charge_weight', label: '重量(kg)', width: 12, formatter: v => v || 0 },
    { key: 'transport_no', label: '运输单号', width: 18 },
    { key: 'receipt_date', label: '收货日期', width: 14 },
    { key: 'transport_cycle_days', label: '运期(天)', width: 12 },
    { key: 'is_on_time', label: '是否及时', width: 12, formatter: v => v ? '是' : '否' },
    { key: 'is_damaged', label: '是否货损', width: 12, formatter: v => v ? '是' : '否' },
    { key: 'has_receipt', label: '是否有回执', width: 14, formatter: v => v ? '是' : '否' },
    { key: 'on_time_rate', label: '顾客交付及时率(%)', width: 18, formatter: v => v !== null ? `${v}%` : '-' },
    { key: 'not_on_time_reason', label: '不及时原因', width: 20 },
    { key: 'remark', label: '备注', width: 18 },
    { key: 'receipt_time', label: '回执时间', width: 18 },
    { key: 'address', label: '地址', width: 30 },
  ]
  exportToExcel(tableData.value, columns, `回执单对比_${dayjs().format('YYYYMMDD')}`)
}

const handleRegionChange = () => {
  handleSearch()
}

const isEditing = (row) => editingId.value === row.id

const handleEdit = (row) => {
  editingId.value = row.id
  Object.assign(editForm, {
    transport_no: row.transport_no || '',
    receipt_date: row.receipt_date || null,
    receipt_time: row.receipt_time || null,
    is_on_time: !!row.is_on_time,
    is_damaged: !!row.is_damaged,
    has_receipt: !!row.has_receipt,
    not_on_time_reason: row.not_on_time_reason || '',
    remark: row.remark || '',
  })
}

const handleCancel = () => {
  editingId.value = null
}

const handleReceiptDateChange = () => {
  // 如果收货日期和发货日期都存在，自动计算是否及时
  const row = tableData.value.find(item => item.id === editingId.value)
  if (row && editForm.receipt_date && row.delivery_date && row.transport_cycle_days) {
    const delivery = new Date(row.delivery_date)
    const receipt = new Date(editForm.receipt_date)
    const diffTime = receipt - delivery
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24))
    editForm.is_on_time = diffDays <= row.transport_cycle_days
  }
}

const handleSave = async (row) => {
  try {
    const data = {
      transport_no: editForm.transport_no || null,
      receipt_date: editForm.receipt_date || null,
      receipt_time: editForm.receipt_time || null,
      is_on_time: editForm.is_on_time,
      is_damaged: editForm.is_damaged,
      has_receipt: editForm.has_receipt,
      not_on_time_reason: editForm.not_on_time_reason || null,
      remark: editForm.remark || null,
    }

    await updateReceiptComparison(row.id, data)
    ElMessage.success('保存成功')
    editingId.value = null
    fetchData()
  } catch (error) {
    console.error('保存回执信息失败:', error)
    ElMessage.error('保存失败: ' + (error.response?.data?.message || error.message))
  }
}

onMounted(() => {
  fetchData()
  loadRegions()
})

const loadRegions = async () => {
  try {
    regionOptions.value = await getRegionTree()
  } catch (error) {
    console.error('加载地区数据失败:', error)
  }
}
</script>

<style scoped lang="scss">
.receipt-comparison-page {
  .page-header {
    margin-bottom: 16px;

    .header-content {
      display: flex;
      justify-content: space-between;
      align-items: center;
    }

    .page-title {
      margin: 0 0 8px 0;
      font-size: 18px;
      font-weight: 600;
    }

    .page-subtitle {
      margin: 0;
      font-size: 13px;
      color: #909399;
    }
  }

  .filter-card {
    margin-bottom: 16px;

    :deep(.el-card__body) {
      padding: 20px;
    }
  }

  .search-bar {
    display: flex;
    flex-direction: column;
    gap: 16px;
  }

  .search-bar .search-row {
    display: flex;
    align-items: flex-start;
    padding-bottom: 16px;
    border-bottom: 1px dashed #e4e7ed;
  }

  .search-bar .search-row:last-child {
    padding-bottom: 0;
    border-bottom: none;
  }

  .search-bar .filter-form {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 16px;
    width: 100%;
  }

  .search-bar .filter-form :deep(.el-form-item) {
    margin: 0;
    flex: 0 0 calc(25% - 12px);
    min-width: 220px;
  }

  .search-bar .filter-form :deep(.el-form-item__label) {
    padding-right: 8px;
    font-size: 13px;
    color: #606266;
    font-weight: 500;
  }

  .search-bar .filter-form :deep(.el-input),
  .search-bar .filter-form :deep(.el-select),
  .search-bar .filter-form :deep(.el-cascader),
  .search-bar .filter-form :deep(.el-date-editor),
  .search-bar .filter-form :deep(.el-input-number) {
    width: 100% !important;
  }

  .search-bar .filter-form :deep(.el-form-item.range-item .el-form-item__content) {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .search-bar .filter-form :deep(.el-form-item.range-item .el-input-number) {
    flex: 1;
    width: auto !important;
  }

  .search-bar .filter-form :deep(.el-form-item.range-item .range-separator) {
    color: #606266;
    font-weight: 500;
  }

  .search-bar .filter-form :deep(.el-form-item.address-item) {
    flex: 1 1 calc(50% - 8px);
    min-width: 360px;
  }

  .search-bar .filter-form :deep(.el-form-item.address-item .el-form-item__content) {
    display: flex;
    align-items: center;
    gap: 8px;
  }

  .search-bar .filter-form :deep(.el-form-item.address-item .el-cascader) {
    flex: 0 0 45%;
    width: auto !important;
  }

  .search-bar .filter-form :deep(.el-form-item.address-item .el-input) {
    flex: 1 1 auto;
    width: auto !important;
  }

  .search-bar .search-btns {
    margin-left: auto;
    display: flex;
    align-items: center;
    gap: 8px;
  }

  @media screen and (max-width: 1200px) {
    .search-bar .filter-form :deep(.el-form-item) {
      flex: 0 0 calc(33.333% - 11px);
    }

    .search-bar .filter-form :deep(.el-form-item.address-item) {
      flex: 1 1 100%;
    }
  }

  @media screen and (max-width: 992px) {
    .search-bar .filter-form :deep(.el-form-item) {
      flex: 0 0 calc(50% - 8px);
    }
  }

  @media screen and (max-width: 768px) {
    .search-bar .search-row {
      flex-direction: column;
    }

    .search-bar .filter-form :deep(.el-form-item) {
      flex: 1 1 100%;
      width: 100%;
      min-width: auto;
      flex-direction: column;
      align-items: flex-start;
    }

    .search-bar .filter-form :deep(.el-form-item__label) {
      width: 100% !important;
      text-align: left !important;
      justify-content: flex-start !important;
      padding-bottom: 6px;
    }

    .search-bar .filter-form :deep(.el-form-item__content) {
      width: 100%;
    }

    .search-bar .filter-form :deep(.el-form-item.address-item) {
      min-width: auto;
    }

    .search-bar .filter-form :deep(.el-form-item.address-item .el-form-item__content) {
      flex-direction: column;
      align-items: flex-start;
    }

    .search-bar .filter-form :deep(.el-form-item.address-item .el-cascader),
    .search-bar .filter-form :deep(.el-form-item.address-item .el-input) {
      width: 100% !important;
      flex: none;
    }

    .search-bar .search-btns {
      margin-left: 0;
      width: 100%;
      margin-top: 8px;
    }

    .search-bar .search-btns :deep(.el-button) {
      flex: 1;
    }
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 600;
  }

  .card-header .header-actions {
    display: flex;
    align-items: center;
    gap: 12px;
  }

  .rate-on-time {
    color: #67c23a;
    font-weight: 600;
  }

  .rate-late {
    color: #f56c6c;
    font-weight: 600;
  }

  .pagination-wrapper {
    margin-top: 16px;
    display: flex;
    justify-content: flex-end;
  }
}
</style>
