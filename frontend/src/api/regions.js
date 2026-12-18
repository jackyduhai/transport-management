import request from '@/utils/request'

export function getProvinces() {
  return request({
    url: '/regions/provinces',
    method: 'get',
  })
}

export function getCities(params) {
  return request({
    url: '/regions/cities',
    method: 'get',
    params,
  })
}

export function getDistricts(params) {
  return request({
    url: '/regions/districts',
    method: 'get',
    params,
  })
}
