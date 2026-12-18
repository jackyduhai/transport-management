// 其他费用规则管理组合式函数 - V2版本（费用类型→区域→计费规则→价格）
import { ref, computed } from 'vue'
import { ElMessage } from 'element-plus'

// 计费方式类型
export const PRICING_TYPES = {
  PER_TIME: { value: 'per_time', label: '按次计费', unit: '次' },
  PER_WEIGHT: { value: 'per_weight', label: '按重量计费', unit: 'kg' },
  PER_QUANTITY: { value: 'per_quantity', label: '按数量计费', unit: '件' },
  PER_BATCH: { value: 'per_batch', label: '按批次计费', unit: '批' },
  TIERED: { value: 'tiered', label: '阶梯计费', unit: '阶梯' }
}

// 默认其他费用规则
const getDefaultOtherFeeRules = () => {
  return [
    {
      id: 'FEE_001',
      fee_type_id: 'FEE_001',
      fee_type_name: '装卸费',
      region_configs: [
        {
          name: '默认区域',
          region_codes: [],
          region_names: ['全国'],
          pricing_type: 'per_weight',
          unit_price: 0.10,
          unit: 'kg',
          tiered_rules: []
        }
      ],
      is_active: true,
      sort_order: 1,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString()
    },
    {
      id: 'FEE_002',
      fee_type_id: 'FEE_002',
      fee_type_name: '保险费',
      region_configs: [
        {
          name: '默认区域',
          region_codes: [],
          region_names: ['全国'],
          pricing_type: 'per_time',
          unit_price: 10.00,
          unit: '次',
          tiered_rules: []
        }
      ],
      is_active: true,
      sort_order: 2,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString()
    },
    {
      id: 'FEE_003',
      fee_type_id: 'FEE_003',
      fee_type_name: '送货费',
      region_configs: [
        {
          name: '青岛 诸城 济南 章丘 即墨 东营',
          region_codes: [],
          region_names: ['青岛', '诸城', '济南', '章丘', '即墨', '东营'],
          pricing_type: 'per_time',
          unit_price: 50.00,
          unit: '次',
          tiered_rules: []
        },
        {
          name: '济南',
          region_codes: [],
          region_names: ['济南'],
          pricing_type: 'per_time',
          unit_price: 30.00,
          unit: '次',
          tiered_rules: []
        }
      ],
      is_active: true,
      sort_order: 3,
      created_at: new Date().toISOString(),
      updated_at: new Date().toISOString()
    }
  ]
}

// 从 localStorage 获取其他费用规则 (V2格式)
const getOtherFeeRulesFromStorage = () => {
  const stored = localStorage.getItem('otherFeeRules_v2')
  if (stored) {
    const rules = JSON.parse(stored)
    // 如果存储的规则为空数组，返回默认数据
    if (!rules || rules.length === 0) {
      const defaultRules = getDefaultOtherFeeRules()
      localStorage.setItem('otherFeeRules_v2', JSON.stringify(defaultRules))
      return defaultRules
    }
    return rules
  }
  
  // 尝试从v1迁移
  const v1Stored = localStorage.getItem('otherFeeRules')
  if (v1Stored) {
    const v1Rules = JSON.parse(v1Stored)
    const migratedRules = migrateV1ToV2(v1Rules)
    localStorage.setItem('otherFeeRules_v2', JSON.stringify(migratedRules))
    return migratedRules
  }
  
  // 返回默认数据
  const defaultRules = getDefaultOtherFeeRules()
  localStorage.setItem('otherFeeRules_v2', JSON.stringify(defaultRules))
  return defaultRules
}

// 从V1迁移到V2
const migrateV1ToV2 = (v1Rules) => {
  // V1: 每个费用项独立，包含区域信息
  // V2: 按费用类型分组，每个类型包含多个区域配置
  
  const feeTypeMap = {}
  
  v1Rules.forEach(v1Rule => {
    const feeTypeId = v1Rule.fee_type_id || v1Rule.id
    const feeTypeName = v1Rule.fee_name || v1Rule.fee_type_name
    
    if (!feeTypeMap[feeTypeId]) {
      feeTypeMap[feeTypeId] = {
        id: feeTypeId,
        fee_type_id: feeTypeId,
        fee_type_name: feeTypeName,
        region_configs: [],
        is_active: v1Rule.is_active !== false,
        sort_order: v1Rule.sort_order || 0,
        created_at: v1Rule.created_at || new Date().toISOString(),
        updated_at: v1Rule.updated_at || new Date().toISOString()
      }
    }
    
    // 添加区域配置
    const regionConfig = {
      region_codes: v1Rule.region_codes || (v1Rule.region_code ? [v1Rule.region_code] : []),
      region_names: v1Rule.region_names || (v1Rule.region_name ? [v1Rule.region_name] : []),
      pricing_type: v1Rule.pricing_type || 'per_time',
      unit_price: v1Rule.unit_price || 0,
      unit: v1Rule.unit || '次',
      tiered_rules: v1Rule.tiered_rules || []
    }
    
    feeTypeMap[feeTypeId].region_configs.push(regionConfig)
  })
  
  return Object.values(feeTypeMap)
}

// 保存其他费用规则到 localStorage
const saveOtherFeeRulesToStorage = (rules) => {
  localStorage.setItem('otherFeeRules_v2', JSON.stringify(rules))
}

// 获取计费方式显示文本
export const getPricingTypeText = (pricingType) => {
  const type = Object.values(PRICING_TYPES).find(t => t.value === pricingType)
  return type?.label || pricingType
}

// 获取计费方式单位
export const getPricingTypeUnit = (pricingType) => {
  const type = Object.values(PRICING_TYPES).find(t => t.value === pricingType)
  return type?.unit || ''
}

// 其他费用规则管理组合式函数 (V2)
export function useOtherFeeRulesV2() {
  const rules = ref([])
  const loading = ref(false)

  // 加载规则列表
  const loadRules = () => {
    loading.value = true
    try {
      rules.value = getOtherFeeRulesFromStorage()
    } finally {
      loading.value = false
    }
  }

  // 生成唯一ID
  const generateRuleId = () => {
    return 'FEE_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9)
  }

  // 保存规则
  const saveRule = (rule) => {
    const normalizedRule = {
      ...rule,
      region_configs: (rule.region_configs || []).map(rc => ({
        name: rc.name || '',
        region_codes: rc.region_codes || [],
        region_names: rc.region_names || [],
        pricing_type: rc.pricing_type || 'per_time',
        unit_price: rc.unit_price || 0,
        unit: rc.unit || '次',
        tiered_rules: rc.tiered_rules || []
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
      saveOtherFeeRulesToStorage(rules.value)
      return newRule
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
      saveOtherFeeRulesToStorage(rules.value)
      return updatedRule
    } else {
      const newRule = {
        ...normalizedRule,
        created_at: normalizedRule.created_at || new Date().toISOString(),
        updated_at: new Date().toISOString()
      }
      rules.value = [...rules.value, newRule]
      saveOtherFeeRulesToStorage(rules.value)
      return newRule
    }
  }

  // 删除规则
  const deleteRule = (ruleId) => {
    const rule = rules.value.find(r => r.id === ruleId)
    if (rule) {
      rules.value = rules.value.filter(r => r.id !== ruleId)
      saveOtherFeeRulesToStorage(rules.value)
      return true
    }
    return false
  }

  // 检查区域冲突
  const checkRegionConflict = (feeTypeId, regionCodes, currentRuleId) => {
    const conflicts = []
    
    rules.value.forEach(rule => {
      if (rule.id === currentRuleId) return
      if (rule.fee_type_id !== feeTypeId) return
      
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

  // 计算其他费用
  const calculateFee = (feeTypeId, params) => {
    const { weight, quantity, batch } = params
    
    // 查找匹配的规则
    const matchedRule = rules.value.find(rule => {
      if (!rule.is_active) return false
      return rule.fee_type_id === feeTypeId || rule.id === feeTypeId
    })

    if (!matchedRule) {
      return { price: 0, rule: null }
    }

    // 默认使用第一个区域配置（全局配置）
    const regionConfig = matchedRule.region_configs?.[0]
    if (!regionConfig) {
      return { price: 0, rule: matchedRule }
    }

    let price = 0

    switch (regionConfig.pricing_type) {
      case 'per_time':
        price = regionConfig.unit_price
        break
      case 'per_weight':
        price = (regionConfig.unit_price || 0) * (weight || 0)
        break
      case 'per_quantity':
        price = (regionConfig.unit_price || 0) * (quantity || 0)
        break
      case 'per_batch':
        price = (regionConfig.unit_price || 0) * (batch || 1)
        break
      case 'tiered':
        // 阶梯计费 - 按重量匹配阶梯
        const tier = regionConfig.tiered_rules?.find(t => {
          const min = t.min || 0
          const max = t.max || Infinity
          return (weight || 0) >= min && (weight || 0) <= max
        })
        price = tier?.price || regionConfig.unit_price || 0
        break
      default:
        price = regionConfig.unit_price || 0
    }

    return {
      price: Math.round(price * 100) / 100,
      rule: matchedRule,
      config: regionConfig
    }
  }

  // 批量设置折扣
  const batchSetDiscount = (ruleIds, discount) => {
    let allRules = [...rules.value]
    const discountRate = discount / 100
    
    allRules = allRules.map(rule => {
      if (!ruleIds.includes(rule.id)) return rule
      
      const updatedRegionConfigs = rule.region_configs?.map(config => ({
        ...config,
        unit_price: Math.round(config.unit_price * discountRate * 100) / 100,
        tiered_rules: config.tiered_rules?.map(tier => ({
          ...tier,
          price: Math.round(tier.price * discountRate * 100) / 100
        }))
      }))
      
      return {
        ...rule,
        region_configs: updatedRegionConfigs,
        updated_at: new Date().toISOString()
      }
    })
    
    rules.value = allRules
    saveOtherFeeRulesToStorage(allRules)
    return true
  }

  // 批量修改价格
  const batchAdjustPrice = (ruleIds, adjustmentType, value) => {
    let allRules = [...rules.value]
    
    allRules = allRules.map(rule => {
      if (!ruleIds.includes(rule.id)) return rule
      
      const adjustPrice = (price) => {
        let newPrice = price
        if (adjustmentType === 'percentage') {
          newPrice = price * (1 + value / 100)
        } else {
          newPrice = price + value
        }
        return Math.max(0, Math.round(newPrice * 100) / 100)
      }
      
      const updatedRegionConfigs = rule.region_configs?.map(config => ({
        ...config,
        unit_price: adjustPrice(config.unit_price),
        tiered_rules: config.tiered_rules?.map(tier => ({
          ...tier,
          price: adjustPrice(tier.price)
        }))
      }))
      
      return {
        ...rule,
        region_configs: updatedRegionConfigs,
        updated_at: new Date().toISOString()
      }
    })
    
    rules.value = allRules
    saveOtherFeeRulesToStorage(allRules)
    return true
  }

  return {
    rules,
    loading,
    loadRules,
    saveRule,
    deleteRule,
    checkRegionConflict,
    calculateFee,
    batchSetDiscount,
    batchAdjustPrice,
    PRICING_TYPES,
    getPricingTypeText,
    getPricingTypeUnit
  }
}

export default useOtherFeeRulesV2
