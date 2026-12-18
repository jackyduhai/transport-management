// 单位管理增强组合式函数 - 支持多产品独立单位
import { ref, computed } from 'vue'
import { ElMessage } from 'element-plus'

// 默认单位配置
const defaultUnitCategories = {
  weight: [
    { code: 'kg', name: 'kg', sort: 1, isBase: true },
    { code: 'g', name: 'g', sort: 2, conversionRate: 0.001 },
    { code: 't', name: '吨', sort: 3, conversionRate: 1000 },
  ],
  quantity: [
    { code: '件', name: '件', sort: 1, isBase: true },
    { code: '个', name: '个', sort: 2 },
    { code: '箱', name: '箱', sort: 3 },
    { code: '托', name: '托', sort: 4 },
    { code: '包', name: '包', sort: 5 },
    { code: '卷', name: '卷', sort: 6 },
    { code: '桶', name: '桶', sort: 7 },
  ],
  length: [
    { code: 'm', name: '米', sort: 1, isBase: true },
    { code: 'cm', name: '厘米', sort: 2, conversionRate: 0.01 },
    { code: 'mm', name: '毫米', sort: 3, conversionRate: 0.001 },
  ],
  volume: [
    { code: 'm³', name: '立方米', sort: 1, isBase: true },
    { code: 'L', name: '升', sort: 2, conversionRate: 0.001 },
    { code: 'mL', name: '毫升', sort: 3, conversionRate: 0.000001 },
  ],
  time: [
    { code: '次', name: '次', sort: 1, isBase: true },
    { code: '趟', name: '趟', sort: 2 },
    { code: '批', name: '批', sort: 3 },
    { code: '单', name: '单', sort: 4 },
  ]
}

// 从 localStorage 获取单位配置
const getUnitsFromStorage = () => {
  const stored = localStorage.getItem('unitManagerConfig')
  if (stored) {
    try {
      return JSON.parse(stored)
    } catch (e) {
      console.error('解析单位配置失败:', e)
    }
  }
  // 保存默认配置
  localStorage.setItem('unitManagerConfig', JSON.stringify(defaultUnitCategories))
  return defaultUnitCategories
}

// 保存单位配置到 localStorage
const saveUnitsToStorage = (units) => {
  localStorage.setItem('unitManagerConfig', JSON.stringify(units))
}

export function useUnitManager() {
  // 单位配置
  const unitCategories = ref(getUnitsFromStorage())
  
  // 单位使用记录（用于统计和推荐）
  const unitUsageStats = ref({})
  
  // 所有单位列表（扁平化）
  const allUnits = computed(() => {
    const units = []
    for (const category in unitCategories.value) {
      unitCategories.value[category].forEach(unit => {
        units.push({
          ...unit,
          category,
          categoryName: getCategoryName(category)
        })
      })
    }
    return units
  })
  
  // 获取单位分类名称
  const getCategoryName = (category) => {
    const names = {
      weight: '重量单位',
      quantity: '数量单位',
      length: '长度单位',
      volume: '体积单位',
      time: '计费单位'
    }
    return names[category] || category
  }
  
  // 获取指定分类的单位列表
  const getUnitsByCategory = (category) => {
    return unitCategories.value[category] || []
  }
  
  // 获取单位信息
  const getUnitInfo = (unitCode) => {
    for (const category in unitCategories.value) {
      const unit = unitCategories.value[category].find(u => u.code === unitCode)
      if (unit) return { ...unit, category }
    }
    return null
  }
  
  // 自动识别单位类型
  const detectUnitCategory = (unitCode) => {
    for (const category in unitCategories.value) {
      const exists = unitCategories.value[category].some(u => u.code === unitCode)
      if (exists) return category
    }
    return null
  }
  
  // 添加新单位
  const addUnit = (category, unitConfig) => {
    if (!unitCategories.value[category]) {
      unitCategories.value[category] = []
    }
    
    // 检查是否已存在
    const exists = unitCategories.value[category].some(u => u.code === unitConfig.code)
    if (exists) {
      throw new Error(`单位 "${unitConfig.code}" 已存在`)
    }
    
    const newUnit = {
      ...unitConfig,
      sort: unitCategories.value[category].length + 1,
      isCustom: true,
      createdAt: new Date().toISOString()
    }
    
    unitCategories.value[category].push(newUnit)
    saveUnitsToStorage(unitCategories.value)
    
    ElMessage.success(`单位 "${unitConfig.name}" 添加成功`)
    return newUnit
  }
  
  // 自动添加单位（如果不存在）
  const autoAddUnit = (unitCode, category = null) => {
    // 检查是否已存在
    const existing = getUnitInfo(unitCode)
    if (existing) return existing
    
    // 尝试推断分类
    if (!category) {
      category = inferUnitCategory(unitCode)
    }
    
    if (!category) {
      console.warn(`无法识别单位 "${unitCode}" 的分类`)
      return null
    }
    
    // 添加到对应分类
    try {
      return addUnit(category, {
        code: unitCode,
        name: unitCode,
        isAutoAdded: true
      })
    } catch (e) {
      console.error('自动添加单位失败:', e)
      return null
    }
  }
  
  // 推断单位分类
  const inferUnitCategory = (unitCode) => {
    const weightUnits = ['kg', 'g', 't', '吨', '千克', '克', '毫克', 'mg', '斤', '公斤']
    const quantityUnits = ['件', '个', '箱', '托', '包', '卷', '桶', '瓶', '袋', '套', '台', '辆', '条', '根', '块', '片', '张']
    const lengthUnits = ['m', 'cm', 'mm', '米', '厘米', '毫米', '千米', 'km', '尺', '寸']
    const volumeUnits = ['m³', 'L', 'mL', '立方米', '升', '毫升', '立方厘米', 'cc']
    const timeUnits = ['次', '趟', '批', '单', '小时', '天', '月', '年']
    
    if (weightUnits.includes(unitCode)) return 'weight'
    if (quantityUnits.includes(unitCode)) return 'quantity'
    if (lengthUnits.includes(unitCode)) return 'length'
    if (volumeUnits.includes(unitCode)) return 'volume'
    if (timeUnits.includes(unitCode)) return 'time'
    
    return 'quantity' // 默认为数量单位
  }
  
  // 单位转换
  const convertUnit = (value, fromUnit, toUnit) => {
    const fromInfo = getUnitInfo(fromUnit)
    const toInfo = getUnitInfo(toUnit)
    
    if (!fromInfo || !toInfo) return value
    if (fromInfo.category !== toInfo.category) return value
    
    // 如果都是基准单位或没有转换率，直接返回
    if ((!fromInfo.conversionRate && !toInfo.conversionRate) || fromUnit === toUnit) {
      return value
    }
    
    // 转换为基准单位再转换为目标单位
    const baseValue = fromInfo.conversionRate ? value * fromInfo.conversionRate : value
    return toInfo.conversionRate ? baseValue / toInfo.conversionRate : baseValue
  }
  
  // 验证单位是否有效
  const validateUnit = (unitCode, expectedCategory = null) => {
    const unitInfo = getUnitInfo(unitCode)
    
    if (!unitInfo) {
      return {
        valid: false,
        error: `单位 "${unitCode}" 不存在`,
        action: 'add'
      }
    }
    
    if (expectedCategory && unitInfo.category !== expectedCategory) {
      return {
        valid: false,
        error: `单位 "${unitCode}" (${getCategoryName(unitInfo.category)}) 与期望类型 (${getCategoryName(expectedCategory)}) 不匹配`,
        action: 'convert'
      }
    }
    
    return { valid: true }
  }
  
  // 批量验证产品单位
  const validateProductUnits = (products) => {
    const results = []
    const suggestions = []
    
    products.forEach((product, index) => {
      const unitCode = product.unit || product.unit_code
      if (!unitCode) {
        results.push({
          index,
          valid: false,
          error: '产品单位为空',
          product: product.goods_name || product.name
        })
        return
      }
      
      const validation = validateUnit(unitCode)
      results.push({
        index,
        valid: validation.valid,
        error: validation.error,
        product: product.goods_name || product.name,
        unit: unitCode
      })
      
      if (!validation.valid && validation.action === 'add') {
        suggestions.push({
          index,
          unit: unitCode,
          action: 'autoAdd',
          category: inferUnitCategory(unitCode)
        })
      }
    })
    
    return { results, suggestions }
  }
  
  // 自动修复单位问题
  const autoFixUnits = async (products) => {
    const { results, suggestions } = validateProductUnits(products)
    const fixed = []
    const failed = []
    
    for (const suggestion of suggestions) {
      try {
        const newUnit = autoAddUnit(suggestion.unit, suggestion.category)
        if (newUnit) {
          fixed.push({
            index: suggestion.index,
            unit: suggestion.unit,
            category: suggestion.category
          })
        } else {
          failed.push({
            index: suggestion.index,
            unit: suggestion.unit,
            reason: '添加失败'
          })
        }
      } catch (e) {
        failed.push({
          index: suggestion.index,
          unit: suggestion.unit,
          reason: e.message
        })
      }
    }
    
    return { fixed, failed, results }
  }
  
  // 记录单位使用
  const recordUnitUsage = (unitCode, context = {}) => {
    if (!unitUsageStats.value[unitCode]) {
      unitUsageStats.value[unitCode] = {
        count: 0,
        contexts: []
      }
    }
    
    unitUsageStats.value[unitCode].count++
    unitUsageStats.value[unitCode].contexts.push({
      ...context,
      timestamp: new Date().toISOString()
    })
    
    // 只保留最近100条记录
    if (unitUsageStats.value[unitCode].contexts.length > 100) {
      unitUsageStats.value[unitCode].contexts = 
        unitUsageStats.value[unitCode].contexts.slice(-100)
    }
  }
  
  // 获取常用单位推荐
  const getRecommendedUnits = (category, limit = 5) => {
    const units = getUnitsByCategory(category)
    
    // 按使用频率排序
    return units
      .map(unit => ({
        ...unit,
        usageCount: unitUsageStats.value[unit.code]?.count || 0
      }))
      .sort((a, b) => b.usageCount - a.usageCount)
      .slice(0, limit)
  }
  
  // 更新产品单位
  const updateProductUnit = (product, newUnitCode) => {
    const unitInfo = getUnitInfo(newUnitCode)
    if (!unitInfo) {
      throw new Error(`单位 "${newUnitCode}" 不存在`)
    }
    
    // 如果单位变化，需要转换数量
    if (product.unit && product.unit !== newUnitCode) {
      const oldUnitInfo = getUnitInfo(product.unit)
      if (oldUnitInfo && oldUnitInfo.category === unitInfo.category) {
        // 同类型单位，进行转换
        product.quantity = convertUnit(product.quantity, product.unit, newUnitCode)
        if (product.unit_weight) {
          product.unit_weight = convertUnit(product.unit_weight, product.unit, newUnitCode)
        }
      }
    }
    
    product.unit = newUnitCode
    product.unit_category = unitInfo.category
    
    // 记录使用
    recordUnitUsage(newUnitCode, {
      action: 'updateProduct',
      product: product.goods_name || product.name
    })
    
    return product
  }
  
  // 批量更新产品单位
  const batchUpdateProductUnits = (products, unitCode) => {
    return products.map(product => updateProductUnit({ ...product }, unitCode))
  }
  
  // 导出单位配置
  const exportUnitConfig = () => {
    return {
      categories: unitCategories.value,
      stats: unitUsageStats.value,
      exportTime: new Date().toISOString()
    }
  }
  
  // 导入单位配置
  const importUnitConfig = (config) => {
    try {
      if (config.categories) {
        unitCategories.value = config.categories
        saveUnitsToStorage(unitCategories.value)
      }
      if (config.stats) {
        unitUsageStats.value = config.stats
      }
      ElMessage.success('单位配置导入成功')
      return true
    } catch (e) {
      ElMessage.error('单位配置导入失败: ' + e.message)
      return false
    }
  }
  
  return {
    // 状态
    unitCategories,
    allUnits,
    unitUsageStats,
    
    // 方法
    getUnitsByCategory,
    getUnitInfo,
    detectUnitCategory,
    addUnit,
    autoAddUnit,
    convertUnit,
    validateUnit,
    validateProductUnits,
    autoFixUnits,
    recordUnitUsage,
    getRecommendedUnits,
    updateProductUnit,
    batchUpdateProductUnits,
    exportUnitConfig,
    importUnitConfig,
    getCategoryName
  }
}
