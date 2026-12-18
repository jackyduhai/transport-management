<template>
  <div class="multi-batch-ocr-upload">
    <!-- 批次管理区域 -->
    <div class="batch-management">
      <div class="batch-header">
        <h4>发货单批次管理</h4>
        <div class="batch-actions">
          <el-button type="primary" size="small" @click="createNewBatch">
            <el-icon><Plus /></el-icon>
            新建批次
          </el-button>
          <el-button type="success" size="small" @click="mergeAllBatches" :disabled="!canMerge">
            <el-icon><Connection /></el-icon>
            合并所有批次
          </el-button>
          <el-button type="danger" size="small" @click="clearAllBatches" :disabled="batches.length === 0">
            <el-icon><Delete /></el-icon>
            清空全部
          </el-button>
        </div>
      </div>

      <!-- 批次列表 -->
      <div class="batch-list" v-if="batches.length > 0">
        <el-collapse v-model="activeBatchIds">
          <el-collapse-item
            v-for="batch in batches"
            :key="batch.id"
            :name="batch.id"
          >
            <template #title>
              <div class="batch-title">
                <span class="batch-name">批次 {{ batchIndex(batch.id) + 1 }}</span>
                <el-tag :type="batchStatusType(batch.status)" size="small">
                  {{ batchStatusText(batch.status) }}
                </el-tag>
                <span class="batch-stats">
                  {{ getBatchStats(batch.id).completed }}/{{ batch.files.length }} 文件
                </span>
                <span class="batch-time" v-if="batch.customerInfo">
                  {{ batch.customerInfo.customer_name || '未知客户' }}
                </span>
              </div>
            </template>

            <!-- 批次内容 -->
            <div class="batch-content">
              <!-- 客户信息 -->
              <div class="customer-info" v-if="batch.customerInfo">
                <el-descriptions :column="3" size="small" border>
                  <el-descriptions-item label="客户">{{ batch.customerInfo.customer_name }}</el-descriptions-item>
                  <el-descriptions-item label="订单号">{{ batch.customerInfo.source_order_no || '-' }}</el-descriptions-item>
                  <el-descriptions-item label="创建时间">{{ formatTime(batch.createdAt) }}</el-descriptions-item>
                </el-descriptions>
              </div>

              <!-- 文件列表 -->
              <div class="file-list">
                <div
                  v-for="file in batch.files"
                  :key="file.id"
                  class="file-item"
                  :class="file.status"
                >
                  <div class="file-info">
                    <el-icon class="file-icon"><Document /></el-icon>
                    <span class="file-name" :title="file.name">{{ file.name }}</span>
                    <span class="file-size">{{ formatFileSize(file.size) }}</span>
                  </div>
                  <div class="file-status">
                    <el-progress
                      v-if="file.status === 'uploading'"
                      :percentage="file.progress"
                      :stroke-width="4"
                      class="file-progress"
                    />
                    <el-tag :type="fileStatusType(file.status)" size="small">
                      {{ fileStatusText(file.status) }}
                    </el-tag>
                    <el-button
                      v-if="file.status === 'failed'"
                      type="primary"
                      link
                      size="small"
                      @click="retryUpload(batch.id, file.id)"
                    >
                      重试
                    </el-button>
                    <el-button
                      type="danger"
                      link
                      size="small"
                      @click="removeFile(batch.id, file.id)"
                    >
                      删除
                    </el-button>
                  </div>
                </div>
              </div>

              <!-- 批次操作 -->
              <div class="batch-actions-bar">
                <el-upload
                  :auto-upload="false"
                  :show-file-list="false"
                  :on-change="(file) => handleAddFiles(file, batch.id)"
                  multiple
                  accept="image/*"
                >
                  <el-button type="primary" link size="small">
                    <el-icon><Plus /></el-icon>
                    添加文件
                  </el-button>
                </el-upload>
                <el-button
                  type="primary"
                  size="small"
                  @click="startUpload(batch.id)"
                  :disabled="!hasPendingFiles(batch.id)"
                  :loading="isUploading(batch.id)"
                >
                  <el-icon><Upload /></el-icon>
                  开始上传
                </el-button>
                <el-button type="danger" link size="small" @click="removeBatch(batch.id)">
                  删除批次
                </el-button>
              </div>
            </div>
          </el-collapse-item>
        </el-collapse>
      </div>

      <!-- 空状态 -->
      <el-empty v-else description="暂无批次，请新建批次并上传发货单照片">
        <el-button type="primary" @click="createNewBatch">新建批次</el-button>
      </el-empty>
    </div>

    <!-- 全局上传状态 -->
    <div class="global-status" v-if="uploadStatus.total > 0">
      <el-card>
        <div class="status-header">
          <span>上传总进度</span>
          <el-button type="primary" link size="small" @click="showDetailStatus = !showDetailStatus">
            {{ showDetailStatus ? '收起' : '详情' }}
          </el-button>
        </div>
        <el-progress
          :percentage="uploadProgress"
          :stroke-width="8"
          :status="uploadStatus.failed > 0 ? 'exception' : uploadProgress === 100 ? 'success' : ''"
        />
        <div class="status-stats" v-if="showDetailStatus">
          <el-descriptions :column="4" size="small">
            <el-descriptions-item label="总数">{{ uploadStatus.total }}</el-descriptions-item>
            <el-descriptions-item label="已完成">
              <el-tag type="success">{{ uploadStatus.uploaded }}</el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="上传中">
              <el-tag type="warning">{{ uploadStatus.uploading }}</el-tag>
            </el-descriptions-item>
            <el-descriptions-item label="失败">
              <el-tag type="danger">{{ uploadStatus.failed }}</el-tag>
            </el-descriptions-item>
          </el-descriptions>
        </div>
      </el-card>
    </div>

    <!-- 新建批次对话框 -->
    <el-dialog
      v-model="newBatchDialogVisible"
      title="新建批次"
      width="600px"
      destroy-on-close
    >
      <el-form :model="newBatchForm" label-width="100px">
        <el-form-item label="客户">
          <el-select
            v-model="newBatchForm.customer_id"
            filterable
            remote
            placeholder="搜索客户"
            :remote-method="searchCustomers"
            :loading="customerLoading"
            style="width: 100%"
          >
            <el-option
              v-for="customer in customers"
              :key="customer.id"
              :label="customer.name"
              :value="customer.id"
            />
          </el-select>
        </el-form-item>
        <el-form-item label="订单号">
          <el-input v-model="newBatchForm.source_order_no" placeholder="输入订单号（可选）" />
        </el-form-item>
        <el-form-item label="上传文件">
          <el-upload
            ref="newBatchUploadRef"
            :auto-upload="false"
            :on-change="handleNewBatchFiles"
            :on-remove="handleRemoveNewBatchFile"
            multiple
            accept="image/*"
            drag
          >
            <el-icon class="el-icon--upload"><upload-filled /></el-icon>
            <div class="el-upload__text">
              拖拽文件到此处或 <em>点击上传</em>
            </div>
            <template #tip>
              <div class="el-upload__tip">
                支持 JPG、PNG 格式，单张大小不超过 10MB
              </div>
            </template>
          </el-upload>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="newBatchDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmCreateBatch" :disabled="newBatchFiles.length === 0">
          创建批次
        </el-button>
      </template>
    </el-dialog>

    <!-- 合并预览对话框 -->
    <el-dialog
      v-model="mergePreviewVisible"
      title="识别结果预览"
      width="1200px"
      destroy-on-close
    >
      <div v-if="mergedData && mergedData.length > 0">
        <el-alert
          v-if="conflicts.length > 0"
          :title="`发现 ${conflicts.length} 个冲突，请处理后再提交`"
          type="warning"
          show-icon
          :closable="false"
          style="margin-bottom: 16px"
        />

        <!-- 汇总信息 -->
        <el-card class="summary-card" style="margin-bottom: 16px">
          <template #header>
            <div class="summary-header">
              <span>识别汇总</span>
              <el-tag type="primary">共 {{ mergedData.length }} 张发货单</el-tag>
              <el-tag type="success">共 {{ mergedData.reduce((sum, g) => sum + g.items.length, 0) }} 个商品</el-tag>
            </div>
          </template>
          <el-descriptions :column="3" size="small" border>
            <el-descriptions-item label="发货单号">
              <div class="order-no-list">
                <el-tag
                  v-for="(group, idx) in mergedData"
                  :key="idx"
                  size="small"
                  :type="group.deliveryOrderNo !== 'unknown' ? 'success' : 'info'"
                  style="margin-right: 8px; margin-bottom: 4px"
                >
                  {{ group.deliveryOrderNo !== 'unknown' ? group.deliveryOrderNo : '未识别' }}
                </el-tag>
              </div>
            </el-descriptions-item>
            <el-descriptions-item label="订单号">
              <div class="order-no-list">
                <el-tag
                  v-for="(group, idx) in mergedData"
                  :key="idx"
                  size="small"
                  :type="group.orderNo !== 'unknown' ? 'primary' : 'info'"
                  style="margin-right: 8px; margin-bottom: 4px"
                >
                  {{ group.orderNo !== 'unknown' ? group.orderNo : '未识别' }}
                </el-tag>
              </div>
            </el-descriptions-item>
            <el-descriptions-item label="客户">
              {{ mergedData[0]?.deliveryInfo?.customer_name || '未知客户' }}
            </el-descriptions-item>
          </el-descriptions>
        </el-card>

        <!-- 按发货单分组显示 -->
        <el-collapse v-model="activeMergeGroups">
          <el-collapse-item
            v-for="(group, index) in mergedData"
            :key="group.key"
            :name="group.key"
          >
            <template #title>
              <div class="merge-group-title">
                <span class="group-index">发货单 {{ index + 1 }}</span>
                <el-tag size="small" type="primary" v-if="group.deliveryOrderNo && group.deliveryOrderNo !== 'unknown'">
                  单号: {{ group.deliveryOrderNo }}
                </el-tag>
                <el-tag size="small" type="info" v-if="group.orderNo && group.orderNo !== 'unknown'">
                  订单: {{ group.orderNo }}
                </el-tag>
                <el-tag type="success" size="small">{{ group.items.length }} 个商品</el-tag>
                <span class="customer-name">{{ group.deliveryInfo?.customer_name || '未知客户' }}</span>
              </div>
            </template>

            <!-- 发货单信息 -->
            <el-descriptions :column="3" size="small" border style="margin-bottom: 16px">
              <el-descriptions-item label="发货单号">{{ group.deliveryOrderNo !== 'unknown' ? group.deliveryOrderNo : '-' }}</el-descriptions-item>
              <el-descriptions-item label="订单号">{{ group.orderNo !== 'unknown' ? group.orderNo : '-' }}</el-descriptions-item>
              <el-descriptions-item label="客户">{{ group.deliveryInfo?.customer_name || '-' }}</el-descriptions-item>
              <el-descriptions-item label="联系人">{{ group.deliveryInfo?.contact_person || '-' }}</el-descriptions-item>
              <el-descriptions-item label="电话">{{ group.deliveryInfo?.contact_phone || '-' }}</el-descriptions-item>
              <el-descriptions-item label="发货日期">{{ group.deliveryInfo?.delivery_date || '-' }}</el-descriptions-item>
              <el-descriptions-item label="地址" :span="3">{{ group.deliveryInfo?.detail_address || '-' }}</el-descriptions-item>
            </el-descriptions>

            <!-- 商品明细 -->
            <el-table :data="group.items" size="small" border>
              <el-table-column type="index" label="序号" width="50" align="center" />
              <el-table-column prop="goods_name" label="存货名称" min-width="180" />
              <el-table-column prop="quantity" label="数量" width="80" align="right" />
              <el-table-column prop="pieces" label="件数" width="80" align="right" />
              <el-table-column prop="unit_weight" label="单重(kg)" width="100" align="right" />
              <el-table-column prop="batch_no" label="批号" width="100" />
              <el-table-column prop="location" label="货位" width="80" />
              <el-table-column label="来源" width="100">
                <template #default="{ row }">
                  <el-tag size="small" type="info">批次 {{ batchIndex(row.sourceBatchId) + 1 }}</el-tag>
                </template>
              </el-table-column>
            </el-table>
          </el-collapse-item>
        </el-collapse>
      </div>
      <el-empty v-else description="暂无合并数据" />

      <template #footer>
        <el-button @click="mergePreviewVisible = false">取消</el-button>
        <el-button type="primary" @click="confirmMerge" :disabled="conflicts.length > 0">
          确认并填充到表单
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  Plus, Delete, Upload, Connection, Document,
  UploadFilled
} from '@element-plus/icons-vue'
import { useMultiBatchOcr } from '../composables/useMultiBatchOcr'

const props = defineProps({
  customers: {
    type: Array,
    default: () => []
  },
  customerLoading: {
    type: Boolean,
    default: false
  }
})

const emit = defineEmits([
  'search-customers',
  'merge-complete',
  'upload-progress'
])

// 使用多批次OCR composable
const {
  batches,
  uploadStatus,
  mergedData,
  conflicts,
  createBatch,
  uploadBatch,
  mergeAllBatches: doMergeAllBatches,
  removeBatch: removeBatchFromComposable,
  removeFile: removeFileFromBatch,
  clearAllBatches: doClearAllBatches,
  getBatchStats,
  exportMergedData
} = useMultiBatchOcr()

// 本地状态
const activeBatchIds = ref([])
const showDetailStatus = ref(false)
const newBatchDialogVisible = ref(false)
const mergePreviewVisible = ref(false)
const activeMergeGroups = ref([])
const newBatchUploadRef = ref(null)
const newBatchFiles = ref([])
const uploadingBatchIds = ref(new Set())

const newBatchForm = ref({
  customer_id: '',
  source_order_no: ''
})

// 计算属性
const canMerge = computed(() => {
  return batches.value.some(b => b.status === 'completed' || b.status === 'partial')
})

const uploadProgress = computed(() => {
  if (uploadStatus.total === 0) return 0
  return Math.round((uploadStatus.uploaded / uploadStatus.total) * 100)
})

// 批次索引
const batchIndex = (batchId) => {
  return batches.value.findIndex(b => b.id === batchId)
}

// 批次状态样式
const batchStatusType = (status) => {
  const types = {
    pending: 'info',
    processing: 'warning',
    completed: 'success',
    partial: 'warning',
    failed: 'danger'
  }
  return types[status] || 'info'
}

// 批次状态文本
const batchStatusText = (status) => {
  const texts = {
    pending: '待处理',
    processing: '处理中',
    completed: '已完成',
    partial: '部分完成',
    failed: '失败'
  }
  return texts[status] || status
}

// 文件状态样式
const fileStatusType = (status) => {
  const types = {
    pending: 'info',
    uploading: 'warning',
    completed: 'success',
    failed: 'danger'
  }
  return types[status] || 'info'
}

// 文件状态文本
const fileStatusText = (status) => {
  const texts = {
    pending: '待上传',
    uploading: '上传中',
    completed: '已完成',
    failed: '失败'
  }
  return texts[status] || status
}

// 格式化文件大小
const formatFileSize = (size) => {
  if (size < 1024) return size + ' B'
  if (size < 1024 * 1024) return (size / 1024).toFixed(1) + ' KB'
  return (size / (1024 * 1024)).toFixed(1) + ' MB'
}

// 格式化时间
const formatTime = (time) => {
  if (!time) return '-'
  const date = new Date(time)
  return date.toLocaleString('zh-CN', {
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit'
  })
}

// 是否有待上传文件
const hasPendingFiles = (batchId) => {
  const batch = batches.value.find(b => b.id === batchId)
  if (!batch) return false
  return batch.files.some(f => f.status === 'pending')
}

// 是否正在上传
const isUploading = (batchId) => {
  return uploadingBatchIds.value.has(batchId)
}

// 搜索客户
const searchCustomers = (query) => {
  emit('search-customers', query)
}

// 创建新批次
const createNewBatch = () => {
  newBatchForm.value = {
    customer_id: '',
    source_order_no: ''
  }
  newBatchFiles.value = []
  newBatchDialogVisible.value = true
}

// 处理新建批次的文件
const handleNewBatchFiles = (file) => {
  newBatchFiles.value.push(file.raw)
}

// 移除新建批次的文件
const handleRemoveNewBatchFile = (file) => {
  const index = newBatchFiles.value.findIndex(f => f.uid === file.uid)
  if (index > -1) {
    newBatchFiles.value.splice(index, 1)
  }
}

// 确认创建批次
const confirmCreateBatch = () => {
  if (newBatchFiles.value.length === 0) {
    ElMessage.warning('请至少选择一个文件')
    return
  }

  const customerInfo = {
    customer_id: newBatchForm.value.customer_id,
    source_order_no: newBatchForm.value.source_order_no,
    customer_name: props.customers.find(c => c.id == newBatchForm.value.customer_id || String(c.id) === String(newBatchForm.value.customer_id))?.name
  }

  const batchId = createBatch(newBatchFiles.value, customerInfo)
  
  // 自动展开新批次
  activeBatchIds.value.push(batchId)
  
  newBatchDialogVisible.value = false
  newBatchFiles.value = []
  
  ElMessage.success('批次创建成功')
}

// 添加文件到批次
const handleAddFiles = (file, batchId) => {
  const batch = batches.value.find(b => b.id === batchId)
  if (!batch) return

  batch.files.push({
    id: 'file_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9),
    name: file.name,
    size: file.size,
    status: 'pending',
    progress: 0,
    file: file.raw,
    result: null,
    error: null
  })

  uploadStatus.total++
}

// 开始上传
const startUpload = async (batchId) => {
  uploadingBatchIds.value.add(batchId)
  
  try {
    await uploadBatch(batchId, {
      concurrency: 3,
      onProgress: (progress) => {
        emit('upload-progress', progress)
      }
    })
    
    const batch = batches.value.find(b => b.id === batchId)
    if (batch && batch.status === 'completed') {
      ElMessage.success('批次上传完成')
    } else if (batch && batch.status === 'partial') {
      ElMessage.warning('批次部分上传成功')
    }
  } catch (error) {
    ElMessage.error('上传失败: ' + error.message)
  } finally {
    uploadingBatchIds.value.delete(batchId)
  }
}

// 重试上传
const retryUpload = async (batchId, fileId) => {
  // 重新上传单个文件
  const batch = batches.value.find(b => b.id === batchId)
  if (!batch) return

  const fileItem = batch.files.find(f => f.id === fileId)
  if (!fileItem) return

  fileItem.status = 'pending'
  fileItem.error = null
  fileItem.progress = 0

  await startUpload(batchId)
}

// 删除文件
const removeFile = (batchId, fileId) => {
  const batch = batches.value.find(b => b.id === batchId)
  if (!batch) return

  const fileIndex = batch.files.findIndex(f => f.id === fileId)
  if (fileIndex === -1) return

  const file = batch.files[fileIndex]
  
  // 更新统计
  if (file.status === 'completed') uploadStatus.uploaded--
  else if (file.status === 'failed') uploadStatus.failed--
  uploadStatus.total--

  batch.files.splice(fileIndex, 1)
}

// 删除批次
const removeBatch = async (batchId) => {
  try {
    await ElMessageBox.confirm('确定要删除这个批次吗？', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    
    removeBatchFromComposable(batchId)
    ElMessage.success('批次已删除')
  } catch {
    // 取消删除
  }
}

// 清空所有批次
const clearAllBatches = async () => {
  try {
    await ElMessageBox.confirm('确定要清空所有批次吗？此操作不可恢复。', '提示', {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    })
    
    doClearAllBatches()
    ElMessage.success('所有批次已清空')
  } catch {
    // 取消
  }
}

// 合并所有批次
const mergeAllBatches = () => {
  const result = doMergeAllBatches()
  if (result && result.length > 0) {
    mergePreviewVisible.value = true
    activeMergeGroups.value = result.map(g => g.key)
  }
}

// 确认合并
const confirmMerge = () => {
  const data = exportMergedData()
  emit('merge-complete', data)
  mergePreviewVisible.value = false
  ElMessage.success('数据合并完成')
}

// 监听上传进度
watch(uploadStatus, (newVal) => {
  emit('upload-progress', {
    total: newVal.total,
    uploaded: newVal.uploaded,
    uploading: newVal.uploading,
    failed: newVal.failed,
    progress: uploadProgress.value
  })
}, { deep: true })
</script>

<style scoped>
.multi-batch-ocr-upload {
  padding: 16px;
}

.batch-management {
  margin-bottom: 20px;
}

.batch-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.batch-header h4 {
  margin: 0;
}

.batch-actions {
  display: flex;
  gap: 8px;
}

.batch-list {
  margin-top: 16px;
}

.batch-title {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
}

.batch-name {
  font-weight: 500;
}

.batch-stats {
  color: #606266;
  font-size: 12px;
}

.batch-time {
  color: #909399;
  font-size: 12px;
  margin-left: auto;
}

.batch-content {
  padding: 12px;
}

.customer-info {
  margin-bottom: 16px;
}

.file-list {
  border: 1px solid #e4e7ed;
  border-radius: 4px;
  margin-bottom: 12px;
}

.file-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 12px;
  border-bottom: 1px solid #e4e7ed;
}

.file-item:last-child {
  border-bottom: none;
}

.file-item.uploading {
  background-color: #fdf6ec;
}

.file-item.completed {
  background-color: #f0f9ff;
}

.file-item.failed {
  background-color: #fef0f0;
}

.file-info {
  display: flex;
  align-items: center;
  gap: 8px;
  flex: 1;
  min-width: 0;
}

.file-icon {
  color: #909399;
}

.file-name {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.file-size {
  color: #909399;
  font-size: 12px;
}

.file-status {
  display: flex;
  align-items: center;
  gap: 8px;
}

.file-progress {
  width: 100px;
}

.batch-actions-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 12px;
  border-top: 1px dashed #dcdfe6;
}

.global-status {
  margin-top: 20px;
}

.status-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 12px;
}

.status-stats {
  margin-top: 12px;
  padding-top: 12px;
  border-top: 1px solid #e4e7ed;
}

.merge-group-title {
  display: flex;
  align-items: center;
  gap: 12px;
  flex: 1;
}

.merge-group-title .group-index {
  font-weight: 600;
  color: #303133;
  min-width: 80px;
}

.customer-name {
  margin-left: auto;
  color: #606266;
  font-size: 13px;
}

.summary-header {
  display: flex;
  align-items: center;
  gap: 12px;
}

.summary-header span {
  font-weight: 600;
}

.order-no-list {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}
</style>
