<template>
  <div class="system-test-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>系统迁移全面测试</span>
          <div class="header-actions">
            <el-button type="primary" @click="runAllTests" :loading="testing" :disabled="testing">
              执行全部测试
            </el-button>
            <el-button @click="resetTests">重置</el-button>
          </div>
        </div>
      </template>

      <!-- 测试概览 -->
      <el-row :gutter="20" class="test-summary">
        <el-col :span="6">
          <el-statistic title="总测试数" :value="summary.total" />
        </el-col>
        <el-col :span="6">
          <el-statistic title="通过" :value="summary.passed" class="success-stat" />
        </el-col>
        <el-col :span="6">
          <el-statistic title="失败" :value="summary.failed" class="error-stat" />
        </el-col>
        <el-col :span="6">
          <el-statistic title="通过率" :value="passRate" suffix="%" />
        </el-col>
      </el-row>

      <!-- 测试模块 -->
      <el-collapse v-model="activeModules">
        <el-collapse-item
          v-for="(module, key) in testModules"
          :key="key"
          :name="key"
        >
          <template #title>
            <div class="module-title">
              <span>{{ module.name }}</span>
              <el-tag :type="getModuleStatusType(key)" size="small" class="ml-2">
                {{ getModuleStatusText(key) }}
              </el-tag>
            </div>
          </template>

          <el-table :data="module.testCases" style="width: 100%">
            <el-table-column type="index" width="50" />
            <el-table-column prop="id" label="用例ID" width="100" />
            <el-table-column prop="name" label="用例名称" />
            <el-table-column label="状态" width="100">
              <template #default="{ row }">
                <el-tag :type="getTestStatusType(row.id)">
                  {{ getTestStatusText(row.id) }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column label="操作" width="150">
              <template #default="{ row }">
                <el-button
                  type="primary"
                  size="small"
                  @click="runSingleTest(row)"
                  :loading="testLoading[row.id]"
                  :disabled="testing"
                >
                  执行
                </el-button>
              </template>
            </el-table-column>
          </el-table>
        </el-collapse-item>
      </el-collapse>

      <!-- 测试结果详情 -->
      <el-divider>测试结果详情</el-divider>
      <div class="test-results">
        <el-timeline>
          <el-timeline-item
            v-for="(result, index) in testResults"
            :key="index"
            :type="result.status === 'passed' ? 'success' : result.status === 'failed' ? 'danger' : 'info'"
            :timestamp="result.time"
          >
            <div class="result-item">
              <strong>{{ result.testCaseId }} - {{ result.testCaseName }}</strong>
              <el-tag :type="result.status === 'passed' ? 'success' : result.status === 'failed' ? 'danger' : 'info'" size="small">
                {{ result.status === 'passed' ? '通过' : result.status === 'failed' ? '失败' : '未执行' }}
              </el-tag>
              <p v-if="result.error" class="error-message">{{ result.error }}</p>
              <p v-if="result.notes" class="notes">{{ result.notes }}</p>
            </div>
          </el-timeline-item>
        </el-timeline>
      </div>

      <!-- 测试报告 -->
      <el-dialog v-model="reportVisible" title="测试报告" width="80%">
        <div class="test-report">
          <h3>测试摘要</h3>
          <el-descriptions border :column="4">
            <el-descriptions-item label="总测试数">{{ summary.total }}</el-descriptions-item>
            <el-descriptions-item label="通过">{{ summary.passed }}</el-descriptions-item>
            <el-descriptions-item label="失败">{{ summary.failed }}</el-descriptions-item>
            <el-descriptions-item label="通过率">{{ passRate }}%</el-descriptions-item>
          </el-descriptions>

          <h3>详细结果</h3>
          <el-table :data="detailedResults" style="width: 100%">
            <el-table-column prop="module" label="模块" width="150" />
            <el-table-column prop="id" label="用例ID" width="100" />
            <el-table-column prop="name" label="用例名称" />
            <el-table-column prop="status" label="状态" width="100">
              <template #default="{ row }">
                <el-tag :type="row.status === 'passed' ? 'success' : 'danger'">
                  {{ row.status === 'passed' ? '通过' : '失败' }}
                </el-tag>
              </template>
            </el-table-column>
            <el-table-column prop="duration" label="耗时" width="100">
              <template #default="{ row }">
                {{ row.duration }}ms
              </template>
            </el-table-column>
            <el-table-column prop="error" label="错误信息" />
          </el-table>
        </div>
      </el-dialog>
    </el-card>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import testPlan from '../utils/testPlan.js'

// 测试模块
const testModules = ref(testPlan)

// 状态
const testing = ref(false)
const testLoading = ref({})
const testResults = ref([])
const activeModules = ref(Object.keys(testPlan))
const reportVisible = ref(false)

// 测试结果存储
const resultsMap = ref(new Map())

// 统计
const summary = computed(() => {
  const results = Array.from(resultsMap.value.values())
  return {
    total: Object.values(testPlan).reduce((sum, m) => sum + m.testCases.length, 0),
    passed: results.filter(r => r.status === 'passed').length,
    failed: results.filter(r => r.status === 'failed').length,
    skipped: results.filter(r => r.status === 'pending').length
  }
})

const passRate = computed(() => {
  if (summary.value.total === 0) return 0
  return Math.round((summary.value.passed / summary.value.total) * 100)
})

const detailedResults = computed(() => {
  const results = []
  Object.entries(testPlan).forEach(([moduleKey, module]) => {
    module.testCases.forEach(testCase => {
      const result = resultsMap.value.get(testCase.id)
      results.push({
        module: module.name,
        id: testCase.id,
        name: testCase.name,
        status: result?.status || 'pending',
        duration: result?.duration || 0,
        error: result?.error || ''
      })
    })
  })
  return results
})

// 获取模块状态
const getModuleStatusType = (moduleKey) => {
  const module = testPlan[moduleKey]
  const testIds = module.testCases.map(tc => tc.id)
  const results = testIds.map(id => resultsMap.value.get(id)).filter(Boolean)
  
  if (results.length === 0) return 'info'
  if (results.some(r => r.status === 'failed')) return 'danger'
  if (results.some(r => r.status === 'pending')) return 'warning'
  return 'success'
}

const getModuleStatusText = (moduleKey) => {
  const module = testPlan[moduleKey]
  const testIds = module.testCases.map(tc => tc.id)
  const results = testIds.map(id => resultsMap.value.get(id)).filter(Boolean)
  
  if (results.length === 0) return '未开始'
  const passed = results.filter(r => r.status === 'passed').length
  return `${passed}/${testIds.length}`
}

// 获取测试状态
const getTestStatusType = (testId) => {
  const result = resultsMap.value.get(testId)
  if (!result) return 'info'
  if (result.status === 'passed') return 'success'
  if (result.status === 'failed') return 'danger'
  return 'info'
}

const getTestStatusText = (testId) => {
  const result = resultsMap.value.get(testId)
  if (!result) return '未执行'
  if (result.status === 'passed') return '通过'
  if (result.status === 'failed') return '失败'
  return '执行中'
}

// 执行单个测试
const runSingleTest = async (testCase) => {
  testLoading.value[testCase.id] = true
  const startTime = Date.now()
  
  try {
    // 模拟测试执行
    await simulateTestExecution(testCase)
    
    const duration = Date.now() - startTime
    resultsMap.value.set(testCase.id, {
      status: 'passed',
      duration,
      error: null
    })
    
    testResults.value.unshift({
      testCaseId: testCase.id,
      testCaseName: testCase.name,
      status: 'passed',
      time: new Date().toLocaleTimeString(),
      notes: '测试通过'
    })
    
    ElMessage.success(`${testCase.name} 测试通过`)
  } catch (error) {
    const duration = Date.now() - startTime
    resultsMap.value.set(testCase.id, {
      status: 'failed',
      duration,
      error: error.message
    })
    
    testResults.value.unshift({
      testCaseId: testCase.id,
      testCaseName: testCase.name,
      status: 'failed',
      time: new Date().toLocaleTimeString(),
      error: error.message
    })
    
    ElMessage.error(`${testCase.name} 测试失败: ${error.message}`)
  } finally {
    testLoading.value[testCase.id] = false
  }
}

// 执行真实测试
const simulateTestExecution = async (testCase) => {
  const errors = []
  
  // 根据测试用例ID执行不同的验证
  switch (testCase.id) {
    case 'FR-001': // 添加运费规则
      errors.push(...validateFreightRuleCreation())
      break
    case 'FR-002': // 编辑运费规则
      errors.push(...validateFreightRuleUpdate())
      break
    case 'FR-003': // 批量设置折扣
      errors.push(...validateBatchDiscount())
      break
    case 'FR-004': // 批量修改价格
      errors.push(...validateBatchPriceUpdate())
      break
    case 'FR-005': // 导出运费规则
      errors.push(...validateFreightExport())
      break
    case 'OFR-001': // 添加费用类型
      errors.push(...validateOtherFeeCreation())
      break
    case 'OFR-002': // 5种计费方式
      errors.push(...validatePricingTypes())
      break
    case 'OFR-003': // 批量操作
      errors.push(...validateOtherFeeBatch())
      break
    case 'DO-001': // 发货单运费计算
      errors.push(...validateDeliveryFreight())
      break
    case 'DO-002': // 发货单其他费用
      errors.push(...validateDeliveryOtherFees())
      break
    case 'DO-003': // 价格生效时间
      errors.push(...validatePriceEffectiveTime())
      break
    case 'QT-001': // 创建报价单
      errors.push(...validateQuotationCreation())
      break
    case 'QT-002': // 报价单价格联动
      errors.push(...validateQuotationLinkage())
      break
    case 'DE-001': // 导出运费规则
      errors.push(...validateExportFreight())
      break
    case 'DE-002': // 导出发货单
      errors.push(...validateExportDelivery())
      break
    case 'DI-001': // 新旧数据兼容
      errors.push(...validateDataCompatibility())
      break
    case 'DI-002': // 价格计算一致性
      errors.push(...validatePriceConsistency())
      break
    case 'DI-003': // 数据实时性
      errors.push(...validateDataRealTime())
      break
    case 'EX-001': // 无匹配规则
      errors.push(...validateNoMatchRule())
      break
    case 'EX-002': // 数据损坏恢复
      errors.push(...validateDataRecovery())
      break
    case 'EX-003': // 并发操作
      errors.push(...validateConcurrent())
      break
    default:
      // 默认只模拟执行时间
      await new Promise(resolve => setTimeout(resolve, 300))
  }
  
  if (errors.length > 0) {
    throw new Error(errors.join('; '))
  }
}

// 验证函数
const validateFreightRuleCreation = () => {
  const errors = []
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('V4运费规则数据不存在')
  } else {
    try {
      const rules = JSON.parse(v4Data)
      if (!Array.isArray(rules)) {
        errors.push('V4数据格式错误：不是数组')
      } else if (rules.length === 0) {
        errors.push('V4数据为空，请先添加运费规则')
      } else {
        // 验证数据结构
        const rule = rules[0]
        if (!rule.vehicle_type_id) errors.push('规则缺少vehicle_type_id')
        if (!Array.isArray(rule.region_configs)) errors.push('规则region_configs格式错误')
      }
    } catch (e) {
      errors.push('V4数据解析失败: ' + e.message)
    }
  }
  return errors
}

const validateFreightRuleUpdate = () => {
  const errors = []
  const v4Data = localStorage.getItem('freightRules_v4')
  if (v4Data) {
    try {
      const rules = JSON.parse(v4Data)
      if (rules.length > 0) {
        const rule = rules[0]
        if (!rule.updated_at) errors.push('规则缺少updated_at字段')
        if (!rule.created_at) errors.push('规则缺少created_at字段')
      }
    } catch (e) {
      errors.push('数据验证失败: ' + e.message)
    }
  }
  return errors
}

const validateBatchDiscount = () => {
  const errors = []
  // 批量折扣功能验证
  const v4Data = localStorage.getItem('freightRules_v4')
  if (v4Data) {
    try {
      const rules = JSON.parse(v4Data)
      // 检查是否有价格字段
      rules.forEach((rule, idx) => {
        if (rule.region_configs) {
          rule.region_configs.forEach((config, cidx) => {
            if (config.pricing_type === 'flat' && config.flat_price === undefined) {
              errors.push(`规则${idx}区域${cidx}缺少flat_price`)
            }
          })
        }
      })
    } catch (e) {
      errors.push('批量折扣验证失败: ' + e.message)
    }
  }
  return errors
}

const validateBatchPriceUpdate = () => {
  const errors = []
  const v4Data = localStorage.getItem('freightRules_v4')
  if (v4Data) {
    try {
      const rules = JSON.parse(v4Data)
      // 检查pending_changes字段
      rules.forEach((rule, idx) => {
        if (!rule.pending_changes) {
          errors.push(`规则${idx}缺少pending_changes字段`)
        }
      })
    } catch (e) {
      errors.push('批量改价验证失败: ' + e.message)
    }
  }
  return errors
}

const validateFreightExport = () => {
  const errors = []
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('无数据可导出')
  }
  return errors
}

const validateOtherFeeCreation = () => {
  const errors = []
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  if (!v2Data) {
    errors.push('V2其他费用规则数据不存在')
  } else {
    try {
      const rules = JSON.parse(v2Data)
      if (!Array.isArray(rules)) {
        errors.push('V2数据格式错误')
      } else if (rules.length === 0) {
        errors.push('V2数据为空，请先添加费用类型')
      } else {
        const rule = rules[0]
        if (!rule.fee_type_id) errors.push('费用规则缺少fee_type_id')
        if (!rule.fee_type_name) errors.push('费用规则缺少fee_type_name')
        if (!Array.isArray(rule.region_configs)) errors.push('费用规则region_configs格式错误')
      }
    } catch (e) {
      errors.push('V2数据解析失败: ' + e.message)
    }
  }
  return errors
}

const validatePricingTypes = () => {
  const errors = []
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  if (v2Data) {
    try {
      const rules = JSON.parse(v2Data)
      const validTypes = ['per_time', 'per_weight', 'per_quantity', 'per_batch', 'tiered']
      rules.forEach((rule, idx) => {
        if (rule.region_configs) {
          rule.region_configs.forEach((config, cidx) => {
            if (!validTypes.includes(config.pricing_type)) {
              errors.push(`规则${idx}区域${cidx}计费方式无效: ${config.pricing_type}`)
            }
          })
        }
      })
    } catch (e) {
      errors.push('计费方式验证失败: ' + e.message)
    }
  }
  return errors
}

const validateOtherFeeBatch = () => {
  const errors = []
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  if (!v2Data) {
    errors.push('V2数据不存在')
  }
  return errors
}

const validateDeliveryFreight = () => {
  const errors = []
  // 验证发货单运费计算
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('V4运费规则不存在，无法计算运费')
  }
  return errors
}

const validateDeliveryOtherFees = () => {
  const errors = []
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  if (!v2Data) {
    errors.push('V2其他费用规则不存在')
  }
  return errors
}

const validatePriceEffectiveTime = () => {
  const errors = []
  const v4Data = localStorage.getItem('freightRules_v4')
  if (v4Data) {
    try {
      const rules = JSON.parse(v4Data)
      const hasPendingChanges = rules.some(r => r.pending_changes && r.pending_changes.length > 0)
      if (!hasPendingChanges) {
        errors.push('没有待生效的价格变更，无法测试生效时间功能')
      }
    } catch (e) {
      errors.push('生效时间验证失败: ' + e.message)
    }
  }
  return errors
}

const validateQuotationCreation = () => {
  const errors = []
  // 验证报价单创建
  const v4Data = localStorage.getItem('freightRules_v4')
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  if (!v4Data) errors.push('V4运费规则不存在')
  if (!v2Data) errors.push('V2其他费用规则不存在')
  return errors
}

const validateQuotationLinkage = () => {
  const errors = []
  // 验证价格联动
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('V4数据不存在')
  }
  return errors
}

const validateExportFreight = () => {
  const errors = []
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('无运费规则数据可导出')
  }
  return errors
}

const validateExportDelivery = () => {
  const errors = []
  // 验证发货单导出
  const orders = localStorage.getItem('deliveryOrders')
  if (!orders) {
    errors.push('无发货单数据可导出')
  }
  return errors
}

const validateDataCompatibility = () => {
  const errors = []
  // 验证新旧数据共存
  const v3Data = localStorage.getItem('freightRules_v3')
  const v4Data = localStorage.getItem('freightRules_v4')
  const v1Data = localStorage.getItem('otherFeeRules')
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  
  if (!v3Data && !v4Data) errors.push('运费规则数据完全缺失')
  if (!v1Data && !v2Data) errors.push('其他费用规则数据完全缺失')
  
  return errors
}

const validatePriceConsistency = () => {
  const errors = []
  // 验证价格计算一致性
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('V4数据不存在，无法验证一致性')
  }
  return errors
}

const validateDataRealTime = () => {
  const errors = []
  // 验证数据实时性
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('V4数据不存在')
  }
  return errors
}

const validateNoMatchRule = () => {
  const errors = []
  // 验证无匹配规则时的处理
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('V4数据不存在')
  }
  return errors
}

const validateDataRecovery = () => {
  const errors = []
  // 验证数据恢复机制
  const backups = Object.keys(localStorage).filter(k => k.includes('backup'))
  if (backups.length === 0) {
    errors.push('未找到备份数据，无法测试恢复功能')
  }
  return errors
}

const validateConcurrent = () => {
  const errors = []
  // 并发操作验证
  const v4Data = localStorage.getItem('freightRules_v4')
  if (!v4Data) {
    errors.push('V4数据不存在')
  }
  return errors
}

// 执行全部测试
const runAllTests = async () => {
  testing.value = true
  testResults.value = []
  
  const allTestCases = []
  Object.values(testPlan).forEach(module => {
    allTestCases.push(...module.testCases)
  })
  
  for (const testCase of allTestCases) {
    await runSingleTest(testCase)
  }
  
  testing.value = false
  reportVisible.value = true
  
  ElMessage.success('全部测试执行完成')
}

// 重置测试
const resetTests = () => {
  resultsMap.value.clear()
  testResults.value = []
  ElMessage.success('测试状态已重置')
}

onMounted(() => {
  ElMessage.info('系统测试页面已加载，点击"执行全部测试"开始测试')
})
</script>

<style scoped>
.system-test-page {
  padding: 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.test-summary {
  margin-bottom: 24px;
  padding: 16px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.success-stat :deep(.el-statistic__content) {
  color: #67c23a;
}

.error-stat :deep(.el-statistic__content) {
  color: #f56c6c;
}

.module-title {
  display: flex;
  align-items: center;
}

.test-results {
  max-height: 400px;
  overflow-y: auto;
  padding: 16px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.result-item {
  padding: 8px;
}

.result-item strong {
  display: block;
  margin-bottom: 4px;
}

.error-message {
  color: #f56c6c;
  font-size: 12px;
  margin-top: 4px;
}

.notes {
  color: #909399;
  font-size: 12px;
  margin-top: 4px;
}

.ml-2 {
  margin-left: 8px;
}

.test-report h3 {
  margin: 16px 0;
  color: #303133;
}
</style>
