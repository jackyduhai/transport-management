<template>
  <div class="sync-logs-page">
    <el-card class="page-header">
      <div class="header-content">
        <h2>数据同步日志</h2>
        <div class="header-actions">
          <el-button type="warning" @click="handleFixAllData" :loading="fixLoading">
            <el-icon><Tools /></el-icon>
            修复历史数据
          </el-button>
          <el-button type="primary" @click="refreshLogs">
            <el-icon><Refresh /></el-icon>
            刷新
          </el-button>
          <el-button type="danger" @click="handleClearLogs">
            <el-icon><Delete /></el-icon>
            清空日志
          </el-button>
        </div>
      </div>
    </el-card>

    <!-- 统计信息 -->
    <el-card class="stats-card">
      <div class="stats-grid">
        <div class="stat-item">
          <div class="stat-value">{{ stats.total }}</div>
          <div class="stat-label">总同步次数</div>
        </div>
        <div class="stat-item success">
          <div class="stat-value">{{ stats.success }}</div>
          <div class="stat-label">成功</div>
        </div>
        <div class="stat-item warning">
          <div class="stat-value">{{ stats.partial }}</div>
          <div class="stat-label">部分成功</div>
        </div>
        <div class="stat-item danger">
          <div class="stat-value">{{ stats.failed }}</div>
          <div class="stat-label">失败</div>
        </div>
        <div class="stat-item">
          <div class="stat-value">{{ stats.successRate }}</div>
          <div class="stat-label">成功率</div>
        </div>
      </div>
    </el-card>

    <!-- 日志列表 -->
    <el-card class="logs-card">
      <el-table
        :data="logs"
        v-loading="loading"
        stripe
        :header-cell-style="{ background: '#f5f7fa', fontWeight: 600 }"
      >
        <el-table-column type="index" label="序号" width="60" align="center" />
        <el-table-column label="同步时间" width="180">
          <template #default="{ row }">
            {{ formatDateTime(row.timestamp) }}
          </template>
        </el-table-column>
        <el-table-column label="客户名称" min-width="150">
          <template #default="{ row }">
            <el-tag size="small" type="info">ID: {{ row.customerId }}</el-tag>
            <span class="customer-name">{{ row.customerName }}</span>
          </template>
        </el-table-column>
        <el-table-column label="变更字段" min-width="200">
          <template #default="{ row }">
            <div class="field-tags">
              <el-tag
                v-for="field in row.changes"
                :key="field"
                size="small"
                class="field-tag"
              >
                {{ getFieldLabel(field) }}
              </el-tag>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-tag
              :type="getStatusType(row.status)"
              size="small"
              effect="dark"
            >
              {{ getStatusText(row.status) }}
            </el-tag>
          </template>
        </el-table-column>
        <el-table-column label="消息" min-width="200" show-overflow-tooltip>
          <template #default="{ row }">
            <span :class="{ 'error-message': row.status === 'failed' }">
              {{ row.message || '-' }}
            </span>
          </template>
        </el-table-column>
      </el-table>

      <!-- 空状态 -->
      <el-empty v-if="logs.length === 0 && !loading" description="暂无同步日志" />
    </el-card>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Refresh, Delete, Tools } from '@element-plus/icons-vue'
import { getSyncLogs, clearSyncLogs, getSyncStats, fixAllCustomersData } from '../services/customerSyncService.js'

const loading = ref(false)
const fixLoading = ref(false)
const logs = ref([])
const stats = ref({
  total: 0,
  success: 0,
  failed: 0,
  partial: 0,
  successRate: '0%'
})

// 字段标签映射
const fieldLabels = {
  customer_name: '客户名称',
  contact_person: '联系人',
  contact_phone: '联系电话',
  sales_person: '销售人员',
  province: '省份',
  city: '城市',
  district: '区县',
  detail_address: '详细地址'
}

const getFieldLabel = (field) => {
  return fieldLabels[field] || field
}

const getStatusType = (status) => {
  const types = {
    success: 'success',
    failed: 'danger',
    partial: 'warning'
  }
  return types[status] || 'info'
}

const getStatusText = (status) => {
  const texts = {
    success: '成功',
    failed: '失败',
    partial: '部分成功'
  }
  return texts[status] || status
}

const formatDateTime = (value) => {
  if (!value) return '-'
  const date = new Date(value)
  if (isNaN(date.getTime())) return value

  const year = date.getFullYear()
  const month = String(date.getMonth() + 1).padStart(2, '0')
  const day = String(date.getDate()).padStart(2, '0')
  const hours = String(date.getHours()).padStart(2, '0')
  const minutes = String(date.getMinutes()).padStart(2, '0')
  const seconds = String(date.getSeconds()).padStart(2, '0')

  return `${year}-${month}-${day} ${hours}:${minutes}:${seconds}`
}

const refreshLogs = () => {
  loading.value = true
  try {
    logs.value = getSyncLogs()
    stats.value = getSyncStats()
    ElMessage.success('日志已刷新')
  } catch (error) {
    console.error('刷新日志失败:', error)
    ElMessage.error('刷新日志失败')
  } finally {
    loading.value = false
  }
}

const handleClearLogs = () => {
  ElMessageBox.confirm('确定要清空所有同步日志吗？此操作不可恢复。', '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    const success = clearSyncLogs()
    if (success) {
      logs.value = []
      stats.value = { total: 0, success: 0, failed: 0, partial: 0, successRate: '0%' }
      ElMessage.success('日志已清空')
    } else {
      ElMessage.error('清空日志失败')
    }
  }).catch(() => {})
}

const handleFixAllData = async () => {
  fixLoading.value = true
  try {
    const result = await fixAllCustomersData()
    if (result.success) {
      ElMessage.success(`数据修复完成：共处理 ${result.totalCustomers} 个客户，更新 ${result.totalOrdersUpdated} 条发货单，${result.totalQuotationsUpdated} 条报价单`)
    } else {
      ElMessage.warning('数据修复部分失败：' + result.message)
    }
  } catch (error) {
    console.error('数据修复失败:', error)
    ElMessage.error('数据修复失败: ' + error.message)
  } finally {
    fixLoading.value = false
  }
}

onMounted(() => {
  refreshLogs()
})
</script>

<style scoped>
.sync-logs-page {
  padding: 20px;
}

.page-header {
  margin-bottom: 20px;
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.header-content h2 {
  margin: 0;
  font-size: 20px;
  color: #303133;
}

.header-actions {
  display: flex;
  gap: 10px;
}

.stats-card {
  margin-bottom: 20px;
}

.stats-grid {
  display: grid;
  grid-template-columns: repeat(5, 1fr);
  gap: 20px;
}

.stat-item {
  text-align: center;
  padding: 20px;
  background-color: #f5f7fa;
  border-radius: 8px;
}

.stat-item.success {
  background-color: #f0f9eb;
}

.stat-item.success .stat-value {
  color: #67c23a;
}

.stat-item.warning {
  background-color: #fdf6ec;
}

.stat-item.warning .stat-value {
  color: #e6a23c;
}

.stat-item.danger {
  background-color: #fef0f0;
}

.stat-item.danger .stat-value {
  color: #f56c6c;
}

.stat-value {
  font-size: 28px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 8px;
}

.stat-label {
  font-size: 14px;
  color: #606266;
}

.logs-card {
  min-height: 400px;
}

.customer-name {
  margin-left: 8px;
  font-weight: 500;
}

.field-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
}

.field-tag {
  margin: 0;
}

.error-message {
  color: #f56c6c;
}

@media (max-width: 1200px) {
  .stats-grid {
    grid-template-columns: repeat(3, 1fr);
  }
}

@media (max-width: 768px) {
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }

  .header-content {
    flex-direction: column;
    gap: 15px;
  }
}
</style>
