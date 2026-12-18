// 单位管理组合式函数
import { ref, computed } from 'vue'

// 默认单位配置
const defaultUnits = {
  per_time: [
    { code: '次', name: '次', sort: 1 },
    { code: '趟', name: '趟', sort: 2 },
  ],
  per_weight: [
    { code: 'kg', name: 'kg', sort: 1 },
  ],
  per_quantity: [
    { code: '件', name: '件', sort: 1 },
    { code: '个', name: '个', sort: 2 },
    { code: '箱', name: '箱', sort: 3 },
    { code: '托', name: '托', sort: 4 },
  ],
  per_batch: [
    { code: '批', name: '批', sort: 1 },
    { code: '单', name: '单', sort: 2 },
  ],
}

// 从 localStorage 获取单位配置
const getUnitsFromStorage = () => {
  const stored = localStorage.getItem('unitConfig')
  if (stored) {
    const units = JSON.parse(stored)
    // 数据迁移：移除吨单位，统一使用kg
    if (units.per_weight) {
      units.per_weight = units.per_weight.filter(u => u.code !== 't' && u.code !== '吨')
      // 如果没有kg单位，添加默认
      if (!units.per_weight.some(u => u.code === 'kg')) {
        units.per_weight.unshift({ code: 'kg', name: 'kg', sort: 1 })
      }
      // 更新单位名称为kg
      units.per_weight = units.per_weight.map(u => {
        if (u.code === 'kg') {
          return { ...u, name: 'kg' }
        }
        return u
      })
      localStorage.setItem('unitConfig', JSON.stringify(units))
    }
    return units
  }
  // 保存默认配置
  localStorage.setItem('unitConfig', JSON.stringify(defaultUnits))
  return defaultUnits
}

// 保存单位配置到 localStorage
const saveUnitsToStorage = (units) => {
  localStorage.setItem('unitConfig', JSON.stringify(units))
}

// 获取单位显示名称
const getUnitDisplayName = (unitCode) => {
  const units = getUnitsFromStorage()
  for (const type in units) {
    const unit = units[type].find(u => u.code === unitCode)
    if (unit) return unit.name
  }
  return unitCode
}

// 获取指定计费方式的单位列表
const getUnitsByPricingType = (pricingType) => {
  const units = getUnitsFromStorage()
  return units[pricingType] || []
}

// 添加自定义单位
const addCustomUnit = (pricingType, unitConfig) => {
  const units = getUnitsFromStorage()
  if (!units[pricingType]) {
    units[pricingType] = []
  }
  
  // 检查是否已存在
  const exists = units[pricingType].find(u => u.code === unitConfig.code)
  if (exists) {
    throw new Error('单位代码已存在')
  }
  
  units[pricingType].push({
    ...unitConfig,
    isCustom: true,
    sort: units[pricingType].length + 1,
  })
  
  saveUnitsToStorage(units)
  return units
}

// 更新单位
const updateUnit = (pricingType, unitCode, updates) => {
  const units = getUnitsFromStorage()
  if (!units[pricingType]) return null
  
  const index = units[pricingType].findIndex(u => u.code === unitCode)
  if (index === -1) return null
  
  units[pricingType][index] = { ...units[pricingType][index], ...updates }
  saveUnitsToStorage(units)
  return units
}

// 删除自定义单位
const deleteCustomUnit = (pricingType, unitCode) => {
  const units = getUnitsFromStorage()
  if (!units[pricingType]) return null
  
  const unit = units[pricingType].find(u => u.code === unitCode)
  if (!unit || !unit.isCustom) {
    throw new Error('不能删除系统预设单位')
  }
  
  units[pricingType] = units[pricingType].filter(u => u.code !== unitCode)
  saveUnitsToStorage(units)
  return units
}

// 单位换算（仅重量计费）
const convertUnitPrice = (price, fromUnit, toUnit) => {
  const units = getUnitsFromStorage()
  const weightUnits = units.per_weight
  
  const from = weightUnits.find(u => u.code === fromUnit)
  const to = weightUnits.find(u => u.code === toUnit)
  
  if (!from || !to) return price
  
  // 统一转换为基准单位(kg)再转换
  const baseRateFrom = from.baseUnit === 'kg' ? (from.conversionRate || 1) : 1
  const baseRateTo = to.baseUnit === 'kg' ? (to.conversionRate || 1) : 1
  
  // 价格换算：大单位转小单位要除以换算率，小单位转大单位要乘以换算率
  if (baseRateFrom > baseRateTo) {
    // 大单位转小单位
    return parseFloat((price / (baseRateFrom / baseRateTo)).toFixed(2))
  } else {
    // 小单位转大单位
    return parseFloat((price * (baseRateTo / baseRateFrom)).toFixed(2))
  }
}

// 导出组合式函数
export function useUnits() {
  const units = ref(getUnitsFromStorage())
  
  const refreshUnits = () => {
    units.value = getUnitsFromStorage()
  }
  
  const getDisplayName = (code) => getUnitDisplayName(code)
  
  const getByPricingType = (type) => {
    return computed(() => units.value[type] || [])
  }
  
  const addUnit = (type, config) => {
    const result = addCustomUnit(type, config)
    refreshUnits()
    return result
  }
  
  const update = (type, code, updates) => {
    const result = updateUnit(type, code, updates)
    refreshUnits()
    return result
  }
  
  const remove = (type, code) => {
    const result = deleteCustomUnit(type, code)
    refreshUnits()
    return result
  }
  
  const convertPrice = (price, from, to) => convertUnitPrice(price, from, to)
  
  return {
    units,
    refreshUnits,
    getDisplayName,
    getByPricingType,
    addUnit,
    update,
    remove,
    convertPrice,
  }
}

// 导出独立函数
export {
  getUnitsFromStorage,
  saveUnitsToStorage,
  getUnitDisplayName,
  getUnitsByPricingType,
  addCustomUnit,
  updateUnit,
  deleteCustomUnit,
  convertUnitPrice,
}
