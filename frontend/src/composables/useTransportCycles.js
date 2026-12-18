import { ref } from 'vue'
import { getTransportCycles, lookupTransportCycle } from '@/api/transportCycles'

/**
 * 从 localStorage 获取所有运输周期配置
 * @returns {Array}
 */
export const getTransportCyclesFromStorage = () => {
  try {
    const stored = localStorage.getItem('transportCycles')
    if (stored) {
      return JSON.parse(stored)
    }
  } catch (error) {
    console.error('读取本地运输周期配置失败:', error)
  }
  return []
}

/**
 * 根据省份和城市代码查找运输周期天数
 * @param {string} provinceCode - 省份代码
 * @param {string} cityCode - 城市代码
 * @returns {number|null}
 */
export const getTransportCycleDays = (provinceCode, cityCode) => {
  if (!provinceCode || !cityCode) return null

  const cycles = getTransportCyclesFromStorage()

  const exactMatch = cycles.find(cycle =>
    cycle.province_code === provinceCode &&
    cycle.city_code === cityCode &&
    cycle.is_active !== false
  )

  if (exactMatch) {
    return exactMatch.cycle_days
  }

  const provinceDefault = cycles.find(cycle =>
    cycle.province_code === provinceCode &&
    cycle.city_code === provinceCode &&
    cycle.is_active !== false
  )

  if (provinceDefault) {
    return provinceDefault.cycle_days
  }

  return null
}

/**
 * 计算预计到达日期
 * @param {string} deliveryDate - 发货日期（YYYY-MM-DD）
 * @param {number} cycleDays - 运输周期天数
 * @returns {string|null} 预计到达日期（YYYY-MM-DD）
 */
export const calculateEstimatedArrivalDate = (deliveryDate, cycleDays) => {
  if (!deliveryDate || !cycleDays || cycleDays < 1) return null

  const date = new Date(deliveryDate)
  if (isNaN(date.getTime())) return null

  date.setDate(date.getDate() + parseInt(cycleDays))
  return date.toISOString().split('T')[0]
}

/**
 * 异步从后端查询运输周期（优先）
 * @param {string} provinceCode - 省份代码
 * @param {string} cityCode - 城市代码
 * @returns {Promise<number|null>}
 */
export const fetchTransportCycleDays = async (provinceCode, cityCode) => {
  if (!provinceCode || !cityCode) return null

  try {
    const res = await lookupTransportCycle({ province_code: provinceCode, city_code: cityCode })
    return res.cycle_days ?? null
  } catch (error) {
    console.error('查询后端运输周期失败:', error)
    return getTransportCycleDays(provinceCode, cityCode)
  }
}

/**
 * 获取完整运输周期信息（包含预计到达日期）
 * @param {string} deliveryDate - 发货日期
 * @param {string} provinceCode - 省份代码
 * @param {string} cityCode - 城市代码
 * @returns {Promise<Object>}
 */
export const getTransportCycleInfo = async (deliveryDate, provinceCode, cityCode) => {
  const cycleDays = await fetchTransportCycleDays(provinceCode, cityCode)
  const estimatedArrivalDate = calculateEstimatedArrivalDate(deliveryDate, cycleDays)

  return {
    cycle_days: cycleDays,
    estimated_arrival_date: estimatedArrivalDate,
    has_config: cycleDays !== null
  }
}

export default {
  getTransportCyclesFromStorage,
  getTransportCycleDays,
  calculateEstimatedArrivalDate,
  fetchTransportCycleDays,
  getTransportCycleInfo
}
