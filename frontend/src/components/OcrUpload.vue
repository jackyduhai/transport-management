<template>
  <div class="ocr-upload-container">
    <!-- 上传区域 -->
    <div
      v-if="!previewImage"
      class="upload-area"
      :class="{ 'is-dragover': isDragOver }"
      @dragenter.prevent="isDragOver = true"
      @dragleave.prevent="isDragOver = false"
      @dragover.prevent
      @drop.prevent="handleDrop"
      @click="triggerFileInput"
    >
      <input
        ref="fileInput"
        type="file"
        accept="image/*"
        style="display: none"
        @change="handleFileChange"
      />
      <div class="upload-content">
        <el-icon class="upload-icon"><Upload /></el-icon>
        <div class="upload-text">
          <p class="main-text">点击或拖拽上传发货单照片</p>
          <p class="sub-text">支持 JPG、PNG 格式，文件大小不超过 10MB</p>
          <p class="hint-text">本地OCR识别，数据不上传云端</p>
        </div>
      </div>
    </div>

    <!-- 预览区域 -->
    <div v-else class="preview-area">
      <div class="preview-image-wrapper">
        <img :src="previewImage" alt="发货单预�? class="preview-image" />
        <div class="preview-actions">
          <el-button
            type="danger"
            size="small"
            @click="clearImage"
          >
            <el-icon><Delete /></el-icon>
            重新上传
          </el-button>
          <el-button
            v-if="recognitionResult"
            type="primary"
            size="small"
            @click="reRecognize"
            :loading="isRecognizing"
          >
            <el-icon><Refresh /></el-icon>
            重新识别
          </el-button>
        </div>
      </div>

      <!-- 识别结果展示与校�?-->
      <div v-if="recognitionResult" class="recognition-result">
        <div class="result-header">
          <div class="header-left">
            <h4>识别结果</h4>
            <el-tag :type="confidenceType" size="small">
              置信�? {{ (recognitionResult.confidence * 100).toFixed(0) }}%
            </el-tag>
            <el-tag v-if="needsCalibration" type="warning" size="small" effect="dark">
              需要校�?
            </el-tag>
          </div>
          <el-button 
            type="primary" 
            size="small" 
            @click="toggleCalibrationMode"
            :icon="isCalibrationMode ? Check : Edit"
          >
            {{ isCalibrationMode ? '完成校准' : '开始校�? }}
          </el-button>
        </div>

        <!-- 验证警告 -->
        <el-alert
          v-if="validation.warnings && validation.warnings.length > 0"
          type="warning"
          :closable="false"
          class="validation-alert"
        >
          <template #title>
            <div v-for="(warning, index) in validation.warnings" :key="index">
              ⚠️ {{ warning }}
            </div>
          </template>
        </el-alert>

        <!-- 验证错误 -->
        <el-alert
          v-if="validation.errors && validation.errors.length > 0"
          type="error"
          :closable="false"
          class="validation-alert"
        >
          <template #title>
            <div v-for="(error, index) in validation.errors" :key="index">
              �?{{ error }}
            </div>
          </template>
        </el-alert>

        <!-- 校准模式：可编辑表单 -->
        <div v-if="isCalibrationMode" class="calibration-form">
          <el-divider>发货单信息校�?/el-divider>
          
          <el-row :gutter="20">
            <el-col :span="8">
              <el-form-item label="发货日期" :error="getFieldError('delivery_date')">
                <el-date-picker
                  v-model="calibratedData.delivery_order.delivery_date"
                  type="date"
                  placeholder="选择日期"
                  value-format="YYYY-MM-DD"
                  style="width: 100%"
                />
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="订单�? :error="getFieldError('source_order_no')">
                <el-input v-model="calibratedData.delivery_order.source_order_no" placeholder="订单�? />
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="销�? :error="getFieldError('sales_person')">
                <el-input v-model="calibratedData.delivery_order.sales_person" placeholder="销售人�? />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="12">
              <el-form-item label="客户名称" :error="getFieldError('customer_name')">
                <el-input v-model="calibratedData.delivery_order.customer_name" placeholder="客户名称" />
              </el-form-item>
            </el-col>
            <el-col :span="12">
              <el-form-item label="联系�? :error="getFieldError('contact_person')">
                <el-input v-model="calibratedData.delivery_order.contact_person" placeholder="联系�? />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="8">
              <el-form-item label="联系电话" :error="getFieldError('contact_phone')">
                <el-input v-model="calibratedData.delivery_order.contact_phone" placeholder="联系电话" />
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="�?>
                <el-input v-model="calibratedData.delivery_order.province" placeholder="省份" />
              </el-form-item>
            </el-col>
            <el-col :span="8">
              <el-form-item label="�?>
                <el-input v-model="calibratedData.delivery_order.city" placeholder="城市" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-row :gutter="20">
            <el-col :span="8">
              <el-form-item label="�?�?>
                <el-input v-model="calibratedData.delivery_order.district" placeholder="�?�? />
              </el-form-item>
            </el-col>
            <el-col :span="16">
              <el-form-item label="详细地址">
                <el-input v-model="calibratedData.delivery_order.detail_address" placeholder="详细地址" />
              </el-form-item>
            </el-col>
          </el-row>

          <el-divider>商品明细校准</el-divider>
          
          <div v-for="(item, index) in calibratedData.items" :key="index" class="calibration-item">
            <div class="item-header">
              <span>商品 {{ index + 1 }}</span>
              <el-button type="danger" link size="small" @click="removeCalibratedItem(index)">
                <el-icon><Delete /></el-icon>
              </el-button>
            </div>
            <el-row :gutter="10">
              <el-col :span="8">
                <el-form-item :label="index === 0 ? '存货名称' : ''">
                  <el-input v-model="item.goods_name" placeholder="存货名称" />
                </el-form-item>
              </el-col>
              <el-col :span="4">
                <el-form-item :label="index === 0 ? '单重(kg)' : ''">
                  <el-input-number v-model="item.unit_weight" :min="0" :precision="2" style="width: 100%" />
                </el-form-item>
              </el-col>
              <el-col :span="4">
                <el-form-item :label="index === 0 ? '件数' : ''">
                  <el-input-number v-model="item.pieces" :min="1" :precision="0" style="width: 100%" />
                </el-form-item>
              </el-col>
              <el-col :span="4">
                <el-form-item :label="index === 0 ? '数量' : ''">
                  <el-input-number v-model="item.quantity" :min="1" :precision="0" style="width: 100%" />
                </el-form-item>
              </el-col>
              <el-col :span="4">
                <el-form-item :label="index === 0 ? '免运�? : ''">
                  <el-checkbox v-model="item.is_free_freight">免运�?/el-checkbox>
                </el-form-item>
              </el-col>
            </el-row>
          </div>

          <el-button type="primary" link @click="addCalibratedItem">
            <el-icon><Plus /></el-icon> 添加商品
          </el-button>
        </div>

        <!-- 查看模式：只读展�?-->
        <div v-else class="result-data">
          <div class="data-section">
            <h5>发货单信�?/h5>
            <el-descriptions :column="2" border size="small">
              <el-descriptions-item
                v-for="(value, key) in recognitionResult.delivery_order"
                :key="key"
                :label="getFieldLabel(key)"
              >
                <span :class="{ 'needs-calibration': isCalibrationField(key) }">
                  {{ value || '-' }}
                  <el-tag v-if="isCalibrationField(key)" type="warning" size="small">需核对</el-tag>
                </span>
              </el-descriptions-item>
            </el-descriptions>
          </div>

          <div v-if="recognitionResult.items && recognitionResult.items.length > 0" class="data-section">
            <h5>商品明细 ({{ recognitionResult.items.length }}�?</h5>
            <el-table :data="recognitionResult.items" size="small" border>
              <el-table-column prop="goods_name" label="存货名称" min-width="150" />
              <el-table-column prop="quantity" label="数量" width="80" />
              <el-table-column prop="pieces" label="件数" width="80" />
              <el-table-column prop="unit_weight" label="单重" width="100" />
            </el-table>
          </div>
        </div>

        <!-- 操作按钮 -->
        <div class="result-actions">
          <el-button @click="clearImage">取消</el-button>
          <el-button
            type="primary"
            @click="confirmAndFill"
            :disabled="!validation.valid && !isCalibrationMode"
          >
            {{ isCalibrationMode ? '确认并填�? : '直接填充到表�? }}
          </el-button>
        </div>
      </div>

      <!-- 识别中状�?-->
      <div v-else-if="isRecognizing" class="recognizing-status">
        <el-icon class="loading-icon"><Loading /></el-icon>
        <p>本地OCR识别中，请稍�?..</p>
        <p class="sub-text">数据仅在本地处理，不会上传云�?/p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, reactive } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Upload, Delete, Refresh, Loading, Edit, Check, Plus } from '@element-plus/icons-vue'

const props = defineProps({
  apiUrl: {
    type: String,
    default: '/api.php/ocr/upload-and-recognize'
  },
  // 外部表单数据，用于检测是否已填充
  formData: {
    type: Object,
    default: () => ({})
  }
})

const emit = defineEmits(['recognition-complete', 'clear'])

const fileInput = ref(null)
const isDragOver = ref(false)
const previewImage = ref('')
const imagePath = ref('')
const isRecognizing = ref(false)
const recognitionResult = ref(null)
const validation = ref({ valid: true, errors: [], warnings: [], calibration_fields: [] })
const isCalibrationMode = ref(false)
const pendingFile = ref(null) // 待处理的文件

// 检测是否已经填充了OCR数据
const hasOcrDataFilled = () => {
  // 检查关键字段是否已填充
  const checkFields = [
    'customer_name',
    'contact_person',
    'contact_phone',
    'province',
    'city',
    'district',
    'detail_address'
  ]
  
  // 检查是否有任何关键字段已填�?
  const hasFilledFields = checkFields.some(field => {
    const value = props.formData[field]
    return value && value.toString().trim() !== ''
  })
  
  // 检查商品列表是否已填充
  const hasItems = props.formData.items && props.formData.items.length > 0 && 
    props.formData.items.some(item => item.goods_name && item.goods_name.trim() !== '')
  
  return hasFilledFields || hasItems
}

// 显示重复识别确认对话�?
const showDuplicateConfirmDialog = (file) => {
  pendingFile.value = file
  
  ElMessageBox.confirm(
    '该图片已完成OCR识别并填充相关数据，是否继续进行重复识别�?,
    '重复识别提醒',
    {
      confirmButtonText: '继续',
      cancelButtonText: '取消',
      type: 'warning',
      distinguishCancelAndClose: true,
      closeOnClickModal: false,
      closeOnPressEscape: false
    }
  )
    .then(() => {
      // 用户选择"继续"，执行OCR识别
      doProcessFile(file)
      pendingFile.value = null
    })
    .catch((action) => {
      // 用户选择"取消"或关闭对话框
      if (action === 'cancel') {
        ElMessage.info('已取消识别，保留原有数据')
      }
      pendingFile.value = null
      // 清空文件输入，允许再次选择同一文件
      if (fileInput.value) {
        fileInput.value.value = ''
      }
    })
}

// 校准数据
const calibratedData = reactive({
  delivery_order: {},
  items: []
})

const needsCalibration = computed(() => {
  return validation.value.needs_calibration || validation.value.calibration_fields?.length > 0
})

const confidenceType = computed(() => {
  if (!recognitionResult.value) return 'info'
  const confidence = recognitionResult.value.confidence
  if (confidence >= 0.9) return 'success'
  if (confidence >= 0.75) return 'warning'
  return 'danger'
})

const fieldLabelMap = {
  delivery_date: '发货日期',
  source_order_no: '订单�?,
  order_no: '发货单号',
  customer_name: '客户名称',
  customer_short_name: '客户简�?,
  receiver_name: '收货�?,
  contact_person: '联系�?,
  contact_phone: '联系电话',
  address: '地址',
  province: '�?,
  city: '�?,
  district: '�?,
  detail_address: '详细地址',
  sales_person: '销�?
}

const getFieldLabel = (key) => {
  return fieldLabelMap[key] || key
}

const isCalibrationField = (key) => {
  return validation.value.calibration_fields?.includes(key)
}

const getFieldError = (fieldName) => {
  if (validation.value.errors?.some(e => e.includes(fieldLabelMap[fieldName]))) {
    return '此字段识别可能不准确，请核对'
  }
  return ''
}

const triggerFileInput = () => {
  fileInput.value?.click()
}

const handleFileChange = (event) => {
  const file = event.target.files[0]
  if (file) {
    processFile(file)
  }
}

const handleDrop = (event) => {
  isDragOver.value = false
  const file = event.dataTransfer.files[0]
  if (file && file.type.startsWith('image/')) {
    processFile(file)
  } else {
    ElMessage.warning('请上传图片文�?)
  }
}

// 处理文件上传（带重复检测）
const processFile = (file) => {
  const allowedTypes = ['image/jpeg', 'image/png', 'image/jpg']
  if (!allowedTypes.includes(file.type)) {
    ElMessage.error('只支�?JPG、PNG 格式的图�?)
    return
  }

  const maxSize = 10 * 1024 * 1024
  if (file.size > maxSize) {
    ElMessage.error('图片大小不能超过 10MB')
    return
  }

  // 检测是否已经填充了OCR数据
  if (hasOcrDataFilled()) {
    // 显示重复识别确认对话�?
    showDuplicateConfirmDialog(file)
  } else {
    // 直接处理文件
    doProcessFile(file)
  }
}

// 实际处理文件（执行OCR识别�?
const doProcessFile = (file) => {
  const reader = new FileReader()
  reader.onload = (e) => {
    previewImage.value = e.target.result
  }
  reader.readAsDataURL(file)

  uploadAndRecognize(file)
}

const uploadAndRecognize = async (file) => {
  isRecognizing.value = true
  recognitionResult.value = null
  validation.value = { valid: true, errors: [], warnings: [], calibration_fields: [] }
  isCalibrationMode.value = false

  const formData = new FormData()
  formData.append('image', file)

  try {
      const response = await uploadAndRecognize(formData)
    if (response.data.success) {
      imagePath.value = response.data.data.image_path
      recognitionResult.value = response.data.data.recognition_result
      validation.value = response.data.data.validation
      
      // 初始化校准数�?
      initCalibratedData()
      
      ElMessage.success('本地识别成功')
      
      // 如果需要校准，自动进入校准模式
      if (needsCalibration.value) {
        isCalibrationMode.value = true
        ElMessage.warning('识别置信度较低，请进行人工校�?)
      }
    } else {
      ElMessage.error(response.data.message || '识别失败')
      clearImage()
    }
  } catch (error) {
    console.error('识别失败:', error)
    ElMessage.error(error.response?.data?.message || '识别失败，请重试')
    clearImage()
  } finally {
    isRecognizing.value = false
  }
}

const initCalibratedData = () => {
  const result = recognitionResult.value
  if (!result) return

  // 初始化发货单信息
  calibratedData.delivery_order = {
    delivery_date: result.delivery_order?.delivery_date || '',
    source_order_no: result.delivery_order?.source_order_no || '',
    sales_person: result.delivery_order?.sales_person || '',
    customer_name: result.delivery_order?.customer_name || '',
    contact_person: result.delivery_order?.contact_person || '',
    contact_phone: result.delivery_order?.contact_phone || '',
    province: result.delivery_order?.province || '',
    city: result.delivery_order?.city || '',
    district: result.delivery_order?.district || '',
    detail_address: result.delivery_order?.detail_address || ''
  }

  // 初始化商品明�?
  calibratedData.items = (result.items || []).map(item => ({
    goods_name: item.goods_name || '',
    unit_weight: parseFloat(item.unit_weight) || 0,
    pieces: parseInt(item.pieces) || 1,
    quantity: parseInt(item.quantity) || 1,
    is_free_freight: item.is_free_freight || false
  }))

  // 如果没有商品，添加一个空商品
  if (calibratedData.items.length === 0) {
    addCalibratedItem()
  }
}

const toggleCalibrationMode = () => {
  isCalibrationMode.value = !isCalibrationMode.value
}

const addCalibratedItem = () => {
  calibratedData.items.push({
    goods_name: '',
    unit_weight: 0,
    pieces: 1,
    quantity: 1,
    is_free_freight: false
  })
}

const removeCalibratedItem = (index) => {
  calibratedData.items.splice(index, 1)
  if (calibratedData.items.length === 0) {
    addCalibratedItem()
  }
}

const reRecognize = async () => {
  if (!imagePath.value) return

  isRecognizing.value = true

  try {
    const response = await reRecognize(imageId)

    if (response.data.success) {
      recognitionResult.value = response.data.data.recognition_result
      validation.value = response.data.data.validation
      initCalibratedData()
      ElMessage.success('重新识别成功')
    } else {
      ElMessage.error(response.data.message || '重新识别失败')
    }
  } catch (error) {
    console.error('重新识别失败:', error)
    ElMessage.error(error.response?.data?.message || '重新识别失败')
  } finally {
    isRecognizing.value = false
  }
}

const clearImage = async () => {
  if (imagePath.value) {
    try {
      await deleteOcrImage(imageId)
    } catch (error) {
      console.error('删除图片失败:', error)
    }
  }

  previewImage.value = ''
  imagePath.value = ''
  recognitionResult.value = null
  validation.value = { valid: true, errors: [], warnings: [], calibration_fields: [] }
  isCalibrationMode.value = false
  isRecognizing.value = false

  if (fileInput.value) {
    fileInput.value.value = ''
  }

  emit('clear')
}

const confirmAndFill = async () => {
  // 如果使用校准数据，先保存校准记录
  if (isCalibrationMode.value) {
    try {
      const response = await calibrateOcr(imageId, calibratedData)
    } catch (error) {
      console.error('保存校准记录失败:', error)
    }

    // 使用校准后的数据
    emit('recognition-complete', {
      image_path: imagePath.value,
      data: calibratedData,
      is_calibrated: true
    })
  } else {
    // 使用原始识别数据
    emit('recognition-complete', {
      image_path: imagePath.value,
      data: recognitionResult.value,
      is_calibrated: false
    })
  }
}

defineExpose({
  clearImage
})
</script>

<style scoped>
.ocr-upload-container {
  width: 100%;
}

.upload-area {
  border: 2px dashed var(--el-border-color);
  border-radius: 8px;
  padding: 40px 20px;
  text-align: center;
  cursor: pointer;
  transition: all 0.3s;
  background-color: var(--el-fill-color-light);
}

.upload-area:hover,
.upload-area.is-dragover {
  border-color: var(--el-color-primary);
  background-color: var(--el-color-primary-light-9);
}

.upload-content {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 16px;
}

.upload-icon {
  font-size: 48px;
  color: var(--el-text-color-secondary);
}

.upload-text {
  color: var(--el-text-color-regular);
}

.main-text {
  font-size: 16px;
  font-weight: 500;
  margin-bottom: 8px;
}

.sub-text {
  font-size: 14px;
  color: var(--el-text-color-secondary);
}

.hint-text {
  font-size: 12px;
  color: var(--el-color-success);
  margin-top: 8px;
}

.preview-area {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.preview-image-wrapper {
  position: relative;
  border-radius: 8px;
  overflow: hidden;
  background-color: var(--el-fill-color-light);
}

.preview-image {
  width: 100%;
  max-height: 400px;
  object-fit: contain;
  display: block;
}

.preview-actions {
  position: absolute;
  top: 12px;
  right: 12px;
  display: flex;
  gap: 8px;
}

.recognition-result {
  background-color: var(--el-fill-color-light);
  border-radius: 8px;
  padding: 20px;
}

.result-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-left h4 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
}

.validation-alert {
  margin-bottom: 16px;
}

.calibration-form {
  margin-top: 16px;
}

.calibration-item {
  background-color: var(--el-bg-color);
  border-radius: 4px;
  padding: 12px;
  margin-bottom: 12px;
}

.item-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  font-weight: 500;
  color: var(--el-text-color-secondary);
}

.result-data {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.data-section h5 {
  margin: 0 0 12px 0;
  font-size: 14px;
  font-weight: 600;
  color: var(--el-text-color-primary);
}

.needs-calibration {
  color: var(--el-color-warning);
  font-weight: 500;
}

.result-actions {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  margin-top: 20px;
  padding-top: 20px;
  border-top: 1px solid var(--el-border-color);
}

.recognizing-status {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 40px;
  gap: 16px;
}

.recognizing-status .sub-text {
  font-size: 12px;
  color: var(--el-text-color-secondary);
}

.loading-icon {
  font-size: 32px;
  animation: rotating 2s linear infinite;
  color: var(--el-color-primary);
}

@keyframes rotating {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}
</style>
