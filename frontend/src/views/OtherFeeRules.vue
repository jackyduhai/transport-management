<template>
  <div class="other-fee-rules-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>其他费用规则</span>
          <div class="header-actions">
            <el-button type="warning" @click="goToUnitManagement">
              <el-icon class="el-icon--left"><ScaleToOriginal /></el-icon>
              单位管理
            </el-button>
            <el-button type="primary" @click="handleAdd">
              <el-icon class="el-icon--left"><Plus /></el-icon>
              添加费用项
            </el-button>
          </div>
        </div>
      </template>

      <!-- 搜索栏 -->
      <div class="search-bar mb-4">
        <el-input
          v-model="searchKeyword"
          placeholder="搜索费用名称"
          clearable
          style="width: 300px"
          @input="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-button type="primary" @click="fetchFeeRules">
          <el-icon><Search /></el-icon>
        </el-button>
      </div>

      <!-- 费用规则列表 -->
      <el-table :data="paginatedFeeRuleList" v-loading="loading" border>
        <el-table-column prop="sort_order" label="排序" width="60" align="center" sortable />
        <el-table-column prop="fee_name" label="费用名称" min-width="120" show-overflow-tooltip />
        <el-table-column prop="pricing_type" label="计费方式" width="100">
          <template #default="{ row }">
            <el-tag size="small">{{ getPricingTypeText(row.pricing_type) }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="unit_price" label="单价/阶梯" min-width="350">
          <template #default="{ row }">
            <span v-if="row.pricing_type === 'tiered_weight'" class="price tiered-display">
              <el-tooltip :content="formatTieredRulesDisplay(row)" placement="top" :show-after="500">
                <span>{{ formatTieredRulesDisplay(row) }}</span>
              </el-tooltip>
            </span>
            <span v-else class="price">
              ¥{{ formatAmount(row.unit_price) }}/{{ getUnitDisplayName(row.unit) }}
            </span>
          </template>
        </el-table-column>
        <el-table-column prop="unit" label="单位" width="70" align="center">
          <template #default="{ row }">
            <span v-if="row.pricing_type === 'tiered_weight'">-</span>
            <span v-else>{{ getUnitDisplayName(row.unit) }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="region_names" label="适用区域" width="120" align="center">
          <template #default="{ row }">
            <el-tag v-if="row.is_global !== false && (!row.region_codes || row.region_codes.length === 0) && !row.region_code" type="info" size="small">全局</el-tag>
            <el-tag v-else type="warning" size="small" :title="getRegionDisplayName(row)">
              {{ getRegionDisplayName(row) }}
            </el-tag>
          </template>
        </el-table-column>

        <el-table-column label="操作" width="150" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)" :disabled="row.is_preset && false">
              编辑
            </el-button>
            <el-button type="danger" link @click="handleDelete(row)" :disabled="row.is_preset">
              删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- 分页 -->
      <div class="pagination-container">
        <el-pagination
          v-model:current-page="currentPage"
          v-model:page-size="pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="filteredFeeRuleList.length"
          layout="total, sizes, prev, pager, next"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>

    <!-- 添加/编辑对话框 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑费用规则' : '添加费用项'"
      width="1000px"
      class="large-dialog"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="100px"
      >
        <!-- 费用名称和区域选择放在同一行 -->
        <el-row :gutter="20">
          <el-col :span="12">
            <el-form-item label="费用名称" prop="fee_name">
              <el-input v-model="form.fee_name" placeholder="请输入费用名称" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="适用区域" prop="region_code">
              <div class="region-select-wrapper">
                <el-radio-group v-model="form.is_global" @change="handleRegionTypeChange">
                  <el-radio :label="true">全局通用</el-radio>
                  <el-radio :label="false">指定区域</el-radio>
                </el-radio-group>
                <div v-if="!form.is_global" class="region-select-trigger" @click="showRegionSelector = true">
                  <div v-if="!form.region_codes || form.region_codes.length === 0" class="placeholder">
                    <el-icon><Location /></el-icon>
                    <span>选择区域</span>
                  </div>
                  <div v-else class="selected-region">
                    <el-tag 
                      v-for="(name, index) in form.region_names" 
                      :key="index"
                      size="small" 
                      type="primary"
                      style="margin-right: 4px; margin-bottom: 2px;"
                    >
                      {{ name }}
                    </el-tag>
                  </div>
                  <el-icon class="arrow-icon"><ArrowRight /></el-icon>
                </div>
              </div>
            </el-form-item>
          </el-col>
        </el-row>
        <el-form-item label="计费方式" prop="pricing_type">
          <el-select v-model="form.pricing_type" placeholder="选择计费方式" style="width: 100%" @change="handlePricingTypeChange">
            <el-option label="按次计费" value="per_time" />
            <el-option label="按重量计费" value="per_weight" />
            <el-option label="按数量计费" value="per_quantity" />
            <el-option label="按批次计费" value="per_batch" />
            <el-option label="阶梯计费" value="tiered_weight" />
          </el-select>
        </el-form-item>
        
        <!-- 普通计费方式显示单价和单位 -->
        <template v-if="form.pricing_type !== 'tiered_weight'">
          <el-form-item label="单价" prop="unit_price">
            <el-input-number 
              v-model="form.unit_price" 
              :min="0" 
              :precision="2" 
              :step="0.01"
              style="width: 100%" 
            />
          </el-form-item>
          <el-form-item label="单位" prop="unit">
            <el-select 
              v-model="form.unit" 
              placeholder="选择单位" 
              style="width: 100%"
              @change="handleUnitChange"
            >
              <el-option 
                v-for="unit in getAvailableUnits(form.pricing_type)" 
                :key="unit.code" 
                :label="unit.name" 
                :value="unit.code" 
              />
            </el-select>
          </el-form-item>
        </template>
        
        <!-- 阶梯计费显示阶梯规则配置 -->
        <template v-if="form.pricing_type === 'tiered_weight'">
          <!-- 计量单位选择 -->
          <el-form-item label="计量单位" prop="tiered_unit" required>
            <el-select 
              v-model="form.tiered_unit" 
              placeholder="选择计量单位" 
              style="width: 100%"
              @change="handleTieredUnitChange"
            >
              <el-option-group 
                v-for="group in tieredUnitGroups" 
                :key="group.label" 
                :label="group.label"
              >
                <el-option 
                  v-for="unit in group.units" 
                  :key="unit.code" 
                  :label="unit.name" 
                  :value="unit.code" 
                />
              </el-option-group>
            </el-select>
            <div class="form-tip">
              选择用于阶梯计算的计量单位，系统将基于此单位进行费用计算
            </div>
          </el-form-item>
          
          <!-- 阶梯规则配置 -->
          <el-form-item label="阶梯规则" required>
            <div class="tiered-rules-section">
              <!-- 阶梯规则表格 -->
              <div class="tiered-table-header">
                <div class="tier-col tier-col-index">序号</div>
                <div class="tier-col tier-col-range">数值范围</div>
                <div class="tier-col tier-col-value">
                  <span class="data-label">
                    <el-icon><ScaleToOriginal /></el-icon>
                    最大数值
                  </span>
                  <span class="unit-label">({{ getTieredUnitName() }})</span>
                </div>
                <div class="tier-col tier-col-price">
                  <span class="data-label">
                    <el-icon><Money /></el-icon>
                    对应金额
                  </span>
                  <span class="unit-label">(元/1000kg)</span>
                </div>
                <div class="tier-col tier-col-action">操作</div>
              </div>
              
              <div 
                v-for="(tier, index) in form.tiered_rules" 
                :key="index" 
                class="tier-item"
                :class="{ 'tier-last': index === form.tiered_rules.length - 1 }"
              >
                <div class="tier-col tier-col-index">
                  <el-tag size="small" :type="index === form.tiered_rules.length - 1 ? 'success' : 'primary'">
                    {{ index + 1 }}
                  </el-tag>
                </div>
                <div class="tier-col tier-col-range">
                  <el-tag size="small" :type="index === form.tiered_rules.length - 1 ? 'warning' : 'info'" effect="plain">
                    {{ getTierRangeText(index) }}
                  </el-tag>
                </div>
                <div class="tier-col tier-col-value">
                  <el-input-number 
                    v-model="tier.max_value" 
                    :min="0" 
                    :precision="2"
                    :disabled="index === form.tiered_rules.length - 1"
                    :placeholder="index === form.tiered_rules.length - 1 ? '无上限' : '输入数值'"
                    style="width: 100%"
                    @change="handleTierValueChange(index)"
                  />
                </div>
                <div class="tier-col tier-col-price">
                  <el-input-number 
                    v-model="tier.price" 
                    :min="0" 
                    :precision="2"
                    placeholder="输入金额"
                    style="width: 100%"
                  >
                    <template #prefix>¥</template>
                  </el-input-number>
                </div>
                <div class="tier-col tier-col-action">
                  <el-button 
                    v-if="form.tiered_rules.length > 2 && index !== form.tiered_rules.length - 1" 
                    type="danger" 
                    link 
                    size="small"
                    @click="removeTier(index)"
                  >
                    <el-icon><Delete /></el-icon>
                  </el-button>
                </div>
              </div>
              
              <!-- 添加阶梯按钮 -->
              <div class="tiered-table-footer">
                <el-button type="primary" link @click="addTier" class="add-tier-btn">
                  <el-icon><Plus /></el-icon>
                  添加阶梯
                </el-button>
                <el-button type="info" link @click="resetTieredRules" class="reset-tier-btn">
                  <el-icon><RefreshRight /></el-icon>
                  重置默认
                </el-button>
              </div>
              
              <!-- 阶梯规则预览 -->
              <div v-if="form.tiered_rules.length > 0" class="tiered-preview">
                <div class="preview-title">
                  <el-icon><View /></el-icon>
                  规则预览
                </div>
                <div class="preview-content">
                  {{ formatTieredRulesPreview() }}
                </div>
              </div>
            </div>
          </el-form-item>
        </template>
        <el-form-item label="排序" prop="sort_order">
          <el-input-number v-model="form.sort_order" :min="0" :max="999" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit" :loading="submitting">
          确定
        </el-button>
      </template>
    </el-dialog>

    <!-- 区域选择器弹窗 -->
    <el-dialog
      v-model="showRegionSelector"
      title="选择适用区域"
      width="800px"
      :close-on-click-modal="false"
    >
      <RegionSelector
        v-model="selectedRegions"
        @confirm="onRegionConfirm"
        @cancel="showRegionSelector = false"
      />
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Delete, ScaleToOriginal, Money, RefreshRight, View, Location, ArrowRight, Search } from '@element-plus/icons-vue'
import RegionSelector from '../components/RegionSelector.vue'
import { useUnits, getUnitsFromStorage } from '../composables/useUnits.js'
import { 
  calculateTieredFee, 
  formatTieredRules, 
  createDefaultTieredRules,
  validateTieredRules,
  getUnitType,
  getCalculationValue
} from '../composables/useTieredPricing.js'

const router = useRouter()

// 格式化金额数字 - 智能小数位显示
// 整数显示2位小数，小数显示实际位数（最多4位）
const formatAmount = (value) => {
  if (value === null || value === undefined || value === '') return '0.00'
  const num = Number(value)
  if (isNaN(num)) return '0.00'

  // 检查是否为整数
  if (Number.isInteger(num)) {
    return num.toFixed(2) // 整数显示2位小数
  }

  // 小数部分，去除末尾多余的0，最多保留4位
  const str = num.toString()
  if (str.includes('.')) {
    const [intPart, decPart] = str.split('.')
    // 去除末尾的0，但保留有效小数位
    const trimmedDec = decPart.replace(/0+$/, '')
    // 最多保留4位小数
    const finalDec = trimmedDec.slice(0, 4)
    return finalDec ? `${intPart}.${finalDec}` : `${intPart}.00`
  }

  return num.toFixed(2)
}

const loading = ref(false)
const feeRuleList = ref([])
const dialogVisible = ref(false)
const isEdit = ref(false)
const submitting = ref(false)
const formRef = ref(null)

// 搜索和分页
const searchKeyword = ref('')
const currentPage = ref(1)
const pageSize = ref(10)

// 区域选择器
const showRegionSelector = ref(false)
const selectedRegions = ref([])

const form = ref({
  fee_name: '',
  pricing_type: 'per_time',
  unit_price: 0,
  unit: '次',
  tiered_unit: 'kg', // 阶梯计费单位，默认kg
  sort_order: 0,
  tiered_rules: [],
  // 区域相关字段 - 支持多区域
  region_codes: [], // 多区域代码数组
  region_names: [], // 多区域名称数组
  region_levels: [], // 多区域级别数组
  is_global: true, // 默认为全局规则
})

// 使用单位管理组合式函数
const { getDisplayName, convertPrice } = useUnits()

// 筛选后的费用规则列表
const filteredFeeRuleList = computed(() => {
  let list = feeRuleList.value

  // 搜索关键词筛选
  if (searchKeyword.value) {
    const keyword = searchKeyword.value.toLowerCase()
    list = list.filter(rule => {
      // 搜索费用名称
      if (rule.fee_name?.toLowerCase().includes(keyword)) return true
      return false
    })
  }

  return list
})

// 分页后的规则列表
const paginatedFeeRuleList = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value
  const end = start + pageSize.value
  return filteredFeeRuleList.value.slice(start, end)
})

// 计费方式与默认单位的映射
const pricingTypeUnitMap = {
  per_time: '次',
  per_weight: 'kg',
  per_quantity: '件',
  per_batch: '批',
}

// 阶梯计费单位分组
const tieredUnitGroups = computed(() => {
  const units = getUnitsFromStorage()
  return [
    {
      label: '重量单位',
      units: units.per_weight || []
    },
    {
      label: '数量单位',
      units: units.per_quantity || []
    },
    {
      label: '次数单位',
      units: units.per_time || []
    },
    {
      label: '批次单位',
      units: units.per_batch || []
    }
  ].filter(group => group.units.length > 0)
})

// 获取当前阶梯单位名称
const getTieredUnitName = () => {
  if (!form.value.tiered_unit) return ''
  const allUnits = getUnitsFromStorage()
  for (const type in allUnits) {
    const unit = allUnits[type].find(u => u.code === form.value.tiered_unit)
    if (unit) return unit.name
  }
  return form.value.tiered_unit
}

// 获取阶梯范围文本
const getTierRangeText = (index) => {
  const rules = form.value.tiered_rules
  if (!rules || rules.length === 0) return ''
  
  const isLast = index === rules.length - 1
  const unitName = getTieredUnitName()
  
  if (isLast) {
    if (rules.length === 1) {
      return '全部范围'
    }
    const prevRule = rules[index - 1]
    return `${prevRule.max_value}${unitName}以上`
  } else {
    if (index === 0) {
      return `${rules[index].max_value}${unitName}以下(含)`
    }
    const prevRule = rules[index - 1]
    return `${prevRule.max_value}-${rules[index].max_value}${unitName}(含)`
  }
}

// 格式化阶梯规则预览
const formatTieredRulesPreview = () => {
  return formatTieredRules(form.value.tiered_rules, getTieredUnitName())
}

// 阶梯单位变化处理
const handleTieredUnitChange = (unitCode) => {
  const unitType = getUnitType(unitCode)
  // 根据单位类型重置默认阶梯规则
  form.value.tiered_rules = createDefaultTieredRules(unitType)
}

// 阶梯数值变化处理
const handleTierValueChange = (index) => {
  // 验证阶梯数值递增
  const rules = form.value.tiered_rules
  if (index > 0 && rules[index].max_value <= rules[index - 1].max_value) {
    ElMessage.warning('阶梯数值必须递增')
    rules[index].max_value = rules[index - 1].max_value + 1
  }
}

// 重置阶梯规则
const resetTieredRules = () => {
  const unitType = getUnitType(form.value.tiered_unit || 'kg')
  form.value.tiered_rules = createDefaultTieredRules(unitType)
  ElMessage.success('已重置为默认阶梯规则')
}

const rules = {
  fee_name: [
    { required: true, message: '请输入费用名称', trigger: 'blur' },
    { min: 2, max: 20, message: '长度在 2 到 20 个字符', trigger: 'blur' },
  ],
  pricing_type: [{ required: true, message: '请选择计费方式', trigger: 'change' }],
  unit_price: [
    {
      required: true,
      message: '请输入单价',
      trigger: 'blur',
      validator: (rule, value, callback) => {
        // 阶梯计费不需要单价
        if (form.value.pricing_type === 'tiered_weight') {
          callback()
        } else if (value === undefined || value === null || value === '') {
          callback(new Error('请输入单价'))
        } else {
          callback()
        }
      }
    }
  ],
  unit: [
    {
      required: true,
      message: '请选择单位',
      trigger: 'change',
      validator: (rule, value, callback) => {
        // 阶梯计费不需要单位
        if (form.value.pricing_type === 'tiered_weight') {
          callback()
        } else if (!value) {
          callback(new Error('请选择单位'))
        } else {
          callback()
        }
      }
    }
  ],
}

// 获取区域显示名称
const getRegionDisplayName = (row) => {
  // 兼容新数据（多区域）和旧数据（单区域）
  const names = row.region_names || (row.region_name ? [row.region_name] : [])
  if (names.length === 0) return '指定'
  if (names.length === 1) {
    return names[0].length > 6 ? names[0].substring(0, 6) + '...' : names[0]
  }
  // 多区域显示第一个 + 数量
  const firstName = names[0].length > 4 ? names[0].substring(0, 4) + '...' : names[0]
  return `${firstName}等${names.length}个`
}

// 计费方式文本
const getPricingTypeText = (type) => {
  const map = {
    per_time: '按次',
    per_weight: '按重量',
    per_quantity: '按数量',
    per_batch: '按批次',
    tiered_weight: '阶梯计费',
  }
  return map[type] || type
}

// 格式化阶梯规则显示（列表中使用）
const formatTieredRulesDisplay = (row) => {
  if (!row.tiered_rules || row.tiered_rules.length === 0) return '未配置'
  const unitName = row.tiered_unit ? getUnitDisplayName(row.tiered_unit) : ''
  return formatTieredRules(row.tiered_rules, unitName)
}

// 添加阶梯
const addTier = () => {
  if (!form.value.tiered_rules) {
    form.value.tiered_rules = []
  }
  // 获取倒数第二个阶梯（最后一个是有上限的）
  const rules = form.value.tiered_rules
  const lastLimitedTier = rules.length >= 2 ? rules[rules.length - 2] : null
  const lastTier = rules[rules.length - 1]
  
  // 新阶梯的数值 = 倒数第二个阶梯的数值 + 5，如果没有则默认为5
  const newMaxValue = lastLimitedTier ? lastLimitedTier.max_value + 5 : 5
  
  // 在最后一个（无上限）阶梯之前插入新阶梯
  form.value.tiered_rules.splice(rules.length - 1, 0, {
    max_value: newMaxValue,
    price: lastTier ? lastTier.price : 0,
  })
}

// 删除阶梯
const removeTier = (index) => {
  // 至少需要保留两个阶梯（一个有上限 + 一个无上限）
  if (form.value.tiered_rules.length <= 2) {
    ElMessage.warning('至少需要保留两个阶梯规则（一个有上限阶梯和一个无上限阶梯）')
    return
  }
  // 不能删除最后一个（无上限）阶梯
  if (index === form.value.tiered_rules.length - 1) {
    ElMessage.warning('不能删除最后一个无上限阶梯')
    return
  }
  form.value.tiered_rules.splice(index, 1)
}

// 单位显示名称映射
const getUnitDisplayName = (unit) => getDisplayName(unit)

// 获取可用的单位列表
const getAvailableUnits = (pricingType) => {
  const units = getUnitsFromStorage()
  return units[pricingType] || []
}

// 计费方式变化时自动设置单位
const handlePricingTypeChange = (value) => {
  if (value === 'tiered_weight') {
    // 阶梯计费初始化默认规则（基于重量单位）
    form.value.tiered_unit = 'kg'
    form.value.tiered_rules = createDefaultTieredRules('weight')
    form.value.unit = 'kg'
  } else {
    const units = getAvailableUnits(value)
    if (units.length > 0) {
      form.value.unit = units[0].code
    }
    form.value.tiered_rules = []
    form.value.tiered_unit = ''
  }
}

// 单位变化时自动换算单价（仅重量计费）
const handleUnitChange = (newUnit) => {
  if (form.value.pricing_type !== 'per_weight') return
  
  const currentPrice = form.value.unit_price
  const currentUnit = form.value.unit
  
  // 使用换算函数
  const newPrice = convertPrice(currentPrice, currentUnit, newUnit)
  form.value.unit_price = newPrice
}

// 从 localStorage 获取费用规则
const getFeeRulesFromStorage = () => {
  const stored = localStorage.getItem('otherFeeRules')
  if (stored) {
    const rules = JSON.parse(stored)
    // 数据迁移：将吨(t)单位转换为kg，并更新阶梯规则数值
    let needsUpdate = false
    const migratedRules = rules.map(rule => {
      const newRule = { ...rule }
      // 转换单位
      if (newRule.unit === 't') {
        newRule.unit = 'kg'
        needsUpdate = true
      }
      if (newRule.tiered_unit === 't') {
        newRule.tiered_unit = 'kg'
        // 转换阶梯规则中的数值（吨转kg，乘以1000）
        if (newRule.tiered_rules && newRule.tiered_rules.length > 0) {
          newRule.tiered_rules = newRule.tiered_rules.map(tier => ({
            ...tier,
            max_value: tier.max_value > 0 ? tier.max_value * 1000 : tier.max_value
          }))
        }
        needsUpdate = true
      }
      return newRule
    })
    // 如果有数据被迁移，保存回localStorage
    if (needsUpdate) {
      localStorage.setItem('otherFeeRules', JSON.stringify(migratedRules))
    }
    return migratedRules
  }
  // 预设6项费用
  // 中转费：85元/kg
  const defaultRules = [
    { id: 1, fee_name: '卸货费', pricing_type: 'per_time', unit_price: 50, unit: '次', is_preset: true, is_active: true, sort_order: 1 },
    { id: 2, fee_name: '送货费', pricing_type: 'per_time', unit_price: 30, unit: '次', is_preset: true, is_active: true, sort_order: 2 },
    { id: 3, fee_name: '中转费', pricing_type: 'per_weight', unit_price: 85, unit: 'kg', is_preset: true, is_active: true, sort_order: 3 },
    { id: 4, fee_name: '返空罐', pricing_type: 'per_quantity', unit_price: 100, unit: '件', is_preset: true, is_active: true, sort_order: 4 },
    { id: 5, fee_name: '上工作台', pricing_type: 'per_time', unit_price: 80, unit: '次', is_preset: true, is_active: true, sort_order: 5 },
    { id: 6, fee_name: '返塑料托盘', pricing_type: 'per_quantity', unit_price: 15, unit: '件', is_preset: true, is_active: true, sort_order: 6 },
  ]
  localStorage.setItem('otherFeeRules', JSON.stringify(defaultRules))
  return defaultRules
}

// 保存费用规则到 localStorage
const saveFeeRulesToStorage = (data) => {
  localStorage.setItem('otherFeeRules', JSON.stringify(data))
}

// 获取费用规则列表
const fetchFeeRules = async () => {
  loading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))
    const rules = getFeeRulesFromStorage()
    // 按 sort_order 升序排序，未设置排序值的排在最后
    feeRuleList.value = rules.sort((a, b) => {
      const orderA = a.sort_order ?? Infinity
      const orderB = b.sort_order ?? Infinity
      return orderA - orderB
    })
  } catch (error) {
    console.error('获取费用规则列表失败:', error)
  } finally {
    loading.value = false
  }
}

// 搜索
const handleSearch = () => {
  currentPage.value = 1
}

// 分页大小变化
const handleSizeChange = (val) => {
  pageSize.value = val
  currentPage.value = 1
}

// 页码变化
const handleCurrentChange = (val) => {
  currentPage.value = val
}

// 添加费用项
const handleAdd = () => {
  isEdit.value = false
  form.value = {
    fee_name: '',
    pricing_type: 'per_time',
    unit_price: 0,
    unit: '次',
    tiered_unit: 'kg',
    sort_order: feeRuleList.value.length + 1,
    tiered_rules: [],
    region_codes: [],
    region_names: [],
    region_levels: [],
    is_global: true,
  }
  selectedRegions.value = []
  dialogVisible.value = true
}

// 跳转到单位管理页面
const goToUnitManagement = () => {
  router.push({
    path: '/units',
    query: { from: 'other-fee-rules' }
  })
}

// 编辑费用项
const handleEdit = (row) => {
  isEdit.value = true
  form.value = {
    id: row.id,
    fee_name: row.fee_name,
    pricing_type: row.pricing_type,
    unit_price: row.unit_price,
    unit: row.unit,
    tiered_unit: row.tiered_unit || 'kg',
    sort_order: row.sort_order,
    is_preset: row.is_preset,
    tiered_rules: row.tiered_rules ? [...row.tiered_rules] : [],
    // 兼容旧数据（单区域）和新数据（多区域）
    region_codes: row.region_codes || (row.region_code ? [row.region_code] : []),
    region_names: row.region_names || (row.region_name ? [row.region_name] : []),
    region_levels: row.region_levels || (row.region_level ? [row.region_level] : []),
    is_global: row.is_global !== false, // 默认为true
  }
  // 初始化 selectedRegions
  selectedRegions.value = []
  if (form.value.region_codes && form.value.region_codes.length > 0) {
    for (let i = 0; i < form.value.region_codes.length; i++) {
      selectedRegions.value.push({
        code: form.value.region_codes[i],
        name: form.value.region_names[i],
        level: form.value.region_levels[i] || 1
      })
    }
  }
  dialogVisible.value = true
}

// 提交表单
const handleSubmit = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  // 阶梯计费特殊验证
  if (form.value.pricing_type === 'tiered_weight') {
    if (!form.value.tiered_rules || form.value.tiered_rules.length === 0) {
      ElMessage.warning('请至少配置一个阶梯规则')
      return
    }
    // 验证阶梯规则数据
    for (let i = 0; i < form.value.tiered_rules.length; i++) {
      const tier = form.value.tiered_rules[i]
      if (tier.price === undefined || tier.price === null) {
        ElMessage.warning(`第${i + 1}个阶梯的费用不能为空`)
        return
      }
      // 非最后一项需要验证数值
      if (i < form.value.tiered_rules.length - 1) {
        if (tier.max_value === undefined || tier.max_value === null || tier.max_value <= 0) {
          ElMessage.warning(`第${i + 1}个阶梯的最大数值必须大于0`)
          return
        }
      }
    }
  }

  submitting.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))
    
    let feeRules = getFeeRulesFromStorage()
    
    if (isEdit.value) {
      // 编辑费用项
      const index = feeRules.findIndex(r => r.id === form.value.id)
      if (index !== -1) {
        feeRules[index] = { ...feeRules[index], ...form.value }
      }
      ElMessage.success('费用规则更新成功')
    } else {
      // 新增费用项
      const maxId = feeRules.length > 0 ? Math.max(...feeRules.map(r => r.id)) : 0
      const newRule = {
        id: maxId + 1,
        ...form.value,
        is_preset: false,
        is_active: true,
      }
      feeRules.push(newRule)
      ElMessage.success('费用项创建成功')
    }
    
    saveFeeRulesToStorage(feeRules)
    dialogVisible.value = false
    fetchFeeRules()
  } catch (error) {
    console.error('保存费用规则失败:', error)
    ElMessage.error('保存失败')
  } finally {
    submitting.value = false
  }
}

// 删除费用项
const handleDelete = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除费用项 "${row.fee_name}" 吗？`,
      '确认删除',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await new Promise(resolve => setTimeout(resolve, 300))
    
    let feeRules = getFeeRulesFromStorage()
    feeRules = feeRules.filter(r => r.id !== row.id)
    saveFeeRulesToStorage(feeRules)
    
    ElMessage.success('删除成功')
    fetchFeeRules()
  } catch (error) {
    if (error !== 'cancel') {
      console.error('删除费用项失败:', error)
      ElMessage.error('删除失败')
    }
  }
}

// 状态变更
const handleStatusChange = async (row) => {
  try {
    await new Promise(resolve => setTimeout(resolve, 300))
    
    let feeRules = getFeeRulesFromStorage()
    const index = feeRules.findIndex(r => r.id === row.id)
    if (index !== -1) {
      feeRules[index].is_active = row.is_active
      saveFeeRulesToStorage(feeRules)
    }
    
    ElMessage.success('状态更新成功')
  } catch (error) {
    console.error('更新状态失败:', error)
    ElMessage.error('更新状态失败')
    row.is_active = !row.is_active
  }
}

// 区域类型切换
const handleRegionTypeChange = (isGlobal) => {
  if (isGlobal) {
    form.value.region_codes = []
    form.value.region_names = []
    form.value.region_levels = []
    selectedRegions.value = []
  }
}

// 区域选择确认
const onRegionConfirm = (regions) => {
  // 支持多区域选择
  if (regions && regions.length > 0) {
    form.value.region_codes = regions.map(r => r.code)
    form.value.region_names = regions.map(r => r.name)
    form.value.region_levels = regions.map(r => r.level || 1)
    selectedRegions.value = regions
  } else {
    form.value.region_codes = []
    form.value.region_names = []
    form.value.region_levels = []
    selectedRegions.value = []
  }
  showRegionSelector.value = false
}

onMounted(() => {
  fetchFeeRules()
})
</script>

<style scoped lang="scss">
.other-fee-rules-page {
  padding: 20px;

  // 卡片头部样式优化
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    span {
      font-size: 18px;
      font-weight: 600;
      color: #303133;
    }

    .header-actions {
      display: flex;
      gap: 12px;
    }

    span {
      font-size: 18px;
      font-weight: 600;
      color: #303133;
      letter-spacing: 0.5px;
    }

    .header-actions {
      display: flex;
      gap: 12px;
    }
  }

  // 搜索栏样式
  .search-bar {
    display: flex;
    gap: 12px;
    margin-bottom: 16px;
  }

  // 分页样式
  .pagination-container {
    margin-top: 20px;
    display: flex;
    justify-content: flex-end;
  }

  // 表格样式优化
  :deep(.el-table) {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.04);

    .el-table__header {
      th {
        background-color: #f5f7fa;
        font-weight: 600;
        color: #606266;
        height: 48px;
      }
    }

    .el-table__row {
      transition: background-color 0.2s;

      &:hover {
        background-color: #f5f7fa;
      }

      td {
        padding: 12px 0;
      }
    }
  }

  .alert-content {
    display: flex;
    align-items: center;
  }

  .mb-4 {
    margin-bottom: 16px;
  }

  .price {
    color: var(--el-color-primary);
    font-weight: 500;
  }

  .tiered-display {
    display: inline;
    cursor: pointer;
    padding: 4px 8px;
    background-color: #ecf5ff;
    border-radius: 4px;
    transition: background-color 0.2s;
    word-break: break-all;
    line-height: 1.6;

    &:hover {
      background-color: #d9ecff;
    }
  }

  // 弹窗样式优化
  :deep(.el-dialog) {
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.12);

    .el-dialog__header {
      background: linear-gradient(135deg, #f5f7fa 0%, #e4e7ed 100%);
      padding: 20px 24px;
      margin: 0;
      border-bottom: 1px solid #e4e7ed;

      .el-dialog__title {
        font-size: 18px;
        font-weight: 600;
        color: #303133;
      }

      .el-dialog__headerbtn {
        top: 20px;
        right: 20px;
        width: 32px;
        height: 32px;
        border-radius: 6px;
        transition: all 0.2s;

        &:hover {
          background-color: rgba(0, 0, 0, 0.05);
        }
      }
    }

    .el-dialog__body {
      padding: 24px;
      max-height: 80vh;
      overflow-y: auto;
    }

    .el-dialog__footer {
      padding: 16px 24px;
      border-top: 1px solid #e4e7ed;
      background-color: #fafafa;

      .el-button {
        min-width: 88px;
        height: 36px;
        border-radius: 6px;
        font-weight: 500;
        transition: all 0.2s;

        &:hover {
          transform: translateY(-1px);
        }
      }
    }

    // 大弹窗特殊样式
    &.large-dialog {
      .el-dialog__body {
        padding: 32px 40px;
      }

      .el-form {
        max-width: 900px;
        margin: 0 auto;
      }
    }
  }

  // 表单样式优化
  :deep(.el-form) {
    .el-form-item {
      margin-bottom: 20px;

      &__label {
        font-weight: 500;
        color: #606266;
        padding-right: 16px;
      }

      &__content {
        .el-input,
        .el-select,
        .el-input-number {
          width: 100%;
        }
      }
    }
  }

  // 阶梯规则区域样式优化
  .tiered-rules-section {
    border: 1px solid #e4e7ed;
    border-radius: 10px;
    padding: 20px;
    background: linear-gradient(180deg, #fafafa 0%, #f5f7fa 100%);
    box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.02);

    .tiered-table-header {
      display: flex;
      align-items: center;
      padding: 12px 16px;
      background: linear-gradient(135deg, #ecf5ff 0%, #d9ecff 100%);
      border-radius: 8px;
      margin-bottom: 12px;
      font-weight: 600;
      font-size: 13px;
      color: #606266;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);

      .tier-col {
        display: flex;
        flex-direction: row;
        align-items: center;
        justify-content: center;
        gap: 4px;

        .data-label {
          display: flex;
          align-items: center;
          gap: 6px;
          font-size: 13px;

          .el-icon {
            font-size: 14px;
            color: var(--el-color-primary);
          }
        }

        .unit-label {
          font-size: 11px;
          color: #909399;
          font-weight: normal;
          white-space: nowrap;
        }
      }
    }

    .tier-item {
      display: flex;
      align-items: center;
      margin-bottom: 10px;
      padding: 14px 16px;
      background-color: #fff;
      border-radius: 8px;
      border: 1px solid #ebeef5;
      transition: all 0.25s ease;
      box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);

      &:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        border-color: #c6e2ff;
        transform: translateY(-1px);
      }

      &.tier-last {
        background: linear-gradient(135deg, #f0f9ff 0%, #e6f7ff 100%);
        border-color: #b3d8ff;
        border-style: dashed;
      }
    }

    .tier-col {
      padding: 0 10px;

      &-index {
        width: 50px;
        text-align: center;
      }

      &-range {
        width: 130px;
        text-align: center;
      }

      &-value {
        flex: 1;
        min-width: 120px;

        :deep(.el-input-number) {
          .el-input__wrapper {
            border-radius: 6px;
          }
        }
      }

      &-price {
        flex: 1;
        min-width: 120px;

        :deep(.el-input-number) {
          .el-input__wrapper {
            border-radius: 6px;
          }

          .el-input__prefix {
            color: var(--el-color-danger);
            font-weight: 600;
          }
        }
      }

      &-action {
        width: 50px;
        text-align: center;

        .el-button {
          transition: all 0.2s;

          &:hover {
            transform: scale(1.1);
          }
        }
      }
    }

    .tiered-table-footer {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 16px;
      padding-top: 16px;
      border-top: 1px dashed #dcdfe6;

      .el-button {
        transition: all 0.2s;

        &:hover {
          transform: translateY(-1px);
        }
      }
    }

    .tiered-preview {
      margin-top: 16px;
      padding: 16px;
      background: linear-gradient(135deg, #f0f9ff 0%, #ffffff 100%);
      border-radius: 8px;
      border: 1px solid #d9ecff;
      box-shadow: 0 2px 8px rgba(64, 158, 255, 0.08);

      .preview-title {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 14px;
        font-weight: 600;
        color: #303133;
        margin-bottom: 10px;

        .el-icon {
          color: var(--el-color-success);
          font-size: 16px;
        }
      }

      .preview-content {
        font-size: 13px;
        color: #606266;
        line-height: 1.8;
        word-break: break-all;
        padding-left: 24px;
      }
    }
  }

  .form-tip {
    font-size: 12px;
    color: #909399;
    margin-top: 6px;
    line-height: 1.5;
    padding: 4px 8px;
    background-color: #f5f7fa;
    border-radius: 4px;
    border-left: 3px solid #e4e7ed;
  }

  // 区域选择样式
  .region-select-wrapper {
    display: flex;
    flex-direction: column;
    gap: 8px;

    .el-radio-group {
      display: flex;
      gap: 16px;

      .el-radio {
        margin-right: 0;
      }
    }
  }

  .region-select-trigger {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 12px;
    height: 32px;
    border: 1px solid var(--el-border-color);
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.2s;
    background-color: #fff;

    &:hover {
      border-color: var(--el-color-primary);
    }

    .placeholder {
      display: flex;
      align-items: center;
      gap: 8px;
      color: var(--el-text-color-placeholder);
      font-size: 13px;
    }

    .selected-region {
      display: flex;
      align-items: center;
    }

    .arrow-icon {
      color: var(--el-text-color-secondary);
      font-size: 14px;
    }
  }

  // 响应式适配
  @media (max-width: 768px) {
    .card-header {
      flex-direction: column;
      gap: 12px;
      align-items: flex-start;

      .header-actions {
        width: 100%;
        justify-content: flex-end;
      }
    }

    .tiered-rules-section {
      padding: 12px;

      .tiered-table-header {
        display: none;
      }

      .tier-item {
        flex-wrap: wrap;
        gap: 10px;
        padding: 12px;

        .tier-col {
          &-index {
            width: auto;
          }

          &-range {
            width: 100%;
            order: -1;
            margin-bottom: 8px;
          }

          &-value,
          &-price {
            flex: 1;
            min-width: calc(50% - 40px);
          }

          &-action {
            width: 40px;
          }
        }
      }

      .tiered-preview {
        .preview-content {
          padding-left: 0;
        }
      }
    }

    :deep(.el-dialog) {
      width: 95% !important;
      margin: 10px auto;

      .el-dialog__body {
        padding: 16px;
      }
    }
  }
}
</style>
