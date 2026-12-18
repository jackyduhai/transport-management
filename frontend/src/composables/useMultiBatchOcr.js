// 多批次OCR识别管理组合式函数
import { ref, computed, reactive } from 'vue'
import { ElMessage } from 'element-plus'
import { uploadAndRecognize, reRecognize, deleteOcrImage } from '@/api/ocr'

// 生成唯一批次ID
const generateBatchId = () => {
  return 'batch_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
}

// 生成唯一文件ID
const generateFileId = () => {
  return 'file_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
}

export function useMultiBatchOcr() {
  // 批次列表
  const batches = ref([])
  
  // 当前选中的批次ID
  const currentBatchId = ref(null)
  
  // 上传状态
  const uploadStatus = reactive({
    total: 0,
    uploaded: 0,
    failed: 0,
    uploading: 0
  })
  
  // 合并后的数据
  const mergedData = ref(null)
  
  // 冲突列表
  const conflicts = ref([])
  
  // 当前选中的批次
  const currentBatch = computed(() => {
    return batches.value.find(b => b.id === currentBatchId.value) || null
  })
  
  // 所有批次的识别结果
  const allRecognitionResults = computed(() => {
    return batches.value
      .filter(b => b.status === 'completed' && b.result)
      .map(b => ({
        batchId: b.id,
        ...b.result
      }))
  })

  // 创建新批次
  const createBatch = (files, customerInfo = null) => {
    const batchId = generateBatchId()
    const fileList = files.map(file => ({
      id: generateFileId(),
      name: file.name,
      size: file.size,
      status: 'pending',
      progress: 0,
      file: file,
      result: null,
      error: null
    }))
    
    const batch = {
      id: batchId,
      createdAt: new Date().toISOString(),
      status: 'pending',
      files: fileList,
      customerInfo: customerInfo,
      result: null,
      merged: false
    }
    
    batches.value.push(batch)
    uploadStatus.total += fileList.length
    
    return batchId
  }
  
  // 上传单个文件
  const uploadFile = async (batchId, fileId) => {
    const batch = batches.value.find(b => b.id === batchId)
    if (!batch) return
    
    const fileItem = batch.files.find(f => f.id === fileId)
    if (!fileItem) return
    
    fileItem.status = 'uploading'
    uploadStatus.uploading++
    
    try {
      const formData = new FormData()
      formData.append('image', fileItem.file)
      
      if (batch.customerInfo) {
        formData.append('customer_id', batch.customerInfo.customer_id || '')
        formData.append('source_order_no', batch.customerInfo.source_order_no || '')
      }
      formData.append('batch_id', batchId)
      formData.append('file_id', fileId)
      
      const response = await uploadAndRecognize(formData, {
        onUploadProgress: (progressEvent) => {
          fileItem.progress = Math.round(
            (progressEvent.loaded * 100) / progressEvent.total
          )
        }
      })
      
      if (response.success && response.data) {
        fileItem.status = 'completed'
        fileItem.result = response.data
        uploadStatus.uploaded++
        updateBatchResult(batchId)
      } else {
        throw new Error(response.message || '识别失败')
      }
    } catch (error) {
      fileItem.status = 'failed'
      fileItem.error = error.message || '上传失败'
      uploadStatus.failed++
    } finally {
      uploadStatus.uploading--
    }
  }
  
  // 批量上传文件
  const uploadBatch = async (batchId, options = {}) => {
    const { concurrency = 3, onProgress } = options
    const batch = batches.value.find(b => b.id === batchId)
    if (!batch) return
    
    batch.status = 'processing'
    
    const pendingFiles = batch.files.filter(f => f.status === 'pending')
    const uploadQueue = [...pendingFiles]
    const executing = []
    
    while (uploadQueue.length > 0 || executing.length > 0) {
      while (executing.length < concurrency && uploadQueue.length > 0) {
        const fileItem = uploadQueue.shift()
        const promise = uploadFile(batchId, fileItem.id).then(() => {
          if (onProgress) {
            onProgress({
              batchId,
              fileId: fileItem.id,
              status: fileItem.status
            })
          }
        })
        executing.push(promise)
      }
      
      if (executing.length > 0) {
        await Promise.race(executing)
        for (let i = executing.length - 1; i >= 0; i--) {
          executing.splice(i, 1)
        }
      }
    }
    
    const failedCount = batch.files.filter(f => f.status === 'failed').length
    batch.status = failedCount === batch.files.length ? 'failed' : 
                   failedCount > 0 ? 'partial' : 'completed'
    
    return batch
  }
  
  // 更新批次识别结果
  const updateBatchResult = (batchId) => {
    const batch = batches.value.find(b => b.id === batchId)
    if (!batch) return
    
    const completedFiles = batch.files.filter(f => f.status === 'completed' && f.result)
    if (completedFiles.length === 0) return
    
    // 合并所有识别结果
    const mergedResult = {
      batchId,
      fileName: batch.files[0]?.name || '',
      fileCount: completedFiles.length,
      results: completedFiles.map(f => f.result),
      mergedAt: new Date().toISOString()
    }
    
    batch.result = mergedResult
    mergedData.value = mergedResult
  }

  // 重新识别批次（后端按 image_path 重新识别，逐文件处理）
  const reRecognizeBatch = async (batchId) => {
    try {
      const batch = batches.value.find(b => b.id === batchId)
      if (!batch) return false

      const targets = batch.files.filter(f => f.result?.image_path)
      if (targets.length === 0) {
        ElMessage.warning('没有可重新识别的图片')
        return false
      }

      let updated = 0
      for (const file of targets) {
        const response = await reRecognize(file.result.image_path)
        if (response.success && response.data) {
          file.result = { ...file.result, ...response.data }
          updated++
        }
      }
      updateBatchResult(batchId)
      return updated > 0
    } catch (error) {
      ElMessage.error('重新识别失败: ' + (error.message || '未知错误'))
      return false
    }
  }

  // 删除批次中的文件
  const deleteBatchFile = async (batchId, fileId) => {
    try {
      const batch = batches.value.find(b => b.id === batchId)
      if (!batch) return false
      
      const fileIndex = batch.files.findIndex(f => f.id === fileId)
      if (fileIndex === -1) return false

      // 后端按 image_path 删除已上传的图片；未上传成功的文件无需调用
      const imagePath = batch.files[fileIndex].result?.image_path
      if (imagePath) {
        await deleteOcrImage(imagePath)
      }
      batch.files.splice(fileIndex, 1)
      
      if (batch.files.length === 0) {
        batches.value = batches.value.filter(b => b.id !== batchId)
      }
      
      return true
    } catch (error) {
      ElMessage.error('删除文件失败: ' + (error.message || '未知错误'))
      return false
    }
  }

  // 删除整个批次
  const removeBatch = (batchId) => {
    const batch = batches.value.find(b => b.id === batchId)
    if (!batch) return false

    batch.files.forEach(file => {
      if (file.status === 'completed') uploadStatus.uploaded--
      else if (file.status === 'failed') uploadStatus.failed--
      uploadStatus.total--
    })

    batches.value = batches.value.filter(b => b.id !== batchId)
    if (currentBatchId.value === batchId) {
      currentBatchId.value = null
    }
    return true
  }

  // 清空所有批次
  const clearAllBatches = () => {
    batches.value = []
    currentBatchId.value = null
    mergedData.value = null
    conflicts.value = []
    uploadStatus.total = 0
    uploadStatus.uploaded = 0
    uploadStatus.failed = 0
    uploadStatus.uploading = 0
  }

  // 批次统计
  const getBatchStats = (batchId) => {
    const batch = batches.value.find(b => b.id === batchId)
    if (!batch) {
      return { total: 0, completed: 0, failed: 0, pending: 0 }
    }
    return {
      total: batch.files.length,
      completed: batch.files.filter(f => f.status === 'completed').length,
      failed: batch.files.filter(f => f.status === 'failed').length,
      pending: batch.files.filter(f => f.status === 'pending').length
    }
  }

  // 合并所有已完成批次的识别结果，按发货单分组
  const mergeAllBatches = () => {
    const groups = new Map()

    batches.value
      .filter(b => b.status === 'completed' || b.status === 'partial')
      .forEach(batch => {
        batch.files
          .filter(f => f.status === 'completed' && f.result)
          .forEach(file => {
            const results = file.result.results || [file.result]
            results.forEach((raw, idx) => {
              const recognition = raw.recognition_result || raw
              const deliveryInfo = recognition.delivery_order || {}
              const items = (recognition.items || []).map(item => ({
                ...item,
                sourceBatchId: batch.id
              }))

              const deliveryOrderNo = deliveryInfo.delivery_order_no || 'unknown'
              const orderNo = deliveryInfo.source_order_no || 'unknown'
              const key = `${deliveryOrderNo}__${orderNo}__${idx}`

              if (!groups.has(key)) {
                groups.set(key, {
                  key,
                  deliveryOrderNo,
                  orderNo,
                  deliveryInfo,
                  items: []
                })
              }
              groups.get(key).items.push(...items)
            })
          })
      })

    const result = Array.from(groups.values())
    mergedData.value = result
    conflicts.value = []
    return result
  }

  // 导出合并结果（返回给页面填充表单）
  const exportMergedData = () => mergedData.value || []
  
  return {
    batches,
    currentBatchId,
    currentBatch,
    allRecognitionResults,
    uploadStatus,
    mergedData,
    conflicts,
    createBatch,
    uploadFile,
    uploadBatch,
    reRecognizeBatch,
    deleteBatchFile,
    removeBatch,
    clearAllBatches,
    getBatchStats,
    mergeAllBatches,
    exportMergedData,
    updateBatchResult
  }
}
