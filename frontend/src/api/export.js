import request from '@/utils/request'

// 导出发货单
export function exportDeliveryOrders(params) {
  return request({
    url: '/export/delivery-orders',
    method: 'get',
    params,
  })
}

// 导出报价单
export function exportQuotations(params) {
  return request({
    url: '/export/quotations',
    method: 'get',
    params,
  })
}

// 导出回单对比
export function exportReceiptComparisons(params) {
  return request({
    url: '/export/receipt-comparisons',
    method: 'get',
    params,
  })
}

// 导出 Excel（异步）
export function asyncExport(type, params) {
  return request({
    url: '/export/async',
    method: 'post',
    data: {
      type,
      params,
    },
  })
}
