// 运费规则管理组合式函数 - V4版本（车型→区域→计费规则→价格）
import { ref, computed } from 'vue'
import { ElMessage } from 'element-plus'
import { useEventBus, VEHICLE_EVENTS } from './useEventBus.js'
import { getVehicleTypeNameById, getVehicleTypeById } from './useVehicleTypes.js'

/**
 * 计算固定价格阶梯运费
 * @param {number} weight - 实际重量(kg)
 * @param {Array} fixedTieredRules - 固定价格阶梯规则数组 [{min, max, price}]
 * @returns {Object|null} - 匹配的阶梯规则
 */
const calculateFixedTierPrice = (weight, fixedTieredRules) => {
  if (!fixedTieredRules || fixedTieredRules.length === 0) return null
  if (weight <= 0) return fixedTieredRules[0]

  const sortedRules = [...fixedTieredRules].sort((a, b) => a.min - b.min)

  for (let i = 0; i < sortedRules.length; i++) {
    const rule = sortedRules[i]
    const minWeight = rule.min || 0
    const maxWeight = rule.max

    if (i === sortedRules.length - 1) {
      if (maxWeight === 0 || weight >= minWeight) {
        return rule
      }
    } else {
      if (weight > minWeight && weight <= maxWeight) {
        return rule
      }
    }
  }

  return sortedRules[0]
}

// 从 localStorage 获取运费规则 (V4格式)
const getFreightRulesFromStorage = () => {
  const stored = localStorage.getItem('freightRules_v4')
  if (stored) {
    return JSON.parse(stored)
  }
  
  // 尝试从v3迁移
  const v3Stored = localStorage.getItem('freightRules_v3')
  if (v3Stored) {
    const v3Rules = JSON.parse(v3Stored)
    const migratedRules = migrateV3ToV4(v3Rules)
    localStorage.setItem('freightRules_v4', JSON.stringify(migratedRules))
    return migratedRules
  }
  
  return []
}

// 从V3迁移到V4
const migrateV3ToV4 = (v3Rules) => {
  // V3: 一个规则包含多个车型，每个车型有独立的计费配置
  // V4: 一个规则对应一个车型，包含多个区域的配置
  
  const v4Rules = []
  
  v3Rules.forEach(v3Rule => {
    const vehiclePrices = v3Rule.vehicle_prices || []
    
    vehiclePrices.forEach(vp => {
      // 为每个车型创建一个V4规则
      const v4Rule = {
        id: `${v3Rule.id}_${vp.vehicle_type_id}`,
        vehicle_type_id: vp.vehicle_type_id,
        // 区域配置
        region_configs: [{
          region_codes: v3Rule.region_codes || [],
          region_names: v3Rule.region_names || [],
          pricing_type: vp.pricing_type || 'tiered',
          tiered_rules: vp.tiered_rules || [],
          fixed_tiered_rules: vp.fixed_tiered_rules || [],
          flat_price: vp.flat_price || 0
        }],
        is_active: v3Rule.is_active !== false,
        remark: v3Rule.remark || '',
        created_at: v3Rule.created_at || new Date().toISOString(),
        updated_at: v3Rule.updated_at || new Date().toISOString(),
        // 保留待生效变更
        pending_changes: v3Rule.pending_changes || []
      }
      
      v4Rules.push(v4Rule)
    })
  })
  
  // 合并相同车型和相同计费方式的规则
  return mergeSimilarRules(v4Rules)
}

// 合并相似的规则（相同车型、相同计费方式）
const mergeSimilarRules = (rules) => {
  const merged = []
  const grouped = {}
  
  rules.forEach(rule => {
    const key = `${rule.vehicle_type_id}_${rule.is_active}`
    if (!grouped[key]) {
      grouped[key] = []
    }
    grouped[key].push(rule)
  })
  
  Object.values(grouped).forEach(group => {
    if (group.length === 1) {
      merged.push(group[0])
    } else {
      // 合并区域配置
      const baseRule = group[0]
      const allRegionConfigs = group.flatMap(r => r.region_configs || [])
      
      // 按区域代码合并
      const regionMap = {}
      allRegionConfigs.forEach(config => {
        const key = config.region_codes?.join(',') || 'global'
        if (!regionMap[key]) {
          regionMap[key] = config
        }
      })
      
      merged.push({
        ...baseRule,
        region_configs: Object.values(regionMap),
        updated_at: new Date().toISOString()
      })
    }
  })
  
  return merged
}

// 保存运费规则到 localStorage
const saveFreightRulesToStorage = (rules) => {
  localStorage.setItem('freightRules_v4', JSON.stringify(rules))
}

// 运费规则管理组合式函数 (V4)
export function useFreightRulesV4() {
  const rules = ref([])
  const loading = ref(false)
  const { on, emit } = useEventBus()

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
  const saveRule = async (rule) => {
    const normalizedRule = {
      ...rule,
      region_configs: (rule.region_configs || []).map(rc => ({
        name: rc.name || '',
        region_codes: rc.region_codes || [],
        region_names: rc.region_names || [],
        pricing_type: rc.pricing_type || 'tiered',
        tiered_rules: rc.tiered_rules || [],
        fixed_tiered_rules: rc.fixed_tiered_rules || [],
        flat_price: rc.flat_price || 0
      }))
    }

    if (!normalizedRule.id) {
      const newRule = {
        ...normalizedRule,
        id: generateRuleId(),
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString()
      }
      rules.value = [...rules.value, newRule]
      saveFreightRulesToStorage(rules.value)
      emit('freight-rule:added', newRule)
      return true
    }

    const existingIndex = rules.value.findIndex(r => r.id === normalizedRule.id)
    if (existingIndex >= 0) {
      const updatedRule = {
        ...normalizedRule,
        updated_at: new Date().toISOString()
      }
      rules.value = [
        ...rules.value.slice(0, existingIndex),
        updatedRule,
        ...rules.value.slice(existingIndex + 1)
      ]
      emit('freight-rule:updated', updatedRule)
    } else {
      const newRule = {
        ...normalizedRule,
        created_at: normalizedRule.created_at || new Date().toISOString(),
        updated_at: new Date().toISOString()
      }
      rules.value = [...rules.value, newRule]
      emit('freight-rule:added', newRule)
    }
    saveFreightRulesToStorage(rules.value)
    
    return true
  }

  // 删除规则
  const deleteRule = (ruleId) => {
    const rule = rules.value.find(r => r.id === ruleId)
    if (rule) {
      rules.value = rules.value.filter(r => r.id !== ruleId)
      saveFreightRulesToStorage(rules.value)
      emit('freight-rule:deleted', { id: ruleId, rule })
      return true
    }
    return false
  }

  // 检查区域冲突
  const checkRegionConflict = (vehicleTypeId, regionCodes, currentRuleId) => {
    const conflicts = []
    
    rules.value.forEach(rule => {
      if (rule.id === currentRuleId) return
      if (rule.vehicle_type_id !== vehicleTypeId) return
      
      rule.region_configs?.forEach(config => {
        const existingCodes = config.region_codes || []
        const overlap = regionCodes.filter(code => existingCodes.includes(code))
        if (overlap.length > 0) {
          conflicts.push({
            rule_id: rule.id,
            region_codes: overlap
          })
        }
      })
    })
    
    return conflicts
  }

  // 计算运费
  const calculateFreight = (weight, vehicleTypeId, regionCode) => {
    if (!weight || !vehicleTypeId || !regionCode) {
      return { price: 0, rule: null, vehicleTypeName: getVehicleTypeNameById(vehicleTypeId) }
    }

    // 查找匹配的规则
    const matchedRule = rules.value.find(rule => {
      if (!rule.is_active) return false
      if (rule.vehicle_type_id?.toString() !== vehicleTypeId?.toString()) return false
      
      return rule.region_configs?.some(config => 
        config.region_codes?.includes(regionCode)
      )
    })

    if (!matchedRule) {
      return { price: 0, rule: null, vehicleTypeName: getVehicleTypeNameById(vehicleTypeId) }
    }

    // 找到匹配的区域配置
    const regionConfig = matchedRule.region_configs?.find(config =>
      config.region_codes?.includes(regionCode)
    )

    if (!regionConfig) {
      return { price: 0, rule: null, vehicleTypeName: getVehicleTypeNameById(vehicleTypeId) }
    }

    let price = 0
    let matchedTier = null

    switch (regionConfig.pricing_type) {
      case 'tiered':
        matchedTier = regionConfig.tiered_rules?.find(tier => {
          const min = tier.min || 0
          const max = tier.max || Infinity
          return weight >= min && weight <= max
        })
        if (matchedTier) {
          price = matchedTier.price * (weight / 1000)
        }
        break

      case 'fixed_tiered':
        matchedTier = calculateFixedTierPrice(weight, regionConfig.fixed_tiered_rules)
        if (matchedTier) {
          price = matchedTier.price
        }
        break

      case 'flat':
      default:
        price = regionConfig.flat_price || 0
        break
    }

    return {
      price: Math.round(price * 100) / 100,
      rule: matchedRule,
      tier: matchedTier,
      vehicleTypeName: getVehicleTypeNameById(vehicleTypeId)
    }
  }

  // 批量设置折扣
  const batchSetDiscount = (ruleIds, discount, effectiveDate) => {
    let allRules = [...rules.value]
    const discountRate = discount / 100
    
    allRules = allRules.map(rule => {
      if (!ruleIds.includes(rule.id)) return rule
      
      if (effectiveDate && new Date(effectiveDate) > new Date()) {
        if (!rule.pending_changes) rule.pending_changes = []
        rule.pending_changes.push({
          type: 'discount',
          value: discountRate,
          effective_date: effectiveDate,
          created_at: new Date().toISOString()
        })
        return rule
      }
      
      // 立即生效
      const updatedRegionConfigs = rule.region_configs?.map(config => ({
        ...config,
        tiered_rules: config.tiered_rules?.map(tier => ({
          ...tier,
          price: Math.round(tier.price * discountRate * 100) / 100
        })),
        fixed_tiered_rules: config.fixed_tiered_rules?.map(tier => ({
          ...tier,
          price: Math.round(tier.price * discountRate * 100) / 100
        })),
        flat_price: Math.round(config.flat_price * discountRate * 100) / 100
      }))
      
      return {
        ...rule,
        region_configs: updatedRegionConfigs,
        updated_at: new Date().toISOString()
      }
    })
    
    rules.value = allRules
    saveFreightRulesToStorage(allRules)
    return true
  }

  // 批量修改价格
  const batchAdjustPrice = (ruleIds, adjustmentType, value, effectiveDate) => {
    let allRules = [...rules.value]
    
    allRules = allRules.map(rule => {
      if (!ruleIds.includes(rule.id)) return rule
      
      if (effectiveDate && new Date(effectiveDate) > new Date()) {
        if (!rule.pending_changes) rule.pending_changes = []
        rule.pending_changes.push({
          type: 'price_adjustment',
          adjustment_type: adjustmentType,
          value: value,
          effective_date: effectiveDate,
          created_at: new Date().toISOString()
        })
        return rule
      }
      
      // 立即生效
      const updatedRegionConfigs = rule.region_configs?.map(config => {
        const adjustPrice = (price) => {
          let newPrice = price
          if (adjustmentType === 'percentage') {
            newPrice = price * (1 + value / 100)
          } else {
            newPrice = price + value
          }
          return Math.max(0, Math.round(newPrice * 100) / 100)
        }
        
        return {
          ...config,
          tiered_rules: config.tiered_rules?.map(tier => ({
            ...tier,
            price: adjustPrice(tier.price)
          })),
          fixed_tiered_rules: config.fixed_tiered_rules?.map(tier => ({
            ...tier,
            price: adjustPrice(tier.price)
          })),
          flat_price: adjustPrice(config.flat_price)
        }
      })
      
      return {
        ...rule,
        region_configs: updatedRegionConfigs,
        updated_at: new Date().toISOString()
      }
    })
    
    rules.value = allRules
    saveFreightRulesToStorage(allRules)
    return true
  }

  // 检查并应用待生效的价格变更
  const checkAndApplyPendingChanges = () => {
    let allRules = [...rules.value]
    const now = new Date()
    let hasChanges = false

    allRules = allRules.map(rule => {
      if (!rule.pending_changes || rule.pending_changes.length === 0) {
        return rule
      }

      const changesToApply = rule.pending_changes.filter(
        change => new Date(change.effective_date) <= now
      )

      if (changesToApply.length === 0) {
        return rule
      }

      hasChanges = true
      let updatedRegionConfigs = [...(rule.region_configs || [])]

      changesToApply.forEach(change => {
        updatedRegionConfigs = updatedRegionConfigs.map(config => {
          if (change.type === 'discount') {
            return {
              ...config,
              tiered_rules: config.tiered_rules?.map(tier => ({
                ...tier,
                price: Math.round(tier.price * change.value * 100) / 100
              })),
              fixed_tiered_rules: config.fixed_tiered_rules?.map(tier => ({
                ...tier,
                price: Math.round(tier.price * change.value * 100) / 100
              })),
              flat_price: Math.round(config.flat_price * change.value * 100) / 100
            }
          } else if (change.type === 'price_adjustment') {
            const adjustPrice = (price) => {
              let newPrice = price
              if (change.adjustment_type === 'percentage') {
                newPrice = price * (1 + change.value / 100)
              } else {
                newPrice = price + change.value
              }
              return Math.max(0, Math.round(newPrice * 100) / 100)
            }
            
            return {
              ...config,
              tiered_rules: config.tiered_rules?.map(tier => ({
                ...tier,
                price: adjustPrice(tier.price)
              })),
              fixed_tiered_rules: config.fixed_tiered_rules?.map(tier => ({
                ...tier,
                price: adjustPrice(tier.price)
              })),
              flat_price: adjustPrice(config.flat_price)
            }
          }
          return config
        })
      })

      const remainingChanges = rule.pending_changes.filter(
        change => new Date(change.effective_date) > now
      )

      return {
        ...rule,
        region_configs: updatedRegionConfigs,
        pending_changes: remainingChanges,
        updated_at: now.toISOString()
      }
    })

    if (hasChanges) {
      rules.value = allRules
      saveFreightRulesToStorage(allRules)
      console.log('已自动应用待生效的价格变更')
    }
  }

  return {
    rules,
    loading,
    loadRules,
    saveRule,
    deleteRule,
    checkRegionConflict,
    calculateFreight,
    batchSetDiscount,
    batchAdjustPrice,
    checkAndApplyPendingChanges
  }
}

export default useFreightRulesV4
