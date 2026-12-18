import request from '@/utils/request'

// 回单对比列表
export function getReceiptComparisons(params) {
  return request({
    url: '/receipt-comparison',
    method: 'get',
    params,
  })
}

// 回单对比详情
export function getReceiptComparison(id) {
  return request({
    url: `/receipt-comparison/${id}`,
    method: 'get',
  })
}

// 更新回单对比
export function updateReceiptComparison(id, data) {
  return request({
    url: `/receipt-comparison/${id}`,
    method: 'put',
    data,
  })
}
