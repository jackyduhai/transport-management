import request from '@/utils/request'

export function getOtherFeeRules(params) {
  return request({
    url: '/other-fee-rules',
    method: 'get',
    params,
  })
}

export function createOtherFeeRule(data) {
  return request({
    url: '/other-fee-rules',
    method: 'post',
    data,
  })
}

export function updateOtherFeeRule(id, data) {
  return request({
    url: `/other-fee-rules/${id}`,
    method: 'put',
    data,
  })
}

export function deleteOtherFeeRule(id) {
  return request({
    url: `/other-fee-rules/${id}`,
    method: 'delete',
  })
}
