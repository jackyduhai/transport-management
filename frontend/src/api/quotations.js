import request from '@/utils/request'

// 报价单列表
export function getQuotations(params) {
  return request({
    url: '/quotations',
    method: 'get',
    params,
  })
}

// 报价单详情
export function getQuotation(id) {
  return request({
    url: `/quotations/${id}`,
    method: 'get',
  })
}

// 创建报价单
export function createQuotation(data) {
  return request({
    url: '/quotations',
    method: 'post',
    data,
  })
}

// 更新报价单
export function updateQuotation(id, data) {
  return request({
    url: `/quotations/${id}`,
    method: 'put',
    data,
  })
}

// 删除报价单
export function deleteQuotation(id) {
  return request({
    url: `/quotations/${id}`,
    method: 'delete',
  })
}

// 报价单历史版本
export function getQuotationHistory(id) {
  return request({
    url: `/quotations/${id}/history`,
    method: 'get',
  })
}

// 重新计算报价单
export function recalculateQuotation(id) {
  return request({
    url: `/quotations/${id}/recalculate`,
    method: 'post',
  })
}

// 批量更新发票状态
export function batchUpdateInvoiceStatus(data) {
  return request({
    url: '/quotations/batch-invoice',
    method: 'post',
    data,
  })
}
