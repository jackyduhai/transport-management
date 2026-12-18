// 阶梯计费计算工具函数

/**
 * 计算阶梯费用
 * @param {number} value - 实际数值
 * @param {Array} tieredRules - 阶梯规则数组
 * @returns {number} - 计算后的费用
 */
export const calculateTieredFee = (value, tieredRules) => {
  console.log('[calculateTieredFee] 输入:', { value, tieredRules })
  if (!tieredRules || tieredRules.length === 0) return 0
  if (value <= 0) return 0

  // 统一数据结构：支持 {min, max, price} 和 {max_value, price} 两种格式
  // 先按 max_value 或 max 排序（max=0 或无上限的排在最后），然后计算每个规则的 min
  const sortedByMax = [...tieredRules].sort((a, b) => {
    const maxA = a.max_value !== undefined ? a.max_value : a.max
    const maxB = b.max_value !== undefined ? b.max_value : b.max
    // max=0 表示无上限，应该排在最后
    if (maxA === 0 && maxB === 0) return 0
    if (maxA === 0) return 1
    if (maxB === 0) return -1
    return maxA - maxB
  })
  
  console.log('[calculateTieredFee] 排序后的原始规则:', JSON.parse(JSON.stringify(sortedByMax)))
  
  // 转换为统一格式，并计算每个规则的 min（前一个规则的 max）
  let prevMaxValue = 0
  const normalizedRules = sortedByMax.map((rule) => {
    const max = rule.max_value !== undefined ? rule.max_value : rule.max
    const min = prevMaxValue
    // 更新 prevMaxValue 为当前规则的 max（如果 max=0 则保持不变）
    if (max > 0) {
      prevMaxValue = max
    }
    return {
      min: min,
      max: max,
      price: rule.price
    }
  })
  
  console.log('[calculateTieredFee] 标准化后的规则:', normalizedRules)

  // 标准化后的规则已经按 max 排序（max=0 的在最后），不需要再排序
  const sortedRules = normalizedRules
  
  console.log('[calculateTieredFee] 标准化后的规则:', JSON.parse(JSON.stringify(sortedRules)))

  // 查找适用的阶梯
  for (let i = 0; i < sortedRules.length; i++) {
    const rule = sortedRules[i]
    const minValue = rule.min
    const maxValue = rule.max
    
    console.log(`[calculateTieredFee] 检查阶梯 ${i}:`, { minValue, maxValue, price: rule.price, value })
    
    // 最后一项或数值在当前阶梯范围内
    if (i === sortedRules.length - 1) {
      // 最后一项：大于最小值即可（或者max为0表示无上限）
      if (maxValue === 0 || value > minValue) {
        console.log(`[calculateTieredFee] 匹配到最后阶梯，价格:`, rule.price)
        return rule.price
      }
    } else {
      // 非最后一项：在范围内
      if (value > minValue && value <= maxValue) {
        console.log(`[calculateTieredFee] 匹配到阶梯 ${i}，价格:`, rule.price)
        return rule.price
      }
    }
  }

  // 默认返回最后一个阶梯的价格
  console.log(`[calculateTieredFee] 未匹配到阶梯，返回默认价格:`, sortedRules[sortedRules.length - 1]?.price || 0)
  return sortedRules[sortedRules.length - 1]?.price || 0
}

/**
 * 获取适用的阶梯规则
 * @param {number} value - 实际数值
 * @param {Array} tieredRules - 阶梯规则数组
 * @returns {Object} - 适用的阶梯规则
 */
export const getApplicableTier = (value, tieredRules) => {
  if (!tieredRules || tieredRules.length === 0) return null
  if (value <= 0) return tieredRules[0]

  // 按最大数值排序
  const sortedRules = [...tieredRules].sort((a, b) => a.max_value - b.max_value)

  // 查找适用的阶梯
  for (let i = 0; i < sortedRules.length; i++) {
    const rule = sortedRules[i]
    // 最后一项或数值小于等于当前阶梯的最大数值
    if (i === sortedRules.length - 1 || value <= rule.max_value) {
      return rule
    }
  }

  return sortedRules[sortedRules.length - 1]
}

/**
 * 格式化阶梯规则为文本描述
 * @param {Array} tieredRules - 阶梯规则数组
 * @param {string} unitName - 单位名称
 * @returns {string} - 格式化后的文本
 */
export const formatTieredRules = (tieredRules, unitName = '') => {
  if (!tieredRules || tieredRules.length === 0) return '未配置'

  // 过滤掉无意义的规则（max_value为0且不是唯一规则）
  let filteredRules = tieredRules.filter(rule => {
    // 保留max_value > 0的规则，或者只有一个规则时保留
    return rule.max_value > 0 || tieredRules.length === 1
  })

  // 如果过滤后没有规则，返回未配置
  if (filteredRules.length === 0) return '未配置'

  // 按最大数值排序
  const sortedRules = [...filteredRules].sort((a, b) => a.max_value - b.max_value)
  const unit = unitName || ''

  return sortedRules.map((rule, index) => {
    if (index === sortedRules.length - 1) {
      // 最后一项（无上限）
      if (sortedRules.length === 1) {
        return `固定费用: ¥${rule.price}/1000kg`
      }
      const prevRule = sortedRules[index - 1]
      return `${prevRule.max_value}${unit}以上: ¥${rule.price}/1000kg`
    } else {
      if (index === 0) {
        // 第一个阶梯：从0开始
        return `0-${rule.max_value}${unit}(含): ¥${rule.price}/1000kg`
      }
      // 中间阶梯
      const prevRule = sortedRules[index - 1]
      return `${prevRule.max_value}-${rule.max_value}${unit}(含): ¥${rule.price}/1000kg`
    }
  }).join('; ')
}

/**
 * 格式化阶梯规则为表格数据
 * @param {Array} tieredRules - 阶梯规则数组
 * @param {string} unitName - 单位名称
 * @returns {Array} - 表格数据
 */
export const formatTieredRulesForTable = (tieredRules, unitName = '') => {
  if (!tieredRules || tieredRules.length === 0) return []

  // 按最大数值排序
  const sortedRules = [...tieredRules].sort((a, b) => a.max_value - b.max_value)
  const unit = unitName || ''

  return sortedRules.map((rule, index) => {
    const isLast = index === sortedRules.length - 1
    let rangeText = ''
    
    if (isLast) {
      if (sortedRules.length === 1) {
        rangeText = '全部'
      } else {
        const prevRule = sortedRules[index - 1]
        rangeText = `${prevRule.max_value}${unit}以上`
      }
    } else {
      if (index === 0) {
        rangeText = `${rule.max_value}${unit}以下(含)`
      } else {
        const prevRule = sortedRules[index - 1]
        rangeText = `${prevRule.max_value}-${rule.max_value}${unit}(含)`
      }
    }

    return {
      index: index + 1,
      range: rangeText,
      maxValue: rule.max_value,
      price: rule.price,
      isLast
    }
  })
}

/**
 * 验证阶梯规则
 * @param {Array} tieredRules - 阶梯规则数组
 * @returns {Object} - 验证结果 { valid: boolean, message: string }
 */
export const validateTieredRules = (tieredRules) => {
  if (!tieredRules || tieredRules.length === 0) {
    return { valid: false, message: '请至少配置一个阶梯规则' }
  }

  // 按最大数值排序
  const sortedRules = [...tieredRules].sort((a, b) => a.max_value - b.max_value)

  for (let i = 0; i < sortedRules.length; i++) {
    const rule = sortedRules[i]

    // 验证价格
    if (rule.price === undefined || rule.price === null || rule.price < 0) {
      return { valid: false, message: `第${i + 1}个阶梯的费用不能为负数` }
    }

    // 非最后一项需要验证数值
    if (i < sortedRules.length - 1) {
      if (!rule.max_value || rule.max_value <= 0) {
        return { valid: false, message: `第${i + 1}个阶梯的最大数值必须大于0` }
      }
      // 验证数值递增
      if (i > 0 && rule.max_value <= sortedRules[i - 1].max_value) {
        return { valid: false, message: `阶梯数值必须递增` }
      }
    }
  }

  return { valid: true, message: '' }
}

/**
 * 创建默认阶梯规则
 * @param {string} unitType - 单位类型 (weight, quantity, time, batch)
 * @returns {Array} - 默认阶梯规则
 */
export const createDefaultTieredRules = (unitType = 'weight') => {
  const defaults = {
    weight: [
      { max_value: 5000, price: 500 },    // 5000kg以下(含): 500元
      { max_value: 10000, price: 800 },   // 5000-10000kg(含): 800元
      { max_value: 0, price: 1200 },      // 10000kg以上: 1200元
    ],
    quantity: [
      { max_value: 10, price: 100 },   // 10件以下(含): 100元
      { max_value: 50, price: 300 },   // 10-50件(含): 300元
      { max_value: 0, price: 500 },    // 50件以上: 500元
    ],
    time: [
      { max_value: 1, price: 50 },     // 1次以下(含): 50元
      { max_value: 5, price: 200 },    // 1-5次(含): 200元
      { max_value: 0, price: 500 },    // 5次以上: 500元
    ],
    batch: [
      { max_value: 1, price: 100 },    // 1批以下(含): 100元
      { max_value: 5, price: 400 },    // 1-5批(含): 400元
      { max_value: 0, price: 800 },    // 5批以上: 800元
    ]
  }
  
  return defaults[unitType] || defaults.weight
}

/**
 * 获取计量单位类型
 * @param {string} unitCode - 单位代码
 * @returns {string} - 单位类型
 */
export const getUnitType = (unitCode) => {
  const unitTypeMap = {
    // 重量单位 - 统一使用kg
    'kg': 'weight',
    // 数量单位
    '件': 'quantity',
    '个': 'quantity',
    '箱': 'quantity',
    '托': 'quantity',
    '瓶': 'quantity',
    // 次数单位
    '次': 'time',
    '趟': 'time',
    // 批次单位
    '批': 'batch',
    '单': 'batch',
  }
  return unitTypeMap[unitCode] || 'weight'
}

/**
 * 根据发货单数据获取计算值
 * @param {Object} orderData - 发货单数据
 * @param {string} unitCode - 单位代码
 * @returns {number} - 计算值
 */
export const getCalculationValue = (orderData, unitCode) => {
  if (!orderData) return 0
  
  const unitType = getUnitType(unitCode)
  
  switch (unitType) {
    case 'weight':
      // 重量单位，统一使用kg
      return orderData.total_weight || 0
    case 'quantity':
      // 数量单位
      return orderData.total_quantity || 0
    case 'time':
      // 次数单位，默认1次
      return 1
    case 'batch':
      // 批次单位，默认1批
      return 1
    default:
      return orderData.total_weight || 0
  }
}

/**
 * 根据地址匹配区域规则
 * @param {string} address - 地址字符串（如：山东省济南市历下区）
 * @param {string} province - 省份
 * @param {string} city - 城市
 * @param {string} district - 区县
 * @param {Array} feeRules - 费用规则数组
 * @returns {Array} - 匹配到的费用规则列表
 */
export const matchFeeRulesByRegion = (address, province, city, district, feeRules) => {
  if (!feeRules || feeRules.length === 0) return []

  // 构建地址层级数组（从具体到一般）
  const addressLevels = []
  if (district) addressLevels.push(district)
  if (city) addressLevels.push(city)
  if (province) addressLevels.push(province)

  // 按优先级排序匹配规则
  // 1. 精确匹配（区县级别）
  // 2. 城市级别匹配
  // 3. 省份级别匹配
  // 4. 全局规则（无区域限制）
  const matchedRules = []
  const globalRules = []

  feeRules.forEach(rule => {
    // 全局规则
    if (rule.is_global !== false && !rule.region_code) {
      globalRules.push({ ...rule, matchLevel: 0, matchType: 'global' })
      return
    }

    // 有区域设置的规则
    if (rule.region_name) {
      const regionName = rule.region_name
      let matchLevel = -1

      // 检查地址中是否包含区域名称
      for (let i = 0; i < addressLevels.length; i++) {
        if (addressLevels[i] && regionName.includes(addressLevels[i])) {
          matchLevel = addressLevels.length - i // 越具体优先级越高
          break
        }
      }

      // 反向检查：区域名称是否在地址中
      if (matchLevel === -1 && address) {
        for (let i = 0; i < addressLevels.length; i++) {
          if (addressLevels[i] && address.includes(regionName)) {
            matchLevel = addressLevels.length - i
            break
          }
        }
      }

      if (matchLevel > 0) {
        matchedRules.push({
          ...rule,
          matchLevel,
          matchType: matchLevel === 3 ? 'district' : matchLevel === 2 ? 'city' : 'province'
        })
      }
    }
  })

  // 按匹配级别排序（级别高的在前）
  matchedRules.sort((a, b) => b.matchLevel - a.matchLevel)

  // 如果有精确匹配的规则，只返回最高级别的规则
  // 如果没有匹配到任何区域规则，返回全局规则
  if (matchedRules.length > 0) {
    const highestLevel = matchedRules[0].matchLevel
    return matchedRules.filter(r => r.matchLevel === highestLevel)
  }

  return globalRules
}

/**
 * 计算区域化费用
 * @param {Object} orderData - 发货单数据
 * @param {Array} feeRules - 费用规则数组
 * @returns {Object} - 计算结果 { fees: Array, total: number, details: Array }
 */
export const calculateRegionalFees = (orderData, feeRules) => {
  if (!orderData || !feeRules || feeRules.length === 0) {
    return { fees: [], total: 0, details: [] }
  }

  // 匹配适用的费用规则
  const matchedRules = matchFeeRulesByRegion(
    orderData.address,
    orderData.province,
    orderData.city,
    orderData.district,
    feeRules
  )

  const fees = []
  let total = 0
  const details = []

  matchedRules.forEach(rule => {
    if (!rule.is_active) return

    let fee = 0
    let calculationDetail = ''

    // 获取计算值
    const calcValue = getCalculationValue(orderData, rule.unit || rule.tiered_unit)

    if (rule.pricing_type === 'tiered_weight' && rule.tiered_rules) {
      // 阶梯计费
      fee = calculateTieredFee(calcValue, rule.tiered_rules)
      const applicableTier = getApplicableTier(calcValue, rule.tiered_rules)
      calculationDetail = `阶梯计费: ${applicableTier ? `${applicableTier.max_value}${rule.tiered_unit || ''}以下` : '未匹配阶梯'} = ¥${fee}`
    } else {
      // 普通计费
      fee = (rule.unit_price || 0) * calcValue
      calculationDetail = `${rule.unit_price}元/${rule.unit || '次'} × ${calcValue}${rule.unit || '次'} = ¥${fee}`
    }

    fees.push({
      feeName: rule.fee_name,
      amount: fee,
      rule: rule
    })

    total += fee

    details.push({
      feeName: rule.fee_name,
      amount: fee,
      region: rule.region_name || '全局',
      matchType: rule.matchType || 'global',
      pricingType: rule.pricing_type,
      calculationDetail,
      calcValue
    })
  })

  return { fees, total, details }
}

/**
 * 格式化区域匹配结果
 * @param {Object} result - 计算结果
 * @returns {string} - 格式化文本
 */
export const formatRegionalFeeResult = (result) => {
  if (!result || !result.details || result.details.length === 0) {
    return '无费用'
  }

  return result.details.map(d => {
    const regionTag = d.matchType === 'global' ? '[全局]' : `[${d.region}]`
    return `${regionTag} ${d.feeName}: ¥${d.amount.toFixed(2)} (${d.calculationDetail})`
  }).join('\n')
}
