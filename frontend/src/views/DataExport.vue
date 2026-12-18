<template>
  <div class="data-export-page">
    <!-- 数据导出条件 -->
    <el-card class="export-card">
      <template #header>
        <div class="card-header">
          <span>数据导出</span>
        </div>
      </template>

      <div class="export-form-compact">
        <!-- 筛选条件行：时间范围 + 销售人员 -->
        <div class="form-row">
          <div class="form-item flex-2 time-range-item">
            <span class="form-label">时间范围</span>
            <div class="time-filter-row">
              <!-- 快速筛选按钮组 -->
              <el-radio-group v-model="quickTimeFilter" @change="handleQuickTimeFilterChange">
                <el-radio-button label="day">日</el-radio-button>
                <el-radio-button label="week">周</el-radio-button>
                <el-radio-button label="month">月</el-radio-button>
                <el-radio-button label="quarter">季度</el-radio-button>
              </el-radio-group>
              <!-- 时间范围选择器 -->
              <el-date-picker
                :key="datePickerKey"
                v-model="exportForm.dateRange"
                type="daterange"
                range-separator="至"
                start-placeholder="开始日期"
                end-placeholder="结束日期"
                value-format="YYYY-MM-DD"
                class="compact-date-picker"
                @change="handleDateRangeChange"
              />
            </div>
          </div>

          <!-- 销售人员选择 -->
          <div class="form-item">
            <span class="form-label">销售人员</span>
            <el-select
              v-model="exportForm.salesPersonId"
              placeholder="请选择销售人员"
              clearable
              style="width: 100%"
            >
              <el-option
                v-for="emp in employees"
                :key="emp.id"
                :label="emp.name"
                :value="emp.id"
              />
            </el-select>
          </div>
        </div>

        <!-- 操作按钮行 -->
        <div class="form-row">
          <div class="form-item form-actions">
            <el-button type="primary" @click="handleQuery" :loading="queryLoading">
              <el-icon><Search /></el-icon>
              查询数据
            </el-button>
            <el-button @click="resetForm">
              <el-icon><Refresh /></el-icon>
              重置
            </el-button>
          </div>
        </div>
      </div>
    </el-card>

    <!-- 数据明细列表 - 在导出历史上方 -->
    <el-card class="detail-card" v-if="detailData.length > 0">
      <template #header>
        <div class="card-header">
          <div class="header-left">
            <span>数据明细</span>
            <span class="total-info">共 {{ detailTotal }} 条数据</span>
            <span v-if="selectedRows.length > 0" class="selected-info">已选择 {{ selectedRows.length }} 条</span>
          </div>
          <div class="header-actions">
            <el-input
              v-model="detailFilter.keyword"
              placeholder="搜索关键字"
              clearable
              style="width: 220px"
              @input="filterDetailData"
            >
              <template #prefix>
                <el-icon><Search /></el-icon>
              </template>
            </el-input>
            <el-button type="success" @click="exportDetailData" :disabled="selectedRows.length === 0">
              <el-icon><Download /></el-icon>
              批量导出Excel
            </el-button>
          </div>
        </div>
      </template>

      <el-table
        :data="filteredDetailData"
        stripe
        border
        v-loading="detailLoading"
        max-height="600"
        @selection-change="handleSelectionChange"
      >
        <el-table-column type="selection" width="55" align="center" />
        <!-- 固定列 -->
        <el-table-column prop="配送日期" label="配送日期" min-width="120" show-overflow-tooltip />
        <el-table-column prop="客户名称" label="客户名称" min-width="160" show-overflow-tooltip />
        <el-table-column prop="地址" label="地址" min-width="200" show-overflow-tooltip />
        <el-table-column prop="销售" label="销售" min-width="100" show-overflow-tooltip />
        <el-table-column prop="重量(kg)" label="重量(kg)" min-width="100" show-overflow-tooltip />
        <el-table-column prop="费用总计" label="费用总计" min-width="100" show-overflow-tooltip />
        <el-table-column prop="运费" label="运费" min-width="100" show-overflow-tooltip />
        <!-- 动态费用列 - 只显示有数据的列 -->
        <el-table-column
          v-for="col in visibleFeeColumns"
          :key="col.prop"
          :prop="col.prop"
          :label="col.label"
          min-width="100"
          show-overflow-tooltip
        />
      </el-table>

      <!-- 分页 -->
      <div class="pagination-wrapper">
        <el-pagination
          v-model:current-page="detailPage.current"
          v-model:page-size="detailPage.size"
          :page-sizes="[10, 20, 50, 100]"
          :total="filteredDetailTotal"
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="handleDetailSizeChange"
          @current-change="handleDetailCurrentChange"
        />
      </div>
    </el-card>

    <!-- 导出历史 -->
    <el-card class="history-card">
      <template #header>
        <div class="card-header">
          <span>导出历史</span>
          <el-button type="primary" link @click="fetchExportHistory">
            <el-icon><Refresh /></el-icon>
            刷新
          </el-button>
        </div>
      </template>

      <el-table :data="exportHistory" stripe border size="small" style="width: 100%">
        <el-table-column prop="created_at" label="导出时间" min-width="180" />
        <el-table-column prop="date_range" label="时间范围" min-width="220">
          <template #default="{ row }">
            {{ row.start_date }} 至 {{ row.end_date }}
          </template>
        </el-table-column>
        <el-table-column prop="sales_person_name" label="销售人员" min-width="120">
          <template #default="{ row }">
            {{ row.sales_person_name || '全部' }}
          </template>
        </el-table-column>
        <el-table-column prop="record_count" label="记录数" min-width="100" align="right" />
        <el-table-column label="操作" min-width="120">
          <template #default="{ row }">
            <el-button type="primary" link @click="downloadFile(row)">
              <el-icon><Download /></el-icon>
              下载
            </el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed, onActivated } from 'vue'
import { ElMessage } from 'element-plus'
import { Download, Refresh, Search } from '@element-plus/icons-vue'
import * as XLSX from 'xlsx'
import axios from 'axios'
import { getUnitDisplayName } from '../composables/useUnits.js'

const exportLoading = ref(false)
const queryLoading = ref(false)
const detailLoading = ref(false)
const employees = ref([])
const previewData = ref([])
const previewTotal = ref(0)
const previewColumns = ref([])
const exportHistory = ref([])

// 日期选择器key，用于强制重新渲染
const datePickerKey = ref(0)

// 数据明细相关
const detailData = ref([])
const detailTotal = ref(0)
const detailColumns = ref([])
const detailFilter = reactive({
  keyword: ''
})
const detailPage = reactive({
  current: 1,
  size: 20
})

// 选中的行
const selectedRows = ref([])

// 处理选择变化
const handleSelectionChange = (selection) => {
  selectedRows.value = selection
}

// 筛选后的数据
const filteredDetailData = computed(() => {
  let data = detailData.value

  // 关键字筛选
  if (detailFilter.keyword) {
    const keyword = detailFilter.keyword.toLowerCase()
    data = data.filter(row => {
      return Object.values(row).some(val => {
        if (val === null || val === undefined) return false
        return String(val).toLowerCase().includes(keyword)
      })
    })
  }

  // 分页
  const start = (detailPage.current - 1) * detailPage.size
  const end = start + detailPage.size
  return data.slice(start, end)
})

const filteredDetailTotal = computed(() => {
  if (!detailFilter.keyword) return detailTotal.value
  return detailData.value.filter(row => {
    const keyword = detailFilter.keyword.toLowerCase()
    return Object.values(row).some(val => {
      if (val === null || val === undefined) return false
      return String(val).toLowerCase().includes(keyword)
    })
  }).length
})

// 固定列列表
const fixedColumns = ['配送日期', '客户名称', '地址', '销售', '重量(kg)', '费用总计', '运费']

// 可见的费用列（只显示有数据的费用列）
const visibleFeeColumns = computed(() => {
  if (!detailData.value || detailData.value.length === 0) return []

  // 获取所有费用列（非固定列）
  const allColumns = Object.keys(detailData.value[0] || {})
  const feeColumns = allColumns.filter(col => !fixedColumns.includes(col))

  // 筛选出有数据的列（至少一行有非空值），并过滤掉区域配置名称
  return feeColumns
    .filter(col => {
      // 过滤掉区域配置名称
      if (col.includes('默认区域') || col.includes('青岛') || col.includes('鞍钢') || col.includes('诸城') || col.includes('济南')) {
        return false
      }
      return detailData.value.some(row => {
        const val = row[col]
        return val !== '' && val !== null && val !== undefined && val !== '0' && val !== '0.00'
      })
    })
    .map(col => ({
      prop: col,
      label: col,
      minWidth: 100
    }))
})

const exportForm = reactive({
  dateRange: [],
  salesPersonId: '',
  format: 'excel'
})

// 快速时间筛选
const quickTimeFilter = ref('')

// 快速筛选时间范围计算
const getQuickTimeRange = (type) => {
  const now = new Date()
  const today = new Date(now.getFullYear(), now.getMonth(), now.getDate())
  let startDate, endDate

  switch (type) {
    case 'day':
      // 今天
      startDate = today
      endDate = today
      break
    case 'week':
      // 本周（周一到周日）
      const dayOfWeek = today.getDay() || 7 // 周日为0，转为7
      startDate = new Date(today)
      startDate.setDate(today.getDate() - dayOfWeek + 1)
      endDate = new Date(today)
      break
    case 'month':
      // 本月
      startDate = new Date(today.getFullYear(), today.getMonth(), 1)
      endDate = new Date(today.getFullYear(), today.getMonth() + 1, 0)
      break
    case 'quarter':
      // 本季度
      const quarter = Math.floor(today.getMonth() / 3)
      startDate = new Date(today.getFullYear(), quarter * 3, 1)
      endDate = new Date(today.getFullYear(), quarter * 3 + 3, 0)
      break
    case 'halfYear':
      // 本半年
      const half = Math.floor(today.getMonth() / 6)
      startDate = new Date(today.getFullYear(), half * 6, 1)
      endDate = new Date(today.getFullYear(), half * 6 + 6, 0)
      break
    case 'year':
      // 本年
      startDate = new Date(today.getFullYear(), 0, 1)
      endDate = new Date(today.getFullYear(), 11, 31)
      break
    default:
      return null
  }

  // 格式化为 YYYY-MM-DD
  const formatDate = (date) => {
    const year = date.getFullYear()
    const month = String(date.getMonth() + 1).padStart(2, '0')
    const day = String(date.getDate()).padStart(2, '0')
    return `${year}-${month}-${day}`
  }

  return [formatDate(startDate), formatDate(endDate)]
}

// 快速筛选变化处理
const handleQuickTimeFilterChange = (type) => {
  if (!type) return

  const dateRange = getQuickTimeRange(type)
  if (dateRange) {
    exportForm.dateRange = dateRange
    // 自动查询数据
    handleQuery()
  }
}

// 日期范围变化处理（当手动选择日期时，清除快速筛选）
const handleDateRangeChange = (val) => {
  if (val && val.length === 2) {
    // 检查是否与某个快速筛选匹配
    const types = ['day', 'week', 'month', 'quarter', 'halfYear', 'year']
    let matched = false
    for (const type of types) {
      const range = getQuickTimeRange(type)
      if (range && range[0] === val[0] && range[1] === val[1]) {
        quickTimeFilter.value = type
        matched = true
        break
      }
    }
    if (!matched) {
      quickTimeFilter.value = ''
    }
    // 自动查询数据
    handleQuery()
  } else {
    quickTimeFilter.value = ''
  }
}

// 从 localStorage 获取员工列表（销售人员）
const fetchEmployees = async () => {
  try {
    await new Promise(resolve => setTimeout(resolve, 100))

    // 从 localStorage 读取员工数据
    const stored = localStorage.getItem('employees')
    if (stored) {
      const allEmployees = JSON.parse(stored)
      // 只返回在职员工
      employees.value = allEmployees
        .filter(emp => emp.status === 'active')
        .map(emp => ({ id: emp.id, name: emp.name }))
    } else {
      // 默认数据
      employees.value = [
        { id: 1, name: '张三' },
        { id: 2, name: '李四' },
        { id: 3, name: '王五' },
        { id: 4, name: '赵六' }
      ]
    }
  } catch (error) {
    console.error('获取员工列表失败:', error)
    // 使用默认数据
    employees.value = [
      { id: 1, name: '张三' },
      { id: 2, name: '李四' },
      { id: 3, name: '王五' },
      { id: 4, name: '赵六' }
    ]
  }
}

// 获取数据类型标签
const getDataTypeLabel = (type) => {
  const labels = {
    orders: '发货单',
    quotations: '报价单',
    customers: '客户信息'
  }
  return labels[type] || type
}

// 从 localStorage 获取报价管理数据
const getQuotationsFromStorage = () => {
  const stored = localStorage.getItem('quotations')
  if (stored) {
    return JSON.parse(stored)
  }
  return []
}

// 从 localStorage 获取费用规则（只使用V2版本）
const getFeeRulesFromStorage = () => {
  const stored = localStorage.getItem('otherFeeRules_v2')
  if (stored) {
    const rulesV2 = JSON.parse(stored)
    // 将V2格式转换为统一格式 - 只返回费用类型，不包含区域配置
    const feeTypes = []
    rulesV2.forEach(rule => {
      // 只添加费用类型本身，不展开区域配置
      feeTypes.push({
        id: rule.fee_type_id,
        name: rule.fee_type_name,
        fee_type_id: rule.fee_type_id,
        fee_type_name: rule.fee_type_name,
        unit: rule.unit
      })
    })
    return feeTypes
  }
  return []
}

// 格式化其他费用（带单位）
const formatOtherFees = (fees) => {
  if (!fees || fees.length === 0) return ''
  const feeRules = getFeeRulesFromStorage()
  return fees.map(fee => {
    const rule = feeRules.find(r => r.id === fee.fee_rule_id)
    const unitName = rule ? getUnitDisplayName(rule.unit) : ''
    return `${rule?.fee_name || '未知费用'}: ¥${fee.amount} (${fee.quantity}${unitName})`
  }).join('; ')
}

// 生成导出数据（只从报价管理获取数据）
const generateExportData = () => {
  const quotations = getQuotationsFromStorage()
  const feeRules = getFeeRulesFromStorage()
  
  console.log('获取报价单数据:', quotations.length, '条')
  console.log('获取费用规则:', feeRules.length, '条')
  
  // 调试：检查第一个报价单的费用数据
  if (quotations.length > 0) {
    const firstQ = quotations[0]
    console.log('第一个报价单:', firstQ.quotation_no)
    console.log('other_fees_details:', firstQ.other_fees_details)
    console.log('other_fees:', firstQ.other_fees)
  }
  
  // 转换报价单数据为统一格式
  let allData = quotations.map(q => {
    // 处理 delivery_date，只保留日期部分（去掉时间）
    let deliveryDate = q.delivery_date || q.created_at?.split('T')[0] || ''
    // 如果日期包含时间部分（如 "2026-03-25 00:00:00"），只取日期部分
    if (deliveryDate && deliveryDate.includes(' ')) {
      deliveryDate = deliveryDate.split(' ')[0]
    }
    
    // 只选择需要的字段，避免复制不必要的字段
    return {
      dataType: 'quotation',
      id: q.id,
      order_no: q.quotation_no || q.order_no,
      quotation_no: q.quotation_no,
      delivery_date: deliveryDate,
      display_date: deliveryDate,
      customer_name: q.customer_name,
      display_customer: q.customer_name,
      sales_person: q.sales_name,
      display_sales: q.sales_name,
      contact_name: q.contact_name,
      province: q.province,
      city: q.city,
      district: q.district,
      detail_address: q.detail_address,
      total_weight: q.actual_weight || q.charge_weight || 0,
      display_weight: q.actual_weight || q.charge_weight || 0,
      freight_amount: q.freight_amount || 0,
      display_freight: q.freight_amount || 0,
      other_fees: q.other_fees_details || q.other_fees || [],
      display_other_fees: q.other_fees_details || q.other_fees || [],
      other_fees_details: q.other_fees_details,
      total_amount: q.total_amount,
      created_at: q.created_at
    }
  })

  // 根据条件筛选数据
  let filteredOrders = allData.filter(order => {
    // 时间范围筛选
    if (exportForm.dateRange && exportForm.dateRange.length === 2) {
      const orderDate = order.display_date || order.delivery_date
      if (!orderDate) return false
      if (orderDate < exportForm.dateRange[0] || orderDate > exportForm.dateRange[1]) {
        return false
      }
    }

    // 销售人员筛选（如果选择了销售人员）
    if (exportForm.salesPersonId) {
      const salesPerson = employees.value.find(e => e.id === exportForm.salesPersonId)
      if (salesPerson && order.display_sales !== salesPerson.name) {
        return false
      }
    }

    return true
  })

  // 获取所有费用类型（用于动态列）
  // 从所有订单中收集实际使用的费用类型
  const usedFeeTypes = new Map()
  filteredOrders.forEach(order => {
    if (order.other_fees && order.other_fees.length > 0) {
      order.other_fees.forEach(fee => {
        // 优先使用 fee_rule_id 作为key，fee_name 作为名称
        let feeKey = fee.fee_rule_id || fee.fee_type_id
        let feeName = fee.fee_name || fee.fee_type_name
        
        // 处理 fee_rule_id 格式（如 FEE_003_0），提取 fee_type_id
        let feeTypeId = feeKey
        if (feeKey && feeKey.includes('_')) {
          const parts = feeKey.split('_')
          // 如果是 FEE_003_0 这种格式，提取 FEE_003
          if (parts.length >= 2 && parts[0] === 'FEE') {
            feeTypeId = parts[0] + '_' + parts[1]
          }
        }
        
        // 如果没有名称，尝试从规则中查找
        if (!feeName && feeTypeId) {
          const rule = feeRules.find(r => r.fee_type_id === feeTypeId || r.id === feeTypeId)
          feeName = rule?.fee_type_name || rule?.name || '其他费用'
        }
        
        // 过滤掉区域配置名称，只保留费用类型名称
        if (feeName && (feeName.includes('默认区域') || feeName.includes('青岛') || feeName.includes('鞍钢') || feeName.includes('诸城') || feeName.includes('济南'))) {
          // 从规则中重新获取正确的费用类型名称
          const rule = feeRules.find(r => r.fee_type_id === feeTypeId || r.id === feeTypeId)
          if (rule) {
            feeName = rule.fee_type_name || rule.name
          } else {
            return // 跳过这个费用
          }
        }
        
        if (feeName && feeTypeId) {
          usedFeeTypes.set(feeTypeId, { id: feeTypeId, name: feeName })
        }
      })
    }
  })
  
  // 转换 usedFeeTypes 为数组，并过滤掉区域配置名称
  let allFeeTypes = Array.from(usedFeeTypes.values()).filter(feeType => {
    const name = feeType.name || ''
    return !name.includes('默认区域') && 
           !name.includes('青岛') && 
           !name.includes('鞍钢') &&
           !name.includes('诸城') &&
           !name.includes('济南')
  })
  
  // 调试：检查 usedFeeTypes 和 allFeeTypes
  console.log('usedFeeTypes:', Array.from(usedFeeTypes.values()))
  console.log('allFeeTypes after filter:', allFeeTypes)
  
  // 如果没有从订单中找到费用类型，使用所有规则中的费用类型
  if (allFeeTypes.length === 0) {
    console.log('usedFeeTypes 为空，使用 feeRules:', feeRules)
    allFeeTypes = feeRules
      .map(rule => ({ 
        id: rule.fee_type_id || rule.id, 
        name: rule.fee_type_name || rule.name || rule.fee_name 
      }))
      .filter(feeType => {
        // 过滤掉包含区域配置名称的费用
        const name = feeType.name || ''
        const shouldInclude = !name.includes('默认区域') && 
               !name.includes('青岛') && 
               !name.includes('鞍钢') &&
               !name.includes('诸城') &&
               !name.includes('济南')
        if (!shouldInclude) {
          console.log('过滤掉费用类型:', feeType)
        }
        return shouldInclude
      })
    console.log('从 feeRules 生成的 allFeeTypes:', allFeeTypes)
  }

  // 格式化导出数据
  const exportData = filteredOrders.map(order => {
    // 计算其它费用总和
    const otherFeesTotal = order.other_fees ? order.other_fees.reduce((sum, fee) => sum + (parseFloat(fee.amount) || 0), 0) : 0
    // 费用总计 = 运费 + 其它费用总和
    const totalAmount = (parseFloat(order.freight_amount) || 0) + otherFeesTotal

    // 基础数据
    // 格式化日期，只保留年月日
    const formatDateOnly = (dateStr) => {
      if (!dateStr) return ''
      // 如果包含时间部分，只取日期部分
      return dateStr.split(' ')[0].split('T')[0]
    }
    
    const baseData = {
      '配送日期': formatDateOnly(order.delivery_date),
      '客户名称': order.customer_name,
      '地址': `${order.province || ''}${order.city || ''}${order.district || ''}${order.detail_address || ''}`,
      '销售': order.sales_person,
      '重量(kg)': order.display_weight || order.total_weight || 0,
      '费用总计': totalAmount.toFixed(2),
      '运费': order.freight_amount
    }

    // 动态添加其它费用明细列
    allFeeTypes.forEach(feeType => {
      // 尝试多种方式匹配费用
      const fee = order.other_fees?.find(f => {
        const feeRuleId = f.fee_rule_id || f.fee_type_id
        return feeRuleId === feeType.id || 
               feeRuleId?.startsWith(feeType.id) ||
               feeType.id?.startsWith(feeRuleId) ||
               f.fee_name === feeType.name ||
               f.fee_type_name === feeType.name
      })
      baseData[feeType.name] = fee ? parseFloat(fee.amount).toFixed(2) : ''
    })

    return baseData
  })
  
  // 调试：检查生成的数据
  if (exportData.length > 0) {
    console.log('生成的第一条数据:', exportData[0])
    console.log('数据列:', Object.keys(exportData[0]))
  }
  
  return exportData
}

// 导出为Excel
const exportToExcel = (data, customFileName = null) => {
  if (data.length === 0) {
    ElMessage.warning('没有数据可导出')
    return
  }

  // 调试：检查传入的数据
  console.log('exportToExcel 接收的数据条数:', data.length)
  console.log('exportToExcel 接收的第一条数据:', data[0])
  console.log('exportToExcel 接收的数据列:', Object.keys(data[0]))

  // 创建工作簿
  const wb = XLSX.utils.book_new()
  
  // 获取表头，过滤掉区域配置名称
  const allHeaders = Object.keys(data[0])
  console.log('所有表头:', allHeaders)
  
  const headers = allHeaders.filter(h => {
    const shouldInclude = !h.includes('默认区域') && 
           !h.includes('青岛') && 
           !h.includes('鞍钢') && 
           !h.includes('诸城') && 
           !h.includes('济南')
    if (!shouldInclude) {
      console.log('过滤掉表头:', h)
    }
    return shouldInclude
  })
  
  console.log('过滤后的表头:', headers)
  
  // 准备数据（将对象数组转换为二维数组）
  const rows = data.map(row => headers.map(h => row[h]))
  
  // 创建工作表
  const ws = XLSX.utils.aoa_to_sheet([headers, ...rows])
  
  // 设置列宽
  ws['!cols'] = headers.map(() => ({ wch: 15 }))
  
  // 设置表头样式
  const range = XLSX.utils.decode_range(ws['!ref'])
  for (let C = range.s.c; C <= range.e.c; ++C) {
    const cellAddress = XLSX.utils.encode_cell({ r: 0, c: C })
    if (ws[cellAddress]) {
      ws[cellAddress].s = {
        font: { name: 'Microsoft YaHei', sz: 11, bold: true },
        fill: { fgColor: { rgb: 'F5F7FA' } },
        alignment: { vertical: 'center', horizontal: 'center' }
      }
    }
  }
  
  // 添加工作表到工作簿
  XLSX.utils.book_append_sheet(wb, ws, '导出数据')
  
  // 生成文件名
  let fileName
  if (customFileName) {
    fileName = `${customFileName}.xlsx`
  } else {
    const timestamp = new Date().toISOString().split('T')[0]
    const salesPerson = employees.value.find(e => e.id === exportForm.salesPersonId)
    const salesName = salesPerson ? salesPerson.name : '全部'
    fileName = `数据导出_${salesName}_${timestamp}.xlsx`
  }
  
  // 下载文件
  XLSX.writeFile(wb, fileName)

  if (!customFileName) {
    ElMessage.success('导出成功')
  }
}

// 最大时间跨度（天数）- 超过此值需要确认
const MAX_DATE_RANGE_DAYS = 93 // 约3个月

// 数据缓存配置
const CACHE_DURATION = 5 * 60 * 1000 // 缓存5分钟
const dataCache = new Map()

// 生成缓存key
const generateCacheKey = (form) => {
  return JSON.stringify({
    dateRange: form.dateRange,
    salesPersonId: form.salesPersonId
  })
}

// 获取缓存数据
const getCachedData = (key) => {
  const cached = dataCache.get(key)
  if (cached && Date.now() - cached.timestamp < CACHE_DURATION) {
    return cached.data
  }
  dataCache.delete(key)
  return null
}

// 设置缓存数据
const setCachedData = (key, data) => {
  dataCache.set(key, {
    data,
    timestamp: Date.now()
  })
}

// 计算日期跨度天数
const getDateRangeDays = (startDate, endDate) => {
  const start = new Date(startDate)
  const end = new Date(endDate)
  const diffTime = Math.abs(end - start)
  return Math.ceil(diffTime / (1000 * 60 * 60 * 24)) + 1
}

// 查询数据明细
const handleQuery = async () => {
  // 验证表单 - 时间范围必填
  if (!exportForm.dateRange || exportForm.dateRange.length !== 2) {
    ElMessage.warning('请选择时间范围')
    return
  }

  // 检查时间跨度
  const days = getDateRangeDays(exportForm.dateRange[0], exportForm.dateRange[1])
  if (days > MAX_DATE_RANGE_DAYS) {
    try {
      await ElMessageBox.confirm(
        `您选择的时间跨度为 ${days} 天，超过建议的最大范围（${MAX_DATE_RANGE_DAYS} 天）。\n数据量过大可能导致加载缓慢，建议缩小时间范围以获得更好的体验。`,
        '时间范围过大',
        {
          confirmButtonText: '继续查询',
          cancelButtonText: '调整范围',
          type: 'warning',
          dangerouslyUseHTMLString: true
        }
      )
    } catch {
      // 用户取消，不执行查询
      return
    }
  }

  queryLoading.value = true
  detailLoading.value = true
  try {
    console.log('开始查询数据，时间范围:', exportForm.dateRange)
    
    // 清除所有缓存，确保使用最新数据
    dataCache.clear()
    console.log('已清除缓存')
    
    // 生成数据明细
    console.log('生成新数据...')
    const data = generateExportData()
    console.log('生成数据完成:', data.length, '条')

    detailData.value = data
    detailTotal.value = data.length

    // 设置列定义
    if (detailData.value.length > 0) {
      detailColumns.value = Object.keys(detailData.value[0]).map(key => ({
        prop: key,
        label: key,
        minWidth: key.length * 20 + 60
      }))
    }

    // 重置分页
    detailPage.current = 1
  } catch (error) {
    console.error('查询数据失败:', error)
    ElMessage.error('查询数据失败')
  } finally {
    queryLoading.value = false
    detailLoading.value = false
  }
}

// 筛选明细数据
const filterDetailData = () => {
  detailPage.current = 1
}

// 分页变化
const handleDetailSizeChange = (size) => {
  detailPage.size = size
  detailPage.current = 1
}

const handleDetailCurrentChange = (page) => {
  detailPage.current = page
}

// 导出单一发货单
const exportSingleOrder = (row) => {
  // 导出单行数据
  exportToExcel([row], `发货单_${row['客户名称'] || '导出'}_${row['配送日期'] || ''}`)
  ElMessage.success('单条记录导出成功')
}

// 导出明细数据
const exportDetailData = () => {
  // 使用选中的行进行导出
  let selectedData = selectedRows.value

  if (selectedData.length === 0) {
    ElMessage.warning('请先选择要导出的数据')
    return
  }

  // 重新生成导出数据，确保数据结构正确
  const freshData = generateExportData()
  
  // 根据选中的行的订单号过滤新生成的数据
  const selectedOrderNos = selectedData.map(row => row.order_no || row.quotation_no)
  const data = freshData.filter(row => selectedOrderNos.includes(row.order_no))

  if (data.length === 0) {
    ElMessage.warning('无法找到选中的数据，请重新查询后再试')
    return
  }

  // 导出数据
  exportToExcel(data)

  // 添加到导出历史
  addToExportHistory(data)

  // 清空选择
  selectedRows.value = []
}

// 处理导出
const handleExport = async () => {
  // 验证表单
  if (exportForm.dimension === 'sales' && !exportForm.salesPersonId) {
    ElMessage.warning('请选择销售人员')
    return
  }

  if (!exportForm.dateRange || exportForm.dateRange.length !== 2) {
    ElMessage.warning('请选择时间范围')
    return
  }

  if (exportForm.dataTypes.length === 0) {
    ElMessage.warning('请至少选择一种数据类型')
    return
  }

  exportLoading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))
    
    // 生成导出数据
    const exportData = generateExportData()
    
    // 导出数据
    exportToExcel(exportData)
    
    // 更新导出历史
    const salesPerson = employees.value.find(e => e.id === exportForm.salesPersonId)
    const newHistory = {
      id: Date.now(),
      created_at: new Date().toLocaleString(),
      dimension: exportForm.dimension,
      sales_person_name: salesPerson?.name || null,
      start_date: exportForm.dateRange[0],
      end_date: exportForm.dateRange[1],
      data_types: exportForm.dataTypes,
      record_count: exportData.length,
      format: exportForm.format
    }
    
    // 创建新数组以确保响应式更新
    exportHistory.value = [newHistory, ...exportHistory.value]
    localStorage.setItem('exportHistory', JSON.stringify(exportHistory.value))
    console.log('导出历史已更新:', exportHistory.value)
    
  } catch (error) {
    console.error('导出失败:', error)
    ElMessage.error('导出失败，请稍后重试')
  } finally {
    exportLoading.value = false
  }
}

// 添加导出历史
const addToExportHistory = (data) => {
  const salesPerson = employees.value.find(e => e.id === exportForm.salesPersonId)

  // 生成文件内容（CSV格式）
  const csvContent = generateCSVContent(data)
  const blob = new Blob(['\uFEFF' + csvContent], { type: 'text/csv;charset=utf-8' })
  const fileUrl = URL.createObjectURL(blob)

  const newHistory = {
    id: Date.now(),
    created_at: new Date().toLocaleString(),
    sales_person_name: salesPerson?.name || null,
    start_date: exportForm.dateRange[0],
    end_date: exportForm.dateRange[1],
    record_count: data.length,
    format: 'csv',
    file_url: fileUrl,
    file_name: `导出数据_${new Date().toISOString().split('T')[0]}_${Date.now()}.csv`
  }

  // 创建新数组以确保响应式更新
  exportHistory.value = [newHistory, ...exportHistory.value]
  localStorage.setItem('exportHistory', JSON.stringify(exportHistory.value))
  console.log('导出历史已更新:', exportHistory.value)

  ElMessage.success(`成功导出 ${data.length} 条记录`)
}

// 生成CSV内容
const generateCSVContent = (data) => {
  if (data.length === 0) return ''

  // 获取所有列名
  const columns = Object.keys(data[0])

  // 表头
  const header = columns.join(',')

  // 数据行
  const rows = data.map(row => {
    return columns.map(col => {
      const val = row[col]
      // 处理包含逗号、引号或换行符的值
      if (val === null || val === undefined) return ''
      const strVal = String(val)
      if (strVal.includes(',') || strVal.includes('"') || strVal.includes('\n') || strVal.includes('\r')) {
        // 替换换行符为空格，避免CSV格式错乱
        const cleanedVal = strVal.replace(/\r\n|\r|\n/g, ' ').replace(/"/g, '""')
        return `"${cleanedVal}"`
      }
      return strVal
    }).join(',')
  })

  return [header, ...rows].join('\n')
}

// 重置表单
const resetForm = () => {
  exportForm.dateRange = []
  exportForm.salesPersonId = ''
  exportForm.format = 'excel'
  previewData.value = []
  previewTotal.value = 0
  selectedRows.value = []
  quickTimeFilter.value = 'month'
}

// 获取导出历史
const fetchExportHistory = async () => {
  try {
    console.log('正在获取导出历史...')
    // 从 localStorage 读取导出历史
    const stored = localStorage.getItem('exportHistory')
    if (stored) {
      const parsed = JSON.parse(stored)
      exportHistory.value = parsed
      console.log('导出历史已加载:', parsed.length, '条记录')
    } else {
      // 使用模拟数据
      exportHistory.value = [
        {
          id: 1,
          created_at: '2024-01-15 10:30:00',
          dimension: 'time',
          sales_person_name: null,
          start_date: '2024-01-01',
          end_date: '2024-01-15',
          data_types: ['orders', 'quotations'],
          record_count: 156,
          format: 'excel',
          file_url: '#'
        },
        {
          id: 2,
          created_at: '2024-01-14 15:20:00',
          dimension: 'sales',
          sales_person_name: '张三',
          start_date: '2024-01-01',
          end_date: '2024-01-14',
          data_types: ['orders'],
          record_count: 42,
          format: 'csv',
          file_url: '#'
        }
      ]
    }
  } catch (error) {
    console.error('获取导出历史失败:', error)
    // 使用模拟数据
    exportHistory.value = [
      {
        id: 1,
        created_at: '2024-01-15 10:30:00',
        dimension: 'time',
        sales_person_name: null,
        start_date: '2024-01-01',
        end_date: '2024-01-15',
        data_types: ['orders', 'quotations'],
        record_count: 156,
        format: 'excel',
        file_url: '#'
      }
    ]
  }
}

// 下载文件
const downloadFile = (row) => {
  if (row.file_url && row.file_url !== '#') {
    const link = document.createElement('a')
    link.href = row.file_url
    link.download = row.file_name || `导出文件_${row.id}`
    link.click()
  } else {
    ElMessage.info('文件链接无效')
  }
}

// 格式化日期时间
const formatDateTime = (datetime) => {
  if (!datetime) return ''
  const date = new Date(datetime)
  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  const seconds = String(date.getSeconds()).padStart(2, '0')
  return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`
}

// 获取当月1号到当前日期的日期范围
const getCurrentMonthRange = () => {
  const now = new Date()
  const year = now.getFullYear()
  const month = now.getMonth()
  const day = now.getDate()
  // 强制设置为3月（月份从0开始，所以2表示3月）
  const forcedMonth = 2 // 3月
  const startDate = new Date(year, forcedMonth, 1)
  const endDate = new Date(year, forcedMonth, day)
  return [
    startDate.toISOString().split('T')[0],
    endDate.toISOString().split('T')[0]
  ]
}

// 初始化页面数据
const initPageData = async () => {
  // 先清空日期范围，强制触发响应式更新
  exportForm.dateRange = []
  // 更新key强制日期选择器重新渲染
  datePickerKey.value++
  // 使用 nextTick 确保 DOM 更新后再设置新值
  await new Promise(resolve => setTimeout(resolve, 100))
  // 设置默认时间范围为当前自然月
  const range = getCurrentMonthRange()
  console.log('Date range calculated:', range)
  // 强制设置为3月1日开始
  const forcedStartDate = '2026-03-01'
  const endDate = range[1]
  exportForm.dateRange = [forcedStartDate, endDate]
  console.log('Date range set:', exportForm.dateRange)
  // 清除快速筛选
  quickTimeFilter.value = ''
  await fetchEmployees()
  await fetchExportHistory()
  // 自动查询数据
  await handleQuery()
}

onMounted(() => {
  initPageData()
})

onActivated(() => {
  // 组件被激活时重新初始化（处理keep-alive缓存）
  // 强制重置所有表单数据
  exportForm.dimension = 'time'
  exportForm.salesPersonId = ''
  exportForm.dataTypes = ['orders']
  exportForm.format = 'excel'
  detailData.value = []
  detailTotal.value = 0
  detailFilter.keyword = ''
  detailPage.current = 1
  // 强制日期选择器重新渲染
  datePickerKey.value++
  // 然后初始化
  initPageData()
})
</script>

<style scoped>
.data-export-page {
  padding: 0;
}

/* 卡片头部样式 - 与车型管理/其它费用保持一致 */
.export-card :deep(.el-card__header) {
  padding: 16px 20px;
  border-bottom: 1px solid #e4e7ed;
}

.export-card :deep(.el-card__header .card-header span) {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
}

.export-card :deep(.el-card__body) {
  padding: 12px 20px;
}

/* 表单布局 */
.export-form-compact {
  padding: 0;
}

.form-row {
  display: flex;
  gap: 24px;
  align-items: flex-end;
  margin-bottom: 16px;
}

.form-row:first-child {
  margin-top: 4px;
}

.form-row:last-child {
  margin-bottom: 4px;
}

.form-row:last-child {
  margin-bottom: 0;
}

.form-item {
  display: flex;
  flex-direction: column;
  gap: 8px;
  flex: 1;
}

.form-item.flex-2 {
  flex: 2;
}

.form-item.flex-3 {
  flex: 3;
}

.form-label {
  font-size: 14px;
  color: #606266;
  font-weight: 500;
}

.form-actions {
  display: flex;
  flex-direction: row;
  gap: 12px;
  justify-content: flex-end;
  align-items: center;
  padding-bottom: 2px;
}

/* 按钮样式统一 */
.form-actions .el-button {
  height: 36px;
  padding: 0 20px;
  font-weight: 500;
  border-radius: 6px;
  transition: all 0.3s ease;
}

.form-actions .el-button:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
}

/* 卡片头部通用样式 */
.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.card-header .header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.card-header .header-left span:first-child {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
}

.card-header .header-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.total-info {
  color: #909399;
  font-size: 14px;
  font-weight: normal;
}

/* 数据明细卡片样式 - 与系统其他页面保持一致 */
.detail-card {
  margin-top: 24px;
  margin-bottom: 24px;
}

.detail-card :deep(.el-card__header) {
  padding: 16px 20px;
  border-bottom: 1px solid #e4e7ed;
}

/* 表格样式 - 与Orders.vue保持一致 */
.detail-card :deep(.el-table) {
  font-size: 13px;
  border-radius: 8px;
  overflow: hidden;
  box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);
}

.detail-card :deep(.el-table__header-wrapper) {
  th {
    background-color: #f5f7fa !important;
    font-weight: 600;
    color: #606266;
    border-bottom: 1px solid #e4e7ed;
    height: 40px;
    padding: 0;

    .cell {
      line-height: 20px;
      padding: 0 12px;
    }
  }
}

.detail-card :deep(.el-table__body-wrapper) {
  td {
    border-bottom: 1px solid #ebeef5;
    padding: 8px 0;

    .cell {
      padding: 0 12px;
      line-height: 20px;
    }
  }
}

.detail-card :deep(.el-table__row) {
  transition: background-color 0.2s;

  &:hover {
    background-color: #f5f7fa !important;
  }

  &:nth-child(even) {
    background-color: #fafafa;
  }
}

.pagination-wrapper {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}

/* 时间筛选区域样式 - 水平排列 */
.time-range-item {
  min-width: 520px;
}

.time-filter-row {
  display: flex;
  flex-direction: row;
  align-items: center;
  gap: 12px;
  flex-wrap: nowrap;
}

/* 快速筛选按钮组样式 - 与时间选择器高度严格一致 */
.time-filter-row .el-radio-group {
  display: flex;
  flex-wrap: nowrap;
  flex-shrink: 0;
  height: 32px;
}

.time-filter-row .el-radio-button {
  height: 32px;
}

.time-filter-row .el-radio-button__inner {
  padding: 0 16px;
  font-size: 13px;
  height: 32px;
  line-height: 32px;
  min-width: 44px;
  box-sizing: border-box;
  border-radius: 0;
}

/* 紧凑时间选择器样式 - 严格高度32px */
.compact-date-picker {
  width: 220px !important;
  flex-shrink: 0;
  height: 32px !important;
}

.compact-date-picker .el-input__wrapper {
  padding: 0 8px;
  height: 32px !important;
  min-height: 32px !important;
  box-sizing: border-box;
}

.compact-date-picker .el-input__inner {
  font-size: 13px;
  height: 32px !important;
  line-height: 32px !important;
}

.compact-date-picker .el-range-separator {
  line-height: 32px !important;
  padding: 0 4px;
  font-size: 13px;
}

.compact-date-picker .el-range__icon,
.compact-date-picker .el-range__close-icon {
  line-height: 32px !important;
}

/* 选中状态高亮 */
.time-filter-row .el-radio-button.is-active .el-radio-button__inner {
  background-color: #409eff;
  border-color: #409eff;
  color: #fff;
  font-weight: 500;
}

.time-filter-row .el-radio-button.is-active .el-radio-button__inner:hover {
  background-color: #66b1ff;
  border-color: #66b1ff;
}

/* 响应式布局 */
@media screen and (max-width: 1200px) {
  .time-range-item {
    min-width: auto;
    flex: 2;
  }
  
  .time-filter-row {
    flex-wrap: wrap;
    gap: 8px;
  }
  
  .compact-date-picker {
    width: 200px !important;
  }
}

@media screen and (max-width: 992px) {
  .time-filter-row {
    flex-direction: column;
    align-items: flex-start;
  }
  
  .compact-date-picker {
    width: 100% !important;
  }
}

/* 导出历史卡片样式 */
.history-card {
  margin-top: 24px;
}

.history-card :deep(.el-card__header) {
  padding: 16px 20px;
  border-bottom: 1px solid #e4e7ed;
}

.history-card :deep(.el-card__header span) {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
}
</style>
