import request from '@/utils/request'

export function getTransportCycles(params) {
  return request({
    url: '/transport-cycles',
    method: 'get',
    params,
  })
}

export function getTransportCycle(id) {
  return request({
    url: `/transport-cycles/${id}`,
    method: 'get',
  })
}

export function createTransportCycle(data) {
  return request({
    url: '/transport-cycles',
    method: 'post',
    data,
  })
}

export function updateTransportCycle(id, data) {
  return request({
    url: `/transport-cycles/${id}`,
    method: 'put',
    data,
  })
}

export function deleteTransportCycle(id) {
  return request({
    url: `/transport-cycles/${id}`,
    method: 'delete',
  })
}

export function lookupTransportCycle(params) {
  return request({
    url: '/transport-cycles/lookup',
    method: 'get',
    params,
  })
}

export function batchUpdateTransportCycles(items) {
  return request({
    url: '/transport-cycles/batch-update',
    method: 'post',
    data: { items },
  })
}
