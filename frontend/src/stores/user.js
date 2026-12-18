import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import request from '@/utils/request'

export const useUserStore = defineStore('user', () => {
  // State
  const token = ref(localStorage.getItem('token') || '')
  const userInfo = ref(JSON.parse(localStorage.getItem('user') || '{}'))

  // Getters
  const isLoggedIn = computed(() => !!token.value)
  const username = computed(() => userInfo.value.username || userInfo.value.name || '')
  const role = computed(() => userInfo.value.role || '')

  // Actions
  const setToken = (newToken) => {
    token.value = newToken
    localStorage.setItem('token', newToken)
  }

  const setUserInfo = (info) => {
    userInfo.value = info
    localStorage.setItem('user', JSON.stringify(info))
  }

  const login = async (credentials) => {
    try {
      const res = await request({
        url: '/login',
        method: 'post',
        data: {
          username: credentials.username,
          password: credentials.password
        }
      })

      if (res.success && res.data?.token) {
        const { token: newToken, user } = res.data
        setToken(newToken)
        setUserInfo(user || {})
        return { success: true }
      }

      return { success: false, message: res.message || '登录失败' }
    } catch (error) {
      console.error('Login error:', error)
      return { success: false, message: error.message || '登录失败，请检查网络连接' }
    }
  }

  const fetchCurrentUser = async () => {
    try {
      const res = await request({
        url: '/user',
        method: 'get'
      })
      if (res.success && res.data) {
        setUserInfo(res.data)
        return res.data
      }
      return null
    } catch (error) {
      console.error('Fetch user error:', error)
      logout()
      return null
    }
  }

  const logout = () => {
    token.value = ''
    userInfo.value = {}
    localStorage.removeItem('token')
    localStorage.removeItem('user')
  }

  return {
    token,
    userInfo,
    isLoggedIn,
    username,
    role,
    setToken,
    setUserInfo,
    login,
    fetchCurrentUser,
    logout
  }
})
