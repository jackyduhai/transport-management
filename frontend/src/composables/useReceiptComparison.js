import { getReceiptComparisons as getReceiptComparisonsApi, getReceiptComparison, updateReceiptComparison as updateReceiptComparisonApi } from '@/api/receiptComparison'

/**
 * 获取回执单对比列表
 */
export const getReceiptComparisonsList = async (params = {}) => {
  try {
    const res = await getReceiptComparisonsApi(params)
    return res.data || { data: [], total: 0 }
  } catch (error) {
    console.error('获取回执单对比列表失败:', error)
    throw error
  }
}

export const getReceiptComparisons = getReceiptComparisonsList

/**
 * 获取回执单对比详情
 */
export const getReceiptComparisonDetail = async (id) => {
  try {
    const res = await getReceiptComparison(id)
    return res.data
  } catch (error) {
    console.error('获取回执单对比详情失败:', error)
    throw error
  }
}

/**
 * 更新回执信息
 */
export const updateReceiptComparison = async (id, data) => {
  try {
    const res = await updateReceiptComparisonApi(id, data)
    return res.data
  } catch (error) {
    console.error('更新回执信息失败:', error)
    throw error
  }
}
