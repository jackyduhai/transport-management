import request from '@/utils/request'

export function getVehicleTypes(params) {
  return request({
    url: '/vehicle-types',
    method: 'get',
    params,
  })
}

export function createVehicleType(data) {
  return request({
    url: '/vehicle-types',
    method: 'post',
    data,
  })
}

export function updateVehicleType(id, data) {
  return request({
    url: `/vehicle-types/${id}`,
    method: 'put',
    data,
  })
}

export function deleteVehicleType(id) {
  return request({
    url: `/vehicle-types/${id}`,
    method: 'delete',
  })
}
