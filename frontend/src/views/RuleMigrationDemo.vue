<template>
  <div class="rule-migration-demo">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>规则模型升级演示 (V4/V2)</span>
          <div class="header-actions">
            <el-button type="primary" @click="runMigrationTest">
              <el-icon><Refresh /></el-icon>
              运行迁移测试
            </el-button>
            <el-button @click="createSampleData">
              <el-icon><Plus /></el-icon>
              创建示例数据
            </el-button>
            <el-button type="danger" @click="clearAllData">
              <el-icon><Delete /></el-icon>
              清空数据
            </el-button>
          </div>
        </div>
      </template>

      <!-- 状态概览 -->
      <el-row :gutter="20" class="status-row">
        <el-col :span="12">
          <el-card shadow="hover" class="status-card">
            <template #header>
              <div class="status-header">
                <el-icon><Van /></el-icon>
                <span>运费规则</span>
              </div>
            </template>
            <div class="status-content">
              <div class="status-item">
                <span class="label">V3 (旧版):</span>
                <el-tag :type="v3FreightCount > 0 ? 'success' : 'info'">
                  {{ v3FreightCount }} 条规则
                </el-tag>
              </div>
              <div class="status-item">
                <span class="label">V4 (新版):</span>
                <el-tag :type="v4FreightCount > 0 ? 'success' : 'info'">
                  {{ v4FreightCount }} 条规则
                </el-tag>
              </div>
              <div class="status-item">
                <span class="label">数据状态:</span>
                <el-tag :type="migrationStatus.freight === '已迁移' ? 'success' : 'warning'">
                  {{ migrationStatus.freight }}
                </el-tag>
              </div>
            </div>
          </el-card>
        </el-col>
        <el-col :span="12">
          <el-card shadow="hover" class="status-card">
            <template #header>
              <div class="status-header">
                <el-icon><Money /></el-icon>
                <span>其他费用规则</span>
              </div>
            </template>
            <div class="status-content">
              <div class="status-item">
                <span class="label">V1 (旧版):</span>
                <el-tag :type="v1OtherFeeCount > 0 ? 'success' : 'info'">
                  {{ v1OtherFeeCount }} 条规则
                </el-tag>
              </div>
              <div class="status-item">
                <span class="label">V2 (新版):</span>
                <el-tag :type="v2OtherFeeCount > 0 ? 'success' : 'info'">
                  {{ v2OtherFeeCount }} 条规则
                </el-tag>
              </div>
              <div class="status-item">
                <span class="label">数据状态:</span>
                <el-tag :type="migrationStatus.otherFee === '已迁移' ? 'success' : 'warning'">
                  {{ migrationStatus.otherFee }}
                </el-tag>
              </div>
            </div>
          </el-card>
        </el-col>
      </el-row>

      <!-- 测试结果 -->
      <el-divider>测试结果</el-divider>
      <div v-if="testResults.length > 0" class="test-results">
        <el-timeline>
          <el-timeline-item
            v-for="(result, index) in testResults"
            :key="index"
            :type="result.type"
            :icon="result.icon"
            :timestamp="result.time"
          >
            {{ result.message }}
          </el-timeline-item>
        </el-timeline>
      </div>
      <el-empty v-else description="点击「运行迁移测试」查看结果" />

      <!-- V4 运费规则详情 -->
      <el-divider>V4 运费规则详情</el-divider>
      <el-table :data="v4FreightRules" border v-loading="loading">
        <el-table-column prop="vehicle_type_id" label="车型ID" width="120" />
        <el-table-column label="区域配置" min-width="300">
          <template #default="{ row }">
            <div v-for="(config, idx) in row.region_configs" :key="idx" class="region-config-item">
              <el-tag size="small" type="info">区域 {{ idx + 1 }}</el-tag>
              <span class="pricing-type">{{ getPricingTypeLabel(config.pricing_type) }}</span>
              <span class="region-count">{{ config.region_codes?.length || 0 }} 个区域</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100">
          <template #default="{ row }">
            <el-switch v-model="row.is_active" disabled />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="150">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="testCalculateFreight(row)">
              测试计算
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- V2 其他费用规则详情 -->
      <el-divider>V2 其他费用规则详情</el-divider>
      <el-table :data="v2OtherFeeRules" border v-loading="loading">
        <el-table-column prop="fee_type_name" label="费用类型" min-width="150" />
        <el-table-column label="区域配置" min-width="300">
          <template #default="{ row }">
            <div v-for="(config, idx) in row.region_configs" :key="idx" class="region-config-item">
              <el-tag size="small" type="info">区域 {{ idx + 1 }}</el-tag>
              <span class="pricing-type">{{ getOtherFeePricingTypeLabel(config.pricing_type) }}</span>
              <span class="unit-price">¥{{ config.unit_price }}</span>
            </div>
          </template>
        </el-table-column>
        <el-table-column label="状态" width="100">
          <template #default="{ row }">
            <el-switch v-model="row.is_active" disabled />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="150">
          <template #default="{ row }">
            <el-button type="primary" link size="small" @click="testCalculateOtherFee(row)">
              测试计算
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- 价格计算测试对话框 -->
      <el-dialog v-model="calcTestDialogVisible" title="价格计算测试" width="500px">
        <el-form :model="calcTestForm" label-width="100px">
          <el-form-item label="重量(kg)">
            <el-input-number v-model="calcTestForm.weight" :min="0" :precision="2" />
          </el-form-item>
          <el-form-item label="区域代码">
            <el-input v-model="calcTestForm.regionCode" placeholder="如: 370200" />
          </el-form-item>
        </el-form>
        <div v-if="calcResult" class="calc-result">
          <el-divider>计算结果</el-divider>
          <div class="result-item">
            <span class="label">价格:</span>
            <span class="value price">¥{{ calcResult.price }}</span>
          </div>
          <div class="result-item">
            <span class="label">匹配规则:</span>
            <span class="value">{{ calcResult.rule ? '是' : '否' }}</span>
          </div>
        </div>
        <template #footer>
          <el-button @click="calcTestDialogVisible = false">关闭</el-button>
          <el-button type="primary" @click="runCalcTest">计算</el-button>
        </template>
      </el-dialog>
    </el-card>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Refresh, Plus, Delete, Van, Money, Check, Close } from '@element-plus/icons-vue'
import { useFreightRulesV4 } from '../composables/useFreightRulesV4.js'
import { useOtherFeeRulesV2, PRICING_TYPES } from '../composables/useOtherFeeRulesV2.js'

// 状态
const loading = ref(false)
const testResults = ref([])
const v3FreightCount = ref(0)
const v4FreightCount = ref(0)
const v1OtherFeeCount = ref(0)
const v2OtherFeeCount = ref(0)

// 新模型实例
const { rules: v4FreightRules, loadRules: loadV4FreightRules, calculateFreight } = useFreightRulesV4()
const { rules: v2OtherFeeRules, loadRules: loadV2OtherFeeRules, calculateFee } = useOtherFeeRulesV2()

// 计算测试对话框
const calcTestDialogVisible = ref(false)
const calcTestForm = ref({
  weight: 5000,
  regionCode: '370200',
  type: 'freight' // freight 或 otherFee
})
const calcResult = ref(null)
const currentTestRule = ref(null)

// 迁移状态
const migrationStatus = computed(() => {
  return {
    freight: v4FreightCount.value > 0 ? '已迁移' : '未迁移',
    otherFee: v2OtherFeeCount.value > 0 ? '已迁移' : '未迁移'
  }
})

// 加载数据计数
const loadDataCounts = () => {
  const v3Stored = localStorage.getItem('freightRules_v3')
  v3FreightCount.value = v3Stored ? JSON.parse(v3Stored).length : 0

  const v4Stored = localStorage.getItem('freightRules_v4')
  v4FreightCount.value = v4Stored ? JSON.parse(v4Stored).length : 0

  const v1Stored = localStorage.getItem('otherFeeRules')
  v1OtherFeeCount.value = v1Stored ? JSON.parse(v1Stored).length : 0

  const v2Stored = localStorage.getItem('otherFeeRules_v2')
  v2OtherFeeCount.value = v2Stored ? JSON.parse(v2Stored).length : 0
}

// 添加测试结果
const addTestResult = (message, type = 'primary', icon = Check) => {
  testResults.value.unshift({
    message,
    type,
    icon,
    time: new Date().toLocaleTimeString()
  })
}

// 运行迁移测试
const runMigrationTest = async () => {
  loading.value = true
  testResults.value = []

  try {
    // 测试运费规则迁移
    addTestResult('开始测试运费规则 V3 → V4 迁移...', 'primary')
    
    // 清除V4数据，强制重新迁移
    localStorage.removeItem('freightRules_v4')
    
    // 加载V4规则（会触发自动迁移）
    loadV4FreightRules()
    
    await new Promise(resolve => setTimeout(resolve, 500))
    
    addTestResult(`运费规则迁移完成: ${v4FreightRules.value.length} 条规则`, 'success')
    
    // 验证数据结构
    if (v4FreightRules.value.length > 0) {
      const sampleRule = v4FreightRules.value[0]
      const hasVehicleType = !!sampleRule.vehicle_type_id
      const hasRegionConfigs = Array.isArray(sampleRule.region_configs)
      
      if (hasVehicleType && hasRegionConfigs) {
        addTestResult('✓ V4 数据结构验证通过', 'success')
      } else {
        addTestResult('✗ V4 数据结构验证失败', 'danger', Close)
      }
    }

    // 测试其他费用规则迁移
    addTestResult('开始测试其他费用规则 V1 → V2 迁移...', 'primary')
    
    // 清除V2数据，强制重新迁移
    localStorage.removeItem('otherFeeRules_v2')
    
    // 加载V2规则（会触发自动迁移）
    loadV2OtherFeeRules()
    
    await new Promise(resolve => setTimeout(resolve, 500))
    
    addTestResult(`其他费用规则迁移完成: ${v2OtherFeeRules.value.length} 条规则`, 'success')
    
    // 验证数据结构
    if (v2OtherFeeRules.value.length > 0) {
      const sampleRule = v2OtherFeeRules.value[0]
      const hasFeeType = !!sampleRule.fee_type_id
      const hasRegionConfigs = Array.isArray(sampleRule.region_configs)
      
      if (hasFeeType && hasRegionConfigs) {
        addTestResult('✓ V2 数据结构验证通过', 'success')
      } else {
        addTestResult('✗ V2 数据结构验证失败', 'danger', Close)
      }
    }

    // 更新计数
    loadDataCounts()
    
    addTestResult('所有测试完成!', 'success')
  } catch (error) {
    console.error('测试失败:', error)
    addTestResult(`测试失败: ${error.message}`, 'danger', Close)
  } finally {
    loading.value = false
  }
}

// 创建示例数据
const createSampleData = () => {
  // 创建V3运费规则示例数据
  const v3SampleData = [
    {
      id: 'RULE_001',
      rule_name: '青岛地区运费',
      region_codes: ['370200', '370300'],
      region_names: ['青岛市', '淄博市'],
      vehicle_prices: [
        {
          vehicle_type_id: 'VH_001',
          pricing_type: 'tiered',
          tiered_rules: [
            { min: 0, max: 5000, price: 0.5 },
            { min: 5000, max: 10000, price: 0.4 },
            { min: 10000, max: 0, price: 0.3 }
          ]
        },
        {
          vehicle_type_id: 'VH_002',
          pricing_type: 'flat',
          flat_price: 500
        }
      ],
      is_active: true,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString()
    }
  ]

  // 创建V1其他费用规则示例数据
  const v1SampleData = [
    {
      id: 'FEE_001',
      fee_name: '装卸费',
      pricing_type: 'per_weight',
      unit_price: 0.1,
      unit: 'kg',
      region_codes: ['370200'],
      region_names: ['青岛市'],
      is_active: true,
      sort_order: 1,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString()
    },
    {
      id: 'FEE_002',
      fee_name: '保险费',
      pricing_type: 'per_time',
      unit_price: 50,
      unit: '次',
      is_global: true,
      is_active: true,
      sort_order: 2,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString()
    }
  ]

  localStorage.setItem('freightRules_v3', JSON.stringify(v3SampleData))
  localStorage.setItem('otherFeeRules', JSON.stringify(v1SampleData))

  loadDataCounts()
  ElMessage.success('示例数据创建成功')
  addTestResult('示例数据已创建', 'success')
}

// 清空所有数据
const clearAllData = () => {
  localStorage.removeItem('freightRules_v3')
  localStorage.removeItem('freightRules_v4')
  localStorage.removeItem('otherFeeRules')
  localStorage.removeItem('otherFeeRules_v2')
  
  loadDataCounts()
  v4FreightRules.value = []
  v2OtherFeeRules.value = []
  testResults.value = []
  
  ElMessage.success('所有数据已清空')
}

// 获取计费方式标签
const getPricingTypeLabel = (type) => {
  const labels = {
    tiered: '阶梯单价',
    fixed_tiered: '阶梯固定价',
    flat: '固定价格'
  }
  return labels[type] || type
}

const getOtherFeePricingTypeLabel = (type) => {
  const typeInfo = Object.values(PRICING_TYPES).find(t => t.value === type)
  return typeInfo?.label || type
}

// 测试运费计算
const testCalculateFreight = (rule) => {
  currentTestRule.value = rule
  calcTestForm.value.type = 'freight'
  calcTestForm.value.regionCode = rule.region_configs?.[0]?.region_codes?.[0] || '370200'
  calcResult.value = null
  calcTestDialogVisible.value = true
}

// 测试其他费用计算
const testCalculateOtherFee = (rule) => {
  currentTestRule.value = rule
  calcTestForm.value.type = 'otherFee'
  calcResult.value = null
  calcTestDialogVisible.value = true
}

// 运行计算测试
const runCalcTest = () => {
  if (calcTestForm.value.type === 'freight') {
    const result = calculateFreight(
      calcTestForm.value.weight,
      currentTestRule.value.vehicle_type_id,
      calcTestForm.value.regionCode
    )
    calcResult.value = result
  } else {
    const result = calculateFee(currentTestRule.value.fee_type_id, {
      weight: calcTestForm.value.weight,
      quantity: 1,
      batch: 1
    })
    calcResult.value = result
  }
}

onMounted(() => {
  loadDataCounts()
  loadV4FreightRules()
  loadV2OtherFeeRules()
})
</script>

<style scoped>
.rule-migration-demo {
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

.status-row {
  margin-bottom: 20px;
}

.status-card {
  height: 100%;
}

.status-header {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 500;
}

.status-content {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.status-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.status-item .label {
  color: #606266;
}

.test-results {
  max-height: 300px;
  overflow-y: auto;
  padding: 10px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.region-config-item {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 4px 0;
  border-bottom: 1px dashed #e4e7ed;
}

.region-config-item:last-child {
  border-bottom: none;
}

.pricing-type {
  color: #409eff;
  font-weight: 500;
}

.region-count,
.unit-price {
  color: #909399;
  font-size: 12px;
}

.calc-result {
  padding: 20px;
  background-color: #f5f7fa;
  border-radius: 4px;
  margin-top: 20px;
}

.result-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 0;
}

.result-item .label {
  color: #606266;
}

.result-item .value {
  font-weight: 500;
}

.result-item .price {
  color: #f56c6c;
  font-size: 18px;
}
</style>
