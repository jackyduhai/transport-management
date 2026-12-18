import request from '@/utils/request'

// 用户管理
export function getUsers(params) {
  return request({
    url: '/users',
    method: 'get',
    params,
  })
}

export function createUser(data) {
  return request({
    url: '/users',
    method: 'post',
    data,
  })
}

export function updateUser(id, data) {
  return request({
    url: `/users/${id}`,
    method: 'put',
    data,
  })
}

export function deleteUser(id) {
  return request({
    url: `/users/${id}`,
    method: 'delete',
  })
}

// 健康检查
export function getHealthCheck() {
  return request({
    url: '/monitoring/health',
    method: 'get',
  })
}

// 性能监控
export function getPerformanceMetrics() {
  return request({
    url: '/monitoring/performance',
    method: 'get',
  })
}

// 数据备份
export function backupDatabase() {
  return request({
    url: '/monitoring/backup',
    method: 'post',
  })
}
