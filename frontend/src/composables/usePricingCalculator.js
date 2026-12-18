// 统一价格计算接口 - 兼容V3/V4运费规则和V1/V2其他费用规则
import { useOtherFeeRulesV2 } from './useOtherFeeRulesV2.js'
import {
  isValidRegionCode,
  getRegionNameByCode,
  isRegionCodeMatchAny,
  convertNamesToCodes
} from '@/utils/regionCodeUtils.js'

/**
 * 标准化区域编码为6位格式
 * element-china-area-data 使用2位(省)、4位(市)、6位(区县)编码
 * 但运费规则使用6位标准编码，需要转换
 * @param {string} code - 区域编码
 * @returns {string|null} 标准化后的6位编码
 */
const normalizeRegionCode = (code) => {
  if (!code || typeof code !== 'string') return null
  
  // 已经是6位编码
  if (/^\d{6}$/.test(code)) return code
  
  // 2位省级编码，补齐为6位
  if (/^\d{2}$/.test(code)) {
    return code + '0000'
  }
  
  // 4位市级编码，补齐为6位
  if (/^\d{4}$/.test(code)) {
    return code + '00'
  }
  
  return null
}

/**
 * 验证编码是否有效（支持2位、4位、6位）
 * @param {string} code - 区域编码
 * @returns {boolean} 是否有效
 */
const isValidRegionCodeFlexible = (code) => {
  if (!code || typeof code !== 'string') return false
  return /^\d{2}$/.test(code) || /^\d{4}$/.test(code) || /^\d{6}$/.test(code)
}

// 从localStorage获取V4运费规则
const getV4FreightRules = () => {
  const stored = localStorage.getItem('freightRules_v4')
  if (stored) {
    return JSON.parse(stored)
  }
  return []
}

// 计算固定价格阶梯运费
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

/**
 * 运费计算 - 主入口函数
 * @param {number} weight - 重量(kg)
 * @param {string} vehicleTypeId - 车型ID
 * @param {string|string[]} regionCodes - 区域编码或编码数组
 * @returns {number} 运费金额
 */
export function calculateFreight(weight, vehicleTypeId, regionCodes) {
  // 统一转换为数组并标准化编码（支持2位、4位、6位编码）
  const codeArray = Array.isArray(regionCodes) ? regionCodes : [regionCodes]
  
  // 将编码标准化为6位格式，并过滤无效编码
  const possibleCodes = codeArray
    .map(code => normalizeRegionCode(code))
    .filter(Boolean)
  
  // 同时尝试将名称转换为编码（向后兼容）
  const nameCodes = convertNamesToCodes(codeArray)
  const allPossibleCodes = [...new Set([...possibleCodes, ...nameCodes])]
  
  console.log('[calculateFreight] 输入参数:', { weight, vehicleTypeId, regionCodes: allPossibleCodes })
  
  // 优先使用V4规则
  const v4Rules = getV4FreightRules()
  console.log('[calculateFreight] V4规则数量:', v4Rules?.length || 0)
  
  if (v4Rules && v4Rules.length > 0) {
    const v4Price = calculateFreightV4(weight, vehicleTypeId, allPossibleCodes, v4Rules)
    console.log('[calculateFreight] V4计算结果:', v4Price)
    if (v4Price > 0) {
      return v4Price
    }
  }
  
  // 如果V4没有结果，尝试V3规则
  const v3Stored = localStorage.getItem('freightRules_v3')
  if (v3Stored) {
    const v3Rules = JSON.parse(v3Stored)
    return calculateFreightV3(weight, vehicleTypeId, allPossibleCodes[0], v3Rules)
  }
  
  return 0
}

/**
 * V4运费计算 - 使用新的编码匹配逻辑
 * @param {number} weight - 重量
 * @param {string} vehicleTypeId - 车型ID
 * @param {string[]} regionCodes - 区域编码数组
 * @param {Object[]} rules - V4规则数组
 * @returns {number} 运费金额
 */
function calculateFreightV4(weight, vehicleTypeId, regionCodes, rules) {
  console.log('[calculateFreightV4] 开始计算:', { weight, vehicleTypeId, regionCodes, rulesCount: rules?.length })
  
  if (!weight || !vehicleTypeId || !regionCodes || regionCodes.length === 0 || !rules || rules.length === 0) {
    console.log('[calculateFreightV4] 参数不完整，返回0')
    return 0
  }

  // 查找匹配的规则
  const matchedRule = rules.find(rule => {
    if (!rule.is_active) return false
    if (rule.vehicle_type_id?.toString() !== vehicleTypeId?.toString()) return false
    
    // 使用新的编码匹配函数
    const regionMatch = rule.region_configs?.some(config => {
      const configCodes = config.region_codes || []
      return isRegionCodeMatchAny(configCodes, regionCodes)
    })
    
    return regionMatch
  })
  
  if (!matchedRule) {
    console.log('[calculateFreightV4] 未找到匹配规则')
    return 0
  }
  
  console.log('[calculateFreightV4] 找到匹配规则:', matchedRule.id)
  
  // 找到匹配的区域配置
  const matchedConfig = matchedRule.region_configs?.find(config => {
    const configCodes = config.region_codes || []
    return isRegionCodeMatchAny(configCodes, regionCodes)
  })
  
  if (!matchedConfig) {
    console.log('[calculateFreightV4] 未找到匹配配置')
    return 0
  }
  
  // 根据计费类型计算运费
  let freightAmount = 0
  
  if (matchedConfig.pricing_type === 'fixed_price') {
    // 固定价格
    freightAmount = matchedConfig.price || 0
  } else if (matchedConfig.pricing_type === 'tiered_price' || matchedConfig.pricing_type === 'tiered') {
    // 阶梯价格
    const tier = calculateFixedTierPrice(weight, matchedConfig.tiered_rules)
    if (tier) {
      freightAmount = tier.price * weight
    }
  } else {
    // 按重量计费（默认）
    freightAmount = (matchedConfig.price || 0) * weight
  }
  
  console.log('[calculateFreightV4] 计算结果:', freightAmount)
  return Math.round(freightAmount * 100) / 100
}

/**
 * V3运费计算 - 兼容旧版本规则
 * @param {number} weight - 重量
 * @param {string} vehicleTypeId - 车型ID
 * @param {string} regionCode - 区域编码
 * @param {Object[]} rules - V3规则数组
 * @returns {number} 运费金额
 */
function calculateFreightV3(weight, vehicleTypeId, regionCode, rules) {
  console.log('[calculateFreightV3] 开始计算:', { weight, vehicleTypeId, regionCode })
  
  if (!weight || !vehicleTypeId || !regionCode || !rules || rules.length === 0) {
    return 0
  }

  const matchedRule = rules.find(rule => {
    if (!rule.is_active) return false
    if (rule.vehicle_type_id?.toString() !== vehicleTypeId?.toString()) return false
    return rule.region_codes?.includes(regionCode)
  })
  
  if (!matchedRule) {
    console.log('[calculateFreightV3] 未找到匹配规则')
    return 0
  }
  
  // V3规则计算逻辑
  let freightAmount = 0
  
  if (matchedRule.pricing_type === 'fixed_price') {
    freightAmount = matchedRule.price || 0
  } else if (matchedRule.pricing_type === 'tiered_price' && matchedRule.tier_rules) {
    const tier = calculateFixedTierPrice(weight, matchedRule.tier_rules)
    if (tier) {
      freightAmount = tier.price * weight
    }
  } else {
    freightAmount = (matchedRule.price || 0) * weight
  }
  
  console.log('[calculateFreightV3] 计算结果:', freightAmount)
  return Math.round(freightAmount * 100) / 100
}

/**
 * 计算运费并返回详细信息（用于V4规则）
 * @param {number} weight - 重量
 * @param {string} vehicleTypeId - 车型ID
 * @param {string[]} regionCodes - 区域编码数组
 * @returns {Object} 包含运费金额和计算详情的对象
 */
export function calculateFreightWithDetail(weight, vehicleTypeId, regionCodes) {
  const result = {
    amount: 0,
    rule: null,
    config: null,
    tier: null,
    steps: [],
    configName: null,
    pricingType: null
  }
  
  console.log('[calculateFreightWithDetail] 输入参数:', { weight, vehicleTypeId, regionCodes })
  
  // 标准化编码（支持2位、4位、6位编码）
  const codeArray = Array.isArray(regionCodes) ? regionCodes : [regionCodes]
  const possibleCodes = codeArray
    .map(code => {
      const normalized = normalizeRegionCode(code)
      console.log(`[calculateFreightWithDetail] 编码转换: ${code} -> ${normalized}`)
      return normalized
    })
    .filter(Boolean)
  const nameCodes = convertNamesToCodes(codeArray)
  const allPossibleCodes = [...new Set([...possibleCodes, ...nameCodes])]
  
  console.log('[calculateFreightWithDetail] 处理后的编码:', { possibleCodes, nameCodes, allPossibleCodes })
  
  if (!weight || !vehicleTypeId || allPossibleCodes.length === 0) {
    console.log('[calculateFreightWithDetail] 参数不完整，返回空结果')
    return result
  }
  
  const v4Rules = getV4FreightRules()
  console.log('[calculateFreightWithDetail] V4规则数量:', v4Rules?.length || 0)
  
  if (!v4Rules || v4Rules.length === 0) {
    return result
  }
  
  // 打印前几条规则用于调试
  if (v4Rules.length > 0) {
    console.log('[calculateFreightWithDetail] 第一条规则示例:', {
      id: v4Rules[0].id,
      vehicle_type_id: v4Rules[0].vehicle_type_id,
      is_active: v4Rules[0].is_active,
      region_configs: v4Rules[0].region_configs?.map(c => ({ name: c.name, region_codes: c.region_codes }))
    })
  }
  
  // 查找匹配的规则
  const matchedRule = v4Rules.find(rule => {
    if (!rule.is_active) return false
    if (rule.vehicle_type_id?.toString() !== vehicleTypeId?.toString()) return false
    
    const regionMatch = rule.region_configs?.some(config => {
      const configCodes = config.region_codes || []
      const match = isRegionCodeMatchAny(configCodes, allPossibleCodes)
      if (match) {
        console.log('[calculateFreightWithDetail] 区域匹配成功:', { configName: config.name, configCodes, allPossibleCodes })
      }
      return match
    })
    
    return regionMatch
  })
  
  if (!matchedRule) {
    console.log('[calculateFreightWithDetail] 未找到匹配规则')
    return result
  }
  
  console.log('[calculateFreightWithDetail] 找到匹配规则:', matchedRule.id)
  
  result.rule = matchedRule
  
  // 找到匹配的配置
  const matchedConfig = matchedRule.region_configs?.find(config => {
    const configCodes = config.region_codes || []
    return isRegionCodeMatchAny(configCodes, allPossibleCodes)
  })
  
  if (!matchedConfig) {
    return result
  }
  
  result.config = matchedConfig
  result.configName = matchedConfig.name
  result.pricingType = matchedConfig.pricing_type
  
  // 添加计算步骤
  result.steps.push({
    title: '匹配规则',
    formula: `规则: ${matchedConfig.name || matchedRule.id}`,
    result: `车型: ${vehicleTypeId}`,
    isHighlight: false
  })
  
  // 根据计费类型计算
  if (matchedConfig.pricing_type === 'fixed_price') {
    result.amount = matchedConfig.price || 0
    result.steps.push({
      title: '固定价格计费',
      formula: `固定费用: ¥${matchedConfig.price?.toFixed(2) || '0.00'}`,
      result: `运费: ¥${result.amount.toFixed(2)}`,
      isHighlight: true
    })
  } else if ((matchedConfig.pricing_type === 'tiered_price' || matchedConfig.pricing_type === 'tiered') && matchedConfig.tiered_rules) {
    // 阶梯计费
    const matchedTier = calculateFixedTierPrice(weight, matchedConfig.tiered_rules)
    
    if (matchedTier) {
      result.tier = matchedTier
      result.amount = matchedTier.price * weight
      
      result.steps.push({
        title: '阶梯匹配',
        formula: `${matchedTier.min} - ${matchedTier.max || '∞'} kg, 单价: ¥${matchedTier.price}/kg`,
        result: '匹配成功',
        isHighlight: false
      })
      
      result.steps.push({
        title: '计算运费',
        formula: `${weight.toFixed(2)} kg × ¥${matchedTier.price}/kg`,
        result: `= ¥${result.amount.toFixed(2)}`,
        isHighlight: true
      })
    }
  } else {
    // 按重量计费
    result.amount = (matchedConfig.price || 0) * weight
    result.steps.push({
      title: '按重量计费',
      formula: `${weight.toFixed(2)} kg × ¥${matchedConfig.price?.toFixed(2) || '0.00'}/kg`,
      result: `= ¥${result.amount.toFixed(2)}`,
      isHighlight: true
    })
  }
  
  return result
}

/**
 * 其他费用计算
 * @param {number} weight - 重量
 * @param {number} quantity - 数量
 * @param {string} regionCode - 区域编码
 * @returns {Object} 各项其他费用
 */
export function calculateOtherFees(weight, quantity, regionCode) {
  const { calculateAllFees } = useOtherFeeRulesV2()
  return calculateAllFees(weight, quantity, regionCode)
}

// 默认导出
export default {
  calculateFreight,
  calculateFreightWithDetail,
  calculateOtherFees
}
