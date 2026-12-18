// 事件总线 - 用于组件间通信
import { ref, watch } from 'vue'

// 创建全局事件中心
const eventCenter = {
  events: {},
  
  // 订阅事件
  on(event, callback) {
    if (!this.events[event]) {
      this.events[event] = []
    }
    this.events[event].push(callback)
    
    // 返回取消订阅函数
    return () => {
      this.events[event] = this.events[event].filter(cb => cb !== callback)
    }
  },
  
  // 触发事件
  emit(event, data) {
    if (this.events[event]) {
      this.events[event].forEach(callback => {
        try {
          callback(data)
        } catch (error) {
          console.error(`事件处理错误 [${event}]:`, error)
        }
      })
    }
  },
  
  // 取消所有订阅
  off(event) {
    if (event) {
      delete this.events[event]
    } else {
      this.events = {}
    }
  }
}

// 车型相关事件
export const VEHICLE_EVENTS = {
  NAME_CHANGED: 'vehicle:name-changed',      // 车型名称变更
  TYPE_UPDATED: 'vehicle:type-updated',      // 车型信息更新
  TYPE_DELETED: 'vehicle:type-deleted',      // 车型删除
  TYPE_ADDED: 'vehicle:type-added'           // 车型新增
}

// 运费规则相关事件
export const FREIGHT_RULE_EVENTS = {
  RULE_UPDATED: 'freight-rule:updated',      // 规则更新
  RULE_DELETED: 'freight-rule:deleted',      // 规则删除
  RULE_ADDED: 'freight-rule:added'           // 规则新增
}

// 使用事件总线的组合式函数
export function useEventBus() {
  return {
    // 订阅事件
    on: (event, callback) => eventCenter.on(event, callback),
    
    // 触发事件
    emit: (event, data) => eventCenter.emit(event, data),
    
    // 取消订阅
    off: (event) => eventCenter.off(event)
  }
}

// 全局事件总线实例
export const eventBus = {
  on: (event, callback) => eventCenter.on(event, callback),
  emit: (event, data) => eventCenter.emit(event, data),
  off: (event) => eventCenter.off(event)
}

export default eventBus
