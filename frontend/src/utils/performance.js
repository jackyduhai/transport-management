/**
 * 性能监控工具
 */

/**
 * 测量函数执行时间
 */
export function measurePerformance(fn, name) {
  return function(...args) {
    const start = performance.now()
    const result = fn.apply(this, args)
    const end = performance.now()
    
    console.log(`[Performance] ${name} took ${(end - start).toFixed(2)}ms`)
    
    // 发送到监控系统
    if (window.gtag) {
      window.gtag('event', 'timing_complete', {
        name: name,
        value: Math.round(end - start)
      })
    }
    
    return result
  }
}

/**
 * 防抖函数
 */
export function debounce(fn, delay = 300) {
  let timer = null
  return function(...args) {
    if (timer) clearTimeout(timer)
    timer = setTimeout(() => {
      fn.apply(this, args)
    }, delay)
  }
}

/**
 * 节流函数
 */
export function throttle(fn, limit = 300) {
  let inThrottle
  return function(...args) {
    if (!inThrottle) {
      fn.apply(this, args)
      inThrottle = true
      setTimeout(() => inThrottle = false, limit)
    }
  }
}

/**
 * 请求动画帧节流
 */
export function rafThrottle(fn) {
  let ticking = false
  return function(...args) {
    if (!ticking) {
      requestAnimationFrame(() => {
        fn.apply(this, args)
        ticking = false
      })
      ticking = true
    }
  }
}

/**
 * 长任务分割
 * 将大任务分割成小块，避免阻塞主线程
 */
export function scheduleTask(tasks, options = {}) {
  const {
    chunkSize = 10,
    delay = 0,
    onProgress = null,
    onComplete = null
  } = options
  
  let index = 0
  
  function runChunk() {
    const chunk = tasks.slice(index, index + chunkSize)
    
    chunk.forEach((task, i) => {
      task(index + i)
    })
    
    index += chunkSize
    
    if (onProgress) {
      onProgress(index, tasks.length)
    }
    
    if (index < tasks.length) {
      setTimeout(runChunk, delay)
    } else {
      if (onComplete) {
        onComplete()
      }
    }
  }
  
  runChunk()
}

/**
 * 虚拟滚动计算
 */
export function useVirtualScroll(options = {}) {
  const {
    itemHeight = 50,
    containerHeight = 500,
    bufferSize = 5
  } = options
  
  return {
    // 计算可见区域
    calculateVisibleRange(scrollTop, totalCount) {
      const startIndex = Math.floor(scrollTop / itemHeight)
      const visibleCount = Math.ceil(containerHeight / itemHeight)
      
      const start = Math.max(0, startIndex - bufferSize)
      const end = Math.min(totalCount, startIndex + visibleCount + bufferSize)
      
      return {
        start,
        end,
        offsetY: start * itemHeight,
        visibleCount: end - start
      }
    },
    
    // 计算总高度
    calculateTotalHeight(totalCount) {
      return totalCount * itemHeight
    }
  }
}

/**
 * 资源预加载
 */
export function preloadResources(resources) {
  resources.forEach(resource => {
    const link = document.createElement('link')
    link.rel = 'preload'
    link.as = resource.type || 'script'
    
    if (resource.type === 'font') {
      link.type = 'font/woff2'
      link.crossOrigin = 'anonymous'
    }
    
    link.href = resource.url
    document.head.appendChild(link)
  })
}

/**
 * 图片预加载
 */
export function preloadImages(urls) {
  return Promise.all(
    urls.map(url => {
      return new Promise((resolve, reject) => {
        const img = new Image()
        img.onload = resolve
        img.onerror = reject
        img.src = url
      })
    })
  )
}

/**
 * 获取性能指标
 */
export function getPerformanceMetrics() {
  const metrics = {}
  
  // 导航计时
  if (window.performance && window.performance.timing) {
    const timing = window.performance.timing
    metrics.dns = timing.domainLookupEnd - timing.domainLookupStart
    metrics.tcp = timing.connectEnd - timing.connectStart
    metrics.ttfb = timing.responseStart - timing.requestStart
    metrics.domParse = timing.domComplete - timing.domLoading
    metrics.load = timing.loadEventEnd - timing.navigationStart
  }
  
  // Web Vitals
  if (window.performance && window.performance.getEntriesByType) {
    const paintEntries = window.performance.getEntriesByType('paint')
    paintEntries.forEach(entry => {
      if (entry.name === 'first-contentful-paint') {
        metrics.fcp = entry.startTime
      }
      if (entry.name === 'first-paint') {
        metrics.fp = entry.startTime
      }
    })
    
    // LCP
    const lcpEntries = window.performance.getEntriesByType('largest-contentful-paint')
    if (lcpEntries.length > 0) {
      metrics.lcp = lcpEntries[lcpEntries.length - 1].startTime
    }
  }
  
  return metrics
}

/**
 * 监控长任务
 */
export function observeLongTasks(callback) {
  if ('PerformanceObserver' in window) {
    const observer = new PerformanceObserver((list) => {
      for (const entry of list.getEntries()) {
        if (entry.duration > 50) { // 超过 50ms 认为是长任务
          callback({
            duration: entry.duration,
            startTime: entry.startTime,
            entryType: entry.entryType
          })
        }
      }
    })
    
    observer.observe({ entryTypes: ['longtask'] })
    return observer
  }
  return null
}

/**
 * 内存使用监控
 */
export function getMemoryUsage() {
  if (window.performance && window.performance.memory) {
    const memory = window.performance.memory
    return {
      usedJSHeapSize: memory.usedJSHeapSize,
      totalJSHeapSize: memory.totalJSHeapSize,
      jsHeapSizeLimit: memory.jsHeapSizeLimit,
      usagePercent: (memory.usedJSHeapSize / memory.jsHeapSizeLimit * 100).toFixed(2)
    }
  }
  return null
}

export default {
  measurePerformance,
  debounce,
  throttle,
  rafThrottle,
  scheduleTask,
  useVirtualScroll,
  preloadResources,
  preloadImages,
  getPerformanceMetrics,
  observeLongTasks,
  getMemoryUsage
}
