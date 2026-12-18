<template>
  <div class="order-merge-page">
    <el-card class="page-header" shadow="never">
      <template #header>
        <div class="header-content">
          <div>
            <h2 class="page-title">合并计费</h2>
            <p class="page-subtitle">将同一客户的多个发货单合并重量，统一生成报价单</p>
          </div>
          <el-button @click="goToRecords">
            <el-icon><Document /></el-icon>
            合并记录
          </el-button>
        </div>
      </template>
    </el-card>

    <el-card class="filter-card" shadow="never">
      <el-form :inline="true" :model="filterForm" class="filter-form">
        <el-form-item label="选择客户" required>
          <el-select
            v-model="filterForm.customer_id"
            placeholder="请选择客户"
            clearable
            filterable
            style="width: 280px"
            @change="handleCustomerChange"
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
            placeholder="订单号/发货单号"
            clearable
            style="width: 200px"
            @keyup.enter="handleSearch"
          />
        </el-form-item>

        <el-form-item label="发货日期">
          <el-date-picker
            v-model="filterForm.date_range"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
            style="width: 240px"
            @change="handleSearch"
          />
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

    <div v-if="!filterForm.customer_id" class="empty-tip">
      <el-empty description="请先选择客户" />
    </div>

    <template v-else>
      <el-row :gutter="20" class="merge-content">
        <el-col :span="14">
          <el-card shadow="never" v-loading="loading">
            <template #header>
              <div class="card-header">
                <span>可合并发货单</span>
                <div class="header-actions">
                  <el-button size="small" @click="handleExport">
                    <el-icon><Download /></el-icon>导出Excel
                  </el-button>
                  <el-tag type="info">共 {{ availableOrders.length }} 条</el-tag>
                </div>
              </div>
            </template>

            <el-table
              :data="availableOrders"
              @selection-change="handleSelectionChange"
              row-key="id"
              border
              height="500"
            >
              <el-table-column type="selection" width="55" />
              <el-table-column label="发货单号" min-width="140">
                <template #default="{ row }">
                  {{ formatOrderNo(row.order_no) }}
                </template>
              </el-table-column>
              <el-table-column prop="source_order_no" label="订单号" min-width="120" />
              <el-table-column label="部门" width="100">
                <template #default="{ row }">
                  {{ row.customer_department?.name || row.department || '-' }}
                </template>
              </el-table-column>
              <el-table-column label="地址" min-width="160" show-overflow-tooltip>
                <template #default="{ row }">
                  {{ getFullAddress(row) }}
                </template>
              </el-table-column>
              <el-table-column label="重量" width="90" align="right">
                <template #default="{ row }">
                  {{ formatWeight(getOrderWeight(row)) }}
                </template>
              </el-table-column>
              <el-table-column label="发货日期" width="110">
                <template #default="{ row }">
                  {{ row.delivery_date ? dayjs(row.delivery_date).format('YYYY-MM-DD') : '-' }}
                </template>
              </el-table-column>
            </el-table>
          </el-card>
        </el-col>

        <el-col :span="10">
          <el-card shadow="never" class="preview-card">
            <template #header>
              <div class="card-header">
                <span>合并计费预览</span>
                <el-tag v-if="selectedOrders.length > 0" type="warning">
                  已选 {{ selectedOrders.length }} 单
                </el-tag>
              </div>
            </template>

            <div v-if="selectedOrders.length === 0" class="empty-preview">
              <el-empty description="请在左侧勾选需要合并的发货单" />
            </div>

            <template v-else>
              <div class="preview-section">
                <h4>已选订单</h4>
                <el-scrollbar max-height="150px">
                  <div
                    v-for="order in selectedOrders"
                    :key="order.id"
                    class="selected-order-item"
                  >
                    <span class="order-no">{{ formatOrderNo(order.order_no) }}</span>
                    <span class="order-weight">{{ formatWeight(getOrderWeight(order)) }} kg</span>
                    <el-button type="danger" link size="small" @click="removeOrder(order)">
                      移除
                    </el-button>
                  </div>
                </el-scrollbar>
              </div>

              <el-divider />

              <div class="preview-section">
                <h4>合并目标地址</h4>
                <el-form label-position="top" class="address-form">
                  <el-form-item label="省市区">
                    <el-cascader
                      v-model="mergeAddress.region"
                      :options="regionData"
                      :props="{ value: 'value', label: 'label' }"
                      placeholder="请选择省市区"
                      style="width: 100%"
                      @change="handleRegionChange"
                    />
                    <div
                      v-if="selectedOrders.length > 0 && mergeAddress.region.length === 0 && (selectedOrders[0].province || selectedOrders[0].city || selectedOrders[0].district)"
                      class="address-fallback"
                    >
                      <el-text type="warning">
                        未匹配到标准省市区编码，原始地址：
                        {{ selectedOrders[0].province }}
                        {{ selectedOrders[0].city }}
                        {{ selectedOrders[0].district }}
                        （请手动选择上方省市区）
                      </el-text>
                    </div>
                  </el-form-item>
                  <el-form-item label="详细地址">
                    <el-input
                      v-model="mergeAddress.detail_address"
                      type="textarea"
                      :rows="2"
                      placeholder="请输入详细地址"
                    />
                  </el-form-item>
                </el-form>
              </div>

              <el-divider />

              <div class="preview-section">
                <h4>其他费用</h4>
                <div v-if="otherFeeRules.length === 0" class="empty-fees">
                  <el-text type="info">暂无其他费用规则</el-text>
                </div>
                <div
                  v-for="(fee, index) in selectedOtherFees"
                  :key="index"
                  class="other-fee-row"
                >
                  <el-select
                    v-model="fee.rule_id"
                    placeholder="选择费用项"
                    clearable
                    style="flex: 1"
                    @change="previewMergeData"
                  >
                    <el-option
                      v-for="rule in otherFeeRules"
                      :key="rule.id"
                      :label="rule.fee_name"
                      :value="rule.id"
                    />
                  </el-select>
                  <el-input-number
                    v-model="fee.quantity"
                    :min="0"
                    :precision="2"
                    style="width: 120px; margin-left: 8px"
                    @change="previewMergeData"
                  />
                  <el-button
                    type="danger"
                    link
                    style="margin-left: 8px"
                    @click="removeOtherFee(index)"
                  >
                    删除
                  </el-button>
                </div>
                <el-button
                  v-if="otherFeeRules.length > 0"
                  type="primary"
                  link
                  size="small"
                  @click="addOtherFee"
                >
                  <el-icon><Plus /></el-icon>添加费用项
                </el-button>
              </div>

              <el-divider />

              <div class="preview-section">
                <h4>计费信息</h4>
                <div class="info-row">
                  <span>合并总重量</span>
                  <span class="value">{{ formatWeight(previewData.total_weight || totalWeight) }} kg</span>
                </div>
                <div class="info-row">
                  <span>合并总件数</span>
                  <span class="value">{{ previewData.total_quantity || totalQuantity }} 件</span>
                </div>
                <div class="info-row">
                  <span>计费车型</span>
                  <span class="value">{{ previewData.vehicle_type_name || selectedOrders[0]?.vehicle_type_name || '-' }}</span>
                </div>
                <div class="info-row highlight">
                  <span>运费</span>
                  <span class="value">¥ {{ formatMoney(previewData.freight_amount) }}</span>
                </div>
                <div class="info-row highlight">
                  <span>其他费用</span>
                  <span class="value">¥ {{ formatMoney(previewData.other_fees_total) }}</span>
                </div>
                <div class="info-row total">
                  <span>预计合计</span>
                  <span class="value">¥ {{ formatMoney(previewData.total_amount) }}</span>
                </div>
              </div>

              <el-alert
                v-if="previewData.freight_amount === 0 && previewData.total_amount === 0"
                type="warning"
                :closable="false"
                show-icon
                class="preview-warning"
              >
                未匹配到运费规则，请先配置对应区域和车型的运费规则，或确认后端服务正常。
              </el-alert>

              <el-button
                type="primary"
                size="large"
                style="width: 100%; margin-top: 16px"
                :disabled="selectedOrders.length < 2 || submitting"
                :loading="submitting"
                @click="handleMerge"
              >
                确认合并并生成报价单
              </el-button>
            </template>
          </el-card>
        </el-col>
      </el-row>
    </template>

    <!-- 确认弹窗 -->
    <el-dialog
      v-model="confirmVisible"
      title="合并计费确认"
      width="500px"
      :close-on-click-modal="false"
    >
      <el-alert
        type="warning"
        :closable="false"
        show-icon
        title="合并后将只生成一条统一报价单"
        description="原始发货单将不再单独计费，确认后不可撤销。"
        style="margin-bottom: 16px"
      />

      <div class="confirm-info">
        <div class="info-row">
          <span>客户</span>
          <span>{{ currentCustomer?.customer_name }}</span>
        </div>
        <div class="info-row">
          <span>合并订单数</span>
          <span>{{ selectedOrders.length }} 单</span>
        </div>
        <div class="info-row">
          <span>合并总重量</span>
          <span>{{ formatWeight(previewData.total_weight || totalWeight) }} kg</span>
        </div>
        <div class="info-row">
          <span>合并目标地址</span>
          <span>{{ getMergeFullAddress() }}</span>
        </div>
        <div class="info-row">
          <span>预计运费</span>
          <span>¥ {{ formatMoney(previewData.freight_amount) }}</span>
        </div>
        <div class="info-row total">
          <span>预计合计</span>
          <span>¥ {{ formatMoney(previewData.total_amount) }}</span>
        </div>
      </div>

      <template #footer>
        <el-button @click="confirmVisible = false">取消</el-button>
        <el-button type="primary" :loading="submitting" @click="confirmMerge">
          确认合并
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, watch, nextTick } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Search, Refresh, Document, Plus, Download } from '@element-plus/icons-vue'
import { regionData, codeToText } from 'element-china-area-data'
import axios from 'axios'
import dayjs from 'dayjs'
import { exportToExcel } from '../utils/excelExport.js'
import { formatOrderNo } from '../utils/orderNo.js'
import {
  fetchAvailableOrders,
  previewMerge,
  createMergeGroup,
} from '../composables/useOrderMerge.js'

const router = useRouter()

const loading = ref(false)
const submitting = ref(false)
const confirmVisible = ref(false)

const customers = ref([])
const availableOrders = ref([])
const selectedOrders = ref([])
const previewData = ref({})
const otherFeeRules = ref([])
const selectedOtherFees = ref([])

const filterForm = reactive({
  customer_id: '',
  keyword: '',
  date_range: [],
})

const mergeAddress = reactive({
  region: [],
  detail_address: '',
})

// 计算总重量：有 items 时优先从 items 重算（items.quantity 本身就是总重量kg）
// 无 items 时才用 order.total_weight（兼容历史脏数据）
const getOrderWeight = (order) => {
  // 1. 有 items 明细：优先从 items 重新计算
  if (order.items && order.items.length > 0) {
    // 第一层：sum(item.quantity) — quantity 字段本身就是总重量
    let w = order.items.reduce((sum, item) => sum + (parseFloat(item.quantity) || 0), 0)
    if (w > 0) return w
    // 第二层：sum(item.total_weight)
    w = order.items.reduce((sum, item) => sum + (parseFloat(item.total_weight) || 0), 0)
    if (w > 0) return w
    // 第三层：unit_weight × pieces（兼容性兜底）
    w = order.items.reduce((sum, item) => {
      const uw = parseFloat(item.unit_weight) || 0
      const pc = parseInt(item.pieces) || 0
      return sum + uw * pc
    }, 0)
    if (w > 0) return w
  }
  // 2. 没有 items 或都为0：fallback 到 order.total_weight
  return parseFloat(order.total_weight) || 0
}

const totalWeight = computed(() => {
  return selectedOrders.value.reduce((sum, order) => sum + getOrderWeight(order), 0)
})

const totalQuantity = computed(() => {
  return selectedOrders.value.reduce((sum, order) => {
    let qty = parseInt(order.total_quantity) || 0
    if (qty === 0 && order.items && order.items.length > 0) {
      qty = order.items.reduce((s, item) => s + (parseInt(item.quantity) || parseInt(item.pieces) || 0), 0)
    }
    return sum + qty
  }, 0)
})

const currentCustomer = computed(() => {
  return customers.value.find(c => c.id === filterForm.customer_id)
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
    // 降级从 localStorage 获取
    const stored = localStorage.getItem('customers')
    if (stored) {
      customers.value = JSON.parse(stored)
    }
  }
}

// 加载其他费用规则
const loadOtherFeeRules = async () => {
  try {
    const response = await axios.get('/api/other-fee-rules', { params: { is_active: true } })
    if (response.data?.success) {
      otherFeeRules.value = response.data.data || []
    }
  } catch (error) {
    console.error('获取其他费用规则失败:', error)
    // 降级从 localStorage 的 V2 规则转换
    const stored = localStorage.getItem('otherFeeRules_v2')
    if (stored) {
      const v2Rules = JSON.parse(stored)
      const rules = []
      v2Rules.forEach(feeType => {
        if (feeType.region_configs && feeType.region_configs.length > 0) {
          feeType.region_configs.forEach((config, index) => {
            rules.push({
              id: `${feeType.fee_type_id}_${index}`,
              fee_name: `${feeType.fee_type_name} - ${config.name || '默认区域'}`,
              pricing_type: config.pricing_type,
              unit_price: config.unit_price || 0,
              unit: config.unit || '次',
            })
          })
        }
      })
      otherFeeRules.value = rules
    }
  }
}

// 添加其他费用
const addOtherFee = () => {
  selectedOtherFees.value.push({
    rule_id: '',
    quantity: 1,
  })
}

// 删除其他费用
const removeOtherFee = (index) => {
  selectedOtherFees.value.splice(index, 1)
  previewMergeData()
}

// 客户变更
const handleCustomerChange = async () => {
  selectedOrders.value = []
  previewData.value = {}
  mergeAddress.region = []
  mergeAddress.detail_address = ''

  if (!filterForm.customer_id) {
    availableOrders.value = []
    return
  }

  await loadAvailableOrders()
}

// 加载可合并发货单
const loadAvailableOrders = async () => {
  loading.value = true
  try {
    const params = {
      keyword: filterForm.keyword,
    }
    if (filterForm.date_range && filterForm.date_range.length === 2) {
      params.date_from = filterForm.date_range[0]
      params.date_to = filterForm.date_range[1]
    }

    availableOrders.value = await fetchAvailableOrders(filterForm.customer_id, params)
    // 调试：检查订单数据
    if (availableOrders.value.length > 0) {
      const o = availableOrders.value[0]
      console.log('[OrderMerge] 第一个订单数据:', {
        total_weight: o.total_weight,
        items_count: o.items?.length || 0,
        items: o.items?.map(i => ({
          total_weight: i.total_weight,
          unit_weight: i.unit_weight,
          pieces: i.pieces,
          quantity: i.quantity,
          goods_name: i.goods_name
        }))
      })
    }
  } finally {
    loading.value = false
  }
}

// 搜索
const handleSearch = () => {
  if (!filterForm.customer_id) {
    ElMessage.warning('请先选择客户')
    return
  }
  loadAvailableOrders()
}

// 重置筛选
const resetFilter = () => {
  filterForm.keyword = ''
  filterForm.date_range = []
  loadAvailableOrders()
}

// 导出可合并发货单
const handleExport = () => {
  const columns = [
    { key: 'order_no', label: '发货单号', width: 20, formatter: v => formatOrderNo(v) },
    { key: 'source_order_no', label: '订单号', width: 20 },
    { key: 'department', label: '部门', width: 15, formatter: (_, row) => row.customer_department?.name || row.department || '-' },
    { key: 'address', label: '地址', width: 30, formatter: (_, row) => getFullAddress(row) },
    { key: 'total_weight', label: '重量(kg)', width: 12, formatter: v => v || 0 },
    { key: 'delivery_date', label: '发货日期', width: 15, formatter: (_, row) => row.delivery_date ? dayjs(row.delivery_date).format('YYYY-MM-DD') : '-' },
  ]
  exportToExcel(availableOrders.value, columns, `可合并发货单_${dayjs().format('YYYYMMDD')}`)
}

// 直辖市省级简码（element-china-area-data 中直辖市的市级是"市辖区"，code为 省级+01）
const DIRECT_CITY_PREFIXES = ['11', '12', '31', '50']

// 将后端区域编码转换成 el-cascader 可识别的级联路径
// element-china-area-data 使用不定长编码：
//   省级: 2位 (如 "11")
//   市级: 4位 (如 "1101" 代表"市辖区")
//   区县级: 6位 (如 "110109")
const normalizeMergeRegion = (provinceCode, cityCode, districtCode, provinceName = '', cityName = '', districtName = '') => {
  let province = String(provinceCode || '').trim()
  let city = String(cityCode || '').trim()
  let district = String(districtCode || '').trim()

  // 如果编码缺失，通过名称反查
  if (!province && provinceName) {
    province = findCodeByRegionName(provinceName, 'province')
  }
  if (!city && cityName) {
    city = findCodeByRegionName(cityName, 'city', province)
  }
  if (!district && districtName) {
    district = findCodeByRegionName(districtName, 'district', city || province)
  }

  if (!province) {
    return []
  }

  // 标准化编码长度以匹配 element-china-area-data:
  // 省级: 必须是2位
  if (province.length === 6) {
    province = province.substring(0, 2)
  } else if (province.length === 4) {
    province = province.substring(0, 2)
  }

  const prefix2 = province

  // 构造市级编码
  // 直辖市: 如果 city 为空或是"01"/"0100"，构造为 province + "01" = 4位
  if (DIRECT_CITY_PREFIXES.includes(prefix2)) {
    if (!city || city === '0' || city === '00' || city === '01' || city === '0100') {
      city = prefix2 + '01'  // "1101" = 市辖区
    } else if (city.length === 2) {
      city = prefix2 + city  // 补齐为4位
    } else if (city.length === 6) {
      city = city.substring(0, 4)
    }
  } else {
    // 非直辖市: city 应该是4位
    if (city.length === 2) {
      city = prefix2 + city  // 补齐为4位 (如 "13" + "01" = "1301")
    } else if (city.length === 6) {
      city = city.substring(0, 4)
    }
  }

  // 构造区县编码: 必须是6位
  if (district) {
    if (district.length === 4) {
      district = city + district.substring(2)
    } else if (district.length === 2) {
      district = city + '0' + district
    }
    // 如果已经是6位，保持不变
  }

  const result = [province]
  if (city) {
    result.push(city)
  }
  if (district && district.length === 6) {
    result.push(district)
  }
  return result
}

// 根据区域名称从 regionData 反查编码
const findCodeByRegionName = (name, level, parentCode = '') => {
  if (!name) return ''
  const normalized = name.replace(/\s+/g, '').trim()
  const suffixMap = {
    province: ['特别行政区', '自治区', '省', '市'],
    city: ['地区', '盟', '州', '市'],
    district: ['区', '县', '市'],
  }
  const suffixes = suffixMap[level] || []

  const tryMatch = (targetName) => {
    if (level === 'province') {
      const found = regionData.find(p => p.label === targetName)
      return found ? found.value : ''
    }
    if (level === 'city' && parentCode) {
      const province = regionData.find(p => p.value === parentCode || p.value.substring(0, 2) === parentCode.substring(0, 2))
      if (province) {
        const found = province.children?.find(c => c.label === targetName)
        return found ? found.value : ''
      }
    }
    if (level === 'district' && parentCode) {
      for (const province of regionData) {
        for (const city of (province.children || [])) {
          if (city.value === parentCode || city.value.substring(0, 4) === parentCode.substring(0, 4)) {
            const found = city.children?.find(d => d.label === targetName)
            if (found) return found.value
          }
        }
      }
    }
    return ''
  }

  let code = tryMatch(normalized)
  if (code) return code

  for (const suffix of suffixes) {
    if (normalized.endsWith(suffix) && normalized.length > suffix.length) {
      code = tryMatch(normalized.slice(0, -suffix.length))
      if (code) return code
    }
  }

  return ''
}

// 选择变化：自动填充合并目标地址为第一个选中发货单的地址
const handleSelectionChange = (selection) => {
  selectedOrders.value = selection

  if (selection.length > 0) {
    const first = selection[0]
    mergeAddress.detail_address = first.detail_address || ''

    console.log('[OrderMerge] first order address fields:', {
      province_code: first.province_code,
      city_code: first.city_code,
      district_code: first.district_code,
      province: first.province,
      city: first.city,
      district: first.district,
      detail_address: first.detail_address
    })

    const region = normalizeMergeRegion(
      first.province_code,
      first.city_code,
      first.district_code,
      first.province,
      first.city,
      first.district
    )
    
    console.log('[OrderMerge] normalized region:', region)
    
    // 延迟赋值，确保 el-cascader 初始化完成
    setTimeout(() => {
      mergeAddress.region = region
      previewMergeData()
    }, 100)
  } else {
    mergeAddress.region = []
    mergeAddress.detail_address = ''
  }
}

// 移除已选
const removeOrder = (order) => {
  selectedOrders.value = selectedOrders.value.filter(o => o.id !== order.id)
}

// 区域变更
const handleRegionChange = (value) => {
  if (value && value.length >= 2) {
    previewMergeData()
  }
}

// 预览合并
const previewMergeData = async () => {
  if (selectedOrders.value.length < 2) {
    previewData.value = {}
    return
  }

  const [provinceCode, cityCode, districtCode] = mergeAddress.region
  const firstOrder = selectedOrders.value[0]

  // 确保传给后端的是字符串类型，避免参数校验失败
  const data = {
    customer_id: filterForm.customer_id,
    order_ids: selectedOrders.value.map(o => o.id),
    vehicle_type_id: firstOrder.vehicle_type_id,
    province_code: String(provinceCode || firstOrder.province_code || ''),
    city_code: String(cityCode || firstOrder.city_code || ''),
    district_code: String(districtCode || firstOrder.district_code || ''),
    detail_address: mergeAddress.detail_address || firstOrder.detail_address,
    other_fees: selectedOtherFees.value
      .filter(fee => fee.rule_id)
      .map(fee => ({ rule_id: fee.rule_id, quantity: fee.quantity })),
  }

  try {
    previewData.value = await previewMerge(data) || {}
  } catch (error) {
    ElMessage.error(error.message || '预览合并计费失败')
    previewData.value = {}
  }
}

// 合并按钮
const handleMerge = async () => {
  if (selectedOrders.value.length < 2) {
    ElMessage.warning('请至少选择 2 个发货单')
    return
  }

  await previewMergeData()
  confirmVisible.value = true
}

// 确认合并
const confirmMerge = async () => {
  submitting.value = true
  try {
    const [provinceCode, cityCode, districtCode] = mergeAddress.region
    const firstOrder = selectedOrders.value[0]

    const data = {
      customer_id: filterForm.customer_id,
      order_ids: selectedOrders.value.map(o => o.id),
      vehicle_type_id: firstOrder.vehicle_type_id,
      province_code: provinceCode || firstOrder.province_code,
      city_code: cityCode || firstOrder.city_code,
      district_code: districtCode || firstOrder.district_code,
      detail_address: mergeAddress.detail_address || firstOrder.detail_address,
      other_fees: selectedOtherFees.value
        .filter(fee => fee.rule_id)
        .map(fee => ({ rule_id: fee.rule_id, quantity: fee.quantity })),
    }

    const result = await createMergeGroup(data)
    if (result) {
      ElMessage.success('合并计费成功')
      confirmVisible.value = false
      selectedOrders.value = []
      previewData.value = {}
      mergeAddress.region = []
      mergeAddress.detail_address = ''
      await loadAvailableOrders()
    } else {
      ElMessage.error('合并计费失败')
    }
  } catch (error) {
    console.error('合并计费失败:', error)
    ElMessage.error('合并计费失败：' + (error.message || '未知错误'))
  } finally {
    submitting.value = false
  }
}

// 跳转合并记录
const goToRecords = () => {
  router.push('/order-merge-records')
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

// 获取合并目标地址
const getMergeFullAddress = () => {
  const parts = []
  if (mergeAddress.region.length > 0) {
    mergeAddress.region.forEach(code => {
      const text = codeToText[code]
      if (text && text !== '全部') parts.push(text)
    })
  }
  if (mergeAddress.detail_address) parts.push(mergeAddress.detail_address)
  return parts.join('') || getFullAddress(selectedOrders.value[0])
}

// 格式化金额
const formatMoney = (value) => {
  if (value === undefined || value === null) return '0.00'
  return parseFloat(value).toFixed(2)
}

// 格式化重量
const formatWeight = (value) => {
  if (value === undefined || value === null) return '0'
  const num = parseFloat(value)
  if (isNaN(num)) return '0'
  return num.toFixed(2).replace(/\.?0+$/, '')
}

// 监听已选订单变化，自动预览
watch(selectedOrders, () => {
  if (selectedOrders.value.length >= 2) {
    previewMergeData()
  } else {
    previewData.value = {}
  }
}, { deep: true })

onMounted(() => {
  fetchCustomers()
})
</script>

<style scoped>
.order-merge-page {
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

.empty-tip {
  padding: 60px 0;
}

.merge-content {
  margin-top: 0;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.card-header .header-actions {
  display: flex;
  align-items: center;
  gap: 12px;
}

.preview-card {
  height: 100%;
}

.empty-preview {
  padding: 40px 0;
}

.preview-section {
  margin-bottom: 16px;
}

.preview-section h4 {
  margin: 0 0 12px;
  font-size: 14px;
  color: #303133;
}

.selected-order-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 12px;
  margin-bottom: 8px;
  background: #f5f7fa;
  border-radius: 4px;
}

.selected-order-item .order-no {
  flex: 1;
  font-size: 13px;
  color: #303133;
}

.selected-order-item .order-weight {
  margin-right: 12px;
  color: #606266;
  font-size: 13px;
}

.info-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
  border-bottom: 1px solid #f0f0f0;
  font-size: 14px;
  color: #606266;
}

.info-row:last-child {
  border-bottom: none;
}

.info-row .value {
  color: #303133;
  font-weight: 500;
}

.info-row.highlight {
  color: #303133;
}

.info-row.total {
  font-size: 16px;
  font-weight: 600;
  color: #f56c6c;
  padding-top: 12px;
  margin-top: 8px;
  border-top: 2px solid #e4e7ed;
}

.info-row.total .value {
  color: #f56c6c;
}

.preview-warning {
  margin-top: 12px;
}

.confirm-info {
  padding: 0 8px;
}

.confirm-info .info-row {
  padding: 10px 0;
}

.address-form :deep(.el-form-item) {
  margin-bottom: 12px;
}

.address-fallback {
  margin-top: 6px;
  line-height: 1.5;
}
</style>
