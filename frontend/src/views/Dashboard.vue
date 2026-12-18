<template>
  <div class="dashboard">
    <!-- 数据筛选区域 -->
    <el-card class="filter-card">
      <template #header>
        <div class="card-header">
          <span>数据仪表盘</span>
          <div class="header-actions">
            <el-button type="primary" @click="fetchReportData">
              <el-icon><Search /></el-icon>
              查询
            </el-button>
            <el-button @click="resetFilters">
              <el-icon><Refresh /></el-icon>
              重置
            </el-button>
            <el-button type="success" @click="exportToExcel">
              <el-icon><Download /></el-icon>
              导出Excel
            </el-button>
          </div>
        </div>
      </template>
      
      <el-form :model="filters" inline>
        <!-- 时间维度 -->
        <el-form-item label="时间维度">
          <el-radio-group v-model="filters.timeDimension" @change="handleTimeDimensionChange">
            <el-radio-button label="day">日</el-radio-button>
            <el-radio-button label="week">周</el-radio-button>
            <el-radio-button label="month">月</el-radio-button>
            <el-radio-button label="quarter">季度</el-radio-button>
            <el-radio-button label="year">年</el-radio-button>
          </el-radio-group>
        </el-form-item>
        
        <el-form-item label="时间范围">
          <el-date-picker
            v-model="filters.dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            :shortcuts="dateShortcuts"
            style="width: 320px"
          />
        </el-form-item>
        
        <!-- 销售维度 -->
        <el-form-item label="销售区域">
          <el-select
            v-model="filters.salesRegion"
            placeholder="选择销售区域"
            clearable
            style="width: 150px"
            @change="handleFilterChange"
          >
            <el-option label="全部" value="" />
            <el-option
              v-for="region in salesRegions"
              :key="region.id"
              :label="region.name"
              :value="region.name"
            />
          </el-select>
        </el-form-item>
        
        <el-form-item label="销售人员">
          <el-select
            v-model="filters.salesPerson"
            placeholder="选择销售人员"
            clearable
            style="width: 150px"
            @change="handleFilterChange"
          >
            <el-option label="全部" value="" />
            <el-option
              v-for="person in salesPersons"
              :key="person.id"
              :label="person.name"
              :value="person.name"
            />
          </el-select>
        </el-form-item>

        <el-form-item label="客户">
          <el-select
            v-model="filters.customer"
            placeholder="选择客户"
            clearable
            filterable
            style="width: 180px"
            @change="handleFilterChange"
          >
            <el-option label="全部" value="" />
            <el-option
              v-for="customer in customers"
              :key="customer.id"
              :label="customer.name"
              :value="customer.name"
            />
          </el-select>
        </el-form-item>
      </el-form>
    </el-card>

    <!-- 核心指标卡片 -->
    <el-row :gutter="16" class="stat-cards">
      <el-col :xs="12" :sm="8" :md="4" v-for="(stat, index) in coreMetrics" :key="index">
        <div class="stat-card-simple" :class="`stat-${stat.type}`">
          <div class="stat-label-text">{{ stat.label }}</div>
          <div class="stat-value-text">{{ stat.value }}</div>
          <div class="stat-change-text" :class="stat.change >= 0 ? 'up' : 'down'">
            {{ stat.change >= 0 ? '+' : '' }}{{ stat.change }}% 环比
          </div>
        </div>
      </el-col>
    </el-row>

    <!-- 图表区域 -->
    <el-row :gutter="20" class="chart-row">
      <el-col :span="16">
        <el-card>
          <template #header>
            <div class="card-header">
              <span>运费趋势分析</span>
              <el-radio-group v-model="chartType" size="small">
                <el-radio-button label="amount">金额</el-radio-button>
                <el-radio-button label="count">单量</el-radio-button>
                <el-radio-button label="weight">重量</el-radio-button>
              </el-radio-group>
            </div>
          </template>
          <div ref="trendChartRef" class="chart-container"></div>
        </el-card>
      </el-col>
      <el-col :span="8">
        <el-card>
          <template #header>
            <div class="card-header">
              <span>区域分布占比</span>
            </div>
          </template>
          <div ref="regionChartRef" class="chart-container"></div>
        </el-card>
      </el-col>
    </el-row>

    <!-- 数据表格 -->
    <el-row :gutter="20" class="table-row">
      <el-col :span="24">
        <el-card>
          <template #header>
            <div class="card-header">
              <span>详细数据报表</span>
              <el-pagination
                v-model:current-page="tablePage"
                v-model:page-size="tablePageSize"
                :page-sizes="[10, 20, 50, 100]"
                :total="tableTotal"
                layout="total, sizes, prev, pager, next"
                @size-change="handleTableSizeChange"
                @current-change="handleTablePageChange"
              />
            </div>
          </template>
          <div class="table-wrapper">
            <el-table
              :data="reportData"
              v-loading="loading"
              stripe
              :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266', height: '44px' }"
              :cell-style="{ padding: '10px 0' }"
              max-height="500"
              class="data-table"
            >
              <el-table-column type="index" label="序号" width="60" align="center" />
              <el-table-column prop="date" label="日期" min-width="110" sortable />
              <el-table-column prop="orderCount" label="订单数" min-width="90" align="right" sortable />
              <el-table-column prop="totalWeight" label="总重量(kg)" min-width="110" align="right" sortable />
              <el-table-column prop="freightAmount" label="运费金额" min-width="110" align="right" sortable>
                <template #default="{ row }">
                  <span class="amount-cell">¥{{ formatNumber(row.freightAmount) }}</span>
                </template>
              </el-table-column>
              <el-table-column prop="otherFeeAmount" label="其他费用" min-width="110" align="right" sortable>
                <template #default="{ row }">
                  <span class="amount-cell">¥{{ formatNumber(row.otherFeeAmount) }}</span>
                </template>
              </el-table-column>
              <el-table-column prop="totalAmount" label="合计金额" min-width="120" align="right" sortable>
                <template #default="{ row }">
                  <span class="amount-cell total">¥{{ formatNumber(row.totalAmount) }}</span>
                </template>
              </el-table-column>
              <el-table-column prop="avgFreight" label="平均运费" min-width="100" align="right">
                <template #default="{ row }">
                  <span class="amount-cell">¥{{ formatNumber(row.avgFreight) }}</span>
                </template>
              </el-table-column>
              <el-table-column prop="customerCount" label="客户数" min-width="80" align="center" />
            </el-table>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <!-- 排行数据 -->
    <el-row :gutter="20" class="rank-row">
      <el-col :span="12">
        <el-card>
          <template #header>
            <div class="card-header">
              <span>客户贡献排行 TOP10</span>
            </div>
          </template>
          <el-table :data="customerRanking" stripe size="small">
            <el-table-column type="index" width="50" align="center">
              <template #default="{ $index }">
                <el-tag v-if="$index < 3" :type="['danger', 'warning', 'success'][$index]">{{ $index + 1 }}</el-tag>
                <span v-else>{{ $index + 1 }}</span>
              </template>
            </el-table-column>
            <el-table-column prop="customerName" label="客户名称" show-overflow-tooltip />
            <el-table-column prop="orderCount" label="订单数" width="80" align="center" />
            <el-table-column prop="totalAmount" label="金额" width="100" align="right">
              <template #default="{ row }">
                ¥{{ formatNumber(row.totalAmount) }}
              </template>
            </el-table-column>
          </el-table>
        </el-card>
      </el-col>
      <el-col :span="12">
        <el-card>
          <template #header>
            <div class="card-header">
              <span>销售人员排行 TOP10</span>
            </div>
          </template>
          <el-table :data="salesPersonRanking" stripe size="small">
            <el-table-column type="index" width="50" align="center">
              <template #default="{ $index }">
                <el-tag v-if="$index < 3" :type="['danger', 'warning', 'success'][$index]">{{ $index + 1 }}</el-tag>
                <span v-else>{{ $index + 1 }}</span>
              </template>
            </el-table-column>
            <el-table-column prop="salesPersonName" label="销售人员" />
            <el-table-column prop="orderCount" label="订单数" width="80" align="center" />
            <el-table-column prop="totalAmount" label="金额" width="100" align="right">
              <template #default="{ row }">
                ¥{{ formatNumber(row.totalAmount) }}
              </template>
            </el-table-column>
          </el-table>
        </el-card>
      </el-col>
    </el-row>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, computed, watch } from 'vue'
import { ElMessage } from 'element-plus'
import * as echarts from 'echarts'
import * as XLSX from 'xlsx'
import axios from 'axios'
import { 
  User, Box, Document, Money, TrendCharts, 
  Search, Refresh, Download, ShoppingCart, 
  Van, PriceTag, TakeawayBox
} from '@element-plus/icons-vue'

// 筛选条件
const filters = reactive({
  timeDimension: 'month',
  dateRange: [],
  salesRegion: '',
  salesPerson: '',
  customer: ''
})

// 日期快捷选项
const dateShortcuts = [
  { text: '最近一周', value: () => getDateRange(7) },
  { text: '最近一月', value: () => getDateRange(30) },
  { text: '最近三月', value: () => getDateRange(90) },
  { text: '最近半年', value: () => getDateRange(180) },
  { text: '最近一年', value: () => getDateRange(365) }
]

function getDateRange(days) {
  const end = new Date()
  const start = new Date()
  start.setTime(start.getTime() - 3600 * 1000 * 24 * days)
  return [start, end]
}

// 图表类型
const chartType = ref('amount')

// 加载状态
const loading = ref(false)

// 核心指标数据
const coreMetrics = ref([
  { label: '订单总数', value: '0', change: 0, icon: 'Document', type: 'primary' },
  { label: '运费总额', value: '¥0', change: 0, icon: 'Money', type: 'success' },
  { label: '其他费用', value: '¥0', change: 0, icon: 'PriceTag', type: 'warning' },
  { label: '合计金额', value: '¥0', change: 0, icon: 'TrendCharts', type: 'danger' },
  { label: '总重量(kg)', value: '0', change: 0, icon: 'TakeawayBox', type: 'info' },
  { label: '客户数量', value: '0', change: 0, icon: 'User', type: 'primary' }
])

// 销售人员列表（从业务数据动态获取）
const salesPersons = ref([])

// 客户列表（从业务数据动态获取）
const customers = ref([])

// 销售区域列表（从业务数据动态获取）
const salesRegions = ref([])

// 原始业务数据
const rawBusinessData = ref([])

// 报表数据
const reportData = ref([])
const tablePage = ref(1)
const tablePageSize = ref(20)
const tableTotal = ref(0)

// 排行数据
const customerRanking = ref([])
const salesPersonRanking = ref([])

// 图表实例
let trendChartInstance = null
let regionChartInstance = null

// 图表容器 ref
const trendChartRef = ref(null)
const regionChartRef = ref(null)

// 初始化
onMounted(() => {
  // 加载真实业务数据（先加载数据）
  loadBusinessData()

  // 设置默认时间范围为本月（1号到月底）
  const now = new Date()
  const start = new Date(now.getFullYear(), now.getMonth(), 1)
  const end = new Date(now.getFullYear(), now.getMonth() + 1, 0) // 当月最后一天
  filters.dateRange = [start, end]

  initCharts()
  fetchReportData()
  fetchRankingData()
})

// 从 localStorage 加载真实业务数据（只从报价管理读取数据）
const loadBusinessData = () => {
  try {
    // 只从报价管理（quotations）获取数据
    const quotationsData = localStorage.getItem('quotations')
    const employeesData = localStorage.getItem('employees')
    const customersData = localStorage.getItem('customers')

    let orders = []
    let employees = []
    let customerList = []

    // 从报价管理获取所有报价单数据（包括快速报价和关联发货单的报价）
    if (quotationsData) {
      const quotations = JSON.parse(quotationsData)
      // 转换报价单格式，统一字段名
      orders = quotations.map(q => {
        // 处理 delivery_date，只保留日期部分（去掉时间）
        let deliveryDate = q.delivery_date || q.created_at?.split('T')[0] || ''
        // 如果日期包含时间部分（如 "2026-03-25 00:00:00"），只取日期部分
        if (deliveryDate && deliveryDate.includes(' ')) {
          deliveryDate = deliveryDate.split(' ')[0]
        }
        
        return {
          ...q,
          order_no: q.order_no || q.quotation_no,
          customer_name: q.customer_name || q.order?.customer?.name,
          sales_person: q.sales_name || q.order?.sales_name,
          total_weight: q.actual_weight || q.charge_weight || 0,
          freight_amount: q.freight_amount || 0,
          other_fees: q.other_fees_details || q.other_fees || [],
          delivery_date: deliveryDate,
          province: q.province || q.order?.province,
          isQuotation: true // 标记为报价单数据
        }
      })
    }

    if (employeesData) {
      employees = JSON.parse(employeesData)
    }

    if (customersData) {
      customerList = JSON.parse(customersData)
    }

    // 销售人员列表从系统员工数据读取（完整列表）
    const salesPersonSet = new Set()
    if (employees.length > 0) {
      employees.forEach(emp => {
        if (emp.status === 'active') {
          salesPersonSet.add(emp.name)
        }
      })
    }
    // 如果没有员工数据，再从报价单中提取作为备选
    if (salesPersonSet.size === 0) {
      orders.forEach(order => {
        if (order.sales_person) {
          salesPersonSet.add(order.sales_person)
        }
      })
    }

    salesPersons.value = Array.from(salesPersonSet).map((name, index) => ({
      id: index + 1,
      name: name
    }))

    // 客户列表从系统客户数据读取（完整列表）
    const customerSet = new Set()
    if (customerList.length > 0) {
      customerList.forEach(cust => {
        customerSet.add(cust.customer_name || cust.name)
      })
    }
    // 如果没有客户数据，再从报价单中提取作为备选
    if (customerSet.size === 0) {
      orders.forEach(order => {
        if (order.customer_name) {
          customerSet.add(order.customer_name)
        }
      })
    }

    customers.value = Array.from(customerSet).map((name, index) => ({
      id: index + 1,
      name: name
    }))

    // 提取销售区域列表（从订单的地址信息中推断）
    const regionSet = new Set()
    orders.forEach(order => {
      if (order.province) {
        regionSet.add(order.province)
      }
    })

    // 如果没有找到区域，使用默认区域
    if (regionSet.size === 0) {
      regionSet.add('华东')
      regionSet.add('华南')
      regionSet.add('华北')
      regionSet.add('华中')
    }

    salesRegions.value = Array.from(regionSet).map((name, index) => ({
      id: index + 1,
      name: name
    }))

    // 保存原始业务数据用于筛选
    rawBusinessData.value = orders

  } catch (error) {
    console.error('加载业务数据失败:', error)
    // 使用默认数据
    salesPersons.value = [
      { id: 1, name: '张三' },
      { id: 2, name: '李四' },
      { id: 3, name: '王五' }
    ]
    customers.value = [
      { id: 1, name: '客户A' },
      { id: 2, name: '客户B' },
      { id: 3, name: '客户C' }
    ]
    salesRegions.value = [
      { id: 1, name: '华东' },
      { id: 2, name: '华南' },
      { id: 3, name: '华北' }
    ]
  }
}

// 初始化图表
const initCharts = () => {
  if (trendChartRef.value && regionChartRef.value) {
    trendChartInstance = echarts.init(trendChartRef.value)
    regionChartInstance = echarts.init(regionChartRef.value)
    
    window.addEventListener('resize', () => {
      trendChartInstance?.resize()
      regionChartInstance?.resize()
    })
  }
}

// 获取报表数据
// 从真实业务数据生成报表数据
const fetchReportData = async () => {
  loading.value = true
  try {
    // 使用真实业务数据
    generateRealData()

    updateCharts()
  } catch (error) {
    console.error('获取报表数据失败:', error)
    ElMessage.error('获取报表数据失败')
  } finally {
    loading.value = false
  }
}

// 从真实业务数据生成报表
const generateRealData = () => {
  // 获取筛选后的原始数据
  let filteredOrders = getFilteredRawData()

  // 按时间范围筛选
  if (filters.dateRange && filters.dateRange.length === 2) {
    // 格式化日期为 YYYY-MM-DD，避免时区问题
    const formatDateStr = (date) => {
      const d = new Date(date)
      const year = d.getFullYear()
      const month = String(d.getMonth() + 1).padStart(2, '0')
      const day = String(d.getDate()).padStart(2, '0')
      return `${year}-${month}-${day}`
    }
    
    const startDate = formatDateStr(filters.dateRange[0])
    const endDate = formatDateStr(filters.dateRange[1])
    
    console.log('[generateRealData] 日期范围:', startDate, '至', endDate)
    console.log('[generateRealData] 筛选前数据条数:', filteredOrders.length)
    
    filteredOrders = filteredOrders.filter(order => {
      // 获取订单日期，处理可能包含时间的情况
      let orderDate = order.delivery_date || order.created_at?.split('T')[0] || ''
      // 如果日期包含时间部分，只取日期部分
      orderDate = orderDate.split(' ')[0]
      
      const isInRange = orderDate >= startDate && orderDate <= endDate
      if (!isInRange) {
        console.log('[generateRealData] 排除数据:', orderDate, '不在范围内')
      }
      return isInRange
    })
    
    console.log('[generateRealData] 筛选后数据条数:', filteredOrders.length)
  }

  // 按日期聚合数据
  const dataMap = new Map()

  filteredOrders.forEach(order => {
    const date = order.delivery_date || order.created_at?.split('T')[0] || '未知'

    if (!dataMap.has(date)) {
      dataMap.set(date, {
        date: date,
        orderCount: 0,
        totalWeight: 0,
        freightAmount: 0,
        otherFeeAmount: 0,
        totalAmount: 0,
        customerCount: new Set()
      })
    }

    const dayData = dataMap.get(date)
    dayData.orderCount++
    dayData.totalWeight += order.total_weight || 0
    dayData.freightAmount += order.freight_amount || 0
    dayData.otherFeeAmount += order.other_fees?.reduce((sum, fee) => sum + (fee.amount || 0), 0) || 0
    dayData.customerCount.add(order.customer_name)
  })

  // 转换为数组并计算合计
  const data = Array.from(dataMap.values()).map(item => ({
    date: item.date,
    orderCount: item.orderCount,
    totalWeight: Math.round(item.totalWeight),
    freightAmount: Math.round(item.freightAmount),
    otherFeeAmount: Math.round(item.otherFeeAmount),
    totalAmount: Math.round(item.freightAmount + item.otherFeeAmount),
    avgFreight: item.orderCount > 0 ? (item.freightAmount / item.orderCount).toFixed(2) : 0,
    customerCount: item.customerCount.size
  }))

  // 按日期排序
  data.sort((a, b) => new Date(a.date) - new Date(b.date))

  reportData.value = data
  tableTotal.value = data.length

  // 更新核心指标
  const totals = data.reduce((acc, item) => ({
    orderCount: acc.orderCount + item.orderCount,
    freightAmount: acc.freightAmount + item.freightAmount,
    otherFeeAmount: acc.otherFeeAmount + item.otherFeeAmount,
    totalAmount: acc.totalAmount + item.totalAmount,
    totalWeight: acc.totalWeight + item.totalWeight,
    customerCount: acc.customerCount + item.customerCount
  }), { orderCount: 0, freightAmount: 0, otherFeeAmount: 0, totalAmount: 0, totalWeight: 0, customerCount: 0 })

  coreMetrics.value[0].value = totals.orderCount.toLocaleString('zh-CN')
  coreMetrics.value[1].value = '¥' + formatNumber(totals.freightAmount)
  coreMetrics.value[2].value = '¥' + formatNumber(totals.otherFeeAmount)
  coreMetrics.value[3].value = '¥' + formatNumber(totals.totalAmount)
  coreMetrics.value[4].value = formatNumber(Math.round(totals.totalWeight))
  coreMetrics.value[5].value = totals.customerCount.toLocaleString('zh-CN')
}

// 获取排行数据
// 从真实业务数据获取排行数据
const fetchRankingData = async () => {
  // 获取筛选后的原始数据
  let filteredOrders = getFilteredRawData()

  // 按时间范围筛选
  if (filters.dateRange && filters.dateRange.length === 2) {
    // 格式化日期为 YYYY-MM-DD，避免时区问题
    const formatDateStr = (date) => {
      const d = new Date(date)
      const year = d.getFullYear()
      const month = String(d.getMonth() + 1).padStart(2, '0')
      const day = String(d.getDate()).padStart(2, '0')
      return `${year}-${month}-${day}`
    }
    
    const startDate = formatDateStr(filters.dateRange[0])
    const endDate = formatDateStr(filters.dateRange[1])
    
    filteredOrders = filteredOrders.filter(order => {
      // 获取订单日期，处理可能包含时间的情况
      let orderDate = order.delivery_date || order.created_at?.split('T')[0] || ''
      // 如果日期包含时间部分，只取日期部分
      orderDate = orderDate.split(' ')[0]
      
      return orderDate >= startDate && orderDate <= endDate
    })
  }

  // 统计客户排行
  const customerMap = new Map()
  filteredOrders.forEach(order => {
    const customerName = order.customer_name || '未知客户'
    if (!customerMap.has(customerName)) {
      customerMap.set(customerName, { orderCount: 0, totalAmount: 0 })
    }
    const data = customerMap.get(customerName)
    data.orderCount++
    data.totalAmount += (order.freight_amount || 0) + (order.other_fees?.reduce((sum, fee) => sum + (fee.amount || 0), 0) || 0)
  })

  customerRanking.value = Array.from(customerMap.entries())
    .map(([customerName, data]) => ({
      customerName,
      orderCount: data.orderCount,
      totalAmount: Math.round(data.totalAmount)
    }))
    .sort((a, b) => b.totalAmount - a.totalAmount)
    .slice(0, 10)

  // 统计销售人员排行
  const salesPersonMap = new Map()
  filteredOrders.forEach(order => {
    const salesPersonName = order.sales_person || '未知'
    if (!salesPersonMap.has(salesPersonName)) {
      salesPersonMap.set(salesPersonName, { orderCount: 0, totalAmount: 0 })
    }
    const data = salesPersonMap.get(salesPersonName)
    data.orderCount++
    data.totalAmount += (order.freight_amount || 0) + (order.other_fees?.reduce((sum, fee) => sum + (fee.amount || 0), 0) || 0)
  })

  salesPersonRanking.value = Array.from(salesPersonMap.entries())
    .map(([salesPersonName, data]) => ({
      salesPersonName,
      orderCount: data.orderCount,
      totalAmount: Math.round(data.totalAmount)
    }))
    .sort((a, b) => b.totalAmount - a.totalAmount)
    .slice(0, 10)
}

// 更新图表
const updateCharts = () => {
  if (!trendChartInstance || !regionChartInstance) {
    // 如果图表实例不存在，尝试重新初始化
    if (trendChartRef.value && regionChartRef.value) {
      trendChartInstance = echarts.init(trendChartRef.value)
      regionChartInstance = echarts.init(regionChartRef.value)
    } else {
      return
    }
  }

  const dates = reportData.value.map(item => item.date)
  const values = reportData.value.map(item => {
    switch (chartType.value) {
      case 'amount': return item.totalAmount
      case 'count': return item.orderCount
      case 'weight': return item.totalWeight
      default: return item.totalAmount
    }
  })

  const typeLabels = { amount: '金额', count: '单量', weight: '重量' }

  // 使用 notMerge: true 强制完全替换配置，确保图表正确更新
  trendChartInstance.setOption({
    tooltip: { trigger: 'axis' },
    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
    xAxis: { type: 'category', data: dates },
    yAxis: { type: 'value', name: typeLabels[chartType.value] },
    series: [{
      data: values,
      type: 'line',
      smooth: true,
      areaStyle: {
        color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
          { offset: 0, color: 'rgba(64, 158, 255, 0.3)' },
          { offset: 1, color: 'rgba(64, 158, 255, 0.05)' }
        ])
      },
      itemStyle: { color: '#409EFF' }
    }]
  }, { notMerge: true, lazyUpdate: false })

  // 从真实数据计算区域分布
  const regionData = getRegionDistributionData()

  regionChartInstance.setOption({
    tooltip: { trigger: 'item' },
    legend: { orient: 'vertical', left: 'left' },
    series: [{
      type: 'pie',
      radius: ['40%', '70%'],
      avoidLabelOverlap: false,
      itemStyle: { borderRadius: 10, borderColor: '#fff', borderWidth: 2 },
      label: { show: false, position: 'center' },
      emphasis: { label: { show: true, fontSize: 20, fontWeight: 'bold' } },
      data: regionData
    }]
  })
}

// 获取区域分布数据（从真实业务数据）
const getRegionDistributionData = () => {
  let filteredOrders = getFilteredRawData()

  // 按时间范围筛选
  if (filters.dateRange && filters.dateRange.length === 2) {
    // 格式化日期为 YYYY-MM-DD，避免时区问题
    const formatDateStr = (date) => {
      const d = new Date(date)
      const year = d.getFullYear()
      const month = String(d.getMonth() + 1).padStart(2, '0')
      const day = String(d.getDate()).padStart(2, '0')
      return `${year}-${month}-${day}`
    }
    
    const startDate = formatDateStr(filters.dateRange[0])
    const endDate = formatDateStr(filters.dateRange[1])
    
    filteredOrders = filteredOrders.filter(order => {
      // 获取订单日期，处理可能包含时间的情况
      let orderDate = order.delivery_date || order.created_at?.split('T')[0] || ''
      // 如果日期包含时间部分，只取日期部分
      orderDate = orderDate.split(' ')[0]
      
      return orderDate >= startDate && orderDate <= endDate
    })
  }

  // 按区域统计金额
  const regionMap = new Map()
  filteredOrders.forEach(order => {
    const region = order.province || '其他'
    if (!regionMap.has(region)) {
      regionMap.set(region, 0)
    }
    regionMap.set(region, regionMap.get(region) + (order.freight_amount || 0))
  })

  return Array.from(regionMap.entries())
    .map(([name, value]) => ({ name, value: Math.round(value) }))
    .sort((a, b) => b.value - a.value)
}

// 筛选条件变化处理 - 实现联动更新
const handleFilterChange = () => {
  // 根据当前筛选条件更新其他筛选选项
  updateFilterOptions()
  // 更新数据
  fetchReportData()
}

// 根据当前筛选条件更新筛选选项
// 注意：销售人员和客户列表始终显示完整列表（从系统数据读取），不根据筛选条件动态过滤
// 只有销售区域根据当前数据动态更新
const updateFilterOptions = () => {
  // 销售人员和客户列表保持完整（从系统数据读取），不根据筛选条件动态减少
  // 这样可以确保用户可以选择任何销售人员或客户进行筛选

  // 只更新销售区域选项（根据当前筛选后的数据）
  const filteredData = getFilteredRawData()
  const regionSet = new Set()
  filteredData.forEach(order => {
    if (order.province) {
      regionSet.add(order.province)
    }
  })

  // 保留当前选中的区域（如果在筛选后的数据中）
  const currentRegion = filters.salesRegion
  const newRegions = Array.from(regionSet).map((name, index) => ({
    id: index + 1,
    name: name
  }))

  // 如果当前选中的区域不在新列表中，清空选择
  if (currentRegion && !regionSet.has(currentRegion)) {
    filters.salesRegion = ''
  }

  salesRegions.value = newRegions
}

// 根据当前筛选条件获取原始数据
const getFilteredRawData = () => {
  let data = rawBusinessData.value

  // 按销售区域筛选
  if (filters.salesRegion) {
    data = data.filter(order => order.province === filters.salesRegion)
  }

  // 按销售人员筛选
  if (filters.salesPerson) {
    data = data.filter(order => order.sales_person === filters.salesPerson)
  }

  // 按客户筛选
  if (filters.customer) {
    data = data.filter(order => order.customer_name === filters.customer)
  }

  return data
}

// 重置筛选
const resetFilters = () => {
  filters.timeDimension = 'month'
  filters.salesRegion = ''
  filters.salesPerson = ''
  filters.customer = ''
  const now = new Date()
  const start = new Date(now.getFullYear(), now.getMonth(), 1)
  const end = new Date(now.getFullYear(), now.getMonth() + 1, 0) // 当月最后一天
  filters.dateRange = [start, end]

  // 重新加载所有筛选选项
  loadBusinessData()
  fetchReportData()
}

// 时间维度变化
const handleTimeDimensionChange = () => {
  // 根据时间维度自动设置日期范围
  const now = new Date()
  let start = new Date()
  let end = new Date()
  
  switch (filters.timeDimension) {
    case 'day':
      // 最近7天
      start.setTime(now.getTime() - 3600 * 1000 * 24 * 7)
      break
    case 'week':
      // 最近4周
      start.setTime(now.getTime() - 3600 * 1000 * 24 * 28)
      break
    case 'month':
      // 本月（1号到月底）
      start = new Date(now.getFullYear(), now.getMonth(), 1)
      // 设置结束日期为当月最后一天
      end = new Date(now.getFullYear(), now.getMonth() + 1, 0)
      break
    case 'quarter':
      // 本季度（第一天到季度最后一天）
      const quarter = Math.floor(now.getMonth() / 3)
      start = new Date(now.getFullYear(), quarter * 3, 1)
      // 设置结束日期为季度最后一天
      end = new Date(now.getFullYear(), quarter * 3 + 3, 0)
      break
    case 'year':
      // 本年（1月1号到12月31号）
      start = new Date(now.getFullYear(), 0, 1)
      // 设置结束日期为当年最后一天
      end = new Date(now.getFullYear(), 11, 31)
      break
  }
  
  filters.dateRange = [start, end]
  fetchReportData()
}

// 表格分页
const handleTableSizeChange = (size) => {
  tablePageSize.value = size
  fetchReportData()
}

const handleTablePageChange = (page) => {
  tablePage.value = page
}

// 查看详情
const viewDetail = (row) => {
  ElMessage.info(`查看 ${row.date} 的详细数据`)
}

// 导出Excel
const exportToExcel = () => {
  ElMessage.success('正在导出Excel文件...')
  
  // 创建工作簿
  const wb = XLSX.utils.book_new()
  
  // 准备数据
  const headers = ['日期', '订单数', '总重量(kg)', '运费金额', '其他费用', '合计金额', '平均运费', '客户数']
  const rows = reportData.value.map(item => [
    item.date,
    item.orderCount,
    item.totalWeight,
    item.freightAmount,
    item.otherFeeAmount,
    item.totalAmount,
    item.avgFreight,
    item.customerCount
  ])
  
  // 创建工作表
  const ws = XLSX.utils.aoa_to_sheet([headers, ...rows])
  
  // 设置列宽
  ws['!cols'] = [
    { wch: 12 },  // 日期
    { wch: 10 },  // 订单数
    { wch: 15 },  // 总重量
    { wch: 15 },  // 运费金额
    { wch: 15 },  // 其他费用
    { wch: 15 },  // 合计金额
    { wch: 12 },  // 平均运费
    { wch: 10 }   // 客户数
  ]
  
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
  XLSX.utils.book_append_sheet(wb, ws, '数据报表')
  
  // 下载文件
  const fileName = `数据报表_${new Date().toISOString().split('T')[0]}.xlsx`
  XLSX.writeFile(wb, fileName)
  
  ElMessage.success('导出成功')
}

// 格式化数字
// 格式化金额数字 - 智能小数位显示
// 整数显示2位小数，小数显示实际位数（最多4位）
const formatNumber = (num) => {
  if (num === undefined || num === null || num === '') return '0.00'
  const value = Number(num)
  if (isNaN(value)) return '0.00'

  // 检查是否为整数
  if (Number.isInteger(value)) {
    return value.toFixed(2) // 整数显示2位小数
  }

  // 小数部分，去除末尾多余的0，最多保留4位
  const str = value.toString()
  if (str.includes('.')) {
    const [intPart, decPart] = str.split('.')
    // 去除末尾的0，但保留有效小数位
    const trimmedDec = decPart.replace(/0+$/, '')
    // 最多保留4位小数
    const finalDec = trimmedDec.slice(0, 4)
    return finalDec ? `${intPart}.${finalDec}` : `${intPart}.00`
  }

  return value.toFixed(2)
}

// 监听图表类型变化
watch(chartType, () => {
  updateCharts()
})
</script>

<style scoped lang="scss">
.dashboard {
  padding: 20px;
}

.filter-card {
  margin-bottom: 20px;
  
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  
  .header-actions {
    display: flex;
    gap: 10px;
  }
}

.stat-cards {
  margin-bottom: 20px;
}

// 简化版统计卡片
.stat-card-simple {
  background: #fff;
  border-radius: 8px;
  padding: 16px 12px;
  text-align: center;
  transition: all 0.3s ease;
  cursor: pointer;
  border: 1px solid #e4e7ed;

  &:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
    transform: translateY(-2px);
  }

  .stat-label-text {
    font-size: 13px;
    color: #606266;
    margin-bottom: 8px;
    font-weight: 500;
  }

  .stat-value-text {
    font-size: 22px;
    font-weight: 600;
    color: #303133;
    margin-bottom: 6px;
    line-height: 1.2;
  }

  .stat-change-text {
    font-size: 12px;
    font-weight: 500;

    &.up {
      color: #67c23a;
    }

    &.down {
      color: #f56c6c;
    }
  }

  // 响应式字体大小
  @media (max-width: 768px) {
    padding: 12px 8px;

    .stat-label-text {
      font-size: 11px;
      margin-bottom: 6px;
    }

    .stat-value-text {
      font-size: 16px;
      margin-bottom: 4px;
    }

    .stat-change-text {
      font-size: 10px;
    }
  }

  @media (min-width: 769px) and (max-width: 1200px) {
    .stat-label-text {
      font-size: 12px;
    }

    .stat-value-text {
      font-size: 18px;
    }

    .stat-change-text {
      font-size: 11px;
    }
  }

  @media (min-width: 1201px) {
    .stat-label-text {
      font-size: 13px;
    }

    .stat-value-text {
      font-size: 22px;
    }

    .stat-change-text {
      font-size: 12px;
    }
  }
}

.chart-row {
  margin-bottom: 20px;
}

.chart-container {
  height: 350px;
}

.table-row {
  margin-bottom: 20px;

  .table-wrapper {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
  }

  .data-table {
    font-size: 13px;

    :deep(.el-table__header) {
      th {
        background-color: #f5f7fa !important;
        font-weight: 600;
        color: #606266;
        border-bottom: 1px solid #e4e7ed;
        padding: 0 8px;

        .cell {
          line-height: 20px;
          display: flex;
          align-items: center;
          justify-content: flex-end;
          white-space: nowrap;
          overflow: hidden;
          text-overflow: ellipsis;
        }

        // 修复排序箭头样式
        .caret-wrapper {
          display: inline-flex;
          align-items: center;
          margin-left: 4px;
          position: relative;
          width: 14px;
          height: 14px;
          vertical-align: middle;
        }

        &.is-sortable .cell {
          cursor: pointer;
          justify-content: flex-end;
        }

        // 序号和日期列左对齐
        &:first-child .cell,
        &:nth-child(2) .cell {
          justify-content: center;
        }
      }
    }

    :deep(.el-table__row) {
      transition: background-color 0.2s;

      &:hover {
        background-color: #f5f7fa !important;
      }

      td {
        border-bottom: 1px solid #ebeef5;
        padding: 8px;
      }

      &:nth-child(even) {
        background-color: #fafafa;
      }
    }

    .amount-cell {
      font-family: 'Microsoft YaHei', sans-serif;
      color: #606266;

      &.total {
        color: #f56c6c;
        font-weight: 600;
      }
    }
  }
}

.rank-row {
  margin-bottom: 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}
</style>
