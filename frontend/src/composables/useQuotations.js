import { getQuotations as getQuotationsApi, getQuotation, createQuotation as createQuotationApi, updateQuotation as updateQuotationApi, deleteQuotation as deleteQuotationApi, batchUpdateInvoiceStatus } from '@/api/quotations'

/**
 * 获取报价单列表
 */
export const getQuotationsList = async (params = {}) => {
  try {
    const res = await getQuotationsApi(params)
    return res.data || { data: [], total: 0 }
  } catch (error) {
    console.error('获取报价单列表失败:', error)
    throw error
  }
}

// Backwards-compatible name used by the quotation view.
export const getQuotations = getQuotationsList

/**
 * 获取报价单详情
 */
export const getQuotationDetail = async (id) => {
  try {
    const res = await getQuotation(id)
    return res.data
  } catch (error) {
    console.error('获取报价单详情失败:', error)
    throw error
  }
}

/**
 * 创建报价单
 */
export const createQuotation = async (data) => {
  try {
    const res = await createQuotationApi(data)
    return res
  } catch (error) {
    console.error('创建报价单失败:', error)
    throw error
  }
}

/**
 * 更新报价单
 */
export const updateQuotation = async (id, data) => {
  try {
    const res = await updateQuotationApi(id, data)
    return res
  } catch (error) {
    console.error('更新报价单失败:', error)
    throw error
  }
}

/**
 * 删除报价单
 */
export const deleteQuotation = async (id) => {
  try {
    const res = await deleteQuotationApi(id)
    return res
  } catch (error) {
    console.error('删除报价单失败:', error)
    throw error
  }
}

/**
 * 批量设置发票状态
 */
export const batchInvoiceQuotation = async (data) => {
  try {
    const res = await batchUpdateInvoiceStatus(data)
    return res
  } catch (error) {
    console.error('批量设置发票状态失败:', error)
    throw error
  }
}
