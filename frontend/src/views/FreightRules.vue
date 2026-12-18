<template>
  <div class="freight-rules-page">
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
          placeholder="搜索规则名称或区域"
          clearable
          style="width: 300px"
          @input="handleSearch"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-select v-model="vehicleTypeFilter" placeholder="车型筛选" clearable style="width: 150px">
          <el-option
            v-for="type in vehicleTypes"
            :key="type.id"
            :label="type.name"
            :value="type.id"
          />
        </el-select>
        <el-button type="primary" @click="fetchRules">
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
        :data="filteredRulesList"
        style="width: 100%"
        v-loading="loading"
        border
        @selection-change="handleSelectionChange"
      >
        <el-table-column type="selection" width="55" />
        <el-table-column type="index" width="50" label="序号" />
        <el-table-column prop="rule_name" label="规则名称" min-width="150" />
        <el-table-column label="适用区域" min-width="250">
          <template #default="{ row }">
            <div class="region-tags">
              <el-tag
                v-for="(name, index) in getDisplayRegions(row).slice(0, 3)"
                :key="index"
                size="small"
                type="info"
                class="region-tag"
              >
                {{ name }}
              </el-tag>
              <el-tag v-if="getDisplayRegions(row).length > 3" size="small" type="info">
                +{{ getDisplayRegions(row).length - 3 }}
              </el-tag>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="适用车型" min-width="200">
          <template #default="{ row }">
            <div class="vehicle-tags">
              <el-tag
                v-for="vehicle in row.vehicle_prices || []"
                :key="vehicle.vehicle_type_id"
                size="small"
                :type="vehicle.pricing_type === 'tiered' ? 'warning' : 'success'"
                class="vehicle-tag"
              >
                {{ getVehicleTypeNameById(vehicle.vehicle_type_id) }}
                ({{ vehicle.pricing_type === 'tiered' ? '阶梯' : '固定' }})
              </el-tag>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100">
          <template #default="{ row }">
            <el-switch
              v-model="row.is_active"
              @change="(val) => handleStatusChange(row, val)"
            />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right">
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

    <!-- 编辑/新增对话框 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑运费规则' : '新增运费规则'"
      width="900px"
      destroy-on-close
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="formRules"
        label-width="100px"
      >
        <el-form-item label="规则名称" prop="rule_name">
          <el-input v-model="form.rule_name" placeholder="请输入规则名称" />
        </el-form-item>

        <el-form-item label="适用区域" prop="region_codes">
          <div class="region-selector-wrapper">
            <el-button type="primary" @click="openDistrictSelector">
              <el-icon><Location /></el-icon>
              选择区域 ({{ form.region_codes?.length || 0 }}个)
            </el-button>
            <div v-if="selectedDistricts.length > 0" class="selected-districts-preview">
              <el-tag
                v-for="district in selectedDistricts.slice(0, 5)"
                :key="district.code"
                size="small"
                class="district-tag"
              >
                {{ district.name }}
              </el-tag>
              <el-tag v-if="selectedDistricts.length > 5" size="small" type="info">
                +{{ selectedDistricts.length - 5 }}
              </el-tag>
            </div>
          </div>
        </el-form-item>

        <el-form-item label="车型价格" prop="vehicle_prices">
          <VehiclePriceConfig
            v-model="form.vehicle_prices"
            :vehicle-types="vehicleTypes"
            @change="handleVehiclePricesChange"
          />
        </el-form-item>

        <el-form-item label="备注">
          <el-input
            v-model="form.remark"
            type="textarea"
            :rows="3"
            placeholder="请输入备注信息"
          />
        </el-form-item>

        <el-form-item label="启用状态">
          <el-switch v-model="form.is_active" />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit" :loading="submitLoading">
          保存
        </el-button>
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
        :conflict-map="conflictMap"
        :current-rule-id="form.id"
        @confirm="handleDistrictConfirm"
        @conflict="handleDistrictConflict"
      />
    </el-dialog>

    <!-- 批量设置折扣对话框 -->
    <el-dialog
      v-model="batchDiscountDialogVisible"
      title="批量设置折扣"
      width="500px"
    >
      <el-form :model="batchDiscountForm" label-width="120px">
        <el-form-item label="折扣比例">
          <el-input-number
            v-model="batchDiscountForm.discount"
            :min="1"
            :max="100"
            :precision="0"
            style="width: 200px"
          />
          <span class="unit">%</span>
          <div class="form-tip">100%表示原价，90%表示9折</div>
        </el-form-item>
        <el-form-item label="生效时间">
          <el-date-picker
            v-model="batchDiscountForm.effectiveDate"
            type="datetime"
            placeholder="立即生效"
            style="width: 200px"
          />
          <div class="form-tip">不选择则立即生效</div>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="batchDiscountDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmBatchDiscount">确定</el-button>
      </template>
    </el-dialog>

    <!-- 批量修改价格对话框 -->
    <el-dialog
      v-model="batchPriceDialogVisible"
      title="批量修改价格"
      width="500px"
    >
      <el-form :model="batchPriceForm" label-width="120px">
        <el-form-item label="调整方式">
          <el-radio-group v-model="batchPriceForm.adjustmentType">
            <el-radio-button value="percentage">百分比</el-radio-button>
            <el-radio-button value="fixed">固定金额</el-radio-button>
          </el-radio-group>
        </el-form-item>
        <el-form-item :label="batchPriceForm.adjustmentType === 'percentage' ? '调整比例' : '调整金额'">
          <el-input-number
            v-model="batchPriceForm.value"
            :precision="batchPriceForm.adjustmentType === 'percentage' ? 2 : 2"
            style="width: 200px"
          />
          <span class="unit">{{ batchPriceForm.adjustmentType === 'percentage' ? '%' : '元' }}</span>
          <div class="form-tip">
            {{ batchPriceForm.adjustmentType === 'percentage' ? '正数表示上调，负数表示下调' : '正数表示增加，负数表示减少' }}
          </div>
        </el-form-item>
        <el-form-item label="生效时间">
          <el-date-picker
            v-model="batchPriceForm.effectiveDate"
            type="datetime"
            placeholder="立即生效"
            style="width: 200px"
          />
          <div class="form-tip">不选择则立即生效</div>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="batchPriceDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmBatchPrice">确定</el-button>
      </template>
    </el-dialog>

    <!-- 导出筛选对话框 -->
    <el-dialog
      v-model="exportDialogVisible"
      title="导出运费规则"
      width="600px"
    >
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
        <el-alert
          v-if="exportForm.scope === 'selected' && selectedRules.length === 0"
          title="请先选择要导出的规则"
          type="warning"
          :closable="false"
          class="mb-4"
        />
        <el-alert
          v-else-if="exportForm.scope === 'selected'"
          :title="`将导出选中的 ${selectedRules.length} 条规则`"
          type="info"
          :closable="false"
          class="mb-4"
        />
        <el-alert
          v-else-if="exportForm.scope === 'filtered'"
          :title="`将导出当前筛选的 ${filteredRulesList.length} 条规则`"
          type="info"
          :closable="false"
          class="mb-4"
        />
        <el-alert
          v-else
          :title="`将导出全部 ${rules.length} 条规则`"
          type="info"
          :closable="false"
          class="mb-4"
        />
      </el-form>
      <template #footer>
        <el-button @click="exportDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmExport" :disabled="exportForm.scope === 'selected' && selectedRules.length === 0">
          确认导出
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import * as XLSX from 'xlsx'
import axios from 'axios'
import {
  Plus, Download, Search, Edit, Delete, CopyDocument, Location, Discount, Money
} from '@element-plus/icons-vue'
import { regionData, codeToText } from 'element-china-area-data'
import DistrictSelector from '../components/DistrictSelector.vue'
import VehiclePriceConfig from '../components/VehiclePriceConfig.vue'
import { useFreightRules } from '../composables/useFreightRulesNormalized.js'
import { useVehicleTypes, getVehicleTypeNameById } from '../composables/useVehicleTypes.js'

// 构建区域代码到名称的映射
const districtMap = computed(() => {
  const map = {}
  regionData.forEach(province => {
    province.children?.forEach(city => {
      city.children?.forEach(district => {
        map[district.value] = {
          code: district.value,
          name: district.label,
          cityName: city.label,
          provinceName: province.label
        }
      })
    })
  })
  return map
})

// 使用运费规则管理组合式函数（规范化版本）
const { rules, loading, loadRules, saveRule, deleteRule, checkRegionConflict } = useFreightRules()

// 使用车型管理组合式函数
const { activeVehicleTypes: vehicleTypes, fetchVehicleTypes } = useVehicleTypes()

// 搜索和筛选
const searchKeyword = ref('')
const vehicleTypeFilter = ref('')

// 分页
const currentPage = ref(1)
const pageSize = ref(10)

// 对话框
const dialogVisible = ref(false)
const isEdit = ref(false)
const formRef = ref(null)
const submitLoading = ref(false)

// 区域选择器
const showDistrictSelector = ref(false)
const selectedDistricts = ref([])

// 表单数据
const form = ref({
  id: null,
  rule_name: '',
  region_codes: [],
  region_names: [],
  vehicle_prices: [],
  remark: '',
  is_active: true
})

// 批量操作相关
const selectedRules = ref([])
const batchDiscountDialogVisible = ref(false)
const batchPriceDialogVisible = ref(false)
const batchDiscountForm = ref({
  discount: 100, // 折扣百分比，100表示原价
  effectiveDate: null // 生效时间
})
const batchPriceForm = ref({
  adjustmentType: 'percentage', // percentage或fixed
  value: 0,
  effectiveDate: null // 生效时间
})

// 导出相关
const exportDialogVisible = ref(false)
const exportForm = ref({
  scope: 'all', // all, selected, filtered
  status: 'active' // active, all
})

// 表单验证规则
const formRules = {
  rule_name: [{ required: true, message: '请输入规则名称', trigger: 'blur' }],
  region_codes: [{ 
    required: true, 
    validator: (rule, value, callback) => {
      if (!value || value.length === 0) {
        callback(new Error('请选择适用区域'))
      } else {
        callback()
      }
    },
    trigger: 'change'
  }],
  vehicle_prices: [{
    required: true,
    validator: (rule, value, callback) => {
      if (!value || value.length === 0) {
        callback(new Error('请配置车型价格'))
      } else {
        const invalid = value.some(v => !v.vehicle_type_id)
        if (invalid) {
          callback(new Error('请选择车型'))
        } else {
          callback()
        }
      }
    },
    trigger: 'change'
  }]
}

// 排除的区域（按车型区分，只排除当前表单中使用的车型已占用的区域）
const excludeRegions = computed(() => {
  // 获取当前表单中使用的车型ID列表
  const currentVehicleTypeIds = new Set(
    (form.value.vehicle_prices || []).map(v => v.vehicle_type_id)
  )

  // 如果没有选择车型，不排除任何区域
  if (currentVehicleTypeIds.size === 0) {
    return []
  }

  const used = new Set()

  rules.value.forEach(rule => {
    // 排除当前编辑的规则
    if (rule.id === form.value.id) return

    // 检查该规则是否与当前表单使用相同车型
    const ruleVehicleTypeIds = new Set(
      (rule.vehicle_prices || []).map(v => v.vehicle_type_id)
    )

    // 只处理有车型交集的规则
    const hasCommonVehicleType = [...currentVehicleTypeIds].some(id =>
      ruleVehicleTypeIds.has(id)
    )

    if (hasCommonVehicleType && rule.region_codes) {
      rule.region_codes.forEach(code => used.add(code))
    }
  })

  return Array.from(used)
})

// 冲突映射表 - 按车型存储冲突信息
// 结构: { vehicleTypeId: { regionCode: { rule_id, rule_name } } }
const conflictMap = computed(() => {
  const map = {}
  // 获取当前编辑的规则ID列表（包括合并的规则）
  const currentRuleIds = new Set()
  if (form.value.id) {
    currentRuleIds.add(form.value.id)
  }
  // 如果有合并的规则ID列表，也加入（支持数组或Set）
  if (form.value._ruleIds) {
    const ruleIds = Array.isArray(form.value._ruleIds) 
      ? form.value._ruleIds 
      : (form.value._ruleIds instanceof Set 
        ? Array.from(form.value._ruleIds) 
        : [])
    ruleIds.forEach(id => currentRuleIds.add(id))
  }

  // 获取当前表单中的车型ID列表
  const currentVehicleTypeIds = new Set(
    (form.value.vehicle_prices || []).map(v => v.vehicle_type_id)
  )

  rules.value.forEach(rule => {
    // 排除当前编辑的所有规则ID
    if (!currentRuleIds.has(rule.id) && rule.region_codes) {
      // 只为当前表单中使用的车型创建冲突映射
      (rule.vehicle_prices || []).forEach(vehiclePrice => {
        const vehicleTypeId = vehiclePrice.vehicle_type_id
        // 只检查与当前规则相同车型的冲突
        if (currentVehicleTypeIds.has(vehicleTypeId)) {
          if (!map[vehicleTypeId]) {
            map[vehicleTypeId] = {}
          }
          rule.region_codes.forEach(code => {
            map[vehicleTypeId][code] = {
              rule_id: rule.id,
              rule_name: rule.rule_name
            }
          })
        }
      })
    }
  })
  return map
})

// 按规则名称+车型分组合并后的规则列表
const groupedRulesList = computed(() => {
  const groups = new Map()
  
  if (!rules.value || !Array.isArray(rules.value)) {
    return []
  }
  
  rules.value.forEach(rule => {
    // 跳过无效的规则数据
    if (!rule) {
      console.warn('Invalid rule data:', rule)
      return
    }
    // 注意：新规则的 id 可能为 null，这是正常的
    // 只要规则有名称和车型价格，就应该显示
    
    // 为每个车型创建一个分组key
    (rule.vehicle_prices || []).forEach(vehiclePrice => {
      const groupKey = `${rule.rule_name}_${vehiclePrice.vehicle_type_id}_${vehiclePrice.pricing_type}`
      
      if (!groups.has(groupKey)) {
        groups.set(groupKey, {
          id: rule.id, // 使用第一个规则的ID
          rule_name: rule.rule_name,
          region_codes: [...(rule.region_codes || [])],
          region_names: [...(rule.region_names || [])],
          vehicle_prices: [vehiclePrice],
          is_active: rule.is_active,
          remark: rule.remark,
          created_at: rule.created_at,
          updated_at: rule.updated_at,
          // 存储所有原始规则ID，用于编辑
          _ruleIds: new Set([rule.id])
        })
      } else {
        const group = groups.get(groupKey)
        group._ruleIds.add(rule.id)
        // 合并区域
        if (rule.region_codes && Array.isArray(rule.region_codes)) {
          rule.region_codes.forEach((code, idx) => {
            if (code && !group.region_codes.includes(code)) {
              group.region_codes.push(code)
              group.region_names.push(rule.region_names?.[idx] || code)
            }
          })
        }
      }
    })
  })
  
  return Array.from(groups.values())
})

// 筛选后的规则列表
const filteredRulesList = computed(() => {
  let list = groupedRulesList.value

  // 搜索关键词筛选
  if (searchKeyword.value) {
    const keyword = searchKeyword.value.toLowerCase()
    list = list.filter(rule => {
      // 搜索规则名称
      if (rule.rule_name?.toLowerCase().includes(keyword)) return true
      // 搜索区域名称
      if (rule.region_names?.some(name => name?.toLowerCase().includes(keyword))) return true
      return false
    })
  }

  // 车型筛选
  if (vehicleTypeFilter.value) {
    list = list.filter(rule => 
      rule.vehicle_prices?.some(v => v.vehicle_type_id === vehicleTypeFilter.value)
    )
  }

  return list
})

// 分页后的规则列表
const paginatedRulesList = computed(() => {
  const start = (currentPage.value - 1) * pageSize.value
  const end = start + pageSize.value
  return filteredRulesList.value.slice(start, end)
})

// 从区域代码获取省份名称
const getProvinceNameFromCode = (code) => {
  if (!code) return ''
  
  // 区域代码前两位是省份代码
  const provinceCodePrefix = code.toString().substring(0, 2)
  // 从 regionData 中查找匹配的省份
  const province = regionData.find(p => p.value.toString().startsWith(provinceCodePrefix))
  if (province) {
    return province.label
  }
  // 尝试使用 codeToText（传入完整代码会返回省市区拼接字符串，取第一部分）
  const fullName = codeToText[code]
  if (fullName) {
    const parts = fullName.split('/')
    if (parts.length >= 1) {
      return parts[0]
    }
  }
  return code
}

// 获取显示的区域（显示省份信息，返回所有省份）
const getDisplayRegions = (row) => {
  // 收集所有区域对应的省份
  const provinces = new Set()
  ;(row.region_codes || []).forEach(code => {
    const provinceName = getProvinceNameFromCode(code)
    if (provinceName) {
      provinces.add(provinceName)
    }
  })
  return Array.from(provinces)
}

// 加载车型列表 - 使用新的组合式函数
const loadVehicleTypes = async () => {
  await fetchVehicleTypes()
}

// 新增规则
const handleAdd = () => {
  isEdit.value = false
  form.value = {
    id: null,
    rule_name: '',
    region_codes: [],
    region_names: [],
    vehicle_prices: [],
    remark: '',
    is_active: true
  }
  selectedDistricts.value = []
  dialogVisible.value = true
}

// 编辑规则
const handleEdit = (row) => {
  isEdit.value = true
  // 如果是合并后的规则，需要加载所有关联的规则数据
  if (row._ruleIds && row._ruleIds.size > 1) {
    // 合并多个规则的数据
    const mergedRule = {
      id: row.id, // 使用主ID
      rule_name: row.rule_name,
      region_codes: [...(row.region_codes || [])],
      region_names: [...(row.region_names || [])],
      vehicle_prices: JSON.parse(JSON.stringify(row.vehicle_prices || [])),
      is_active: row.is_active,
      remark: row.remark,
      _ruleIds: Array.from(row._ruleIds) // 存储所有关联的规则ID
    }
    form.value = mergedRule
  } else {
    form.value = JSON.parse(JSON.stringify(row))
    // 确保必要字段有默认值
    form.value.region_codes = form.value.region_codes || []
    form.value.region_names = form.value.region_names || []
    form.value.vehicle_prices = form.value.vehicle_prices || []
  }
  // 恢复区域选择 - 使用 districtMap 获取完整区域信息
  selectedDistricts.value = (form.value.region_codes || []).map((code, index) => {
    const district = districtMap.value[code]
    return district || {
      code,
      name: form.value.region_names?.[index] || code,
      cityName: '',
      provinceName: ''
    }
  })
  dialogVisible.value = true
}

// 复制规则
const handleCopy = (row) => {
  isEdit.value = false
  form.value = {
    ...JSON.parse(JSON.stringify(row)),
    id: null,
    rule_name: row.rule_name + '_副本'
  }
  // 恢复区域选择 - 使用 districtMap 获取完整区域信息
  selectedDistricts.value = (form.value.region_codes || []).map((code, index) => {
    const district = districtMap.value[code]
    return district || {
      code,
      name: form.value.region_names?.[index] || code,
      cityName: '',
      provinceName: ''
    }
  })
  dialogVisible.value = true
}

// 删除规则
const handleDelete = async (row) => {
  try {
    const regionCount = row.region_codes?.length || 0
    const confirmMsg = regionCount > 1 
      ? `确定要删除规则"${row.rule_name}"吗？该规则包含${regionCount}个区域。`
      : `确定要删除规则"${row.rule_name}"吗？`
    
    await ElMessageBox.confirm(confirmMsg, '确认删除', { type: 'warning' })
    
    // 如果是合并规则，删除所有关联的规则
    if (row._ruleIds && row._ruleIds.size > 1) {
      row._ruleIds.forEach(ruleId => {
        deleteRule(ruleId)
      })
    } else {
      deleteRule(row.id)
    }
    
    ElMessage.success('删除成功')
  } catch {
    // 取消删除
  }
}

// 状态变更
const handleStatusChange = (row, val) => {
  // 如果是合并规则，更新所有关联的规则
  if (row._ruleIds && row._ruleIds.size > 1) {
    row._ruleIds.forEach(ruleId => {
      const rule = rules.value.find(r => r.id === ruleId)
      if (rule) {
        saveRule({ ...rule, is_active: val })
      }
    })
  } else {
    const rule = rules.value.find(r => r.id === row.id)
    if (rule) {
      saveRule({ ...rule, is_active: val })
    }
  }
  ElMessage.success(val ? '已启用' : '已禁用')
}

// 车型价格变化
const handleVehiclePricesChange = () => {
  // 触发表单验证
  formRef.value?.validateField('vehicle_prices')
}

// 打开区域选择器
const openDistrictSelector = () => {
  showDistrictSelector.value = true
}

// 区域选择确认
const handleDistrictConfirm = (districts) => {
  selectedDistricts.value = districts
  form.value.region_codes = districts.map(d => d.code)
  form.value.region_names = districts.map(d => d.name)
  showDistrictSelector.value = false
}

// 区域冲突处理
const handleDistrictConflict = (conflicts) => {
  ElMessage.warning(`检测到 ${conflicts.length} 个区域已被其他规则占用`)
}

// 提交表单
const handleSubmit = async () => {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) return

  // 获取当前规则使用的车型ID列表
  const vehicleTypeIds = (form.value.vehicle_prices || []).map(v => v.vehicle_type_id)

  // 检查区域冲突 - 同一车型下不能重复
  const conflicts = checkRegionConflict(form.value.region_codes, form.value.id, vehicleTypeIds)
  if (conflicts.length > 0) {
    const conflictNames = [...new Set(conflicts.slice(0, 3).map(c => c.rule_name))].join('、')
    ElMessage.error(`区域冲突：${conflictNames}等规则已占用所选区域（同一车型下区域不能重复）`)
    return
  }

  submitLoading.value = true
  try {
    // 如果是合并规则（包含多个原始规则），需要删除旧规则并创建新规则
    if (form.value._ruleIds && form.value._ruleIds.length > 1) {
      // 删除所有关联的旧规则
      form.value._ruleIds.forEach(ruleId => {
        deleteRule(ruleId)
      })
    }
    
    // 保存规则（新建或更新）
    const ruleToSave = { ...form.value }
    delete ruleToSave._ruleIds // 删除内部使用的字段
    const success = await saveRule(ruleToSave)
    
    if (success) {
      ElMessage.success(isEdit.value ? '更新成功' : '创建成功')
      dialogVisible.value = false
    }
  } finally {
    submitLoading.value = false
  }
}

// 打开导出对话框
const handleExportDialog = () => {
  exportForm.value = {
    scope: 'all',
    status: 'active'
  }
  exportDialogVisible.value = true
}

// 确认导出
const confirmExport = () => {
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
      // 使用分组后的规则列表，与表格显示一致
      rulesToExport = groupedRulesList.value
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

  // 执行导出
  exportRulesToExcel(rulesToExport)
  exportDialogVisible.value = false
}

// 导出规则到Excel
const exportRulesToExcel = (rulesToExport) => {
  try {
    // 准备导出数据 - 按省市区层级结构展开
    const exportData = []

    rulesToExport.forEach(rule => {
      // 获取每个区域代码对应的省市区信息
      const regionCodes = rule.region_codes || []
      const regionNames = rule.region_names || []

      regionCodes.forEach((code, index) => {
        const district = districtMap.value[code]
        const regionName = regionNames[index] || ''

        // 解析省市区
        let province = ''
        let city = ''
        let districtName = ''

        if (district) {
          province = district.provinceName || ''
          city = district.cityName || ''
          districtName = district.name || ''
        } else {
          // 从regionName解析
          const parts = regionName.split('/')
          if (parts.length >= 3) {
            province = parts[0]
            city = parts[1]
            districtName = parts[2]
          } else if (parts.length === 2) {
            province = parts[0]
            city = parts[1]
          } else if (parts.length === 1) {
            province = parts[0]
          }
        }

        // 获取车型价格信息
        const vehiclePrices = rule.vehicle_prices || []

        vehiclePrices.forEach(vehicle => {
          const vehicleTypeName = getVehicleTypeNameById(vehicle.vehicle_type_id)

          // 基础行数据
          const baseRow = {
            '省份': province,
            '城市': city,
            '区域': districtName,
            '车型': vehicleTypeName,
            '计费方式': vehicle.pricing_type === 'tiered' ? '阶梯单价' :
                       vehicle.pricing_type === 'fixed_tiered' ? '阶梯固定价' : '固定价格'
          }

          // 根据计费方式添加价格列
          if (vehicle.pricing_type === 'tiered' && vehicle.tiered_rules) {
            // 阶梯单价 - 按吨显示价格
            vehicle.tiered_rules.forEach((tier, idx) => {
              const minTon = tier.min / 1000
              const maxTon = tier.max ? tier.max / 1000 : '以上'
              const rangeText = tier.max ? `${minTon}-${maxTon}吨` : `${minTon}吨以上`
              const pricePerTon = (tier.price * 1000).toFixed(0) // 转换为元/吨
              baseRow[`${rangeText}(元/吨)`] = pricePerTon
            })
          } else if (vehicle.pricing_type === 'fixed_tiered' && vehicle.fixed_tiered_rules) {
            // 阶梯固定价
            vehicle.fixed_tiered_rules.forEach((tier, idx) => {
              const minTon = tier.min / 1000
              const maxTon = tier.max ? tier.max / 1000 : '以上'
              const rangeText = tier.max ? `${minTon}-${maxTon}吨` : `${minTon}吨以上`
              baseRow[`${rangeText}(元)`] = tier.price.toFixed(2)
            })
          } else if (vehicle.pricing_type === 'flat') {
            // 固定价格
            baseRow['固定价格(元)'] = vehicle.flat_price?.toFixed(2) || '0.00'
          }

          exportData.push(baseRow)
        })
      })
    })

    if (exportData.length === 0) {
      ElMessage.warning('没有可导出的数据')
      return
    }

    // 创建工作簿
    const wb = XLSX.utils.book_new()
    
    // 获取表头
    const headers = Object.keys(exportData[0])
    
    // 准备数据（将对象数组转换为二维数组）
    const rows = exportData.map(row => headers.map(h => row[h] || ''))
    
    // 创建工作表
    const ws = XLSX.utils.aoa_to_sheet([headers, ...rows])
    
    // 设置列宽 - 根据内容自动调整
    ws['!cols'] = headers.map(h => ({ 
      wch: h.includes('价格') || h.includes('元') ? 18 : 
           h === '车型' || h === '计费方式' ? 15 : 
           h === '省份' || h === '城市' || h === '区域' ? 12 : 10
    }))
    
    // 设置行高
    ws['!rows'] = [{ hpt: 30 }, ...new Array(rows.length).fill({ hpt: 22 })]
    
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
            alignment: { vertical: 'center', horizontal: C >= 5 ? 'right' : 'left' },
            border: {
              top: { style: 'thin', color: { rgb: 'EBEEF5' } },
              bottom: { style: 'thin', color: { rgb: 'EBEEF5' } },
              left: { style: 'thin', color: { rgb: 'EBEEF5' } },
              right: { style: 'thin', color: { rgb: 'EBEEF5' } }
            }
          }
          
          // 价格列使用红色字体
          const headerCell = XLSX.utils.encode_cell({ r: 0, c: C })
          if (ws[headerCell] && ws[headerCell].v && String(ws[headerCell].v).includes('元')) {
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
}

// 搜索
const handleSearch = () => {
  currentPage.value = 1
}

// 表格选择变化
const handleSelectionChange = (selection) => {
  selectedRules.value = selection
}

// 清除选择
const clearSelection = () => {
  selectedRules.value = []
}

// 批量设置折扣
const handleBatchDiscount = () => {
  if (selectedRules.value.length === 0) {
    ElMessage.warning('请先选择要操作的规则')
    return
  }
  batchDiscountForm.value = {
    discount: 100,
    effectiveDate: null
  }
  batchDiscountDialogVisible.value = true
}

// 确认批量设置折扣
const confirmBatchDiscount = async () => {
  if (!batchDiscountForm.value.discount || batchDiscountForm.value.discount <= 0) {
    ElMessage.warning('请输入有效的折扣值')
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

    const discount = batchDiscountForm.value.discount / 100
    const effectiveDate = batchDiscountForm.value.effectiveDate

    // 从localStorage获取所有规则
    const stored = localStorage.getItem('freightRules_v3')
    let allRules = stored ? JSON.parse(stored) : []

    // 更新选中的规则
    let updatedCount = 0
    const selectedIds = selectedRules.value.map(r => r.id)

    allRules = allRules.map(rule => {
      if (selectedIds.includes(rule.id)) {
        updatedCount++
        // 如果有生效时间，创建价格变更记录
        if (effectiveDate && new Date(effectiveDate) > new Date()) {
          // 添加待生效的价格变更
          if (!rule.pending_changes) {
            rule.pending_changes = []
          }
          rule.pending_changes.push({
            type: 'discount',
            value: discount,
            effective_date: effectiveDate,
            created_at: new Date().toISOString()
          })
          return rule
        } else {
          // 立即生效：更新所有车型价格
          const updatedVehiclePrices = (rule.vehicle_prices || []).map(vp => {
            // 更新阶梯价格
            const updatedTieredRules = (vp.tiered_rules || []).map(tier => ({
              ...tier,
              price: Math.round(tier.price * discount * 100) / 100
            }))
            const updatedFixedTieredRules = (vp.fixed_tiered_rules || []).map(tier => ({
              ...tier,
              price: Math.round(tier.price * discount * 100) / 100
            }))

            return {
              ...vp,
              tiered_rules: updatedTieredRules,
              fixed_tiered_rules: updatedFixedTieredRules,
              flat_price: Math.round(vp.flat_price * discount * 100) / 100
            }
          })

          return {
            ...rule,
            vehicle_prices: updatedVehiclePrices,
            updated_at: new Date().toISOString()
          }
        }
      }
      return rule
    })

    // 保存到localStorage
    localStorage.setItem('freightRules_v3', JSON.stringify(allRules))

    ElMessage.success(`成功更新 ${updatedCount} 条规则${effectiveDate && new Date(effectiveDate) > new Date() ? '（价格变更将在指定时间生效）' : ''}`)
    batchDiscountDialogVisible.value = false
    selectedRules.value = []
    loadRules() // 刷新列表
  } catch (error) {
    if (error !== 'cancel') {
      console.error('批量设置折扣失败:', error)
      ElMessage.error('批量设置折扣失败')
    }
  }
}

// 批量修改价格
const handleBatchPrice = () => {
  if (selectedRules.value.length === 0) {
    ElMessage.warning('请先选择要操作的规则')
    return
  }
  batchPriceForm.value = {
    adjustmentType: 'percentage',
    value: 0,
    effectiveDate: null
  }
  batchPriceDialogVisible.value = true
}

// 确认批量修改价格
const confirmBatchPrice = async () => {
  if (batchPriceForm.value.value === 0) {
    ElMessage.warning('请输入有效的价格调整值')
    return
  }

  try {
    const actionText = batchPriceForm.value.adjustmentType === 'percentage'
      ? `${batchPriceForm.value.value > 0 ? '上调' : '下调'} ${Math.abs(batchPriceForm.value.value)}%`
      : `${batchPriceForm.value.value > 0 ? '增加' : '减少'} ${Math.abs(batchPriceForm.value.value)} 元`

    await ElMessageBox.confirm(
      `确定要对选中的 ${selectedRules.value.length} 条规则${actionText}吗？`,
      '确认批量修改价格',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )

    const adjustmentType = batchPriceForm.value.adjustmentType
    const value = batchPriceForm.value.value
    const effectiveDate = batchPriceForm.value.effectiveDate

    // 从localStorage获取所有规则
    const stored = localStorage.getItem('freightRules_v3')
    let allRules = stored ? JSON.parse(stored) : []

    // 更新选中的规则
    let updatedCount = 0
    const selectedIds = selectedRules.value.map(r => r.id)

    allRules = allRules.map(rule => {
      if (selectedIds.includes(rule.id)) {
        updatedCount++
        // 如果有生效时间，创建价格变更记录
        if (effectiveDate && new Date(effectiveDate) > new Date()) {
          // 添加待生效的价格变更
          if (!rule.pending_changes) {
            rule.pending_changes = []
          }
          rule.pending_changes.push({
            type: 'price_adjustment',
            adjustment_type: adjustmentType,
            value: value,
            effective_date: effectiveDate,
            created_at: new Date().toISOString()
          })
          return rule
        } else {
          // 立即生效：更新所有车型价格
          const updatedVehiclePrices = (rule.vehicle_prices || []).map(vp => {
            // 更新阶梯价格
            const updatedTieredRules = (vp.tiered_rules || []).map(tier => {
              let newPrice = tier.price
              if (adjustmentType === 'percentage') {
                newPrice = tier.price * (1 + value / 100)
              } else {
                newPrice = tier.price + value
              }
              return {
                ...tier,
                price: Math.max(0, Math.round(newPrice * 100) / 100)
              }
            })
            const updatedFixedTieredRules = (vp.fixed_tiered_rules || []).map(tier => {
              let newPrice = tier.price
              if (adjustmentType === 'percentage') {
                newPrice = tier.price * (1 + value / 100)
              } else {
                newPrice = tier.price + value
              }
              return {
                ...tier,
                price: Math.max(0, Math.round(newPrice * 100) / 100)
              }
            })

            let newFlatPrice = vp.flat_price || 0
            if (adjustmentType === 'percentage') {
              newFlatPrice = newFlatPrice * (1 + value / 100)
            } else {
              newFlatPrice = newFlatPrice + value
            }

            return {
              ...vp,
              tiered_rules: updatedTieredRules,
              fixed_tiered_rules: updatedFixedTieredRules,
              flat_price: Math.max(0, Math.round(newFlatPrice * 100) / 100)
            }
          })

          return {
            ...rule,
            vehicle_prices: updatedVehiclePrices,
            updated_at: new Date().toISOString()
          }
        }
      }
      return rule
    })

    // 保存到localStorage
    localStorage.setItem('freightRules_v3', JSON.stringify(allRules))

    ElMessage.success(`成功更新 ${updatedCount} 条规则${effectiveDate && new Date(effectiveDate) > new Date() ? '（价格变更将在指定时间生效）' : ''}`)
    batchPriceDialogVisible.value = false
    selectedRules.value = []
    loadRules() // 刷新列表
  } catch (error) {
    if (error !== 'cancel') {
      console.error('批量修改价格失败:', error)
      ElMessage.error('批量修改价格失败')
    }
  }
}

// 批量删除
const handleBatchDelete = async () => {
  if (selectedRules.value.length === 0) {
    ElMessage.warning('请先选择要删除的规则')
    return
  }

  try {
    await ElMessageBox.confirm(
      `确定要删除选中的 ${selectedRules.value.length} 条规则吗？此操作不可恢复！`,
      '确认批量删除',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'danger'
      }
    )

    // 逐个删除选中的规则
    let successCount = 0
    let failCount = 0

    for (const rule of selectedRules.value) {
      try {
        await deleteRule(rule.id)
        successCount++
      } catch (error) {
        console.error(`删除规则 ${rule.id} 失败:`, error)
        failCount++
      }
    }

    if (successCount > 0) {
      ElMessage.success(`成功删除 ${successCount} 条规则`)
    }
    if (failCount > 0) {
      ElMessage.warning(`${failCount} 条规则删除失败`)
    }

    selectedRules.value = []
    loadRules() // 刷新列表
  } catch (error) {
    if (error !== 'cancel') {
      console.error('批量删除失败:', error)
      ElMessage.error('批量删除失败')
    }
  }
}

// 刷新
const fetchRules = () => {
  loadRules()
}

// 分页
const handleSizeChange = (val) => {
  pageSize.value = val
  currentPage.value = 1
}

const handleCurrentChange = (val) => {
  currentPage.value = val
}

// 初始化
onMounted(async () => {
  await loadVehicleTypes()
  loadRules()

  // 如果 localStorage 中的规则没有车型信息(vehicle_prices为空)，从后端API同步
  const hasRulesWithoutVehicle = rules.value.some(r => !r.vehicle_prices || r.vehicle_prices.length === 0)
  if (hasRulesWithoutVehicle) {
    try {
      const res = await axios.get('/api/freight-rules?per_page=1000')
      if (res.data?.success && res.data.data?.rules?.data) {
        const backendRules = res.data.data.rules.data
        rules.value = rules.value.map(rule => {
          if (!rule.vehicle_prices || rule.vehicle_prices.length === 0) {
            // 从后端规则中查找与此规则区域匹配的唯一 vehicle_type_id
            const matchedVtIds = [...new Set(
              backendRules
                .filter(br => rule.region_codes?.includes(br.region_code))
                .map(br => br.vehicle_type_id)
                .filter(Boolean)
            )]
            if (matchedVtIds.length > 0) {
              rule.vehicle_prices = matchedVtIds.map(vtid => ({
                vehicle_type_id: vtid,
                pricing_type: 'tiered',
                tiered_rules: [],
                fixed_tiered_rules: [],
                flat_price: 0
              }))
            }
          }
          return rule
        })
        // 保存回 localStorage
        localStorage.setItem('freightRules_v3', JSON.stringify(rules.value))
      }
    } catch (e) {
      console.warn('后端运费规则同步失败:', e)
    }
  }
})
</script>

<style scoped>
.freight-rules-page {
  padding: 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.header-actions {
  display: flex;
  gap: 12px;
}

.search-bar {
  display: flex;
  gap: 12px;
  margin-bottom: 16px;
}

.region-tags,
.vehicle-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.region-tag,
.vehicle-tag {
  margin: 0;
}

.pagination-container {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}

.region-selector-wrapper {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.selected-districts-preview {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.district-tag {
  margin: 0;
}

/* 批量操作栏样式 */
.batch-actions-bar {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 12px 16px;
  background-color: #f5f7fa;
  border-radius: 4px;
  border: 1px solid #e4e7ed;
}

.batch-info {
  font-weight: 500;
  color: #409eff;
}

.unit {
  margin-left: 8px;
  color: #606266;
}

.form-tip {
  font-size: 12px;
  color: #909399;
  margin-top: 4px;
}

</style>
