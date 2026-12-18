<template>
  <div class="freight-rules-v4-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>运费规则配置</span>
          <div class="header-actions">
            <el-button @click="handleExportDialog">
              <el-icon class="el-icon--left"><Download /></el-icon>
              导出Excel
            </el-button>
            <el-button type="primary" @click="handleAdd">
              <el-icon class="el-icon--left"><Plus /></el-icon>
              添加规则
            </el-button>
          </div>
        </div>
      </template>

      <!-- 搜索栏 -->
      <div class="search-bar mb-4">
        <el-input
          v-model="searchKeyword"
          placeholder="搜索车型名称"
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
        <el-table-column type="index" width="50" label="序号" />
        <el-table-column label="车型" min-width="150">
          <template #default="{ row }">
            <el-tag size="default" type="primary">
              {{ row._vehicleName }}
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
                    {{ getPricingTypeLabel(config.pricing_type) }}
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
      :title="isEdit ? '编辑运费规则' : '新增运费规则'"
      width="1000px"
      destroy-on-close
    >
      <el-steps :active="currentStep" finish-status="success" simple class="mb-4">
        <el-step title="选择车型" />
        <el-step title="配置区域" />
        <el-step title="选择计费方式" />
        <el-step title="配置价格" />
      </el-steps>

      <!-- 步骤1: 选择车型 -->
      <div v-if="currentStep === 0" class="step-content">
        <h3>选择车型</h3>
        <el-radio-group v-model="form.vehicle_type_id" size="large">
          <el-radio-button
            v-for="type in vehicleTypes"
            :key="type.id"
            :label="type.id"
            :value="type.id"
          >
            {{ type.name }}
          </el-radio-button>
        </el-radio-group>
        <div v-if="vehicleTypeConflict" class="conflict-warning">
          <el-alert
            :title="`该车型已有规则配置，继续编辑将覆盖原有配置`"
            type="warning"
            :closable="false"
          />
        </div>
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
                <template #prefix>
                  <el-icon><Edit /></el-icon>
                </template>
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
            <el-radio-button value="tiered">阶梯单价</el-radio-button>
            <el-radio-button value="fixed_tiered">阶梯固定价</el-radio-button>
            <el-radio-button value="flat">固定价格</el-radio-button>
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
            <div class="pricing-type">计费方式: {{ getPricingTypeLabel(regionConfig.pricing_type) }}</div>
          </div>
          
          <!-- 阶梯单价 -->
          <div v-if="regionConfig.pricing_type === 'tiered'" class="tiered-price-config">
            <div
              v-for="(tier, tierIdx) in regionConfig.tiered_rules"
              :key="tierIdx"
              class="tier-row"
            >
              <el-input-number
                v-model="tier.min"
                :min="0"
                :precision="0"
                placeholder="最小重量(kg)"
                style="width: 150px"
              />
              <span class="separator">-</span>
              <el-input-number
                v-model="tier.max"
                :min="0"
                :precision="0"
                placeholder="最大重量(kg)，0表示无上限"
                style="width: 180px"
              />
              <span class="separator">:</span>
              <el-input-number
                v-model="tier.price"
                :min="0"
                :precision="3"
                placeholder="单价(元/kg)"
                style="width: 150px"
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

          <!-- 阶梯固定价 -->
          <div v-else-if="regionConfig.pricing_type === 'fixed_tiered'" class="fixed-tiered-price-config">
            <div
              v-for="(tier, tierIdx) in regionConfig.fixed_tiered_rules"
              :key="tierIdx"
              class="tier-row"
            >
              <el-input-number
                v-model="tier.min"
                :min="0"
                :precision="0"
                placeholder="最小重量(kg)"
                style="width: 150px"
              />
              <span class="separator">-</span>
              <el-input-number
                v-model="tier.max"
                :min="0"
                :precision="0"
                placeholder="最大重量(kg)，0表示无上限"
                style="width: 180px"
              />
              <span class="separator">:</span>
              <el-input-number
                v-model="tier.price"
                :min="0"
                :precision="3"
                placeholder="固定价格(元)"
                style="width: 150px"
              />
              <el-button
                type="danger"
                link
                @click="removeFixedTierRule(idx, tierIdx)"
                v-if="regionConfig.fixed_tiered_rules.length > 1"
              >
                <el-icon><Delete /></el-icon>
              </el-button>
            </div>
            <el-button type="primary" link @click="addFixedTierRule(idx)">
              <el-icon><Plus /></el-icon>添加阶梯
            </el-button>
          </div>

          <!-- 固定价格 -->
          <div v-else class="flat-price-config">
            <el-input-number
              v-model="regionConfig.flat_price"
              :min="0"
              :precision="3"
              placeholder="固定价格(元)"
              style="width: 200px"
            />
          </div>
        </div>

        <el-form-item label="备注" class="mt-4">
          <el-input
            v-model="form.remark"
            type="textarea"
            :rows="2"
            placeholder="请输入备注信息"
          />
        </el-form-item>

        <el-form-item label="启用状态">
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
        <el-form-item label="生效时间">
          <el-date-picker v-model="batchDiscountForm.effectiveDate" type="datetime" placeholder="立即生效" />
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
        </el-form-item>
        <el-form-item label="生效时间">
          <el-date-picker v-model="batchPriceForm.effectiveDate" type="datetime" placeholder="立即生效" />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="batchPriceDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmBatchPrice">确定</el-button>
      </template>
    </el-dialog>

    <!-- 导出筛选对话框 -->
    <el-dialog v-model="exportDialogVisible" title="导出运费规则" width="600px">
      <el-form :model="exportForm" label-width="100px">
        <el-form-item label="导出范围">
          <el-radio-group v-model="exportForm.scope">
            <el-radio-button value="all">全部规则</el-radio-button>
            <el-radio-button value="selected">选中规则</el-radio-button>
            <el-radio-button value="filtered">当前筛选结果</el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="规则状态">
          <el-radio-group v-model="exportForm.status">
            <el-radio-button value="active">仅生效规则</el-radio-button>
            <el-radio-button value="all">全部状态</el-radio-button>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="exportDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmExport">确认导出</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import * as XLSX from 'xlsx'
import {
  Plus, Download, Search, Edit, Delete, CopyDocument, Location, Discount, Money
} from '@element-plus/icons-vue'
import { regionData, codeToText } from 'element-china-area-data'
import DistrictSelector from '../components/DistrictSelector.vue'
import { useFreightRulesV4 } from '../composables/useFreightRulesV4.js'
import { useVehicleTypes, getVehicleTypeNameById } from '../composables/useVehicleTypes.js'

// 使用V4运费规则管理
const { rules, loading, loadRules, saveRule, deleteRule, batchSetDiscount, batchAdjustPrice } = useFreightRulesV4()

// 使用车型管理
const { activeVehicleTypes: vehicleTypes, fetchVehicleTypes } = useVehicleTypes()

// 搜索和筛选
const searchKeyword = ref('')
const regionFilter = ref([])
const selectedRegionCode = ref('')

// 分页
const currentPage = ref(1)
const pageSize = ref(10)

// 对话框和步骤
const dialogVisible = ref(false)
const isEdit = ref(false)
const currentStep = ref(0)
const formRef = ref(null)
const submitLoading = ref(false)

// 区域选择器
const showDistrictSelector = ref(false)
const selectedDistricts = ref([])
const currentEditingRegionIndex = ref(0)

// 表单数据
const form = ref({
  id: null,
  vehicle_type_id: '',
  region_configs: [],
  remark: '',
  is_active: true
})

// 批量操作
const selectedRules = ref([])
const batchDiscountDialogVisible = ref(false)
const batchPriceDialogVisible = ref(false)
const batchDiscountForm = ref({ discount: 100, effectiveDate: null })
const batchPriceForm = ref({ adjustmentType: 'percentage', value: 0, effectiveDate: null })

// 导出
const exportDialogVisible = ref(false)
const exportForm = ref({ scope: 'all', status: 'active' })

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
  void vehicleTypes.value // 建立对车型数据的依赖
  let result = rules.value || []
  
  // 按车型名称搜索
  if (searchKeyword.value) {
    const keyword = searchKeyword.value.toLowerCase()
    result = result.filter(rule => {
      const vehicleName = getVehicleTypeNameById(rule.vehicle_type_id)?.toLowerCase() || ''
      return vehicleName.includes(keyword)
    })
  }
  
  // 按区域筛选
  if (selectedRegionCode.value) {
    result = result.filter(rule =>
      rule.region_configs?.some(rc => rc.region_codes?.includes(selectedRegionCode.value))
    )
  }
  
  return result.map(rule => ({
    ...rule,
    _vehicleName: getVehicleTypeNameById(rule.vehicle_type_id)
  }))
})

// 分页后的规则列表
const paginatedRulesList = computed(() => {
  void vehicleTypes.value // 建立对车型数据的依赖
  const start = (currentPage.value - 1) * pageSize.value
  const end = start + pageSize.value
  return filteredRulesList.value.slice(start, end).map(rule => ({
    ...rule,
    _vehicleName: getVehicleTypeNameById(rule.vehicle_type_id)
  }))
})

// 车型冲突检测
const vehicleTypeConflict = computed(() => {
  if (!form.value.vehicle_type_id || isEdit.value) return false
  return rules.value.some(rule => 
    rule.vehicle_type_id === form.value.vehicle_type_id && rule.id !== form.value.id
  )
})

// 排除的区域
const excludeRegions = computed(() => {
  const used = new Set()
  rules.value.forEach(rule => {
    if (rule.id === form.value.id) return
    if (rule.vehicle_type_id === form.value.vehicle_type_id) {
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
    vehicle_type_id: '',
    region_configs: [{
      region_codes: [],
      region_names: [],
      pricing_type: 'tiered',
      tiered_rules: [{ min: 0, max: 5000, price: 0 }],
      fixed_tiered_rules: [{ min: 0, max: 5000, price: 0 }],
      flat_price: 0
    }],
    remark: '',
    is_active: true
  }
  currentStep.value = 0
}

// 步骤控制
const nextStep = () => {
  if (currentStep.value === 0 && !form.value.vehicle_type_id) {
    ElMessage.warning('请选择车型')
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
    pricing_type: 'tiered',
    tiered_rules: [{ min: 0, max: 5000, price: 0 }],
    fixed_tiered_rules: [{ min: 0, max: 5000, price: 0 }],
    flat_price: 0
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

const addFixedTierRule = (regionIndex) => {
  const rules = form.value.region_configs[regionIndex].fixed_tiered_rules
  const lastRule = rules[rules.length - 1]
  rules.push({
    min: lastRule?.max || 0,
    max: 0,
    price: 0
  })
}

const removeFixedTierRule = (regionIndex, tierIndex) => {
  form.value.region_configs[regionIndex].fixed_tiered_rules.splice(tierIndex, 1)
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
const getPricingTypeLabel = (type) => {
  const labels = { tiered: '阶梯单价', fixed_tiered: '阶梯固定价', flat: '固定价格' }
  return labels[type] || type
}

const getPricingTypeTagType = (type) => {
  const types = { tiered: 'warning', fixed_tiered: 'success', flat: 'info' }
  return types[type] || 'info'
}

// 价格预览
const getPricePreview = (config) => {
  switch (config.pricing_type) {
    case 'tiered':
      if (config.tiered_rules?.length > 0) {
        const first = config.tiered_rules[0]
        return `¥${first.price.toFixed(3)}/kg起`
      }
      return '未配置'
    case 'fixed_tiered':
      if (config.fixed_tiered_rules?.length > 0) {
        const prices = config.fixed_tiered_rules.map(t => t.price)
        const min = Math.min(...prices)
        const max = Math.max(...prices)
        return min === max ? `¥${min.toFixed(3)}` : `¥${min.toFixed(3)}-${max.toFixed(3)}`
      }
      return '未配置'
    case 'flat':
      return `¥${(config.flat_price || 0).toFixed(3)}`
    default:
      return '未配置'
  }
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

const handleCopy = (row) => {
  isEdit.value = false
  form.value = JSON.parse(JSON.stringify(row))
  form.value.id = null
  currentStep.value = 0
  dialogVisible.value = true
  ElMessage.info('已复制规则，请修改后保存')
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
  batchDiscountForm.value = { discount: 100, effectiveDate: null }
  batchDiscountDialogVisible.value = true
}

const confirmBatchDiscount = () => {
  const ids = selectedRules.value.map(r => r.id)
  batchSetDiscount(ids, batchDiscountForm.value.discount, batchDiscountForm.value.effectiveDate)
  loadRules()
  batchDiscountDialogVisible.value = false
  ElMessage.success('批量设置折扣成功')
}

const handleBatchPrice = () => {
  batchPriceForm.value = { adjustmentType: 'percentage', value: 0, effectiveDate: null }
  batchPriceDialogVisible.value = true
}

const confirmBatchPrice = () => {
  const ids = selectedRules.value.map(r => r.id)
  batchAdjustPrice(ids, batchPriceForm.value.adjustmentType, batchPriceForm.value.value, batchPriceForm.value.effectiveDate)
  loadRules()
  batchPriceDialogVisible.value = false
  ElMessage.success('批量修改价格成功')
}

const handleBatchDelete = () => {
  ElMessageBox.confirm(`确定要删除选中的 ${selectedRules.value.length} 条规则吗？`, '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    selectedRules.value.forEach(rule => deleteRule(rule.id))
    loadRules()
    selectedRules.value = []
    ElMessage.success('批量删除成功')
  })
}

// 导出
const handleExportDialog = () => {
  exportForm.value = { scope: 'all', status: 'active' }
  exportDialogVisible.value = true
}

const confirmExport = () => {
  try {
    // 确定要导出的规则列表
    let rulesToExport = []

    switch (exportForm.value.scope) {
      case 'selected':
        rulesToExport = selectedRules.value
        break
      case 'filtered':
        rulesToExport = filteredRulesList.value
        break
      case 'all':
      default:
        rulesToExport = rules.value
        break
    }

    // 根据状态筛选
    if (exportForm.value.status === 'active') {
      rulesToExport = rulesToExport.filter(rule => rule.is_active !== false)
    }

    if (rulesToExport.length === 0) {
      ElMessage.warning('没有符合条件的规则可导出')
      return
    }

    // 创建工作簿
    const wb = XLSX.utils.book_new()

    // 准备导出数据 - V4版本数据结构：车型 -> 区域配置 -> 计费规则
    // 每个阶梯价格单独一行，相同车型和规则名称合并单元格
    const exportRows = []
    const merges = [] // 合并单元格配置

    // 记录每个车型+规则名称的起始和结束行，用于合并
    const vehicleRuleMergeMap = new Map()

    rulesToExport.forEach(rule => {
      const vehicleTypeName = getVehicleTypeNameById(rule.vehicle_type_id)
      const regionConfigs = rule.region_configs || []

      // 如果没有区域配置，添加一行默认数据
      if (regionConfigs.length === 0) {
        exportRows.push([vehicleTypeName, '-', '-', '-', '-', '-'])
        return
      }

      // 计算当前规则会生成多少行
      let ruleRowCount = 0
      regionConfigs.forEach(config => {
        const pricingType = config.pricing_type || 'tiered'
        if (pricingType === 'tiered' && config.tiered_rules?.length > 0) {
          ruleRowCount += config.tiered_rules.length
        } else if (pricingType === 'fixed_tiered' && config.fixed_tiered_rules?.length > 0) {
          ruleRowCount += config.fixed_tiered_rules.length
        } else {
          ruleRowCount += 1
        }
      })

      // 记录车型+规则名称的合并范围（用于后续合并相同车型和规则名称）
      const ruleStartRow = exportRows.length
      const ruleEndRow = ruleStartRow + ruleRowCount - 1
      const mergeKey = `${vehicleTypeName}`
      if (!vehicleRuleMergeMap.has(mergeKey)) {
        vehicleRuleMergeMap.set(mergeKey, { start: ruleStartRow, end: ruleEndRow })
      } else {
        const existing = vehicleRuleMergeMap.get(mergeKey)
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

        const pricingType = config.pricing_type || 'tiered'
        const pricingTypeLabel = getPricingTypeLabel(pricingType)

        // 根据计费方式生成行数据
        if (pricingType === 'tiered' && config.tiered_rules && config.tiered_rules.length > 0) {
          // 阶梯单价 - 每个阶梯一行
          const configStartRow = exportRows.length
          config.tiered_rules.forEach((tier, idx) => {
            const minTon = (tier.min || 0) / 1000
            const maxTon = tier.max ? tier.max / 1000 : null
            const rangeText = maxTon ? `${minTon}-${maxTon}吨` : `${minTon}吨以上`
            const pricePerTon = ((tier.price || 0) * 1000).toFixed(0)
            exportRows.push([
              vehicleTypeName,
              ruleName,
              regionText,
              pricingTypeLabel,
              rangeText,
              `¥${pricePerTon}/吨`
            ])
          })
          // 记录需要合并的单元格（规则名称、区域、计费方式列）
          if (config.tiered_rules.length > 1) {
            const configEndRow = exportRows.length - 1
            merges.push({ s: { r: configStartRow + 1, c: 1 }, e: { r: configEndRow + 1, c: 1 } }) // 规则名称列
            merges.push({ s: { r: configStartRow + 1, c: 2 }, e: { r: configEndRow + 1, c: 2 } }) // 区域列
            merges.push({ s: { r: configStartRow + 1, c: 3 }, e: { r: configEndRow + 1, c: 3 } }) // 计费方式列
          }
        } else if (pricingType === 'fixed_tiered' && config.fixed_tiered_rules && config.fixed_tiered_rules.length > 0) {
          // 阶梯固定价 - 每个阶梯一行
          const configStartRow = exportRows.length
          config.fixed_tiered_rules.forEach((tier, idx) => {
            const minTon = (tier.min || 0) / 1000
            const maxTon = tier.max ? tier.max / 1000 : null
            const rangeText = maxTon ? `${minTon}-${maxTon}吨` : `${minTon}吨以上`
            exportRows.push([
              vehicleTypeName,
              ruleName,
              regionText,
              pricingTypeLabel,
              rangeText,
              `¥${(tier.price || 0).toFixed(2)}`
            ])
          })
          // 记录需要合并的单元格（规则名称、区域、计费方式列）
          if (config.fixed_tiered_rules.length > 1) {
            const configEndRow = exportRows.length - 1
            merges.push({ s: { r: configStartRow + 1, c: 1 }, e: { r: configEndRow + 1, c: 1 } }) // 规则名称列
            merges.push({ s: { r: configStartRow + 1, c: 2 }, e: { r: configEndRow + 1, c: 2 } }) // 区域列
            merges.push({ s: { r: configStartRow + 1, c: 3 }, e: { r: configEndRow + 1, c: 3 } }) // 计费方式列
          }
        } else if (pricingType === 'flat') {
          // 固定价格 - 单行
          exportRows.push([
            vehicleTypeName,
            ruleName,
            regionText,
            pricingTypeLabel,
            '固定价格',
            `¥${(config.flat_price || 0).toFixed(2)}`
          ])
        }
      })
    })

    if (exportRows.length === 0) {
      ElMessage.warning('没有可导出的数据')
      return
    }

    // 添加车型列的合并（合并相同车型的所有行）
    vehicleRuleMergeMap.forEach((range, key) => {
      if (range.end > range.start) {
        merges.push({ s: { r: range.start + 1, c: 0 }, e: { r: range.end + 1, c: 0 } }) // 车型列
      }
    })

    // 表头
    const headers = ['车型', '规则名称', '适用区域', '计费方式', '重量区间', '价格']

    // 创建工作表
    const ws = XLSX.utils.aoa_to_sheet([headers, ...exportRows])

    // 设置合并单元格
    if (merges.length > 0) {
      ws['!merges'] = merges
    }

    // 设置列宽
    ws['!cols'] = [
      { wch: 12 }, // 车型
      { wch: 25 }, // 规则名称
      { wch: 40 }, // 适用区域
      { wch: 12 }, // 计费方式
      { wch: 15 }, // 重量区间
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
              horizontal: C === 5 ? 'right' : (C === 2 ? 'left' : 'center')
            },
            border: {
              top: { style: 'thin', color: { rgb: 'EBEEF5' } },
              bottom: { style: 'thin', color: { rgb: 'EBEEF5' } },
              left: { style: 'thin', color: { rgb: 'EBEEF5' } },
              right: { style: 'thin', color: { rgb: 'EBEEF5' } }
            }
          }

          // 价格列使用红色字体
          if (C === 5) {
            ws[cellAddress].s.font.color = { rgb: 'F56C6C' }
          }
        }
      }
    }

    // 添加工作表到工作簿
    XLSX.utils.book_append_sheet(wb, ws, '运费规则')

    // 下载文件
    const timestamp = new Date().toISOString().split('T')[0]
    const fileName = `运费规则导出_${timestamp}.xlsx`
    XLSX.writeFile(wb, fileName)

    ElMessage.success(`成功导出 ${rulesToExport.length} 条规则`)
    exportDialogVisible.value = false
  } catch (error) {
    console.error('导出失败:', error)
    ElMessage.error('导出失败，请重试')
  }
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

// 处理区域筛选变化
const handleRegionFilterChange = (value) => {
  // value 是级联选择器的选中值数组，取最后一个值作为筛选条件
  selectedRegionCode.value = value && value.length > 0 ? value[value.length - 1] : ''
  currentPage.value = 1
}

onMounted(() => {
  loadRules()
  fetchVehicleTypes()
})
</script>

<style scoped>
.freight-rules-v4-page {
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
  margin-bottom: 16px;
  align-items: center;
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

.combined-header {
  display: flex;
  align-items: center;
  width: 100%;
  font-weight: 500;
  color: #606266;
  font-size: 14px;
}

.header-region {
  width: 55%;
}

.header-pricing {
  width: 22%;
  text-align: left;
  padding-left: 8px;
}

.header-price {
  width: 23%;
  text-align: left;
}

.combined-config-list {
  display: flex;
  flex-direction: column;
}

.combined-config-row {
  display: flex;
  align-items: center;
  padding: 10px 0;
  border-bottom: 1px dashed #e4e7ed;
  box-sizing: border-box;
  width: 100%;
}

.combined-config-row:last-child {
  border-bottom: none;
}

.combined-col {
  display: flex;
  flex-direction: column;
  justify-content: center;
}

.region-col {
  width: 55%;
  padding-right: 8px;
}

.pricing-col {
  width: 22%;
  align-items: flex-start;
  padding-left: 8px;
}

.price-col {
  width: 23%;
  align-items: flex-start;
}

.config-name {
  font-weight: 500;
  color: #303133;
  font-size: 14px;
  margin-bottom: 4px;
}

.config-detail {
  color: #606266;
  font-size: 12px;
  line-height: 1.5;
}

.region-tag {
  max-width: 150px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.price-preview {
  color: #f56c6c;
  font-weight: 500;
  font-size: 12px;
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
  font-weight: 500;
  margin-bottom: 12px;
  color: #606266;
}

.section-title .region-name {
  font-size: 16px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 4px;
}

.section-title .region-detail {
  font-size: 13px;
  color: #606266;
  margin-bottom: 8px;
  line-height: 1.5;
}

.section-title .pricing-type {
  font-size: 14px;
  color: #409eff;
  font-weight: 500;
}

.region-name-input {
  margin-bottom: 12px;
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

.conflict-warning {
  margin-top: 20px;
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
