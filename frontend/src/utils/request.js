import axios from 'axios'
import { ElMessage } from 'element-plus'

// 创建 axios 实例
const request = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || '/api',
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
})

// 请求拦截器：注入 token
request.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// 响应拦截器：统一处理
request.interceptors.response.use(
  (response) => {
    const res = response.data

    // 如果后端返回的格式是 { success: true, data: ... }，直接返回 data
    if (res && typeof res === 'object' && 'success' in res) {
      return res
    }

    return res
  },
  (error) => {
    const message = error.response?.data?.message || error.message || '请求失败'

    // 401 未授权，跳转登录
    if (error.response?.status === 401) {
      localStorage.removeItem('token')
      localStorage.removeItem('user')
      window.location.href = '/login'
      return Promise.reject(new Error('登录已过期，请重新登录'))
    }

    // 403 权限不足
    if (error.response?.status === 403) {
      ElMessage.error('权限不足，无法访问')
      return Promise.reject(error)
    }

    // 其他错误
    ElMessage.error(message)
    return Promise.reject(error)
  }
)

export default request
