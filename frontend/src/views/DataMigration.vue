<template>
  <div class="data-migration-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>系统数据迁移</span>
          <el-tag v-if="migrationStatus === 'completed'" type="success">迁移完成</el-tag>
          <el-tag v-else-if="migrationStatus === 'failed'" type="danger">迁移失败</el-tag>
          <el-tag v-else type="info">未开始</el-tag>
        </div>
      </template>

      <!-- 迁移前检查 -->
      <el-steps :active="currentStep" finish-status="success" simple class="mb-4">
        <el-step title="数据备份" />
        <el-step title="执行迁移" />
        <el-step title="验证数据" />
        <el-step title="更新配置" />
      </el-steps>

      <!-- 步骤1: 数据备份 -->
      <div v-if="currentStep === 0" class="step-content">
        <h3>数据备份</h3>
        <p class="description">迁移前将自动备份现有数据，确保可以回滚。</p>
        
        <el-descriptions border :column="2">
          <el-descriptions-item label="V3运费规则">
            <el-tag :type="v3DataExists ? 'success' : 'info'">
              {{ v3DataExists ? '存在' : '不存在' }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="V1其他费用规则">
            <el-tag :type="v1DataExists ? 'success' : 'info'">
              {{ v1DataExists ? '存在' : '不存在' }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="V4运费规则">
            <el-tag :type="v4DataExists ? 'success' : 'info'">
              {{ v4DataExists ? '存在' : '不存在' }}
            </el-tag>
          </el-descriptions-item>
          <el-descriptions-item label="V2其他费用规则">
            <el-tag :type="v2DataExists ? 'success' : 'info'">
              {{ v2DataExists ? '存在' : '不存在' }}
            </el-tag>
          </el-descriptions-item>
        </el-descriptions>

        <div class="actions">
          <el-button type="primary" @click="executeBackup" :loading="backupLoading">
            开始备份
          </el-button>
        </div>
      </div>

      <!-- 步骤2: 执行迁移 -->
      <div v-if="currentStep === 1" class="step-content">
        <h3>执行数据迁移</h3>
        <p class="description">将V3运费规则迁移到V4格式，V1其他费用规则迁移到V2格式。</p>
        
        <el-alert
          v-if="backupTimestamp"
          :title="`数据已备份，备份标识: ${backupTimestamp}`"
          type="success"
          :closable="false"
          class="mb-4"
        />

        <div class="actions">
          <el-button type="primary" @click="executeMigrationStep" :loading="migrationLoading">
            执行迁移
          </el-button>
          <el-button @click="currentStep--">上一步</el-button>
        </div>
      </div>

      <!-- 步骤3: 验证数据 -->
      <div v-if="currentStep === 2" class="step-content">
        <h3>验证迁移结果</h3>
        
        <el-result
          v-if="verificationResults"
          :icon="verificationResults.freightRules.valid && verificationResults.otherFeeRules.valid ? 'success' : 'error'"
          :title="verificationResults.freightRules.valid && verificationResults.otherFeeRules.valid ? '验证通过' : '验证失败'"
        >
          <template #sub-title>
            <div class="verification-details">
              <p>运费规则: {{ verificationResults.freightRules.count }} 条</p>
              <p>其他费用规则: {{ verificationResults.otherFeeRules.count }} 条</p>
              <div v-if="verificationResults.freightRules.errors.length > 0" class="error-list">
                <p class="error-title">运费规则错误:</p>
                <ul>
                  <li v-for="(error, idx) in verificationResults.freightRules.errors" :key="idx">{{ error }}</li>
                </ul>
              </div>
              <div v-if="verificationResults.otherFeeRules.errors.length > 0" class="error-list">
                <p class="error-title">其他费用规则错误:</p>
                <ul>
                  <li v-for="(error, idx) in verificationResults.otherFeeRules.errors" :key="idx">{{ error }}</li>
                </ul>
              </div>
            </div>
          </template>
        </el-result>

        <div class="actions">
          <el-button type="primary" @click="verifyMigration" :loading="verifyLoading">
            重新验证
          </el-button>
          <el-button @click="currentStep--">上一步</el-button>
          <el-button 
            v-if="verificationResults?.freightRules.valid && verificationResults?.otherFeeRules.valid"
            type="success" 
            @click="currentStep++"
          >
            下一步
          </el-button>
        </div>
      </div>

      <!-- 步骤4: 更新配置 -->
      <div v-if="currentStep === 3" class="step-content">
        <h3>更新系统配置</h3>
        <p class="description">将新页面设置为默认页面，完成系统迁移。</p>
        
        <el-alert
          title="迁移完成"
          description="数据迁移已成功完成，新页面已可用。请进行全面测试后再切换到生产环境。"
          type="success"
          :closable="false"
          show-icon
          class="mb-4"
        />

        <div class="migration-summary">
          <h4>迁移摘要</h4>
          <el-descriptions border :column="1">
            <el-descriptions-item label="备份标识">{{ backupTimestamp }}</el-descriptions-item>
            <el-descriptions-item label="运费规则">{{ migrationResults?.freightRules?.from || 0 }} 条 → {{ migrationResults?.freightRules?.to || 0 }} 条</el-descriptions-item>
            <el-descriptions-item label="其他费用规则">{{ migrationResults?.otherFeeRules?.from || 0 }} 条 → {{ migrationResults?.otherFeeRules?.to || 0 }} 条</el-descriptions-item>
          </el-descriptions>
        </div>

        <div class="actions">
          <el-button type="primary" @click="goToTest">前往测试页面</el-button>
          <el-button @click="rollback" type="danger" plain>回滚迁移</el-button>
        </div>
      </div>

      <!-- 迁移日志 -->
      <el-divider>迁移日志</el-divider>
      <div class="migration-logs">
        <el-timeline>
          <el-timeline-item
            v-for="(log, index) in logs"
            :key="index"
            :type="log.type"
            :timestamp="log.time"
          >
            {{ log.message }}
          </el-timeline-item>
        </el-timeline>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { useRouter } from 'vue-router'
import { 
  backupData, 
  executeMigration as executeMigrationFunc, 
  verifyMigration as verifyMigrationFunc,
  rollbackMigration 
} from '../utils/dataMigration.js'

const router = useRouter()

// 状态
const currentStep = ref(0)
const migrationStatus = ref('pending')
const backupTimestamp = ref('')
const migrationResults = ref(null)
const verificationResults = ref(null)

// 加载状态
const backupLoading = ref(false)
const migrationLoading = ref(false)
const verifyLoading = ref(false)

// 日志
const logs = ref([])

// 数据存在状态
const v3DataExists = ref(false)
const v1DataExists = ref(false)
const v4DataExists = ref(false)
const v2DataExists = ref(false)

// 添加日志
const addLog = (message, type = 'primary') => {
  logs.value.push({
    message,
    type,
    time: new Date().toLocaleTimeString()
  })
}

// 检查数据存在状态
const checkDataExists = () => {
  v3DataExists.value = !!localStorage.getItem('freightRules_v3')
  v1DataExists.value = !!localStorage.getItem('otherFeeRules')
  v4DataExists.value = !!localStorage.getItem('freightRules_v4')
  v2DataExists.value = !!localStorage.getItem('otherFeeRules_v2')
}

// 执行备份
const executeBackup = () => {
  backupLoading.value = true
  addLog('开始数据备份...', 'primary')
  
  try {
    const timestamp = backupData()
    backupTimestamp.value = timestamp
    addLog(`数据备份完成，备份标识: ${timestamp}`, 'success')
    currentStep.value = 1
  } catch (error) {
    addLog(`备份失败: ${error.message}`, 'error')
    ElMessage.error('备份失败')
  } finally {
    backupLoading.value = false
  }
}

// 执行迁移
const executeMigrationStep = () => {
  migrationLoading.value = true
  addLog('开始数据迁移...', 'primary')
  
  try {
    const results = executeMigrationFunc()
    migrationResults.value = results
    
    if (results.freightRules.success) {
      addLog(`运费规则迁移成功: ${results.freightRules.from}条 → ${results.freightRules.to}条`, 'success')
    } else {
      addLog(`运费规则迁移失败: ${results.freightRules.errors.join(', ')}`, 'error')
    }
    
    if (results.otherFeeRules.success) {
      addLog(`其他费用规则迁移成功: ${results.otherFeeRules.from}条 → ${results.otherFeeRules.to}条`, 'success')
    } else {
      addLog(`其他费用规则迁移失败: ${results.otherFeeRules.errors.join(', ')}`, 'error')
    }
    
    currentStep.value = 2
    // 自动验证
    verifyMigrationStep()
  } catch (error) {
    addLog(`迁移失败: ${error.message}`, 'error')
    ElMessage.error('迁移失败')
  } finally {
    migrationLoading.value = false
  }
}

// 验证迁移
const verifyMigrationStep = () => {
  verifyLoading.value = true
  addLog('开始验证迁移结果...', 'primary')
  
  try {
    const results = verifyMigrationFunc()
    verificationResults.value = results
    
    if (results.freightRules.valid && results.otherFeeRules.valid) {
      addLog('数据验证通过', 'success')
      migrationStatus.value = 'completed'
    } else {
      addLog('数据验证失败，请检查错误信息', 'error')
      migrationStatus.value = 'failed'
    }
  } catch (error) {
    addLog(`验证失败: ${error.message}`, 'error')
  } finally {
    verifyLoading.value = false
  }
}

// 回滚迁移
const rollback = () => {
  ElMessageBox.confirm('确定要回滚迁移吗？这将恢复到迁移前的状态。', '警告', {
    confirmButtonText: '确定回滚',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    if (!backupTimestamp.value) {
      ElMessage.error('未找到备份标识，无法回滚')
      return
    }
    
    addLog('开始回滚迁移...', 'warning')
    rollbackMigration(backupTimestamp.value)
    addLog('回滚完成', 'success')
    ElMessage.success('回滚完成')
    
    // 重置状态
    currentStep.value = 0
    migrationStatus.value = 'pending'
    checkDataExists()
  })
}

// 前往测试页面
const goToTest = () => {
  router.push('/rule-migration-demo')
}

onMounted(() => {
  checkDataExists()
  addLog('系统迁移页面已加载', 'info')
})
</script>

<style scoped>
.data-migration-page {
  padding: 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.step-content {
  padding: 20px 0;
}

.step-content h3 {
  margin-bottom: 16px;
  color: #303133;
}

.description {
  color: #606266;
  margin-bottom: 20px;
}

.actions {
  margin-top: 24px;
  display: flex;
  gap: 12px;
}

.verification-details {
  text-align: left;
}

.error-list {
  margin-top: 12px;
  padding: 12px;
  background-color: #fef0f0;
  border-radius: 4px;
}

.error-title {
  color: #f56c6c;
  font-weight: 500;
  margin-bottom: 8px;
}

.error-list ul {
  margin: 0;
  padding-left: 20px;
}

.error-list li {
  color: #f56c6c;
  margin-bottom: 4px;
}

.migration-summary {
  margin: 20px 0;
  padding: 16px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.migration-summary h4 {
  margin-bottom: 12px;
  color: #303133;
}

.migration-logs {
  max-height: 300px;
  overflow-y: auto;
  padding: 10px;
  background-color: #f5f7fa;
  border-radius: 4px;
}
</style>
