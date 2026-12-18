<template>
  <div class="other-fee-rules-v2-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>其他费用规则</span>
          <div class="header-actions">
            <el-button @click="handleExportDialog">
              <el-icon class="el-icon--left"><Download /></el-icon>
              导出Excel
            </el-button>
            <el-button type="warning" @click="goToUnitManagement">
              <el-icon class="el-icon--left"><ScaleToOriginal /></el-icon>
              单位管理
            </el-button>
            <el-button type="primary" @click="handleAdd">
              <el-icon class="el-icon--left"><Plus /></el-icon>
              添加费用类型
            </el-button>
          </div>
        </div>
      </template>

      <!-- 搜索栏 -->
      <div class="search-bar mb-4">
        <el-input
          v-model="searchKeyword"
          placeholder="搜索费用类型名称"
          clearable
          style="width: 300px"
          @input="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-cascader
          v-model="regionFilter"
          :options="regionData"
          :props="{ value: 'value', label: 'label', children: 'children', checkStrictly: true }"
          placeholder="区域筛选"
          clearable
          style="width: 220px"
          @change="handleRegionFilterChange"
        />
        <el-button type="primary" @click="loadRules">
          <el-icon><Search /></el-icon>
        </el-button>
      </div>

      <!-- 批量操作栏 -->
      <div v-if="selectedRules.length > 0" class="batch-actions-bar mb-4">
        <span class="batch-info">已选择 {{ selectedRules.length }} 条规则</span>
        <el-button-group>
          <el-button type="primary" @click="handleBatchDiscount">
            <el-icon><Discount /></el-icon>
            批量设置折扣
          </el-button>
          <el-button type="warning" @click="handleBatchPrice">
            <el-icon><Money /></el-icon>
            批量修改价格
          </el-button>
          <el-button type="danger" @click="handleBatchDelete">
            <el-icon><Delete /></el-icon>
            批量删除
          </el-button>
        </el-button-group>
        <el-button link @click="clearSelection">取消选择</el-button>
      </div>

      <!-- 规则列表 -->
      <el-table
        :data="paginatedRulesList"
        style="width: 100%"
        v-loading="loading"
        border
        @selection-change="handleSelectionChange"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column type="index" width="60" label="序号" align="center" />
        <el-table-column label="费用类型" min-width="150">
          <template #default="{ row }">
            <el-tag size="default" type="primary">
              {{ row.fee_type_name }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column min-width="420" align="left">
          <template #header>
            <div class="combined-header">
              <span class="header-region">区域配置</span>
              <span class="header-pricing">计费方式</span>
              <span class="header-price">价格</span>
            </div>
          </template>
          <template #default="{ row }">
            <div class="combined-config-list">
              <div
                v-for="(config, idx) in row.region_configs"
                :key="idx"
                class="combined-config-row"
              >
                <div class="combined-col region-col">
                  <div class="config-name">{{ config.name || '区域配置 ' + (idx + 1) }}</div>
                  <div class="config-detail">{{ getFullRegionDetail(config) }}</div>
                </div>
                <div class="combined-col pricing-col">
                  <el-tag size="small" :type="getPricingTypeTagType(config.pricing_type)">
                    {{ getPricingTypeText(config.pricing_type) }}
                  </el-tag>
                </div>
                <div class="combined-col price-col">
                  <span class="price-preview">{{ getPricePreview(config) }}</span>
                </div>
              </div>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-model="row.is_active"
              @change="(val) => handleStatusChange(row, val)"
            />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="handleEdit(row)">
              <el-icon><Edit /></el-icon>编辑
            </el-button>
            <el-button type="primary" link size="small" @click="handleCopy(row)">
              <el-icon><CopyDocument /></el-icon>复制
            </el-button>
            <el-button type="danger" link size="small" @click="handleDelete(row)">
              <el-icon><Delete /></el-icon>删除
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
          :total="filteredRulesList.length"
          layout="total, sizes, prev, pager, next"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>

    <!-- 编辑/新增对话框 - 层级化配置 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑费用规则' : '添加费用类型'"
      width="1000px"
      destroy-on-close
    >
      <el-steps :active="currentStep" finish-status="success" simple class="mb-4">
        <el-step title="添加费用类型" />
        <el-step title="配置区域" />
        <el-step title="选择计费方式" />
        <el-step title="配置价格" />
      </el-steps>

      <!-- 步骤1: 添加费用类型 -->
      <div v-if="currentStep === 0" class="step-content">
        <h3>费用类型信息</h3>
        <el-form :model="form" label-width="100px">
          <el-form-item label="费用名称" required>
            <el-input v-model="form.fee_type_name" placeholder="请输入费用名称" />
          </el-form-item>
          <el-form-item label="排序">
            <el-input-number v-model="form.sort_order" :min="0" :precision="0" />
          </el-form-item>
        </el-form>
      </div>

      <!-- 步骤2: 配置区域 -->
      <div v-if="currentStep === 1" class="step-content">
        <h3>选择适用区域</h3>
        <div class="region-config-section">
          <div v-for="(regionConfig, idx) in form.region_configs" :key="idx" class="region-config-card">
            <div class="region-config-header">
              <span>{{ regionConfig.name || '区域配置 ' + (idx + 1) }}</span>
              <el-button
                type="danger"
                link
                size="small"
                @click="removeRegionConfig(idx)"
                v-if="form.region_configs.length > 1"
              >
                <el-icon><Delete /></el-icon>删除
              </el-button>
            </div>
            <div class="region-name-input">
              <el-input
                v-model="regionConfig.name"
                placeholder="请输入区域配置名称（如：华东地区、京津冀等）"
                clearable
                style="width: 100%"
              >
                <template #prepend>配置名称</template>
              </el-input>
            </div>
            <div class="region-selector-wrapper">
              <el-button type="primary" @click="openDistrictSelector(idx)">
                <el-icon><Location /></el-icon>
                选择区域 ({{ regionConfig.region_codes?.length || 0 }}个)
              </el-button>
              <div v-if="regionConfig.region_codes?.length > 0" class="selected-districts-preview">
                <el-tag
                  v-for="code in regionConfig.region_codes.slice(0, 5)"
                  :key="code"
                  size="small"
                  class="district-tag"
                >
                  {{ getDistrictName(code) }}
                </el-tag>
                <el-tag v-if="regionConfig.region_codes.length > 5" size="small" type="info">
                  +{{ regionConfig.region_codes.length - 5 }}
                </el-tag>
              </div>
            </div>
          </div>
          <el-button type="primary" link @click="addRegionConfig">
            <el-icon><Plus /></el-icon>添加区域配置
          </el-button>
        </div>
      </div>

      <!-- 步骤3: 选择计费方式 -->
      <div v-if="currentStep === 2" class="step-content">
        <h3>选择计费方式</h3>
        <div v-for="(regionConfig, idx) in form.region_configs" :key="idx" class="pricing-type-section">
          <div class="section-title">
            <div class="region-name">{{ regionConfig.name || '区域配置 ' + (idx + 1) }}</div>
            <div class="region-detail">{{ getFullRegionDetail(regionConfig) }}</div>
          </div>
          <el-radio-group v-model="regionConfig.pricing_type" size="default">
            <el-radio-button value="per_time">按次计费</el-radio-button>
            <el-radio-button value="per_weight">按重量计费</el-radio-button>
            <el-radio-button value="per_quantity">按数量计费</el-radio-button>
            <el-radio-button value="per_batch">按批次计费</el-radio-button>
            <el-radio-button value="tiered">阶梯计费</el-radio-button>
          </el-radio-group>
        </div>
      </div>

      <!-- 步骤4: 配置价格 -->
      <div v-if="currentStep === 3" class="step-content">
        <h3>配置价格参数</h3>
        <div v-for="(regionConfig, idx) in form.region_configs" :key="idx" class="price-config-section">
          <div class="section-title">
            <div class="region-name">{{ regionConfig.name || '区域配置 ' + (idx + 1) }}</div>
            <div class="region-detail">{{ getFullRegionDetail(regionConfig) }}</div>
            <div class="pricing-type">计费方式: {{ getPricingTypeText(regionConfig.pricing_type) }}</div>
          </div>
          
          <!-- 按次/重量/数量/批次计费 -->
          <div v-if="regionConfig.pricing_type !== 'tiered'" class="simple-price-config">
            <el-form-item :label="getUnitLabel(regionConfig.pricing_type)">
              <el-input-number
                v-model="regionConfig.unit_price"
                :min="0"
                :precision="3"
                style="width: 200px"
              />
              <span class="unit">元/{{ getUnitText(regionConfig.pricing_type) }}</span>
            </el-form-item>
          </div>

          <!-- 阶梯计费 -->
          <div v-else class="tiered-price-config">
            <div
              v-for="(tier, tierIdx) in regionConfig.tiered_rules"
              :key="tierIdx"
              class="tier-row"
            >
              <el-input-number
                v-model="tier.min"
                :min="0"
                :precision="0"
                placeholder="最小值"
                style="width: 120px"
              />
              <span class="separator">-</span>
              <el-input-number
                v-model="tier.max"
                :min="0"
                :precision="0"
                placeholder="最大值，0表示无上限"
                style="width: 160px"
              />
              <span class="separator">:</span>
              <el-input-number
                v-model="tier.price"
                :min="0"
                :precision="3"
                placeholder="价格(元)"
                style="width: 120px"
              />
              <el-button
                type="danger"
                link
                @click="removeTierRule(idx, tierIdx)"
                v-if="regionConfig.tiered_rules.length > 1"
              >
                <el-icon><Delete /></el-icon>
              </el-button>
            </div>
            <el-button type="primary" link @click="addTierRule(idx)">
              <el-icon><Plus /></el-icon>添加阶梯
            </el-button>
          </div>
        </div>

        <el-form-item label="启用状态" class="mt-4">
          <el-switch v-model="form.is_active" />
        </el-form-item>
      </div>

      <template #footer>
        <el-button v-if="currentStep > 0" @click="prevStep">上一步</el-button>
        <el-button v-if="currentStep < 3" type="primary" @click="nextStep">下一步</el-button>
        <el-button v-if="currentStep === 3" type="primary" @click="handleSubmit" :loading="submitLoading">
          保存
        </el-button>
        <el-button @click="dialogVisible = false">取消</el-button>
      </template>
    </el-dialog>

    <!-- 区域选择对话框 -->
    <el-dialog
      v-model="showDistrictSelector"
      title="选择适用区域"
      width="800px"
      :close-on-click-modal="false"
    >
      <DistrictSelector
        v-model="selectedDistricts"
        :exclude-regions="excludeRegions"
        @confirm="handleDistrictConfirm"
      />
    </el-dialog>

    <!-- 批量设置折扣对话框 -->
    <el-dialog v-model="batchDiscountDialogVisible" title="批量设置折扣" width="500px">
      <el-form :model="batchDiscountForm" label-width="120px">
        <el-form-item label="折扣比例">
          <el-input-number v-model="batchDiscountForm.discount" :min="1" :max="100" :precision="0" />
          <span class="unit">%</span>
        </el-form-item>
        <el-form-item label="生效日期">
          <el-date-picker
            v-model="batchDiscountForm.effectiveDate"
            type="date"
            placeholder="选择生效日期"
            style="width: 100%"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="batchDiscountDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmBatchDiscount">确定</el-button>
      </template>
    </el-dialog>

    <!-- 批量修改价格对话框 -->
    <el-dialog v-model="batchPriceDialogVisible" title="批量修改价格" width="500px">
      <el-form :model="batchPriceForm" label-width="120px">
        <el-form-item label="调整方式">
          <el-radio-group v-model="batchPriceForm.adjustmentType">
            <el-radio-button value="percentage">百分比</el-radio-button>
            <el-radio-button value="fixed">固定金额</el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item :label="batchPriceForm.adjustmentType === 'percentage' ? '调整比例' : '调整金额'">
          <el-input-number v-model="batchPriceForm.value" :precision="3" />
          <span class="unit">{{ batchPriceForm.adjustmentType === 'percentage' ? '%' : '元' }}</span>
          <div class="form-tip">
            {{ batchPriceForm.adjustmentType === 'percentage' ? '正数表示上调，负数表示下调' : '正数表示增加，负数表示减少' }}
          </div>
        </el-form-item>
        <el-form-item label="生效日期">
          <el-date-picker
            v-model="batchPriceForm.effectiveDate"
            type="date"
            placeholder="选择生效日期"
            style="width: 100%"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="batchPriceDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmBatchPrice">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import * as XLSX from 'xlsx'
import {
  Plus, Search, Edit, Delete, Location, Discount, Money, ScaleToOriginal,
  CopyDocument, Download
} from '@element-plus/icons-vue'
import { regionData } from 'element-china-area-data'
import DistrictSelector from '../components/DistrictSelector.vue'
import { useOtherFeeRulesV2, PRICING_TYPES } from '../composables/useOtherFeeRulesV2.js'

// 使用路由
const router = useRouter()

// 使用V2其他费用规则管理
const { rules, loading, loadRules, saveRule, deleteRule, batchSetDiscount, batchAdjustPrice, getPricingTypeText } = useOtherFeeRulesV2()

// 搜索和筛选
const searchKeyword = ref('')
const regionFilter = ref('')

// 分页
const currentPage = ref(1)
const pageSize = ref(10)

// 对话框和步骤
const dialogVisible = ref(false)
const isEdit = ref(false)
const currentStep = ref(0)
const submitLoading = ref(false)

// 区域选择器
const showDistrictSelector = ref(false)
const selectedDistricts = ref([])
const currentEditingRegionIndex = ref(0)

// 表单数据
const form = ref({
  id: null,
  fee_type_id: '',
  fee_type_name: '',
  region_configs: [],
  sort_order: 0,
  is_active: true
})

// 批量操作
const selectedRules = ref([])
const batchDiscountDialogVisible = ref(false)
const batchPriceDialogVisible = ref(false)
const batchDiscountForm = ref({ discount: 100 })
const batchPriceForm = ref({ adjustmentType: 'percentage', value: 0 })

// 构建区域代码到名称的映射
const districtMap = computed(() => {
  const map = {}
  regionData.forEach(province => {
    province.children?.forEach(city => {
      city.children?.forEach(district => {
        map[district.value] = district.label
      })
    })
  })
  return map
})

// 所有区域列表
const allRegions = computed(() => {
  const regions = []
  regionData.forEach(province => {
    province.children?.forEach(city => {
      city.children?.forEach(district => {
        regions.push({ code: district.value, name: district.label })
      })
    })
  })
  return regions
})

// 筛选后的规则列表
const filteredRulesList = computed(() => {
  let result = rules.value || []
  
  // 按费用名称搜索
  if (searchKeyword.value) {
    const keyword = searchKeyword.value.toLowerCase()
    result = result.filter(rule => 
      rule.fee_type_name?.toLowerCase().includes(keyword)
    )
  }
  
  // 按区域筛选 - 支持级联选择器的值
  if (regionFilter.value && regionFilter.value.length > 0) {
    const filterCode = regionFilter.value[regionFilter.value.length - 1]
    result = result.filter(rule =>
      rule.region_configs?.some(rc => 
        rc.region_codes?.includes(filterCode) || 
        rc.region_names?.includes(filterCode)
      )
    )
  }
  
  return result
})

// 分页后的规则列表
const paginatedRulesList = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value
  const end = start + pageSize.value
  return filteredRulesList.value.slice(start, end)
})

// 排除的区域
const excludeRegions = computed(() => {
  const used = new Set()
  rules.value.forEach(rule => {
    if (rule.id === form.value.id) return
    if (rule.fee_type_id === form.value.fee_type_id) {
      rule.region_configs?.forEach(config => {
        config.region_codes?.forEach(code => used.add(code))
      })
    }
  })
  return Array.from(used)
})

// 初始化表单
const initForm = () => {
  form.value = {
    id: null,
    fee_type_id: '',
    fee_type_name: '',
    region_configs: [{
      name: '',
      region_codes: [],
      region_names: [],
      pricing_type: 'per_time',
      unit_price: 0,
      tiered_rules: [{ min: 0, max: 100, price: 0 }]
    }],
    sort_order: rules.value.length + 1,
    is_active: true
  }
  currentStep.value = 0
}

// 步骤控制
const nextStep = () => {
  if (currentStep.value === 0 && !form.value.fee_type_name) {
    ElMessage.warning('请输入费用名称')
    return
  }
  if (currentStep.value === 1) {
    const hasEmptyRegion = form.value.region_configs.some(rc => !rc.region_codes?.length)
    if (hasEmptyRegion) {
      ElMessage.warning('请为所有区域配置选择适用区域')
      return
    }
  }
  currentStep.value++
}

const prevStep = () => {
  currentStep.value--
}

// 区域配置操作
const addRegionConfig = () => {
  const newIndex = form.value.region_configs.length + 1
  form.value.region_configs.push({
    name: `区域配置 ${newIndex}`,
    region_codes: [],
    region_names: [],
    pricing_type: 'per_time',
    unit_price: 0,
    tiered_rules: [{ min: 0, max: 100, price: 0 }]
  })
}

const removeRegionConfig = (index) => {
  form.value.region_configs.splice(index, 1)
}

// 阶梯规则操作
const addTierRule = (regionIndex) => {
  const rules = form.value.region_configs[regionIndex].tiered_rules
  const lastRule = rules[rules.length - 1]
  rules.push({
    min: lastRule?.max || 0,
    max: 0,
    price: 0
  })
}

const removeTierRule = (regionIndex, tierIndex) => {
  form.value.region_configs[regionIndex].tiered_rules.splice(tierIndex, 1)
}

// 区域选择
const openDistrictSelector = (index) => {
  currentEditingRegionIndex.value = index
  selectedDistricts.value = form.value.region_configs[index].region_codes?.map(code => ({
    code,
    name: districtMap.value[code] || code
  })) || []
  showDistrictSelector.value = true
}

const handleDistrictConfirm = (districts) => {
  const codes = districts.map(d => d.code)
  const names = districts.map(d => d.name)
  form.value.region_configs[currentEditingRegionIndex.value].region_codes = codes
  form.value.region_configs[currentEditingRegionIndex.value].region_names = names
  showDistrictSelector.value = false
}

// 获取区域显示名称
const getRegionDisplayName = (config) => {
  if (!config.region_codes?.length) return '全局'
  if (config.region_codes.length === 1) {
    return config.region_names?.[0] || districtMap.value[config.region_codes[0]] || config.region_codes[0]
  }
  return `${config.region_names?.[0] || districtMap.value[config.region_codes[0]]} 等${config.region_codes.length}个区域`
}

// 获取完整区域详情（包含省市区）
const getFullRegionDetail = (config) => {
  if (!config.region_codes?.length) return '全国通用'
  
  const names = config.region_codes.map(code => {
    return districtMap.value[code] || code
  })
  
  if (names.length <= 3) {
    return names.join('、')
  }
  return `${names.slice(0, 3).join('、')} 等${names.length}个区域`
}

// 获取区域名称
const getDistrictName = (code) => {
  return districtMap.value[code] || code
}

// 计费方式标签
const getPricingTypeTagType = (type) => {
  const types = {
    per_time: 'primary',
    per_weight: 'success',
    per_quantity: 'warning',
    per_batch: 'info',
    tiered: 'danger'
  }
  return types[type] || 'info'
}

// 价格预览
const getPricePreview = (config) => {
  if (config.pricing_type === 'tiered') {
    if (config.tiered_rules?.length > 0) {
      const prices = config.tiered_rules.map(t => t.price)
      const min = Math.min(...prices)
      const max = Math.max(...prices)
      return min === max ? `¥${min.toFixed(3)}` : `¥${min.toFixed(3)}-${max.toFixed(3)}`
    }
    return '未配置'
  }
  return `¥${(config.unit_price || 0).toFixed(3)}/${getUnitText(config.pricing_type)}`
}

// 单位标签
const getUnitLabel = (type) => {
  const labels = {
    per_time: '每次价格',
    per_weight: '每公斤价格',
    per_quantity: '每件价格',
    per_batch: '每批价格'
  }
  return labels[type] || '单价'
}

const getUnitText = (type) => {
  const texts = {
    per_time: '次',
    per_weight: 'kg',
    per_quantity: '件',
    per_batch: '批',
    tiered: '阶梯'
  }
  return texts[type] || ''
}

// 操作处理
const handleAdd = () => {
  isEdit.value = false
  initForm()
  dialogVisible.value = true
}

const handleEdit = (row) => {
  isEdit.value = true
  form.value = JSON.parse(JSON.stringify(row))
  // 为没有name的区域配置添加默认名称
  form.value.region_configs.forEach((config, idx) => {
    if (!config.name) {
      config.name = `区域配置 ${idx + 1}`
    }
  })
  currentStep.value = 0
  dialogVisible.value = true
}

// 复制规则
const handleCopy = (row) => {
  isEdit.value = false
  form.value = JSON.parse(JSON.stringify(row))
  form.value.id = null
  form.value.fee_type_id = ''
  form.value.fee_type_name = row.fee_type_name + '_复制'
  // 为复制的规则生成新的区域配置名称
  form.value.region_configs.forEach((config, idx) => {
    if (config.name) {
      config.name = config.name + '_复制'
    } else {
      config.name = `区域配置 ${idx + 1}_复制`
    }
  })
  currentStep.value = 0
  dialogVisible.value = true
  ElMessage.success('已复制规则，请修改后保存')
}

const handleDelete = (row) => {
  ElMessageBox.confirm('确定要删除这条规则吗？', '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    deleteRule(row.id)
    loadRules()
    ElMessage.success('删除成功')
  })
}

const handleSubmit = async () => {
  submitLoading.value = true
  try {
    // 如果没有fee_type_id，生成一个
    if (!form.value.fee_type_id) {
      form.value.fee_type_id = 'FEE_' + Date.now()
    }
    await saveRule(form.value)
    loadRules()
    dialogVisible.value = false
    ElMessage.success(isEdit.value ? '修改成功' : '添加成功')
  } catch (error) {
    console.error('保存失败:', error)
    ElMessage.error('保存失败')
  } finally {
    submitLoading.value = false
  }
}

const handleStatusChange = (row, val) => {
  saveRule({ ...row, is_active: val })
  loadRules()
}

// 批量操作
const handleSelectionChange = (selection) => {
  selectedRules.value = selection
}

const clearSelection = () => {
  selectedRules.value = []
}

const handleBatchDiscount = () => {
  if (selectedRules.value.length === 0) {
    ElMessage.warning('请先选择要操作的规则')
    return
  }
  batchDiscountForm.value = { discount: 100, effectiveDate: new Date().toISOString().split('T')[0] }
  batchDiscountDialogVisible.value = true
}

const confirmBatchDiscount = async () => {
  if (!batchDiscountForm.value.discount || batchDiscountForm.value.discount <= 0 || batchDiscountForm.value.discount > 100) {
    ElMessage.warning('请输入有效的折扣比例（1-100）')
    return
  }

  try {
    await ElMessageBox.confirm(
      `确定要对选中的 ${selectedRules.value.length} 条规则设置 ${batchDiscountForm.value.discount}% 折扣吗？`,
      '确认批量设置折扣',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )

    const ids = selectedRules.value.map(r => r.id)
    const success = batchSetDiscount(ids, batchDiscountForm.value.discount)
    
    if (success) {
      await loadRules()
      batchDiscountDialogVisible.value = false
      selectedRules.value = []
      ElMessage.success('批量设置折扣成功')
    } else {
      ElMessage.error('批量设置折扣失败')
    }
  } catch (error) {
    if (error !== 'cancel') {
      console.error('批量设置折扣失败:', error)
      ElMessage.error('批量设置折扣失败')
    }
  }
}

const handleBatchPrice = () => {
  if (selectedRules.value.length === 0) {
    ElMessage.warning('请先选择要操作的规则')
    return
  }
  batchPriceForm.value = { adjustmentType: 'percentage', value: 0, effectiveDate: new Date().toISOString().split('T')[0] }
  batchPriceDialogVisible.value = true
}

const confirmBatchPrice = async () => {
  if (batchPriceForm.value.value === 0) {
    ElMessage.warning('调整值不能为0')
    return
  }

  const actionText = batchPriceForm.value.adjustmentType === 'percentage'
    ? `${batchPriceForm.value.value > 0 ? '上调' : '下调'} ${Math.abs(batchPriceForm.value.value)}%`
    : `${batchPriceForm.value.value > 0 ? '增加' : '减少'} ${Math.abs(batchPriceForm.value.value)} 元`

  try {
    await ElMessageBox.confirm(
      `确定要对选中的 ${selectedRules.value.length} 条规则${actionText}吗？`,
      '确认批量修改价格',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )

    const ids = selectedRules.value.map(r => r.id)
    const success = batchAdjustPrice(ids, batchPriceForm.value.adjustmentType, batchPriceForm.value.value)
    
    if (success) {
      await loadRules()
      batchPriceDialogVisible.value = false
      selectedRules.value = []
      ElMessage.success('批量修改价格成功')
    } else {
      ElMessage.error('批量修改价格失败')
    }
  } catch (error) {
    if (error !== 'cancel') {
      console.error('批量修改价格失败:', error)
      ElMessage.error('批量修改价格失败')
    }
  }
}

const handleBatchDelete = () => {
  if (selectedRules.value.length === 0) {
    ElMessage.warning('请先选择要删除的规则')
    return
  }

  ElMessageBox.confirm(
    `确定要删除选中的 ${selectedRules.value.length} 条规则吗？此操作不可恢复！`,
    '确认批量删除',
    {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'danger'
    }
  ).then(async () => {
    try {
      let successCount = 0
      for (const rule of selectedRules.value) {
        const success = deleteRule(rule.id)
        if (success) successCount++
      }
      
      await loadRules()
      selectedRules.value = []
      
      if (successCount === selectedRules.value.length) {
        ElMessage.success(`成功删除 ${successCount} 条规则`)
      } else {
        ElMessage.warning(`成功删除 ${successCount}/${selectedRules.value.length} 条规则`)
      }
    } catch (error) {
      console.error('批量删除失败:', error)
      ElMessage.error('批量删除失败')
    }
  }).catch(() => {})
}

// 区域筛选变化
const handleRegionFilterChange = () => {
  currentPage.value = 1
}

// 导出Excel
const handleExportDialog = () => {
  if (rules.value.length === 0) {
    ElMessage.warning('没有可导出的数据')
    return
  }

  // 创建工作簿
  const wb = XLSX.utils.book_new()

  // 准备导出数据 - 每个阶梯价格单独一行，相同费用类型和规则名称合并单元格
  const exportRows = []
  const merges = [] // 合并单元格配置

  // 记录每个费用类型的起始和结束行，用于合并
  const feeTypeMergeMap = new Map()

  rules.value.forEach(rule => {
    const regionConfigs = rule.region_configs || []

    // 如果没有区域配置，添加一行默认数据
    if (regionConfigs.length === 0) {
      exportRows.push([rule.fee_type_name, '-', '全国', '-', '-', '-', '-'])
      return
    }

    // 计算当前规则会生成多少行
    let ruleRowCount = 0
    regionConfigs.forEach(config => {
      const pricingType = config.pricing_type || 'per_time'
      if (pricingType === 'tiered' && config.tiered_rules?.length > 0) {
        ruleRowCount += config.tiered_rules.length
      } else {
        ruleRowCount += 1
      }
    })

    // 记录费用类型的合并范围
    const ruleStartRow = exportRows.length
    const ruleEndRow = ruleStartRow + ruleRowCount - 1
    const mergeKey = `${rule.fee_type_name}`
    if (!feeTypeMergeMap.has(mergeKey)) {
      feeTypeMergeMap.set(mergeKey, { start: ruleStartRow, end: ruleEndRow })
    } else {
      const existing = feeTypeMergeMap.get(mergeKey)
      existing.end = ruleEndRow
    }

    regionConfigs.forEach(config => {
      // 获取规则名称和区域名称
      const ruleName = config.name || '默认规则'
      const regionNames = config.region_names || []
      const regionCodes = config.region_codes || []

      // 构建区域显示文本
      let regionText = '-'
      if (regionNames.length > 0) {
        regionText = regionNames.join('、')
      } else if (regionCodes.length > 0) {
        regionText = regionCodes.join('、')
      }

      const pricingType = config.pricing_type || 'per_time'
      const pricingTypeText = getPricingTypeText(pricingType)
      const unit = config.unit || '次'

      if (pricingType === 'tiered' && config.tiered_rules && config.tiered_rules.length > 0) {
        // 阶梯价格 - 每个阶梯一行
        const configStartRow = exportRows.length
        config.tiered_rules.forEach((tier, idx) => {
          const rangeText = tier.max_quantity
            ? `${tier.min_quantity}-${tier.max_quantity}${unit}`
            : `${tier.min_quantity}${unit}以上`
          exportRows.push([
            rule.fee_type_name,
            ruleName,
            regionText,
            pricingTypeText,
            unit,
            rangeText,
            `¥${tier.price || tier.unit_price || 0}`
          ])
        })
        // 记录需要合并的单元格（规则名称、区域、计费方式、单位列）
        if (config.tiered_rules.length > 1) {
          const configEndRow = exportRows.length - 1
          merges.push({ s: { r: configStartRow + 1, c: 1 }, e: { r: configEndRow + 1, c: 1 } }) // 规则名称列
          merges.push({ s: { r: configStartRow + 1, c: 2 }, e: { r: configEndRow + 1, c: 2 } }) // 区域列
          merges.push({ s: { r: configStartRow + 1, c: 3 }, e: { r: configEndRow + 1, c: 3 } }) // 计费方式列
          merges.push({ s: { r: configStartRow + 1, c: 4 }, e: { r: configEndRow + 1, c: 4 } }) // 单位列
        }
      } else if (config.unit_price !== undefined && config.unit_price !== null) {
        // 按次/重量/数量/批次计费 - 单行
        exportRows.push([
          rule.fee_type_name,
          ruleName,
          regionText,
          pricingTypeText,
          unit,
          '单价',
          `¥${config.unit_price}/${unit}`
        ])
      }
    })
  })

  if (exportRows.length === 0) {
    ElMessage.warning('没有可导出的数据')
    return
  }

  // 添加费用类型列的合并（合并相同费用类型的所有行）
  feeTypeMergeMap.forEach((range, key) => {
    if (range.end > range.start) {
      merges.push({ s: { r: range.start + 1, c: 0 }, e: { r: range.end + 1, c: 0 } }) // 费用类型列
    }
  })

  // 表头（与运费规则格式一致）
  const headers = ['费用类型', '规则名称', '适用区域', '计费方式', '单位', '数量区间', '价格']

  // 创建工作表
  const ws = XLSX.utils.aoa_to_sheet([headers, ...exportRows])

  // 设置合并单元格
  if (merges.length > 0) {
    ws['!merges'] = merges
  }

  // 设置列宽
  ws['!cols'] = [
    { wch: 12 }, // 费用类型
    { wch: 25 }, // 规则名称
    { wch: 40 }, // 适用区域
    { wch: 12 }, // 计费方式
    { wch: 10 }, // 单位
    { wch: 15 }, // 数量区间
    { wch: 15 }  // 价格
  ]

  // 设置行高
  ws['!rows'] = [{ hpt: 30 }, ...new Array(exportRows.length).fill({ hpt: 22 })]

  // 设置表头样式
  const range = XLSX.utils.decode_range(ws['!ref'])
  for (let C = range.s.c; C <= range.e.c; ++C) {
    const cellAddress = XLSX.utils.encode_cell({ r: 0, c: C })
    if (ws[cellAddress]) {
      ws[cellAddress].s = {
        font: { name: 'Microsoft YaHei', sz: 11, bold: true, color: { rgb: '303133' } },
        fill: { fgColor: { rgb: 'F5F7FA' } },
        alignment: { vertical: 'center', horizontal: 'center' },
        border: {
          top: { style: 'thin', color: { rgb: 'DCDFE6' } },
          bottom: { style: 'thin', color: { rgb: 'DCDFE6' } },
          left: { style: 'thin', color: { rgb: 'DCDFE6' } },
          right: { style: 'thin', color: { rgb: 'DCDFE6' } }
        }
      }
    }
  }

  // 设置数据行样式
  for (let R = 1; R <= range.e.r; ++R) {
    for (let C = range.s.c; C <= range.e.c; ++C) {
      const cellAddress = XLSX.utils.encode_cell({ r: R, c: C })
      if (ws[cellAddress]) {
        ws[cellAddress].s = {
          font: { name: 'Microsoft YaHei', sz: 10 },
          alignment: {
            vertical: 'center',
            horizontal: C === 6 ? 'right' : (C === 2 ? 'left' : 'center')
          },
          border: {
            top: { style: 'thin', color: { rgb: 'EBEEF5' } },
            bottom: { style: 'thin', color: { rgb: 'EBEEF5' } },
            left: { style: 'thin', color: { rgb: 'EBEEF5' } },
            right: { style: 'thin', color: { rgb: 'EBEEF5' } }
          }
        }

        // 价格列使用红色字体
        if (C === 6) {
          ws[cellAddress].s.font.color = { rgb: 'F56C6C' }
        }
      }
    }
  }

  // 添加工作表到工作簿
  XLSX.utils.book_append_sheet(wb, ws, '其他费用规则')

  // 下载文件
  const timestamp = new Date().toISOString().split('T')[0]
  const fileName = `其他费用规则导出_${timestamp}.xlsx`
  XLSX.writeFile(wb, fileName)

  ElMessage.success(`成功导出 ${rules.value.length} 条费用规则`)
}

// 跳转到单位管理页面（系统设置下的单位管理）
const goToUnitManagement = () => {
  router.push('/units')
}

// 分页
const handleSizeChange = (size) => {
  pageSize.value = size
  currentPage.value = 1
}

const handleCurrentChange = (page) => {
  currentPage.value = page
}

const handleSearch = () => {
  currentPage.value = 1
}

onMounted(() => {
  loadRules()
})
</script>

<style scoped>
.other-fee-rules-v2-page {
  padding: 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.header-actions {
  display: flex;
  gap: 10px;
}

.search-bar {
  display: flex;
  gap: 10px;
  align-items: center;
  margin-bottom: 16px;
}

.batch-actions-bar {
  display: flex;
  align-items: center;
  gap: 15px;
  padding: 10px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.batch-info {
  font-weight: 500;
  color: #606266;
}

/* 合并列头部样式 */
.combined-header {
  display: flex;
  width: 100%;
  padding: 0 12px;
}

.combined-header .header-region {
  flex: 2;
  text-align: left;
}

.combined-header .header-pricing {
  flex: 1;
  text-align: left;
}

.combined-header .header-price {
  flex: 1.5;
  text-align: left;
}

/* 合并列内容样式 */
.combined-config-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.combined-config-row {
  display: flex;
  align-items: center;
  padding: 8px 0;
  border-bottom: 1px solid #ebeef5;
}

.combined-config-row:last-child {
  border-bottom: none;
}

.combined-col {
  padding: 0 12px;
}

.combined-col.region-col {
  flex: 2;
  text-align: left;
}

.combined-col.pricing-col {
  flex: 1;
  text-align: left;
}

.combined-col.price-col {
  flex: 1.5;
  text-align: left;
}

.config-name {
  font-weight: 500;
  color: #303133;
  margin-bottom: 4px;
}

.config-detail {
  font-size: 12px;
  color: #909399;
}

.price-preview {
  color: #f56c6c;
  font-weight: 500;
}

.step-content {
  min-height: 300px;
  padding: 20px 0;
}

.step-content h3 {
  margin-bottom: 20px;
  color: #303133;
}

.region-config-section {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.region-config-card {
  border: 1px solid #e4e7ed;
  border-radius: 4px;
  padding: 16px;
  background-color: #f5f7fa;
}

.region-config-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
  font-weight: 500;
}

.region-name-input {
  margin-bottom: 12px;
}

.region-selector-wrapper {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.selected-districts-preview {
  display: flex;
  flex-wrap: wrap;
  gap: 6px;
}

.district-tag {
  max-width: 120px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.pricing-type-section,
.price-config-section {
  margin-bottom: 24px;
  padding: 16px;
  border: 1px solid #e4e7ed;
  border-radius: 4px;
}

.section-title {
  margin-bottom: 12px;
  color: #606266;
}

.section-title .region-name {
  font-weight: 500;
  color: #303133;
  margin-bottom: 4px;
}

.section-title .region-detail {
  font-size: 12px;
  color: #909399;
  margin-bottom: 8px;
}

.section-title .pricing-type {
  font-size: 13px;
  color: #606266;
}

.tier-row {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
}

.separator {
  color: #909399;
}

.pagination-container {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}

.unit {
  margin-left: 8px;
  color: #606266;
}

.mt-4 {
  margin-top: 16px;
}
</style>
