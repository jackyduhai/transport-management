import request from '@/utils/request'

// 仪表盘数据
export function getDashboardData(params) {
  return request({
    url: '/reports/dashboard',
    method: 'get',
    params,
  })
}

// 运费趋势
export function getFreightTrend(params) {
  return request({
    url: '/reports/freight-trend',
    method: 'get',
    params,
  })
}

// 地区分布
export function getRegionDistribution(params) {
  return request({
    url: '/reports/region-distribution',
    method: 'get',
    params,
  })
}

// 客户排名
export function getCustomerRanking(params) {
  return request({
    url: '/reports/customer-ranking',
    method: 'get',
    params,
  })
}
