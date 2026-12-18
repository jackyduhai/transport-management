// 运费规则管理组合式函数 - 数据规范化版本（移除车型名称冗余存储）
import { ref, computed } from 'vue'
import { ElMessage } from 'element-plus'
import axios from 'axios'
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
  const stored = localStorage.getItem('freightRules_v3')
  if (stored) {
    return JSON.parse(stored)
  }
  // 兼容旧数据 v2
  const oldStored = localStorage.getItem('freightRules_v2')
  if (oldStored) {
    const oldRules = JSON.parse(oldStored)
    // 迁移旧数据到新格式（移除冗余的车型名称）
    const migratedRules = migrateOldRulesToNormalized(oldRules)
    localStorage.setItem('freightRules_v3', JSON.stringify(migratedRules))
    return migratedRules
  }
  // 兼容旧数据 v1
  const v1Stored = localStorage.getItem('freightRules')
  if (v1Stored) {
    const oldRules = JSON.parse(v1Stored)
    const migratedRules = migrateOldRulesToNormalized(oldRules)
    localStorage.setItem('freightRules_v3', JSON.stringify(migratedRules))
    return migratedRules
  }
  return []
}

// 迁移旧规则数据到规范化格式（移除车型名称冗余存储）
const migrateOldRulesToNormalized = (oldRules) => {
  return oldRules.map(rule => {
    // 规范化 vehicle_prices，移除 vehicle_type_name
    const normalizedVehiclePrices = (rule.vehicle_prices || []).map(vp => ({
      vehicle_type_id: vp.vehicle_type_id,
      // 不再存储 vehicle_type_name，改为动态查询
      pricing_type: vp.pricing_type || 'tiered',
      tiered_rules: vp.tiered_rules || [],
      fixed_tiered_rules: vp.fixed_tiered_rules || [],
      flat_price: vp.flat_price || 0
    }))

    return {
      id: rule.id,
      rule_name: rule.rule_name || '未命名规则',
      // 移除 rule_code 冗余字段
      region_codes: rule.region_codes || [],
      region_names: rule.region_names || [],
      // 规范化的车型价格配置（只存ID，不存名称）
      vehicle_prices: normalizedVehiclePrices,
      is_active: rule.is_active !== false,
      remark: rule.remark || '',
      created_at: rule.created_at || new Date().toISOString(),
      updated_at: rule.updated_at || new Date().toISOString()
    }
  })
}

// 保存运费规则到 localStorage
const saveFreightRulesToStorage = (rules) => {
  localStorage.setItem('freightRules_v3', JSON.stringify(rules))
}

// 获取区域映射表（用于冲突检测）
const getRegionRuleMap = () => {
  const stored = localStorage.getItem('regionRuleMap_v3')
  if (stored) {
    return JSON.parse(stored)
  }
  return {}
}

// 保存区域映射表
const saveRegionRuleMap = (map) => {
  localStorage.setItem('regionRuleMap_v3', JSON.stringify(map))
}

// 运费规则管理组合式函数
export function useFreightRules() {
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

  // 保存规则到后端 API
  const saveRuleToBackend = async (rule) => {
    try {
      // 将前端的规则格式转换为后端格式
      // 前端：一个规则包含多个区域和多个车型价格
      // 后端：每个区域+车型组合是一个独立的规则
      
      const regionCodes = rule.region_codes || []
      const regionNames = rule.region_names || []
      const vehiclePrices = rule.vehicle_prices || []
      
      // 为每个区域和车型组合创建后端规则
      for (let i = 0; i < regionCodes.length; i++) {
        const regionCode = regionCodes[i]
        const regionName = regionNames[i] || regionCode
        
        // 确定区域级别
        let regionLevel = 'district'
        if (regionCode.endsWith('0000')) {
          regionLevel = 'province'
        } else if (regionCode.endsWith('00')) {
          regionLevel = 'city'
        }
        
        for (const vehiclePrice of vehiclePrices) {
          // 计算价格（取阶梯价格的第一个价格或固定价格）
          let price = 0
          // 前端 pricing_type: 'tiered' | 'fixed_price' | 'flat_price'
          // 后端 pricing_type: 'unit_price' | 'fixed_price'
          let frontendPricingType = vehiclePrice.pricing_type || 'tiered'
          let backendPricingType = 'unit_price' // 默认为单价
          
          if (frontendPricingType === 'tiered' && vehiclePrice.tiered_rules?.length > 0) {
            // 阶梯单价 - 取第一个阶梯的价格作为基准
            price = vehiclePrice.tiered_rules[0].price || 0
            backendPricingType = 'unit_price'
          } else if (frontendPricingType === 'fixed_price' && vehiclePrice.fixed_tiered_rules?.length > 0) {
            // 阶梯固定价 - 取第一个阶梯的价格
            price = vehiclePrice.fixed_tiered_rules[0].price || 0
            backendPricingType = 'fixed_price'
          } else if (frontendPricingType === 'flat_price' || vehiclePrice.flat_price) {
            // 固定价格
            price = vehiclePrice.flat_price || 0
            backendPricingType = 'fixed_price'
          }
          
          const backendRule = {
            region_code: regionCode,
            region_name: regionName,
            region_level: regionLevel,
            vehicle_type_id: vehiclePrice.vehicle_type_id,
            pricing_type: backendPricingType,
            price: price,
            currency: 'CNY',
            is_active: rule.is_active !== false
          }
          
          console.log('Saving backend rule:', backendRule)
          
          // 调用后端 API 保存规则
          const response = await axios.post('/api/freight-rules', backendRule)
          console.log('Backend response:', response.data)
        }
      }
      
      return true
    } catch (error) {
      console.error('Failed to save rule to backend:', error)
      // 后端保存失败，但前端 localStorage 已经保存成功
      // 显示警告但返回 true，让流程继续
      if (error.response && error.response.status === 500) {
        console.warn('Backend database error, but frontend saved successfully')
        ElMessage.warning('后端数据库暂时不可用，规则已保存到本地。运费计算功能可能受限。')
        return true
      }
      if (error.response) {
        const errorMsg = error.response.data?.message || error.response.statusText
        console.error('Server error:', error.response.data)
        ElMessage.error(`保存失败: ${errorMsg}`)
      } else if (error.request) {
        ElMessage.error('保存失败: 无法连接到服务器')
      } else {
        ElMessage.error(`保存失败: ${error.message}`)
      }
      return false
    }
  }

  // 保存规则
  const saveRule = async (rule) => {
    // 规范化规则数据 - 移除冗余的车型名称
    const normalizedRule = {
      ...rule,
      vehicle_prices: (rule.vehicle_prices || []).map(vp => ({
        vehicle_type_id: vp.vehicle_type_id,
        pricing_type: vp.pricing_type || 'tiered',
        tiered_rules: vp.tiered_rules || [],
        fixed_tiered_rules: vp.fixed_tiered_rules || [],
        flat_price: vp.flat_price || 0
        // 注意：不存储 vehicle_type_name
      }))
    }

    // 先同步到后端
    const backendSuccess = await saveRuleToBackend(normalizedRule)
    if (!backendSuccess) {
      return false
    }

    // 如果 rule.id 为 null 或 undefined，一定是新规则
    if (!normalizedRule.id) {
      const newRule = {
        ...normalizedRule,
        id: generateRuleId(),
        created_at: new Date().toISOString(),
        updated_at: new Date().toISOString()
      }
      rules.value = [...rules.value, newRule]
      saveFreightRulesToStorage(rules.value)
      updateRegionRuleMap()
      emit('freight-rule:added', newRule)
      return true
    }

    // 有 id 的规则，检查是否已存在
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
      emit('freight-rule:deleted', { id: ruleId, rule })
      return true
    }
    return false
  }

  // 更新区域映射表
  const updateRegionRuleMap = () => {
    const map = {}
    rules.value.forEach(rule => {
      if (rule.region_codes && Array.isArray(rule.region_codes)) {
        (rule.vehicle_prices || []).forEach(vehiclePrice => {
          const vehicleTypeId = vehiclePrice.vehicle_type_id
          if (!map[vehicleTypeId]) {
            map[vehicleTypeId] = {}
          }
          rule.region_codes.forEach(code => {
            if (code) {
              map[vehicleTypeId][code] = {
                rule_id: rule.id,
                rule_name: rule.rule_name
              }
            }
          })
        })
      }
    })
    saveRegionRuleMap(map)
  }

  // 检查区域冲突
  const checkRegionConflict = (regionCodes, currentRuleId, vehicleTypeIds) => {
    const conflicts = []
    const map = getRegionRuleMap()
    const currentRuleIds = new Set(Array.isArray(currentRuleId) ? currentRuleId : [currentRuleId])

    regionCodes.forEach(code => {
      vehicleTypeIds.forEach(vehicleTypeId => {
        const ruleInfo = map[vehicleTypeId]?.[code]
        if (ruleInfo && !currentRuleIds.has(ruleInfo.rule_id)) {
          conflicts.push({
            region_code: code,
            rule_id: ruleInfo.rule_id,
            rule_name: ruleInfo.rule_name,
            vehicle_type_id: vehicleTypeId
          })
        }
      })
    })

    return conflicts
  }

  // 计算运费 - 动态查询车型名称
  const calculateFreight = (weight, vehicleTypeId, regionCode) => {
    if (!weight || !vehicleTypeId || !regionCode) {
      return { price: 0, rule: null, vehicleTypeName: '' }
    }

    // 查找匹配的规则
    const matchedRule = rules.value.find(rule => {
      if (!rule.is_active) return false
      if (!rule.region_codes || !rule.region_codes.includes(regionCode)) return false
      
      const hasVehicleType = rule.vehicle_prices?.some(
        vp => vp.vehicle_type_id?.toString() === vehicleTypeId?.toString()
      )
      return hasVehicleType
    })

    if (!matchedRule) {
      return { price: 0, rule: null, vehicleTypeName: getVehicleTypeNameById(vehicleTypeId) }
    }

    const vehiclePrice = matchedRule.vehicle_prices.find(
      vp => vp.vehicle_type_id?.toString() === vehicleTypeId?.toString()
    )

    if (!vehiclePrice) {
      return { price: 0, rule: null, vehicleTypeName: getVehicleTypeNameById(vehicleTypeId) }
    }

    let price = 0
    let matchedTier = null

    switch (vehiclePrice.pricing_type) {
      case 'tiered':
        // 阶梯计价：价格 * (重量 / 1000)
        matchedTier = vehiclePrice.tiered_rules?.find(tier => {
          const min = tier.min || 0
          const max = tier.max || Infinity
          return weight >= min && weight <= max
        })
        if (matchedTier) {
          price = matchedTier.price * (weight / 1000)
        }
        break

      case 'fixed_tiered':
        // 固定阶梯价
        matchedTier = calculateFixedTierPrice(weight, vehiclePrice.fixed_tiered_rules)
        if (matchedTier) {
          price = matchedTier.price
        }
        break

      case 'flat':
      default:
        // 统一价
        price = vehiclePrice.flat_price || 0
        break
    }

    return {
      price: Math.round(price * 100) / 100,
      rule: matchedRule,
      tier: matchedTier,
      vehicleTypeName: getVehicleTypeNameById(vehicleTypeId)
    }
  }

  // 获取规则中的车型名称（动态查询）
  const getRuleVehicleTypeNames = (rule) => {
    if (!rule?.vehicle_prices) return []
    return rule.vehicle_prices.map(vp => ({
      id: vp.vehicle_type_id,
      name: getVehicleTypeNameById(vp.vehicle_type_id),
      pricing_type: vp.pricing_type
    }))
  }

  // 监听车型名称变更事件，触发规则更新事件
  on(VEHICLE_EVENTS.NAME_CHANGED, ({ id, newName }) => {
    // 触发运费规则更新事件，通知组件刷新
    const affectedRules = rules.value.filter(rule =>
      rule.vehicle_prices?.some(vp => vp.vehicle_type_id?.toString() === id?.toString())
    )
    affectedRules.forEach(rule => {
      emit('freight-rule:updated', rule)
    })
  })

  return {
    rules,
    loading,
    loadRules,
    saveRule,
    deleteRule,
    checkRegionConflict,
    calculateFreight,
    getRuleVehicleTypeNames,
    updateRegionRuleMap
  }
}

// 检查并应用待生效的价格变更
export function checkAndApplyPendingChanges() {
  const stored = localStorage.getItem('freightRules_v3')
  if (!stored) return

  let allRules = JSON.parse(stored)
  const now = new Date()
  let hasChanges = false

  allRules = allRules.map(rule => {
    if (!rule.pending_changes || rule.pending_changes.length === 0) {
      return rule
    }

    // 检查是否有已生效的变更
    const changesToApply = rule.pending_changes.filter(
      change => new Date(change.effective_date) <= now
    )

    if (changesToApply.length === 0) {
      return rule
    }

    hasChanges = true
    let updatedVehiclePrices = [...(rule.vehicle_prices || [])]

    // 应用所有已生效的变更
    changesToApply.forEach(change => {
      updatedVehiclePrices = updatedVehiclePrices.map(vp => {
        if (change.type === 'discount') {
          // 应用折扣
          const updatedTieredRules = (vp.tiered_rules || []).map(tier => ({
            ...tier,
            price: Math.round(tier.price * change.value * 100) / 100
          }))
          const updatedFixedTieredRules = (vp.fixed_tiered_rules || []).map(tier => ({
            ...tier,
            price: Math.round(tier.price * change.value * 100) / 100
          }))

          return {
            ...vp,
            tiered_rules: updatedTieredRules,
            fixed_tiered_rules: updatedFixedTieredRules,
            flat_price: Math.round(vp.flat_price * change.value * 100) / 100
          }
        } else if (change.type === 'price_adjustment') {
          // 应用价格调整
          const updatedTieredRules = (vp.tiered_rules || []).map(tier => {
            let newPrice = tier.price
            if (change.adjustment_type === 'percentage') {
              newPrice = tier.price * (1 + change.value / 100)
            } else {
              newPrice = tier.price + change.value
            }
            return {
              ...tier,
              price: Math.max(0, Math.round(newPrice * 100) / 100)
            }
          })
          const updatedFixedTieredRules = (vp.fixed_tiered_rules || []).map(tier => {
            let newPrice = tier.price
            if (change.adjustment_type === 'percentage') {
              newPrice = tier.price * (1 + change.value / 100)
            } else {
              newPrice = tier.price + change.value
            }
            return {
              ...tier,
              price: Math.max(0, Math.round(newPrice * 100) / 100)
            }
          })

          let newFlatPrice = vp.flat_price || 0
          if (change.adjustment_type === 'percentage') {
            newFlatPrice = newFlatPrice * (1 + change.value / 100)
          } else {
            newFlatPrice = newFlatPrice + change.value
          }

          return {
            ...vp,
            tiered_rules: updatedTieredRules,
            fixed_tiered_rules: updatedFixedTieredRules,
            flat_price: Math.max(0, Math.round(newFlatPrice * 100) / 100)
          }
        }
        return vp
      })
    })

    // 移除已应用的变更
    const remainingChanges = rule.pending_changes.filter(
      change => new Date(change.effective_date) > now
    )

    return {
      ...rule,
      vehicle_prices: updatedVehiclePrices,
      pending_changes: remainingChanges,
      updated_at: now.toISOString()
    }
  })

  if (hasChanges) {
    localStorage.setItem('freightRules_v3', JSON.stringify(allRules))
    console.log('已自动应用待生效的价格变更')
  }
}

// 启动定时检查（每5分钟检查一次）
export function startPendingChangesChecker() {
  // 立即检查一次
  checkAndApplyPendingChanges()

  // 每5分钟检查一次
  setInterval(() => {
    checkAndApplyPendingChanges()
  }, 5 * 60 * 1000)
}

export default useFreightRules
