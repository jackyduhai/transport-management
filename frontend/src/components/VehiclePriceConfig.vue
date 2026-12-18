<template>
  <div class="vehicle-price-config">
    <div class="config-header">
      <div class="header-title">车型价格配置</div>
      <el-button type="primary" size="small" @click="addVehiclePrice">
        <el-icon><Plus /></el-icon>
        添加车型
      </el-button>
    </div>

    <div class="vehicle-list">
      <div
        v-for="(vehicle, index) in modelValue"
        :key="index"
        class="vehicle-item"
      >
        <div class="vehicle-header">
          <el-select
            v-model="vehicle.vehicle_type_id"
            placeholder="选择车型"
            style="width: 150px"
            @change="(val) => handleVehicleChange(val, vehicle)"
          >
            <el-option
              v-for="type in availableVehicleTypes(index)"
              :key="type.id"
              :label="type.name"
              :value="type.id"
            />
          </el-select>

          <el-radio-group v-model="vehicle.pricing_type" size="small">
            <el-radio-button value="tiered">阶梯单价</el-radio-button>
            <el-radio-button value="fixed_tiered">阶梯固定价</el-radio-button>
            <el-radio-button value="flat">固定价格</el-radio-button>
          </el-radio-group>

          <el-button
            type="danger"
            link
            size="small"
            @click="removeVehicle(index)"
          >
            <el-icon><Delete /></el-icon>
          </el-button>
        </div>

        <!-- 阶梯计费配置 -->
        <div v-if="vehicle.pricing_type === 'tiered'" class="pricing-config">
          <div class="tier-rules">
            <div class="tier-header">
              <span>重量范围 (kg)</span>
              <span>单价 (元/1000kg)</span>
              <span>操作</span>
            </div>
            <div
              v-for="(tier, tierIndex) in vehicle.tiered_rules"
              :key="tierIndex"
              class="tier-row"
            >
              <div class="tier-range">
                <el-input-number
                  v-model="tier.min"
                  :min="0"
                  :controls="false"
                  style="width: 100px"
                  disabled
                />
                <span class="range-separator">~</span>
                <el-input-number
                  v-model="tier.max"
                  :min="0"
                  :controls="false"
                  style="width: 100px"
                  placeholder="无上限"
                  @change="(val) => handleMaxChange(val, vehicle.tiered_rules, tierIndex)"
                />
              </div>
              <el-input-number
                v-model="tier.price"
                :min="0"
                :precision="2"
                :controls="false"
                style="width: 120px"
                placeholder="单价"
              />
              <el-button
                type="danger"
                link
                size="small"
                @click="removeTier(vehicle.tiered_rules, tierIndex)"
                :disabled="vehicle.tiered_rules.length <= 1"
              >
                <el-icon><Delete /></el-icon>
              </el-button>
            </div>
            <el-button
              type="primary"
              link
              size="small"
              @click="addTier(vehicle.tiered_rules)"
            >
              <el-icon><Plus /></el-icon>
              添加阶梯
            </el-button>
          </div>

          <!-- 示例计算 -->
          <div class="calc-example">
            <el-text type="info" size="small">
              示例：{{ getTierExample(vehicle.tiered_rules) }}
            </el-text>
          </div>
        </div>

        <!-- 固定价格阶梯计费配置 -->
        <div v-else-if="vehicle.pricing_type === 'fixed_tiered'" class="pricing-config">
          <div class="tier-rules">
            <div class="tier-header">
              <span>重量范围 (kg)</span>
              <span>固定运费 (元)</span>
              <span>操作</span>
            </div>
            <div
              v-for="(tier, tierIndex) in vehicle.fixed_tiered_rules"
              :key="tierIndex"
              class="tier-row"
              :class="{ 'tier-error': tier.hasError }"
            >
              <div class="tier-range">
                <el-input-number
                  v-model="tier.min"
                  :min="0"
                  :controls="false"
                  style="width: 100px"
                  disabled
                />
                <span class="range-separator">~</span>
                <el-input-number
                  v-model="tier.max"
                  :min="0"
                  :controls="false"
                  style="width: 100px"
                  placeholder="无上限"
                  @change="(val) => handleFixedTierMaxChange(val, vehicle.fixed_tiered_rules, tierIndex)"
                />
              </div>
              <el-input-number
                v-model="tier.price"
                :min="0"
                :precision="2"
                :controls="false"
                style="width: 120px"
                placeholder="固定运费"
              />
              <el-button
                type="danger"
                link
                size="small"
                @click="removeFixedTier(vehicle.fixed_tiered_rules, tierIndex)"
                :disabled="vehicle.fixed_tiered_rules.length <= 1"
              >
                <el-icon><Delete /></el-icon>
              </el-button>
            </div>
            <div v-if="hasTierOverlap(vehicle.fixed_tiered_rules)" class="tier-validation-error">
              <el-text type="danger" size="small">
                <el-icon><Warning /></el-icon>
                重量区间存在重叠，请检查设置
              </el-text>
            </div>
            <el-button
              type="primary"
              link
              size="small"
              @click="addFixedTier(vehicle.fixed_tiered_rules)"
            >
              <el-icon><Plus /></el-icon>
              添加阶梯
            </el-button>
          </div>

          <!-- 示例计算 -->
          <div class="calc-example">
            <el-text type="info" size="small">
              示例：{{ getFixedTierExample(vehicle.fixed_tiered_rules) }}
            </el-text>
          </div>
        </div>

        <!-- 固定价格配置 -->
        <div v-else class="pricing-config">
          <div class="flat-price-config">
            <span class="label">固定价格：</span>
            <el-input-number
              v-model="vehicle.flat_price"
              :min="0"
              :precision="2"
              :controls="false"
              style="width: 150px"
            />
            <span class="unit">元/单</span>
          </div>
        </div>
      </div>

      <el-empty v-if="modelValue.length === 0" description="请添加车型配置" />
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { Plus, Delete, Warning } from '@element-plus/icons-vue'

const props = defineProps({
  modelValue: {
    type: Array,
    default: () => []
  },
  vehicleTypes: {
    type: Array,
    default: () => []
  }
})

const emit = defineEmits(['update:modelValue', 'change'])

// 获取可用的车型（排除其他已选择的，但保留当前编辑的）
const availableVehicleTypes = (currentIndex) => {
  const currentVehicle = props.modelValue[currentIndex]
  const selectedIds = props.modelValue
    .map((v, index) => index !== currentIndex ? v.vehicle_type_id : null)
    .filter(id => id !== null)
  
  // 显示所有车型：未选择的 + 当前编辑的
  return props.vehicleTypes.filter(type => 
    !selectedIds.includes(type.id) || type.id === currentVehicle?.vehicle_type_id
  )
}

// 处理车型选择变化 - 不再存储车型名称，只存储ID
const handleVehicleChange = (val, vehicle) => {
  // 只更新 vehicle_type_id，名称通过动态查询获取
  vehicle.vehicle_type_id = val
}

// 添加车型配置 - 规范化：只存储车型ID，不存储名称
const addVehiclePrice = () => {
  const newVehicle = {
    vehicle_type_id: null,
    // 移除 vehicle_type_name 字段，名称通过动态查询获取
    pricing_type: 'tiered',
    tiered_rules: [
      { min: 0, max: 2000, price: 150 }
    ],
    fixed_tiered_rules: [
      { min: 0, max: 5000, price: 500 }
    ],
    flat_price: 0
  }
  emit('update:modelValue', [...props.modelValue, newVehicle])
  emit('change', [...props.modelValue, newVehicle])
}

// 移除车型配置
const removeVehicle = (index) => {
  const newList = [...props.modelValue]
  newList.splice(index, 1)
  emit('update:modelValue', newList)
  emit('change', newList)
}

// 添加阶梯
const addTier = (tieredRules) => {
  const lastTier = tieredRules[tieredRules.length - 1]
  const newMin = lastTier.max || 0
  tieredRules.push({
    min: newMin,
    max: 0,
    price: lastTier.price
  })
}

// 移除阶梯
const removeTier = (tieredRules, index) => {
  tieredRules.splice(index, 1)
  // 重新计算min值
  recalcTierMins(tieredRules)
}

// 处理最大值变化
const handleMaxChange = (val, tieredRules, index) => {
  // 更新下一个阶梯的min值
  if (index < tieredRules.length - 1) {
    tieredRules[index + 1].min = val || 0
  }
  // 重新计算所有min值
  recalcTierMins(tieredRules)
}

// 重新计算阶梯的min值
const recalcTierMins = (tieredRules) => {
  for (let i = 1; i < tieredRules.length; i++) {
    const prevMax = tieredRules[i - 1].max
    tieredRules[i].min = prevMax || 0
  }
}

// 获取阶梯示例
const getTierExample = (tieredRules) => {
  if (!tieredRules || tieredRules.length === 0) return ''

  const examples = tieredRules.map(tier => {
    const maxText = tier.max === 0 || tier.max === null ? '以上' : `${tier.max}kg以下`
    return `${tier.min}kg-${maxText}: ${tier.price}元/1000kg`
  })

  return examples.join('；')
}

// ========== 固定价格阶梯计费相关函数 ==========

// 添加固定价格阶梯
const addFixedTier = (fixedTieredRules) => {
  const lastTier = fixedTieredRules[fixedTieredRules.length - 1]
  const newMin = lastTier?.max || 0
  fixedTieredRules.push({
    min: newMin,
    max: 0,
    price: lastTier?.price || 500
  })
}

// 移除固定价格阶梯
const removeFixedTier = (fixedTieredRules, index) => {
  fixedTieredRules.splice(index, 1)
  // 重新计算min值
  recalcFixedTierMins(fixedTieredRules)
}

// 处理固定价格阶梯最大值变化
const handleFixedTierMaxChange = (val, fixedTieredRules, index) => {
  // 更新下一个阶梯的min值
  if (index < fixedTieredRules.length - 1) {
    fixedTieredRules[index + 1].min = val || 0
  }
  // 重新计算所有min值
  recalcFixedTierMins(fixedTieredRules)
}

// 重新计算固定价格阶梯的min值
const recalcFixedTierMins = (fixedTieredRules) => {
  for (let i = 1; i < fixedTieredRules.length; i++) {
    const prevMax = fixedTieredRules[i - 1].max
    fixedTieredRules[i].min = prevMax || 0
  }
}

// 检查阶梯区间是否重叠
const hasTierOverlap = (fixedTieredRules) => {
  if (!fixedTieredRules || fixedTieredRules.length < 2) return false

  // 按min排序
  const sorted = [...fixedTieredRules].sort((a, b) => a.min - b.min)

  for (let i = 0; i < sorted.length - 1; i++) {
    const current = sorted[i]
    const next = sorted[i + 1]

    // 当前区间有上限且与下一个区间重叠
    if (current.max > 0 && current.max > next.min) {
      return true
    }
  }
  return false
}

// 获取固定价格阶梯示例
const getFixedTierExample = (fixedTieredRules) => {
  if (!fixedTieredRules || fixedTieredRules.length === 0) return ''

  const examples = fixedTieredRules.map(tier => {
    const maxText = tier.max === 0 || tier.max === null ? '以上' : `${tier.max}kg(含)`
    return `${tier.min}kg-${maxText}: 固定${tier.price}元`
  })

  return examples.join('；')
}
</script>

<style scoped>
.vehicle-price-config {
  padding: 16px;
  background: #f5f7fa;
  border-radius: 4px;
}

.config-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.header-title {
  font-weight: 600;
  color: #303133;
}

.vehicle-list {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.vehicle-item {
  background: #fff;
  border: 1px solid #e4e7ed;
  border-radius: 4px;
  padding: 16px;
}

.vehicle-header {
  display: flex;
  align-items: center;
  gap: 16px;
  margin-bottom: 16px;
}

.pricing-config {
  padding-left: 16px;
  border-left: 3px solid #409eff;
}

.tier-rules {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.tier-header {
  display: grid;
  grid-template-columns: 240px 140px 60px;
  gap: 16px;
  padding: 8px 0;
  font-weight: 600;
  color: #606266;
  border-bottom: 1px solid #e4e7ed;
}

.tier-row {
  display: grid;
  grid-template-columns: 240px 140px 60px;
  gap: 16px;
  align-items: center;
}

.tier-range {
  display: flex;
  align-items: center;
  gap: 8px;
}

.range-separator {
  color: #909399;
}

.calc-example {
  margin-top: 12px;
  padding: 8px;
  background: #ecf5ff;
  border-radius: 4px;
}

.flat-price-config {
  display: flex;
  align-items: center;
  gap: 12px;
}

.flat-price-config .label {
  color: #606266;
}

.flat-price-config .unit {
  color: #909399;
}

.tier-error {
  background: #fef0f0;
  border-radius: 4px;
  padding: 4px;
}

.tier-validation-error {
  margin: 8px 0;
  padding: 8px;
  background: #fef0f0;
  border: 1px solid #fde2e2;
  border-radius: 4px;
  display: flex;
  align-items: center;
  gap: 4px;
}
</style>
