import request from '@/utils/request'

export function getFreightRules(params) {
  return request({
    url: '/freight-rules',
    method: 'get',
    params,
  })
}

export function getFreightRule(id) {
  return request({
    url: `/freight-rules/${id}`,
    method: 'get',
  })
}

export function createFreightRule(data) {
  return request({
    url: '/freight-rules',
    method: 'post',
    data,
  })
}

export function updateFreightRule(id, data) {
  return request({
    url: `/freight-rules/${id}`,
    method: 'put',
    data,
  })
}

export function deleteFreightRule(id) {
  return request({
    url: `/freight-rules/${id}`,
    method: 'delete',
  })
}

// 批量打折（后端 FreightRuleController::batchDiscount）
export function batchDiscountFreightRules(data) {
  return request({
    url: '/freight-rules/batch-discount',
    method: 'post',
    data,
  })
}

// 批量指定价格（后端 FreightRuleController::batchSetPrice）
export function batchSetFreightRulePrice(data) {
  return request({
    url: '/freight-rules/batch-set-price',
    method: 'post',
    data,
  })
}

// 运费规则矩阵
export function getFreightRuleMatrix(params) {
  return request({
    url: '/freight-rules/matrix',
    method: 'get',
    params,
  })
}

// 导出运费规则 Excel（后端返回二进制流）
export function exportFreightRules(params) {
  return request({
    url: '/freight-rules/export',
    method: 'get',
    params,
    responseType: 'blob',
  })
}
