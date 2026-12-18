// 运费规则管理组合式函数
import { ref, computed } from 'vue'
import { ElMessage } from 'element-plus'

/**
 * 计算固定价格阶梯运费
 * @param {number} weight - 实际重量(kg)
 * @param {Array} fixedTieredRules - 固定价格阶梯规则数组 [{min, max, price}]
 * @returns {Object|null} - 匹配的阶梯规则
 */
const calculateFixedTierPrice = (weight, fixedTieredRules) => {
  if (!fixedTieredRules || fixedTieredRules.length === 0) return null
  if (weight <= 0) return fixedTieredRules[0]

  // 按min排序
  const sortedRules = [...fixedTieredRules].sort((a, b) => a.min - b.min)

  for (let i = 0; i < sortedRules.length; i++) {
    const rule = sortedRules[i]
    const minWeight = rule.min || 0
    const maxWeight = rule.max

    // 最后一项或数值在当前阶梯范围内
    if (i === sortedRules.length - 1) {
      // 最后一项：大于等于最小值即可（或者max为0表示无上限）
      if (maxWeight === 0 || weight >= minWeight) {
        return rule
      }
    } else {
      // 非最后一项：在范围内 (min, max]
      if (weight > minWeight && weight <= maxWeight) {
        return rule
      }
    }
  }

  // 默认返回第一个阶梯
  return sortedRules[0]
}

// 从 localStorage 获取运费规则
const getFreightRulesFromStorage = () => {
  const stored = localStorage.getItem('freightRules_v2')
  if (stored) {
    return JSON.parse(stored)
  }
  // 兼容旧数据
  const oldStored = localStorage.getItem('freightRules')
  if (oldStored) {
    const oldRules = JSON.parse(oldStored)
    // 迁移旧数据到新格式
    const migratedRules = migrateOldRules(oldRules)
    localStorage.setItem('freightRules_v2', JSON.stringify(migratedRules))
    return migratedRules
  }
  return []
}

// 迁移旧规则数据到新格式
const migrateOldRules = (oldRules) => {
  return oldRules.map(rule => {
    // 如果已经是新格式，直接返回
    if (rule.vehicle_prices && Array.isArray(rule.vehicle_prices)) {
      return rule
    }
    
    // 转换为新格式
    return {
      id: rule.id,
      rule_name: rule.rule_name || '未命名规则',
      rule_code: rule.rule_code || `RULE_${rule.id}`,
      // 区域代码统一为区县级别
      region_codes: rule.region_codes || (rule.region_code ? [rule.region_code] : []),
      region_names: rule.region_names || (rule.region_name ? [rule.region_name] : []),
      // 车型价格配置
      vehicle_prices: [{
        vehicle_type_id: rule.vehicle_type_id,
        vehicle_type_name: rule.vehicle_type_name,
        pricing_type: rule.pricing_type === 'tiered_price' ? 'tiered' : 'flat',
        tiered_rules: rule.tier_rules || rule.tiered_rules || [],
        flat_price: rule.price || 0
      }],
      is_active: rule.is_active !== false,
      remark: rule.remark || '',
      created_at: rule.created_at || new Date().toISOString(),
      updated_at: rule.updated_at || new Date().toISOString()
    }
  })
}

// 保存运费规则到 localStorage
const saveFreightRulesToStorage = (rules) => {
  localStorage.setItem('freightRules_v2', JSON.stringify(rules))
}

// 获取区域映射表（用于冲突检测）- 新格式：按车型存储区域映射
const getRegionRuleMap = () => {
  const stored = localStorage.getItem('regionRuleMap_v2')
  if (stored) {
    return JSON.parse(stored)
  }
  // 兼容旧数据
  const oldStored = localStorage.getItem('regionRuleMap')
  if (oldStored) {
    localStorage.removeItem('regionRuleMap')
  }
  return {}
}

// 保存区域映射表
const saveRegionRuleMap = (map) => {
  localStorage.setItem('regionRuleMap_v2', JSON.stringify(map))
}

export function useFreightRules() {
  const rules = ref([])
  const loading = ref(false)
  
  // 加载规则列表
  const loadRules = () => {
    loading.value = true
    try {
      rules.value = getFreightRulesFromStorage()
    } finally {
      loading.value = false
    }
  }
  
  // 生成唯一ID
  const generateRuleId = () => {
    return 'RULE_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
  }

  // 保存规则
  const saveRule = (rule) => {
    // 如果 rule.id 为 null 或 undefined，一定是新规则
    if (!rule.id) {
      // 新规则生成唯一ID
      const newRule = {
        ...rule,
        id: generateRuleId(),
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString()
      }
      rules.value = [...rules.value, newRule]
      saveFreightRulesToStorage(rules.value)
      updateRegionRuleMap()
      return true
    }

    // 有 id 的规则，检查是否已存在
    const existingIndex = rules.value.findIndex(r => r.id === rule.id)
    if (existingIndex >= 0) {
      // 更新现有规则 - 创建新数组以触发响应式
      const updatedRule = {
        ...rule,
        updated_at: new Date().toISOString()
      }
      rules.value = [
        ...rules.value.slice(0, existingIndex),
        updatedRule,
        ...rules.value.slice(existingIndex + 1)
      ]
    } else {
      // 新规则（有id但在列表中找不到）
      const newRule = {
        ...rule,
        created_at: rule.created_at || new Date().toISOString(),
        updated_at: new Date().toISOString()
      }
      rules.value = [...rules.value, newRule]
    }
    saveFreightRulesToStorage(rules.value)
    updateRegionRuleMap()
    return true
  }
  
  // 删除规则
  const deleteRule = (ruleId) => {
    const rule = rules.value.find(r => r.id === ruleId)
    if (rule) {
      rules.value = rules.value.filter(r => r.id !== ruleId)
      saveFreightRulesToStorage(rules.value)
      updateRegionRuleMap()
      return true
    }
    return false
  }
  
  // 更新区域映射表（用于冲突检测）- 按车型存储区域占用情况
  // 结构: { vehicleTypeId: { regionCode: { rule_id, rule_name } } }
  const updateRegionRuleMap = () => {
    const map = {}
    rules.value.forEach(rule => {
      if (rule.region_codes && Array.isArray(rule.region_codes)) {
        // 为每个车型创建独立的映射
        (rule.vehicle_prices || []).forEach(vehiclePrice => {
          const vehicleTypeId = vehiclePrice.vehicle_type_id
          if (!map[vehicleTypeId]) {
            map[vehicleTypeId] = {}
          }
          rule.region_codes.forEach(code => {
            map[vehicleTypeId][code] = {
              rule_id: rule.id,
              rule_name: rule.rule_name
            }
          })
        })
      }
    })
    saveRegionRuleMap(map)
  }

  // 检查区域冲突 - 同一车型下区域不能重复，不同车型可以重复
  // vehicleTypeIds: 当前规则使用的车型ID数组
  const checkRegionConflict = (regionCodes, excludeRuleId = null, vehicleTypeIds = []) => {
    const map = getRegionRuleMap()
    const conflicts = []

    // 检查每个区域在每个车型下的冲突
    regionCodes.forEach(code => {
      vehicleTypeIds.forEach(vehicleTypeId => {
        const vehicleMap = map[vehicleTypeId]
        if (vehicleMap && vehicleMap[code]) {
          const conflict = vehicleMap[code]
          // 排除当前编辑的规则
          if (conflict.rule_id !== excludeRuleId) {
            conflicts.push({
              region_code: code,
              vehicle_type_id: vehicleTypeId,
              rule_id: conflict.rule_id,
              rule_name: conflict.rule_name
            })
          }
        }
      })
    })

    return conflicts
  }
  
  // 计算运费
  const calculateFreight = (weight, districtCode, vehicleTypeId) => {
    // 查找包含该区县的规则
    const rule = rules.value.find(r => 
      r.region_codes && r.region_codes.includes(districtCode)
    )
    
    if (!rule) {
      return { amount: 0, rule: null, error: '未找到适用的运费规则' }
    }
    
    // 查找车型价格配置
    const vehiclePrice = rule.vehicle_prices?.find(
      v => v.vehicle_type_id === vehicleTypeId
    )
    
    if (!vehiclePrice) {
      return { amount: 0, rule: null, error: '该车型未配置价格' }
    }
    
    // 根据计费方式计算
    if (vehiclePrice.pricing_type === 'flat') {
      // 固定价格
      return {
        amount: vehiclePrice.flat_price || 0,
        rule: rule,
        vehicle_price: vehiclePrice,
        pricing_type: 'flat'
      }
    } else if (vehiclePrice.pricing_type === 'fixed_tiered') {
      // 固定价格阶梯计费
      const fixedTier = calculateFixedTierPrice(weight, vehiclePrice.fixed_tiered_rules)

      if (!fixedTier) {
        return { amount: 0, rule: null, error: '未找到适用的阶梯价格' }
      }

      return {
        amount: fixedTier.price,
        rule: rule,
        vehicle_price: vehiclePrice,
        tier: fixedTier,
        pricing_type: 'fixed_tiered'
      }
    } else {
      // 阶梯单价计费（tiered）
      const tier = vehiclePrice.tiered_rules?.find(t =>
        t.max === 0 || weight <= t.max
      )

      if (!tier) {
        return { amount: 0, rule: null, error: '未找到适用的阶梯价格' }
      }

      const amount = (weight / 1000) * tier.price
      return {
        amount: Math.round(amount * 100) / 100,
        rule: rule,
        vehicle_price: vehiclePrice,
        tier: tier,
        pricing_type: 'tiered'
      }
    }
  }
  
  // 获取规则适用的所有车型
  const getRuleVehicleTypes = (rule) => {
    return rule.vehicle_prices?.map(v => ({
      id: v.vehicle_type_id,
      name: v.vehicle_type_name
    })) || []
  }
  
  // 初始化加载
  loadRules()
  updateRegionRuleMap()
  
  return {
    rules,
    loading,
    loadRules,
    saveRule,
    deleteRule,
    checkRegionConflict,
    calculateFreight,
    getRuleVehicleTypes
  }
}
