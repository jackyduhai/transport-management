<template>
  <div class="delivery-order-create">
    <div class="page-header">
      <h2>新增发货单</h2>
      <div class="header-actions">
        <el-button @click="goBack">返回</el-button>
        <el-button type="primary" @click="saveOrder" :loading="saving">保存</el-button>
      </div>
    </div>

    <!-- 创建方式选择 -->
    <el-card class="create-method-card" v-if="!createMethod">
      <template #header>
        <span>选择创建方式</span>
      </template>
      <div class="method-options">
        <div class="method-option" @click="selectMethod('ocr')">
          <div class="method-icon">
            <el-icon><Camera /></el-icon>
          </div>
          <div class="method-info">
            <h4>照片识别</h4>
            <p>上传发货单照片，系统自动识别并填充信息</p>
          </div>
          <el-icon class="method-arrow"><ArrowRight /></el-icon>
        </div>
        <el-divider />
        <div class="method-option" @click="selectMethod('manual')">
          <div class="method-icon">
            <el-icon><Edit /></el-icon>
          </div>
          <div class="method-info">
            <h4>手动录入</h4>
            <p>手动填写发货单所有信息</p>
          </div>
          <el-icon class="method-arrow"><ArrowRight /></el-icon>
        </div>
      </div>
    </el-card>

    <!-- 照片识别方式 -->
    <template v-else-if="createMethod === 'ocr'">
      <el-card class="ocr-card">
        <template #header>
          <div class="card-header">
            <span>照片识别（支持多张发货单）</span>
            <el-button link @click="resetMethod">切换方式</el-button>
          </div>
        </template>
        <MultiBatchOcrUpload
          ref="multiBatchOcrRef"
          :customers="customerOptions"
          :customer-loading="customerLoading"
          @search-customers="searchCustomers"
          @merge-complete="handleMultiBatchMergeComplete"
          @upload-progress="handleUploadProgress"
        />
      </el-card>
    </template>

    <!-- 发货单表单 -->
    <el-form
      ref="formRef"
      :model="form"
      :rules="rules"
      label-width="100px"
      class="delivery-form"
      v-if="createMethod"
    >
      <!-- 基本信息 -->
      <el-card>
        <template #header>
          <span>基本信息</span>
        </template>
        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item label="发货日期" prop="delivery_date">
              <el-date-picker
                v-model="form.delivery_date"
                type="date"
                placeholder="选择发货日期"
                value-format="YYYY-MM-DD"
                style="width: 100%"
              />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="客户名称" prop="customer_id">
              <el-select
                v-model="form.customer_id"
                filterable
                remote
                reserve-keyword
                placeholder="搜索并选择客户"
                :remote-method="searchCustomers"
                :loading="customerLoading"
                @change="handleCustomerChange"
                style="width: 100%"
              >
                <el-option
                  v-for="item in customerOptions"
                  :key="item.id"
                  :label="item.customer_name"
                  :value="item.id"
                >
                  <span>{{ item.customer_name }}</span>
                  <span style="float: right; color: #8492a6; font-size: 13px">{{ item.contact_person }}</span>
                </el-option>
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="销售人员" prop="sales_person_id">
              <el-select
                v-model="form.sales_person_id"
                filterable
                placeholder="请选择销售人员"
                clearable
                style="width: 100%"
                @change="handleSalesPersonChange"
              >
                <el-option
                  v-for="item in employeeOptions"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="订单号">
              <el-input v-model="form.source_order_no" placeholder="请输入订单号" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item label="客户简称">
              <el-input v-model="form.customer_short_name" placeholder="客户简称" disabled />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="车型" prop="vehicle_type_id">
              <el-select v-model="form.vehicle_type_id" placeholder="选择车型" style="width: 100%">
                <el-option
                  v-for="item in vehicleTypes"
                  :key="item.id"
                  :label="item.name"
                  :value="item.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>
      </el-card>

      <!-- 地址信息 -->
      <el-card class="mt-4">
        <template #header>
          <span>地址信息</span>
        </template>
        <el-row :gutter="20">
          <el-col :span="24">
            <el-form-item label="省市区" prop="region">
              <ChinaRegionSelect
                v-model="regionData"
                @change="handleRegionChange"
              />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col :span="16">
            <el-form-item label="详细地址" prop="detail_address">
              <el-input v-model="form.detail_address" placeholder="请输入详细地址" />
            </el-form-item>
          </el-col>
          <el-col :span="8">
            <el-form-item label="联系人" prop="contact_person">
              <el-input v-model="form.contact_person" placeholder="请输入联系人" />
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col :span="8">
            <el-form-item label="联系电话" prop="contact_phone">
              <el-input v-model="form.contact_phone" placeholder="请输入联系电话" />
            </el-form-item>
          </el-col>
        </el-row>
      </el-card>

      <!-- 商品明细 -->
      <el-card class="mt-4">
        <template #header>
          <div class="card-header">
            <span>商品明细</span>
            <el-button type="primary" size="small" @click="addItem">
              <el-icon><Plus /></el-icon>添加商品
            </el-button>
          </div>
        </template>

        <el-table :data="form.items" border style="width: 100%">
          <el-table-column type="index" label="序号" width="60" align="center" />
          <el-table-column label="存货名称" min-width="150">
            <template #default="{ row }">
              <el-input v-model="row.goods_name" placeholder="存货名称" />
            </template>
          </el-table-column>
          <el-table-column label="单重(kg)" width="120">
            <template #default="{ row }">
              <el-input-number v-model="row.unit_weight" :min="0" :precision="2" style="width: 100%" />
            </template>
          </el-table-column>
          <el-table-column label="件数" width="120">
            <template #default="{ row }">
              <el-input-number v-model="row.pieces" :min="1" :precision="0" style="width: 100%" />
            </template>
          </el-table-column>
          <el-table-column label="数量" width="100">
            <template #default="{ row }">
              <div class="auto-calc-field">
                {{ (row.quantity || 0).toFixed(0) }}
              </div>
            </template>
          </el-table-column>
          <el-table-column label="主计量" width="100">
            <template #default="{ row }">
              <el-input v-model="row.main_unit" placeholder="件" />
            </template>
          </el-table-column>
          <el-table-column label="免运费" width="80" align="center">
            <template #default="{ row }">
              <el-checkbox v-model="row.is_free_freight" />
            </template>
          </el-table-column>
          <el-table-column label="备注" min-width="120">
            <template #default="{ row }">
              <el-input v-model="row.item_remark" placeholder="备注" />
            </template>
          </el-table-column>
          <el-table-column label="操作" width="50" align="center">
            <template #default="{ $index }">
              <el-icon class="delete-icon" @click="removeItem($index)"><Delete /></el-icon>
            </template>
          </el-table-column>
        </el-table>

        <!-- 总重量显示 -->
        <div v-if="form.items.length > 0" class="total-weight-section">
          <el-row :gutter="20" align="middle">
            <el-col :span="12">
              <div class="weight-info">
                <span class="weight-label">计算总重量:</span>
                <span class="weight-value">{{ calculateTotalWeight() }} kg</span>
                <span class="weight-hint">（根据单重×件数自动计算）</span>
              </div>
            </el-col>
            <el-col :span="12">
              <el-form-item label="实际总重量(kg)" class="actual-weight-input">
                <el-input-number 
                  v-model="form.actual_weight" 
                  :min="0" 
                  :precision="2" 
                  style="width: 200px"
                  placeholder="请输入实际总重量"
                />
                <el-button type="primary" link @click="syncActualWeight" class="sync-btn">
                  同步计算重量
                </el-button>
              </el-form-item>
            </el-col>
          </el-row>
        </div>

        <div v-if="form.items.length === 0" class="empty-items">
          <el-empty description="暂无商品，请点击上方按钮添加" />
        </div>
      </el-card>

      <!-- 特殊车辆选择 -->
      <el-card class="mt-4">
        <template #header>
          <div class="card-header">
            <span>特殊车辆</span>
            <el-tag type="info" size="small">用于运费规则匹配</el-tag>
          </div>
        </template>
        <el-row :gutter="20">
          <el-col :span="24">
            <el-form-item label="选择车型" prop="special_vehicle_type_id">
              <el-select 
                v-model="form.special_vehicle_type_id" 
                placeholder="请选择特殊车型（用于运费计算）" 
                clearable
                style="width: 100%"
              >
                <el-option
                  v-for="type in vehicleTypes"
                  :key="type.id"
                  :label="type.name"
                  :value="type.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>
        <el-row :gutter="20" v-if="form.special_vehicle_type_id">
          <el-col :span="24">
            <el-alert type="success" :closable="false">
              <template #title>
                已选择特殊车型：<strong>{{ getVehicleTypeName(form.special_vehicle_type_id) }}</strong>，
                运费计算时将优先匹配此车型的运费规则
              </template>
            </el-alert>
          </el-col>
        </el-row>
      </el-card>

      <!-- 其他费用 -->
      <el-card class="mt-4">
        <template #header>
          <div class="card-header">
            <span>其他费用</span>
            <el-button type="primary" size="small" @click="addOtherFee">
              <el-icon><Plus /></el-icon>添加费用
            </el-button>
          </div>
        </template>

        <el-table :data="form.other_fees" border style="width: 100%">
          <el-table-column type="index" label="序号" width="60" align="center" />
          <el-table-column label="费用类型" min-width="280">
            <template #default="{ row }">
              <el-select 
                v-model="row.fee_rule_key" 
                placeholder="选择费用类型" 
                style="width: 100%"
                @change="(val) => handleFeeRuleChange(row, val)"
              >
                <template #prefix>
                  <span v-if="row.fee_rule_key" class="fee-rule-label">{{ getFeeRuleLabel(row.fee_rule_key) }}</span>
                </template>
                <el-option
                  v-for="option in feeRuleOptions"
                  :key="option.key"
                  :label="option.label"
                  :value="option.key"
                />
              </el-select>
            </template>
          </el-table-column>
          <el-table-column label="计费方式" width="100">
            <template #default="{ row }">
              <el-tag size="small" v-if="row.pricing_type">
                {{ getPricingTypeText(row.pricing_type) }}
              </el-tag>
              <span v-else>-</span>
            </template>
          </el-table-column>
          <el-table-column label="单价" width="120">
            <template #default="{ row }">
              <el-input-number v-model="row.unit_price" :min="0" :precision="2" style="width: 100%" />
            </template>
          </el-table-column>
          <el-table-column label="数量" width="100">
            <template #default="{ row }">
              <el-input-number v-model="row.quantity" :min="0" :precision="2" style="width: 100%" />
            </template>
          </el-table-column>
          <el-table-column label="金额" width="120">
            <template #default="{ row }">
              <el-input-number v-model="row.amount" :min="0" :precision="2" style="width: 100%" disabled />
            </template>
          </el-table-column>
          <el-table-column label="备注" min-width="120">
            <template #default="{ row }">
              <el-input v-model="row.remark" placeholder="备注" />
            </template>
          </el-table-column>
          <el-table-column label="操作" width="50" align="center">
            <template #default="{ $index }">
              <el-icon class="delete-icon" @click="removeOtherFee($index)"><Delete /></el-icon>
            </template>
          </el-table-column>
        </el-table>

        <!-- 阶梯运费计算说明 -->
        <div v-if="hasTieredFee" class="tiered-freight-info">
          <el-alert type="info" :closable="false">
            <template #title>
              <div class="freight-calc-detail">
                <div class="calc-title">阶梯计费费用详情</div>
                <div class="calc-formula">
                  实际重量: <strong>{{ form.actual_weight || 0 }} kg</strong>
                </div>
                <div class="calc-hint">（将根据所选区域配置的阶梯规则自动计算费用）</div>
              </div>
            </template>
          </el-alert>
        </div>

        <div v-if="form.other_fees.length === 0" class="empty-fees">
          <el-empty description="暂无其他费用，请点击上方按钮添加" />
        </div>
      </el-card>

      <!-- 整单备注 -->
      <el-card class="mt-4">
        <template #header>
          <span>整单备注</span>
        </template>
        <el-form-item label="备注">
          <el-input
            v-model="form.remark"
            type="textarea"
            :rows="3"
            placeholder="请输入备注信息"
          />
        </el-form-item>
      </el-card>
    </el-form>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted, watch, computed } from 'vue'
import { useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Camera, Edit, ArrowRight, Plus, Delete } from '@element-plus/icons-vue'
import axios from 'axios'
import OcrUpload from '../components/OcrUpload.vue'
import MultiBatchOcrUpload from '../components/MultiBatchOcrUpload.vue'
import ChinaRegionSelect from '../components/ChinaRegionSelect.vue'
import { useOtherFeeRulesV2, PRICING_TYPES } from '../composables/useOtherFeeRulesV2.js'
import { parseAddress } from '../utils/regionCodeUtils.js'

const router = useRouter()
const formRef = ref(null)
const ocrUploadRef = ref(null)
const multiBatchOcrRef = ref(null)

// 创建方式
const createMethod = ref('')

// 表单数据
const form = reactive({
  delivery_date: '',
  sales_person: '',
  source_order_no: '',
  customer_id: '',
  customer_short_name: '',
  vehicle_type_id: '',
  province: '',
  province_code: '',
  city: '',
  city_code: '',
  district: '',
  district_code: '',
  detail_address: '',
  contact_person: '',
  contact_phone: '',
  items: [],
  other_fees: [],
  remark: '',
  // 特殊车辆字段
  special_vehicle_type_id: '',
  // 实际总重量(kg)
  actual_weight: 0
})

// 表单验证规则
const rules = {
  delivery_date: [{ required: true, message: '请选择发货日期', trigger: 'change' }],
  customer_id: [{ required: true, message: '请选择客户', trigger: 'change' }],
  vehicle_type_id: [{ required: true, message: '请选择车型', trigger: 'change' }],
  province_code: [{ required: true, message: '请选择省份', trigger: 'change' }],
  city_code: [{ required: true, message: '请选择城市', trigger: 'change' }],
  district_code: [{ required: true, message: '请选择区县', trigger: 'change' }],
  detail_address: [{ required: true, message: '请输入详细地址', trigger: 'blur' }],
  contact_person: [{ required: true, message: '请输入联系人', trigger: 'blur' }],
  contact_phone: [{ required: true, message: '请输入联系电话', trigger: 'blur' }]
}

// 选项数据
const customerOptions = ref([])
const customerLoading = ref(false)
const employeeOptions = ref([])
const vehicleTypes = ref([])
const provinces = ref([])
const cities = ref([])
const districts = ref([])

// 使用V2其他费用规则
const { rules: otherFeeRulesV2, loadRules: loadOtherFeeRulesV2, getPricingTypeText } = useOtherFeeRulesV2()

// 生成费用规则选项列表（费用类型—区域配置）
const feeRuleOptions = computed(() => {
  const options = []
  otherFeeRulesV2.value.forEach(rule => {
    if (rule.region_configs && rule.region_configs.length > 0) {
      rule.region_configs.forEach((config, idx) => {
        // 优先使用区域配置的自定义名称（name字段）
        const regionText = config.name || `区域配置 ${idx + 1}`
        // 生成显示标签：费用类型—区域配置
        const label = `${rule.fee_type_name}—${regionText}`
        options.push({
          key: `${rule.fee_type_id}_${idx}`,
          label: label,
          fee_type_id: rule.fee_type_id,
          fee_type_name: rule.fee_type_name,
          region_config_index: idx,
          region_config: config
        })
      })
    }
  })
  return options
})

// 根据 fee_rule_key 获取显示标签
const getFeeRuleLabel = (feeRuleKey) => {
  if (!feeRuleKey) return ''
  const option = feeRuleOptions.value.find(opt => opt.key === feeRuleKey)
  return option?.label || feeRuleKey
}

// 处理费用规则变更
const handleFeeRuleChange = (row, feeRuleKey) => {
  if (!feeRuleKey) {
    row.fee_type_id = ''
    row.region_config_index = null
    row.pricing_type = ''
    row.unit_price = 0
    row.unit = ''
    row.amount = 0
    return
  }
  
  const option = feeRuleOptions.value.find(opt => opt.key === feeRuleKey)
  if (option) {
    row.fee_type_id = option.fee_type_id
    row.region_config_index = option.region_config_index
    row.pricing_type = option.region_config.pricing_type
    row.unit_price = option.region_config.unit_price || 0
    row.unit = option.region_config.unit || ''
    // 重新计算金额
    calculateFeeAmount(row)
  }
}

// 计算费用金额
const calculateFeeAmount = (fee) => {
  if (!fee.unit_price || !fee.quantity) {
    fee.amount = 0
    return
  }
  
  // 如果是阶梯计费，需要特殊处理
  if (fee.pricing_type === 'tiered') {
    const option = feeRuleOptions.value.find(opt => 
      opt.fee_type_id === fee.fee_type_id && opt.region_config_index === fee.region_config_index
    )
    if (option && option.region_config.tiered_rules) {
      // 根据实际重量计算阶梯费用
      const weight = form.actual_weight || 0
      fee.amount = calculateTieredFee(weight, option.region_config.tiered_rules)
      return
    }
  }
  
  // 普通计费方式
  fee.amount = fee.unit_price * fee.quantity
}

// 计算阶梯费用
const calculateTieredFee = (weight, tieredRules) => {
  if (!tieredRules || tieredRules.length === 0) return 0
  
  let fee = 0
  for (const rule of tieredRules) {
    if (weight > rule.min_weight && weight <= rule.max_weight) {
      fee = rule.price
      break
    }
  }
  return fee
}

// 省市区选择数据
const regionData = ref({
  province: '',
  provinceCode: '',
  city: '',
  cityCode: '',
  district: '',
  districtCode: ''
})

// 状态
const saving = ref(false)

// 选择创建方式
const selectMethod = (method) => {
  createMethod.value = method
}

// 重置创建方式
const resetMethod = () => {
  ElMessageBox.confirm('切换方式将清空当前已填写的内容，是否继续？', '提示', {
    confirmButtonText: '继续',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    createMethod.value = ''
    resetForm()
    ocrUploadRef.value?.clearImage()
  }).catch(() => {})
}

// 重置表单
const resetForm = () => {
  form.delivery_date = ''
  form.sales_person = ''
  form.source_order_no = ''
  form.customer_id = ''
  form.customer_short_name = ''
  form.vehicle_type_id = ''
  form.province = ''
  form.province_code = ''
  form.city = ''
  form.city_code = ''
  form.district = ''
  form.district_code = ''
  form.detail_address = ''
  form.contact_person = ''
  form.contact_phone = ''
  form.items = []
  form.other_fees = []
  form.remark = ''
  // 重置特殊车辆字段
  form.special_vehicle_type_id = ''
  cities.value = []
  districts.value = []
}

// 获取车型名称
const getVehicleTypeName = (typeId) => {
  const type = vehicleTypes.value.find(t => t.id === typeId)
  return type ? type.name : ''
}

// 处理OCR识别完成
const handleRecognitionComplete = async (result) => {
  const data = result.data
  const deliveryOrder = data.delivery_order || {}
  const items = data.items || []

  // 填充基本信息
  form.delivery_date = deliveryOrder.delivery_date || ''
  form.sales_person = deliveryOrder.sales_person || ''
  form.source_order_no = deliveryOrder.source_order_no || ''
  form.contact_person = deliveryOrder.contact_person || ''
  form.contact_phone = deliveryOrder.contact_phone || ''

  // OCR 识别客户名称匹配
  const ocrCustomerName = deliveryOrder.customer_name || ''
  if (ocrCustomerName) {
    await matchCustomerByName(ocrCustomerName)
  }

  // OCR 返回的是名称，需要根据名称查找对应的 code
  let provinceName = deliveryOrder.province || ''
  let cityName = deliveryOrder.city || ''
  let districtName = deliveryOrder.district || ''
  const detailAddress = deliveryOrder.detail_address || ''

  // 如果省市区信息不完整，尝试从详细地址中解析
  if (!provinceName || !cityName) {
    const parsedAddress = parseAddress(detailAddress)
    console.log('[handleRecognitionComplete] 解析地址结果:', parsedAddress)
    
    if (!provinceName && parsedAddress.province) {
      provinceName = parsedAddress.province.name
      form.province_code = parsedAddress.province.code
    }
    if (!cityName && parsedAddress.city) {
      cityName = parsedAddress.city.name
      form.city_code = parsedAddress.city.code
    }
    if (!districtName && parsedAddress.district) {
      districtName = parsedAddress.district.name
      form.district_code = parsedAddress.district.code
    }
    
    // 如果解析成功，更新详细地址（去除省市区部分）
    if (parsedAddress.detail_address) {
      form.detail_address = parsedAddress.detail_address
    }
  } else {
    form.detail_address = detailAddress
  }

  form.province = provinceName
  form.city = cityName
  form.district = districtName

  // 如果没有从地址解析中获得编码，尝试通过API查找
  if (!form.province_code || !form.city_code) {
    try {
      const provinceRes = await axios.get('/api/regions/provinces')
      if (provinceRes.data.success) {
        provinces.value = provinceRes.data.data || []
        
        // 查找省份 code
        if (provinceName && !form.province_code) {
          const province = provinces.value.find(p => p.name === provinceName)
          if (province) {
            form.province_code = province.code
          }
        }
        
        if (form.province_code) {
          // 加载城市列表
          const cityRes = await axios.get('/api/regions/cities', {
            params: { province_code: form.province_code }
          })
          if (cityRes.data.success) {
            cities.value = cityRes.data.data || []
            
            // 查找城市 code
            if (cityName && !form.city_code) {
              const city = cities.value.find(c => c.name === cityName)
              if (city) {
                form.city_code = city.code
              }
            }
            
            if (form.city_code) {
              // 加载区县列表
              const districtRes = await axios.get('/api/regions/districts', {
                params: { city_code: form.city_code }
              })
              if (districtRes.data.success) {
                districts.value = districtRes.data.data || []
                
                // 查找区县 code
                if (districtName && !form.district_code) {
                  const district = districts.value.find(d => d.name === districtName)
                  if (district) {
                    form.district_code = district.code
                  }
                }
              }
            }
          }
        }
      }
    } catch (error) {
      console.error('加载地区数据失败:', error)
    }
  }
  
  // 如果仍然没有详细地址，使用原始地址
  if (!form.detail_address) {
    form.detail_address = detailAddress
  }

  // 填充商品明细
  if (items.length > 0) {
    form.items = items.map(item => ({
      goods_name: item.goods_name || '',
      unit_weight: item.unit_weight || 0,
      pieces: item.pieces || 1,
      quantity: item.quantity || 1,
      main_unit: item.main_unit || '件',
      is_free_freight: item.is_free_freight || false,
      item_remark: item.item_remark || ''
    }))
  }
}

// 处理OCR清空
const handleOcrClear = () => {
  resetForm()
}

// 处理多张图片批次合并完成
const handleMultiBatchMergeComplete = async (mergedData) => {
  if (!mergedData || mergedData.length === 0) {
    ElMessage.warning('没有可填充的数据')
    return
  }

  // 如果有多张发货单，使用第一张的信息填充表单
  // 其他发货单的数据可以通过其他方式处理（如创建多个发货单）
  const firstGroup = mergedData[0]
  const deliveryOrder = firstGroup.deliveryInfo || {}
  const items = firstGroup.items || []

  // 填充基本信息
  form.delivery_date = deliveryOrder.delivery_date || ''
  form.sales_person = deliveryOrder.sales_person || ''
  form.source_order_no = deliveryOrder.source_order_no || firstGroup.orderNo || ''
  form.contact_person = deliveryOrder.contact_person || ''
  form.contact_phone = deliveryOrder.contact_phone || ''

  // OCR 识别客户名称匹配
  const ocrCustomerName = deliveryOrder.customer_name || ''
  if (ocrCustomerName) {
    await matchCustomerByName(ocrCustomerName)
  }

  // OCR 返回的是名称，需要根据名称查找对应的 code
  const provinceName = deliveryOrder.province || ''
  const cityName = deliveryOrder.city || ''
  const districtName = deliveryOrder.district || ''

  form.province = provinceName
  form.city = cityName
  form.district = districtName

  // 先加载省份列表
  try {
    const provinceRes = await axios.get('/api/regions/provinces')
    if (provinceRes.data.success) {
      provinces.value = provinceRes.data.data || []

      // 查找省份 code
      if (provinceName) {
        const province = provinces.value.find(p => p.name === provinceName)
        if (province) {
          form.province_code = province.code

          // 加载城市列表
          const cityRes = await axios.get('/api/regions/cities', {
            params: { province_code: province.code }
          })
          if (cityRes.data.success) {
            cities.value = cityRes.data.data || []

            // 查找城市 code
            if (cityName) {
              const city = cities.value.find(c => c.name === cityName)
              if (city) {
                form.city_code = city.code

                // 加载区县列表
                const districtRes = await axios.get('/api/regions/districts', {
                  params: { city_code: city.code }
                })
                if (districtRes.data.success) {
                  districts.value = districtRes.data.data || []

                  // 查找区县 code
                  if (districtName) {
                    const district = districts.value.find(d => d.name === districtName)
                    if (district) {
                      form.district_code = district.code
                    }
                  }
                }
              }
            }
          }
        }
      }
    }
  } catch (error) {
    console.error('加载地区数据失败:', error)
  }

  // 填充详细地址
  form.detail_address = deliveryOrder.detail_address || ''

  // 填充商品明细 - 合并所有分组的商品
  let allItems = []
  mergedData.forEach(group => {
    if (group.items && group.items.length > 0) {
      const groupItems = group.items.map(item => ({
        goods_name: item.goods_name || '',
        unit_weight: parseFloat(item.unit_weight) || 0,
        pieces: parseInt(item.pieces) || 1,
        quantity: parseInt(item.quantity) || 1,
        main_unit: item.unit || '件',
        is_free_freight: item.is_free_freight || false,
        item_remark: item.item_remark || '',
        batch_no: item.batch_no || '',
        location: item.location || ''
      }))
      allItems = [...allItems, ...groupItems]
    }
  })

  if (allItems.length > 0) {
    form.items = allItems
    ElMessage.success(`已填充 ${allItems.length} 个商品，来自 ${mergedData.length} 张发货单`)
  }

  // 如果有多张发货单，提示用户
  if (mergedData.length > 1) {
    ElMessage.info(`识别到 ${mergedData.length} 张发货单，所有商品已合并到当前表单`)
  }
}

// 处理上传进度
const handleUploadProgress = (progress) => {
  console.log('上传进度:', progress)
}

// 从 localStorage 获取客户列表
const getCustomersFromStorage = () => {
  try {
    const stored = localStorage.getItem('customers')
    if (stored) {
      const parsed = JSON.parse(stored)
      if (Array.isArray(parsed)) {
        return parsed
      }
    }
  } catch (error) {
    console.error('读取客户数据失败:', error)
  }
  return []
}

// 从 localStorage 获取员工列表（销售人员）
const getEmployeesFromStorage = () => {
  const stored = localStorage.getItem('employees')
  if (stored) {
    const employees = JSON.parse(stored)
    // 只返回在职员工
    return employees
      .filter(emp => emp.status === 'active')
      .map(emp => ({ id: emp.id, name: emp.name }))
  }
  return []
}

// 加载销售人员列表
const loadEmployees = async () => {
  try {
    await new Promise(resolve => setTimeout(resolve, 100))
    employeeOptions.value = getEmployeesFromStorage()
  } catch (error) {
    console.error('加载销售人员失败:', error)
  }
}

// 销售人员变更
const handleSalesPersonChange = (employeeId) => {
  if (employeeId) {
    const employee = employeeOptions.value.find(emp => emp.id === employeeId)
    if (employee) {
      form.sales_person = employee.name
    }
  } else {
    form.sales_person = ''
    form.sales_person_id = ''
  }
}

// 根据OCR识别的客户名称匹配系统中的客户
const matchCustomerByName = async (ocrCustomerName) => {
  if (!ocrCustomerName) return

  customerLoading.value = true
  try {
    const customers = getCustomersFromStorage()
    const keyword = ocrCustomerName.toLowerCase()

    // 1. 精确匹配
    let matchedCustomer = customers.find(c =>
      c.customer_name.toLowerCase() === keyword
    )

    // 2. 模糊匹配 - 如果精确匹配失败
    if (!matchedCustomer) {
      // 2.1 包含匹配（OCR名称包含在系统客户名中）
      matchedCustomer = customers.find(c =>
        c.customer_name.toLowerCase().includes(keyword)
      )

      // 2.2 反向包含匹配（系统客户名包含在OCR名称中）
      if (!matchedCustomer) {
        matchedCustomer = customers.find(c =>
          keyword.includes(c.customer_name.toLowerCase())
        )
      }
    }

    if (matchedCustomer) {
      // 匹配成功，自动填充客户信息
      form.customer_id = matchedCustomer.id
      customerOptions.value = [matchedCustomer]

      // 填充客户相关信息
      const address = getCustomerAddress(matchedCustomer)
      if (address) {
        form.contact_person = address.contact_person || form.contact_person
        form.contact_phone = address.contact_phone || form.contact_phone
        form.province = address.province || form.province
        form.city = address.city || form.city
        form.district = address.district || form.district
        form.detail_address = address.detail_address || form.detail_address
        form.sales_person_id = address.sales_person_id || form.sales_person_id
        form.sales_person = address.sales_person || form.sales_person
      }

      ElMessage.success(`已自动匹配客户：${matchedCustomer.customer_name}`)
    } else {
      // 匹配失败，提示用户手动选择或创建
      ElMessage.warning(`未找到匹配的客户：${ocrCustomerName}，请手动选择或创建新客户`)
      // 清空客户相关字段，让用户重新选择
      form.customer_id = ''
      customerOptions.value = []
    }
  } catch (error) {
    console.error('客户匹配失败:', error)
    ElMessage.error('客户匹配失败，请手动选择')
  } finally {
    customerLoading.value = false
  }
}

// 搜索客户
const searchCustomers = async (query) => {
  if (query.length < 2) return

  customerLoading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 200))

    const customers = getCustomersFromStorage()
    const keyword = query.toLowerCase()

    // 筛选匹配的客户
    customerOptions.value = customers.filter(c =>
      c.customer_name.toLowerCase().includes(keyword) ||
      c.contact_person?.toLowerCase().includes(keyword)
    )
  } catch (error) {
    console.error('搜索客户失败:', error)
  } finally {
    customerLoading.value = false
  }
}

// 获取客户地址信息（优先部门地址，无部门时使用客户默认地址）
const getCustomerAddress = (customer) => {
  if (!customer) return null

  // 如果有部门信息，使用第一个部门的地址
  if (customer.departments && customer.departments.length > 0) {
    const dept = customer.departments[0]
    return {
      contact_person: dept.contact_person || customer.contact_person,
      contact_phone: dept.contact_phone || customer.contact_phone,
      province: dept.province,
      city: dept.city,
      district: dept.district,
      detail_address: dept.detail_address,
      sales_person_id: dept.sales_person_id || customer.sales_person_id,
      sales_person: dept.sales_person || customer.sales_person,
      source: 'department' // 标记地址来源
    }
  }

  // 无部门时使用客户默认地址
  return {
    contact_person: customer.contact_person,
    contact_phone: customer.contact_phone,
    province: customer.province,
    city: customer.city,
    district: customer.district,
    detail_address: customer.detail_address,
    sales_person_id: customer.sales_person_id,
    sales_person: customer.sales_person,
    source: 'customer' // 标记地址来源
  }
}

// 客户变化
const handleCustomerChange = (customerId) => {
  const customer = customerOptions.value.find(c => c.id == customerId || String(c.id) === String(customerId))
  if (customer) {
    form.customer_short_name = customer.customer_short_name || ''

    // 自动填充地址信息
    const addressInfo = getCustomerAddress(customer)
    if (addressInfo) {
      form.contact_person = addressInfo.contact_person || ''
      form.contact_phone = addressInfo.contact_phone || ''
      form.province = addressInfo.province || ''
      form.city = addressInfo.city || ''
      form.district = addressInfo.district || ''
      form.detail_address = addressInfo.detail_address || ''
      form.sales_person_id = addressInfo.sales_person_id || ''
      form.sales_person = addressInfo.sales_person || ''

      // 加载城市列表
      if (form.province) {
        const province = provinces.value.find(p => p.name === form.province)
        if (province) {
          handleProvinceChange(province.code)
        }
      }
    }
  }
}

// 加载车型列表
const loadVehicleTypes = async () => {
  try {
    const res = await axios.get('/api/vehicle-types')
    if (res.data.success) {
      vehicleTypes.value = res.data.data || []
    }
  } catch (error) {
    console.error('加载车型失败:', error)
  }
}

// 加载省份
const loadProvinces = async () => {
  try {
    console.log('开始加载省份数据...')
    const res = await axios.get('/api/regions/provinces')
    console.log('省份响应:', res.data)
    if (res.data.success) {
      provinces.value = res.data.data || []
      console.log('省份数据加载完成:', provinces.value.length, '条')
    } else {
      console.error('获取省份失败:', res.data)
      ElMessage.error('获取省份失败: ' + (res.data.message || '未知错误'))
    }
  } catch (error) {
    console.error('加载省份失败:', error)
    console.error('错误详情:', error.response?.data || error.message)
    ElMessage.error('加载省份失败: ' + (error.response?.data?.message || error.message))
  }
}

// 省市区选择变化
const handleRegionChange = (data) => {
  form.province = data.province
  form.province_code = data.provinceCode
  form.city = data.city
  form.city_code = data.cityCode
  form.district = data.district
  form.district_code = data.districtCode
}

// 省份变化（保留用于兼容性）
const handleProvinceChange = async (provinceCode) => {
  // 已由 ChinaRegionSelect 组件处理
}

// 城市变化（保留用于兼容性）
const handleCityChange = async (cityCode) => {
  // 已由 ChinaRegionSelect 组件处理
}

// 区县变化（保留用于兼容性）
const handleDistrictChange = (districtCode) => {
  // 已由 ChinaRegionSelect 组件处理
}

// 添加商品
const addItem = () => {
  form.items.push({
    goods_name: '',
    unit_weight: 0,
    pieces: 1,
    quantity: 1,
    main_unit: '件',
    is_free_freight: false,
    item_remark: ''
  })
}

// 删除商品
const removeItem = (index) => {
  form.items.splice(index, 1)
}

// 计算总重量（数量=单重×件数，总重量=所有数量的汇总）
const calculateTotalWeight = () => {
  return form.items.reduce((total, item) => {
    const unitWeight = parseFloat(item.unit_weight) || 0
    const pieces = parseFloat(item.pieces) || 0
    const quantity = unitWeight * pieces
    item.quantity = quantity
    return total + quantity
  }, 0).toFixed(2)
}

// 同步实际重量为计算重量
const syncActualWeight = () => {
  form.actual_weight = parseFloat(calculateTotalWeight())
  ElMessage.success('已同步实际重量')
}

// 计算阶梯运费（0-5000kg范围内，每1000kg收取639元）
const calculateTieredFreight = (weight) => {
  if (!weight || weight <= 0) return 0
  // 公式：运费 = (实际重量 / 1000) * 639
  const freight = (weight / 1000) * 639
  return Math.round(freight * 100) / 100 // 保留两位小数
}

// 监听商品明细变化，自动计算数量（数量=单重×件数）
watch(
  () => form.items,
  (items) => {
    items.forEach(item => {
      const unitWeight = parseFloat(item.unit_weight) || 0
      const pieces = parseFloat(item.pieces) || 0
      // 自动计算数量 = 单重 × 件数
      item.quantity = unitWeight * pieces
    })
  },
  { deep: true }
)

// 添加其他费用
const addOtherFee = () => {
  form.other_fees.push({
    fee_rule_key: '',
    fee_type_id: '',
    region_config_index: null,
    pricing_type: '',
    unit_price: 0,
    unit: '',
    quantity: 1,
    amount: 0,
    remark: ''
  })
}

// 删除其他费用
const removeOtherFee = (index) => {
  form.other_fees.splice(index, 1)
}

// 判断是否包含阶梯计费的费用
const hasTieredFee = computed(() => {
  return form.other_fees.some(fee => fee.pricing_type === 'tiered')
})

// 计算其他费用金额（支持阶梯计费）
watch(
  () => form.other_fees,
  (fees) => {
    fees.forEach(fee => {
      // 如果选择了区域配置，使用配置的计费方式
      if (fee.fee_type_id && fee.region_config_index !== null) {
        calculateFeeAmount(fee)
      } else {
        // 普通计费方式
        fee.amount = (fee.unit_price || 0) * (fee.quantity || 0)
      }
    })
  },
  { deep: true }
)

// 监听实际重量变化，自动重新计算阶梯运费
watch(
  () => form.actual_weight,
  (newWeight) => {
    // 触发其他费用重新计算
    if (form.other_fees.length > 0) {
      form.other_fees = [...form.other_fees]
    }
  }
)

// 从 localStorage 获取运费规则（只使用V4版本）
const getFreightRulesFromStorage = () => {
  const stored = localStorage.getItem('freightRules_v4')
  if (stored) {
    return JSON.parse(stored)
  }
  return []
}

// 保存订单
const saveOrder = async () => {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) {
    ElMessage.error('请填写必填项')
    return
  }

  if (form.items.length === 0) {
    ElMessage.error('请至少添加一个商品')
    return
  }

  saving.value = true
  try {
    // 获取运费规则并添加到请求中
    const freightRules = getFreightRulesFromStorage()
    const formData = {
      ...form,
      freight_rules: freightRules
    }
    
    const res = await axios.post('/api/delivery-orders', formData)
    if (res.data.success) {
      ElMessage.success('保存成功')
      router.push('/orders')
    } else {
      ElMessage.error(res.data.message || '保存失败')
    }
  } catch (error) {
    console.error('保存失败:', error)
    ElMessage.error(error.response?.data?.message || '保存失败')
  } finally {
    saving.value = false
  }
}

// 返回
const goBack = () => {
  router.back()
}

// 加载所有客户（用于下拉选择）
const loadAllCustomers = () => {
  try {
    const customers = getCustomersFromStorage()
    customerOptions.value = customers.filter(c => c.is_active !== false)
    console.log('加载客户列表:', customers.length, '条')
  } catch (error) {
    console.error('加载客户列表失败:', error)
  }
}

onMounted(() => {
  loadVehicleTypes()
  loadOtherFeeRulesV2()
  loadProvinces()
  loadEmployees()
  loadAllCustomers()
})
</script>

<style scoped lang="scss">
.delivery-order-create {
  padding: 20px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;

  h2 {
    margin: 0;
    font-size: 20px;
    font-weight: 500;
  }
}

.create-method-card {
  .method-options {
    .method-option {
      display: flex;
      align-items: center;
      padding: 20px;
      cursor: pointer;
      transition: background-color 0.3s;
      border-radius: 8px;

      &:hover {
        background-color: #f5f7fa;
      }

      .method-icon {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #409eff, #79bbff);
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 20px;

        .el-icon {
          font-size: 28px;
          color: #fff;
        }
      }

      .method-info {
        flex: 1;

        h4 {
          margin: 0 0 8px 0;
          font-size: 16px;
          font-weight: 500;
        }

        p {
          margin: 0;
          color: #909399;
          font-size: 14px;
        }
      }

      .method-arrow {
        font-size: 20px;
        color: #c0c4cc;
      }
    }
  }
}

.delivery-form {
  .mt-4 {
    margin-top: 20px;
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .address-row {
    width: 100%;
  }

  .empty-items,
  .empty-fees {
    padding: 40px 0;
  }

  .fee-row {
    margin-bottom: 10px;
  }

  // 总重量显示区域样式
  .total-weight-section {
    margin-top: 16px;
    padding: 16px;
    background: linear-gradient(135deg, #f0f9ff 0%, #e6f7ff 100%);
    border-radius: 8px;
    border: 1px solid #d9f0ff;

    .weight-info {
      display: flex;
      align-items: center;
      gap: 8px;

      .weight-label {
        font-size: 14px;
        color: #606266;
        font-weight: 500;
      }

      .weight-value {
        font-size: 18px;
        color: #409eff;
        font-weight: 600;
      }

      .weight-hint {
        font-size: 12px;
        color: #909399;
      }
    }

    .actual-weight-input {
      margin-bottom: 0;

      .sync-btn {
        margin-left: 8px;
      }
    }
  }

  // 阶梯运费信息样式
  .tiered-freight-info {
    margin-top: 16px;

    .freight-calc-detail {
      .calc-title {
        font-size: 14px;
        font-weight: 600;
        color: #303133;
        margin-bottom: 8px;
      }

      .calc-formula {
        font-size: 14px;
        color: #606266;
        line-height: 1.8;

        strong {
          color: #409eff;
        }
      }

      .calc-hint {
        font-size: 12px;
        color: #909399;
        margin-top: 4px;
      }
    }
  }

  // 删除图标样式
  .delete-icon {
    color: #f56c6c;
    font-size: 16px;
    cursor: pointer;
    padding: 4px;
    border-radius: 4px;
    transition: all 0.3s;

    &:hover {
      background-color: #fef0f0;
    }
  }
}
</style>
