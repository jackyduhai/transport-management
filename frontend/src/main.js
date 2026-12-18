import { createApp } from 'vue'
import { createPinia } from 'pinia'
import ElementPlus from 'element-plus'
import * as ElementPlusIconsVue from '@element-plus/icons-vue'
import 'element-plus/dist/index.css'
import zhCn from 'element-plus/dist/locale/zh-cn.mjs'

// 导入飞书主题样式
import './styles/feishu-theme.css'

// 导入全局列表样式统一
import './styles/global-list-styles.css'

// 导入性能优化工具
import { getPerformanceMetrics, observeLongTasks } from './utils/performance'
import lazyLoad from './directives/lazyLoad'

import App from './App.vue'
import router from './router'
import request from './utils/request'
import axios from 'axios'

const app = createApp(App)

// 全局 axios 默认请求头：不少页面直接使用裸 axios（而非 utils/request 封装），
// 若不带 Authorization，请求会被后端 401 拒绝，表现为列表「暂无数据」。
// 在这里统一注入，避免逐个页面修改；请求时以 localStorage 中的最新 token 为准。
axios.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token && !config.headers?.Authorization) {
    config.headers = config.headers || {}
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

// 注册所有图标（按需加载优化）
const commonIcons = [
  'HomeFilled', 'User', 'Box', 'Document', 'Money', 'Setting', 
  'TrendCharts', 'Odometer', 'Search', 'Plus', 'Edit', 'Delete',
  'View', 'Download', 'Upload', 'Refresh', 'ArrowLeft', 'ArrowRight'
]

for (const [key, component] of Object.entries(ElementPlusIconsVue)) {
  if (commonIcons.includes(key)) {
    app.component(key, component)
  }
}

// 注册懒加载指令
app.directive('lazy', lazyLoad)

// 配置 Element Plus 使用飞书主题色
app.use(ElementPlus, {
  locale: zhCn,
  zIndex: 3000,
  autoImportCss: true,
})

// 全局配置
app.config.globalProperties.$ELEMENT = {
  size: 'default',
  zIndex: 3000,
}

// 性能监控（开发环境）
if (import.meta.env.DEV && import.meta.env.VITE_ENABLE_PERFORMANCE_MONITOR === 'true') {
  window.addEventListener('load', () => {
    setTimeout(() => {
      const metrics = getPerformanceMetrics()
      console.log('[Performance Metrics]', metrics)
    }, 0)
  })
  
  observeLongTasks((task) => {
    console.warn('[Long Task Detected]', task)
  })
}

// 全局错误处理
app.config.errorHandler = (err, vm, info) => {
  console.error('[Global Error]', err, info)
}

// 全局警告处理
app.config.warnHandler = (msg, vm, trace) => {
  console.warn('[Global Warning]', msg, trace)
}

app.use(createPinia())
app.use(router)

// 注入统一 request 实例
app.config.globalProperties.$request = request

app.mount('#app')

// 预加载关键资源
if ('requestIdleCallback' in window) {
  requestIdleCallback(() => {
    import('@element-plus/icons-vue').then(() => {
      console.log('[Preload] Icons loaded')
    })
  })
}