import { previewMerge as apiPreviewMerge, createMergeGroup as apiCreateMergeGroup, getMergeGroups as apiGetMergeGroups, deleteMergeGroup as apiDeleteMergeGroup, getAvailableOrders as apiGetAvailableOrders } from '@/api/orderMerge'

/**
 * 获取可合并的发货单列表
 */
export const fetchAvailableOrders = async (customerId, params = {}) => {
  if (!customerId) return []
  try {
    const res = await apiGetAvailableOrders({ customer_id: customerId, ...params })
    return res.data || []
  } catch (error) {
    console.error('获取可合并发货单失败:', error)
    return []
  }
}

/**
 * 预览合并计费结果
 */
export const previewMerge = async (data) => {
  try {
    const res = await apiPreviewMerge(data)
    if (res.success && res.data) {
      return res.data
    }
    throw new Error(res.message || '预览合并计费失败')
  } catch (error) {
    console.error('预览合并计费失败:', error)
    throw error
  }
}

/**
 * 创建合并计费组
 */
export const createMergeGroup = async (data) => {
  try {
    const res = await apiCreateMergeGroup(data)
    if (res.success && res.data) {
      return res.data
    }
    throw new Error(res.message || '创建合并计费失败')
  } catch (error) {
    console.error('创建合并计费失败:', error)
    throw error
  }
}

/**
 * 获取合并计费组列表
 */
export const fetchMergeGroups = async (params = {}) => {
  try {
    const res = await apiGetMergeGroups(params)
    return res.data || { data: [], total: 0 }
  } catch (error) {
    console.error('获取合并计费组失败:', error)
    return { data: [], total: 0 }
  }
}

/**
 * 取消合并计费
 */
export const cancelMergeGroup = async (groupId) => {
  try {
    const res = await apiDeleteMergeGroup(groupId)
    return res.success
  } catch (error) {
    console.error('取消合并计费失败:', error)
    return false
  }
}
