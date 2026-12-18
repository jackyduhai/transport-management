import request from '@/utils/request'

// 发货单列表
export function getDeliveryOrders(params) {
  return request({
    url: '/delivery-orders',
    method: 'get',
    params,
  })
}

// 发货单详情
export function getDeliveryOrder(id) {
  return request({
    url: `/delivery-orders/${id}`,
    method: 'get',
  })
}

// 创建发货单
export function createDeliveryOrder(data) {
  return request({
    url: '/delivery-orders',
    method: 'post',
    data,
  })
}

// 更新发货单
export function updateDeliveryOrder(id, data) {
  return request({
    url: `/delivery-orders/${id}`,
    method: 'put',
    data,
  })
}

// 删除发货单
export function deleteDeliveryOrder(id) {
  return request({
    url: `/delivery-orders/${id}`,
    method: 'delete',
  })
}

// 运费试算
export function calculateFreight(data) {
  return request({
    url: '/delivery-orders/calculate-freight',
    method: 'post',
    data,
  })
}

// 检查单号是否可用
export function checkOrderNo(orderNo) {
  return request({
    url: '/delivery-orders/check-order-no',
    method: 'get',
    params: { order_no: orderNo },
  })
}

// 获取地区数据
export function getProvinces() {
  return request({
    url: '/delivery-orders/provinces',
    method: 'get',
  })
}
