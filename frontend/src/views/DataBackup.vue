<template>
  <div class="data-backup-page">
    <div class="page-header">
      <h2>数据备份</h2>
      <el-button type="primary" @click="handleBackup">
        <el-icon><Plus /></el-icon>
        立即备份
      </el-button>
    </div>

    <el-row :gutter="20" class="stats-row">
      <el-col :span="8">
        <el-card class="stat-card">
          <div class="stat-icon" style="background: linear-gradient(135deg, #409eff, #79bbff);">
            <el-icon size="32" color="#fff"><Document /></el-icon>
          </div>
          <div class="stat-info">
            <div class="stat-value">{{ backupList.length }}</div>
            <div class="stat-label">备份总数</div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="8">
        <el-card class="stat-card">
          <div class="stat-icon" style="background: linear-gradient(135deg, #67c23a, #95d475);">
            <el-icon size="32" color="#fff"><Check /></el-icon>
          </div>
          <div class="stat-info">
            <div class="stat-value">{{ latestBackup?.time || '无' }}</div>
            <div class="stat-label">最近备份</div>
          </div>
        </el-card>
      </el-col>
      <el-col :span="8">
        <el-card class="stat-card">
          <div class="stat-icon" style="background: linear-gradient(135deg, #e6a23c, #eebe77);">
            <el-icon size="32" color="#fff"><Warning /></el-icon>
          </div>
          <div class="stat-info">
            <div class="stat-value">{{ totalSize }}</div>
            <div class="stat-label">占用空间</div>
          </div>
        </el-card>
      </el-col>
    </el-row>

    <el-card class="auto-backup-card">
      <template #header>
        <div class="card-header">
          <span>自动备份设置</span>
          <el-switch v-model="autoBackup.enabled" @change="handleAutoBackupChange" />
        </div>
      </template>
      <el-form :model="autoBackup" label-width="120px" :disabled="!autoBackup.enabled">
        <el-form-item label="备份周期">
          <el-radio-group v-model="autoBackup.cycle">
            <el-radio label="daily">每天</el-radio>
            <el-radio label="weekly">每周</el-radio>
            <el-radio label="monthly">每月</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="备份时间">
          <el-time-picker v-model="autoBackup.time" format="HH:mm" placeholder="选择时间" />
        </el-form-item>
        <el-form-item label="保留份数">
          <el-input-number v-model="autoBackup.keepCount" :min="1" :max="50" />
          <span class="form-tip">超过保留份数的旧备份将自动删除</span>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card class="table-card">
      <template #header>
        <div class="card-header">
          <span>备份记录</span>
        </div>
      </template>
      <div class="table-wrapper">
        <el-table
          :data="backupList"
          v-loading="loading"
          stripe
          :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266', height: '44px' }"
          :cell-style="{ padding: '10px 0' }"
          max-height="400"
          class="data-table"
        >
          <el-table-column type="index" label="序号" width="50" align="center" />
          <el-table-column prop="name" label="备份名称" min-width="200" />
          <el-table-column prop="time" label="备份时间" width="160" />
          <el-table-column prop="size" label="文件大小" width="100" />
          <el-table-column prop="type" label="备份类型" width="100" align="center">
            <template #default="{ row }">
              <el-tag :type="row.type === 'auto' ? 'info' : 'primary'" size="small">
                {{ row.type === 'auto' ? '自动' : '手动' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="status" label="状态" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="row.status === 'success' ? 'success' : 'danger'" size="small">
                {{ row.status === 'success' ? '成功' : '失败' }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column label="操作" width="150" align="center" fixed="right">
            <template #default="{ row }">
              <el-button type="primary" link size="small" @click="handleDownload(row)">
                <el-icon><Download /></el-icon>
                下载
              </el-button>
              <el-button type="danger" link size="small" @click="handleDelete(row)">
                <el-icon><Delete /></el-icon>
                删除
              </el-button>
            </template>
          </el-table-column>
        </el-table>
      </div>
    </el-card>

    <!-- 备份进度对话框 -->
    <el-dialog v-model="backupDialog.visible" title="数据备份" width="400px" :close-on-click-modal="false" :show-close="false">
      <div class="backup-progress">
        <el-progress :percentage="backupDialog.progress" :status="backupDialog.status" />
        <p class="progress-text">{{ backupDialog.message }}</p>
      </div>
    </el-dialog>
  </div>
</template>

<script setup>
import { reactive, ref, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Document, Check, Warning, Download, Delete } from '@element-plus/icons-vue'

const loading = ref(false)
const backupList = ref([])

const autoBackup = reactive({
  enabled: false,
  cycle: 'daily',
  time: new Date(2024, 0, 1, 2, 0),
  keepCount: 10
})

const backupDialog = reactive({
  visible: false,
  progress: 0,
  status: '',
  message: '正在准备备份...'
})

const latestBackup = computed(() => backupList.value[0])

const totalSize = computed(() => {
  const total = backupList.value.reduce((sum, item) => {
    const size = parseFloat(item.size)
    return sum + (isNaN(size) ? 0 : size)
  }, 0)
  return total > 1024 ? (total / 1024).toFixed(2) + ' MB' : total.toFixed(2) + ' KB'
})

const generateMockBackups = () => {
  const backups = []
  for (let i = 0; i < 8; i++) {
    const date = new Date()
    date.setDate(date.getDate() - i)
    const dateStr = date.toISOString().split('T')[0]
    backups.push({
      id: i + 1,
      name: `backup_${dateStr}_${String(i).padStart(3, '0')}.json`,
      time: date.toLocaleString('zh-CN'),
      size: (Math.random() * 500 + 100).toFixed(2) + ' KB',
      type: i % 3 === 0 ? 'manual' : 'auto',
      status: 'success'
    })
  }
  return backups
}

const loadBackups = () => {
  loading.value = true
  setTimeout(() => {
    backupList.value = generateMockBackups()
    const saved = localStorage.getItem('auto_backup_settings')
    if (saved) {
      const data = JSON.parse(saved)
      Object.assign(autoBackup, data)
    }
    loading.value = false
  }, 300)
}

const handleBackup = () => {
  backupDialog.visible = true
  backupDialog.progress = 0
  backupDialog.status = ''
  backupDialog.message = '正在准备备份...'

  const steps = [
    { progress: 10, message: '正在导出客户数据...' },
    { progress: 25, message: '正在导出发货单数据...' },
    { progress: 40, message: '正在导出员工数据...' },
    { progress: 55, message: '正在导出系统配置...' },
    { progress: 70, message: '正在打包数据...' },
    { progress: 85, message: '正在生成备份文件...' },
    { progress: 100, message: '备份完成！' }
  ]

  let step = 0
  const interval = setInterval(() => {
    if (step < steps.length) {
      backupDialog.progress = steps[step].progress
      backupDialog.message = steps[step].message
      step++
    } else {
      clearInterval(interval)
      backupDialog.status = 'success'
      setTimeout(() => {
        backupDialog.visible = false
        const now = new Date()
        const dateStr = now.toISOString().split('T')[0]
        backupList.value.unshift({
          id: Date.now(),
          name: `backup_${dateStr}_${String(backupList.value.length).padStart(3, '0')}.json`,
          time: now.toLocaleString('zh-CN'),
          size: (Math.random() * 500 + 100).toFixed(2) + ' KB',
          type: 'manual',
          status: 'success'
        })
        ElMessage.success('数据备份成功')
      }, 500)
    }
  }, 300)
}

const handleDownload = (row) => {
  ElMessage.success(`开始下载 ${row.name}`)
}

const handleDelete = (row) => {
  ElMessageBox.confirm(`确定要删除备份 "${row.name}" 吗？`, '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    backupList.value = backupList.value.filter(item => item.id !== row.id)
    ElMessage.success('删除成功')
  })
}

const handleAutoBackupChange = (val) => {
  localStorage.setItem('auto_backup_settings', JSON.stringify(autoBackup))
  ElMessage.success(val ? '自动备份已开启' : '自动备份已关闭')
}

onMounted(() => {
  loadBackups()
})
</script>

<style scoped lang="scss">
.data-backup-page {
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
    font-weight: 600;
    color: #1f2329;
  }
}

.stats-row {
  margin-bottom: 20px;
}

.stat-card {
  :deep(.el-card__body) {
    display: flex;
    align-items: center;
    padding: 20px;
  }

  .stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 16px;
  }

  .stat-info {
    flex: 1;

    .stat-value {
      font-size: 20px;
      font-weight: 600;
      color: #303133;
      margin-bottom: 4px;
    }

    .stat-label {
      font-size: 13px;
      color: #909399;
    }
  }
}

.auto-backup-card {
  margin-bottom: 20px;

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-weight: 600;
  }

  .form-tip {
    margin-left: 10px;
    color: #909399;
    font-size: 13px;
  }
}

.table-card {
  margin-bottom: 20px;

  .card-header {
    font-weight: 600;
  }

  .table-wrapper {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
  }

  .data-table {
    font-size: 13px;

    :deep(.el-table__header) {
      th {
        background-color: #f5f7fa !important;
        font-weight: 600;
        color: #606266;
        border-bottom: 1px solid #e4e7ed;

        .cell {
          line-height: 20px;
        }
      }
    }

    :deep(.el-table__row) {
      transition: background-color 0.2s;

      &:hover {
        background-color: #f5f7fa !important;
      }

      td {
        border-bottom: 1px solid #ebeef5;
      }

      &:nth-child(even) {
        background-color: #fafafa;
      }
    }
  }
}

.backup-progress {
  padding: 20px;
  text-align: center;

  .progress-text {
    margin-top: 20px;
    color: #606266;
    font-size: 14px;
  }
}
</style>
