import request from '@/utils/request'

// 合并计费预览
export function previewMerge(data) {
  return request({
    url: '/order-merge-groups/preview',
    method: 'post',
    data,
  })
}

// 创建合并组
export function createMergeGroup(data) {
  return request({
    url: '/order-merge-groups',
    method: 'post',
    data,
  })
}

// 合并组列表
export function getMergeGroups(params) {
  return request({
    url: '/order-merge-groups',
    method: 'get',
    params,
  })
}

// 合并组详情
export function getMergeGroup(id) {
  return request({
    url: `/order-merge-groups/${id}`,
    method: 'get',
  })
}

// 删除合并组
export function deleteMergeGroup(id) {
  return request({
    url: `/order-merge-groups/${id}`,
    method: 'delete',
  })
}

// 可合并订单列表
export function getAvailableOrders(params) {
  return request({
    url: '/order-merge-groups/available-orders',
    method: 'get',
    params,
  })
}
