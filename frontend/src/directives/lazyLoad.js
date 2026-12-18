/**
 * 图片懒加载指令
 * 使用 Intersection Observer API 实现
 */

const lazyLoad = {
  mounted(el, binding) {
    // 保存原始 src
    const originalSrc = binding.value
    el.dataset.src = originalSrc
    
    // 设置占位图或默认背景
    el.style.opacity = '0'
    el.style.transition = 'opacity 0.3s'
    
    // 创建 Intersection Observer
    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting) {
          // 图片进入视口，开始加载
          loadImage(el, originalSrc)
          observer.unobserve(el)
        }
      })
    }, {
      rootMargin: '50px', // 提前 50px 开始加载
      threshold: 0.01
    })
    
    // 开始观察
    observer.observe(el)
    
    // 保存 observer 实例用于清理
    el._lazyObserver = observer
  },
  
  unmounted(el) {
    // 清理 observer
    if (el._lazyObserver) {
      el._lazyObserver.disconnect()
      delete el._lazyObserver
    }
  }
}

/**
 * 加载图片
 */
function loadImage(el, src) {
  const img = new Image()
  
  img.onload = () => {
    el.src = src
    el.style.opacity = '1'
    el.classList.add('lazy-loaded')
  }
  
  img.onerror = () => {
    // 加载失败，显示默认图
    el.src = '/images/default-image.png'
    el.style.opacity = '1'
    el.classList.add('lazy-error')
  }
  
  img.src = src
}

/**
 * 组件懒加载（用于异步组件）
 */
export function lazyComponent(importFn, options = {}) {
  const {
    delay = 200,
    retry = 3,
    loadingComponent = null,
    errorComponent = null
  } = options
  
  return () => ({
    component: importFn(),
    loading: loadingComponent,
    error: errorComponent,
    delay,
    timeout: 10000,
    retry
  })
}

/**
 * 路由懒加载（带加载提示）
 */
export function lazyRoute(importFn, chunkName) {
  return () => {
    // 显示加载提示
    const loading = document.createElement('div')
    loading.className = 'route-loading'
    loading.innerHTML = `
      <div class="loading-spinner">
        <div class="spinner"></div>
        <p>页面加载中...</p>
      </div>
    `
    document.body.appendChild(loading)
    
    return importFn().finally(() => {
      // 移除加载提示
      if (loading.parentNode) {
        loading.parentNode.removeChild(loading)
      }
    })
  }
}

export default lazyLoad
