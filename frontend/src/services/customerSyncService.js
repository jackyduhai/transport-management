/**
 * 客户数据同步服务
 * 负责客户信息变更时同步更新发货单、报价等关联模块的数据
 */

import { ElMessage } from 'element-plus'

// 同步日志存储键
const SYNC_LOG_KEY = 'customerSyncLogs'
const SYNC_PENDING_KEY = 'customerSyncPending'

/**
 * 获取同步日志
 */
export const getSyncLogs = () => {
  try {
    const logs = localStorage.getItem(SYNC_LOG_KEY)
    return logs ? JSON.parse(logs) : []
  } catch (error) {
    console.error('读取同步日志失败:', error)
    return []
  }
}

/**
 * 保存同步日志
 */
export const saveSyncLog = (log) => {
  try {
    const logs = getSyncLogs()
    logs.unshift(log)
    // 只保留最近100条日志
    if (logs.length > 100) {
      logs.pop()
    }
    localStorage.setItem(SYNC_LOG_KEY, JSON.stringify(logs))
  } catch (error) {
    console.error('保存同步日志失败:', error)
  }
}

/**
 * 创建同步日志条目
 */
const createSyncLog = (customerId, customerName, changes, status, message = '') => {
  return {
    id: Date.now(),
    customerId,
    customerName,
    changes,
    status,
    message,
    timestamp: new Date().toISOString()
  }
}

/**
 * 同步客户信息到发货单
 * @param {Object} customer - 客户对象
 * @param {Array} changedFields - 变更的字段列表
 * @returns {Object} 同步结果
 */
export const syncCustomerToOrders = (customer, changedFields) => {
  const results = {
    success: false,
    updatedCount: 0,
    errors: []
  }

  try {
    const ordersStr = localStorage.getItem('deliveryOrders')
    if (!ordersStr) {
      return { ...results, message: '没有找到发货单数据' }
    }

    const orders = JSON.parse(ordersStr)
    let updated = false

    const updatedOrders = orders.map(order => {
      // 检查发货单是否属于该客户（使用宽松比较，处理数字/字符串类型不一致问题）
      if (order.customer_id == customer.id || String(order.customer_id) === String(customer.id)) {
        const updates = {}

        // 同步客户名称
        if (changedFields.includes('customer_name') && customer.customer_name) {
          updates.customer_name = customer.customer_name
        }

        // 同步联系人
        if (changedFields.includes('contact_person') && customer.contact_person !== undefined) {
          updates.contact_name = customer.contact_person
        }

        // 同步联系电话
        if (changedFields.includes('contact_phone') && customer.contact_phone !== undefined) {
          updates.contact_phone = customer.contact_phone
        }

        // 同步销售人员
        if (changedFields.includes('sales_person') && customer.sales_person) {
          updates.sales_person = customer.sales_person
        }

        if (Object.keys(updates).length > 0) {
          updated = true
          results.updatedCount++
          return { ...order, ...updates }
        }
      }
      return order
    })

    if (updated) {
      localStorage.setItem('deliveryOrders', JSON.stringify(updatedOrders))
      results.success = true
    }

    return results
  } catch (error) {
    console.error('同步客户信息到发货单失败:', error)
    results.errors.push(error.message)
    return results
  }
}

/**
 * 同步客户信息到报价单
 * @param {Object} customer - 客户对象
 * @param {Array} changedFields - 变更的字段列表
 * @returns {Object} 同步结果
 */
export const syncCustomerToQuotations = (customer, changedFields) => {
  const results = {
    success: false,
    updatedCount: 0,
    errors: []
  }

  try {
    const quotationsStr = localStorage.getItem('quotations')
    if (!quotationsStr) {
      return { ...results, message: '没有找到报价单数据' }
    }

    const quotations = JSON.parse(quotationsStr)
    let updated = false

    const updatedQuotations = quotations.map(quotation => {
      // 检查报价单是否属于该客户
      // 检查报价单是否属于该客户（使用宽松比较，处理数字/字符串类型不一致问题）
      if (quotation.customer_id == customer.id || String(quotation.customer_id) === String(customer.id)) {
        const updates = {}
        const orderUpdates = {}

        // 同步客户名称
        if (changedFields.includes('customer_name') && customer.customer_name) {
          updates.customer_name = customer.customer_name
          if (quotation.order) {
            orderUpdates.customer_name = customer.customer_name
          }
        }

        // 同步联系人
        if (changedFields.includes('contact_person') && customer.contact_person !== undefined) {
          updates.contact_name = customer.contact_person
          if (quotation.order) {
            orderUpdates.contact_name = customer.contact_person
          }
        }

        // 同步联系电话
        if (changedFields.includes('contact_phone') && customer.contact_phone !== undefined) {
          updates.contact_phone = customer.contact_phone
          if (quotation.order) {
            orderUpdates.contact_phone = customer.contact_phone
          }
        }

        // 同步销售人员
        if (changedFields.includes('sales_person') && customer.sales_person) {
          updates.sales_name = customer.sales_person
          if (quotation.order) {
            orderUpdates.sales_name = customer.sales_person
          }
        }

        if (Object.keys(updates).length > 0) {
          updated = true
          results.updatedCount++
          // 同时更新根级别字段和 order 对象中的字段
          return {
            ...quotation,
            ...updates,
            order: quotation.order ? { ...quotation.order, ...orderUpdates } : quotation.order
          }
        }
      }
      return quotation
    })

    if (updated) {
      localStorage.setItem('quotations', JSON.stringify(updatedQuotations))
      results.success = true
    }

    return results
  } catch (error) {
    console.error('同步客户信息到报价单失败:', error)
    results.errors.push(error.message)
    return results
  }
}

/**
 * 执行完整的客户信息同步
 * @param {Object} customer - 客户对象
 * @param {Array} changedFields - 变更的字段列表
 * @param {Object} options - 同步选项
 * @returns {Object} 同步结果
 */
export const syncCustomerToAll = async (customer, changedFields, options = {}) => {
  const { showMessage = true, logEnabled = true } = options

  const syncResult = {
    success: true,
    timestamp: new Date().toISOString(),
    customerId: customer.id,
    customerName: customer.customer_name,
    changedFields,
    ordersSync: null,
    quotationsSync: null,
    errors: []
  }

  try {
    console.log(`[客户同步] 开始同步客户 "${customer.customer_name}" 的变更:`, changedFields)

    // 同步到发货单
    syncResult.ordersSync = syncCustomerToOrders(customer, changedFields)
    if (!syncResult.ordersSync.success && syncResult.ordersSync.errors.length > 0) {
      syncResult.errors.push(...syncResult.ordersSync.errors)
    }

    // 同步到报价单
    syncResult.quotationsSync = syncCustomerToQuotations(customer, changedFields)
    if (!syncResult.quotationsSync.success && syncResult.quotationsSync.errors.length > 0) {
      syncResult.errors.push(...syncResult.quotationsSync.errors)
    }

    // 判断是否完全成功
    syncResult.success = syncResult.errors.length === 0

    // 记录日志
    if (logEnabled) {
      const log = createSyncLog(
        customer.id,
        customer.customer_name,
        changedFields,
        syncResult.success ? 'success' : 'partial',
        syncResult.errors.join('; ')
      )
      saveSyncLog(log)
    }

    // 显示提示消息
    if (showMessage) {
      const ordersCount = syncResult.ordersSync?.updatedCount || 0
      const quotationsCount = syncResult.quotationsSync?.updatedCount || 0

      if (syncResult.success) {
        if (ordersCount > 0 || quotationsCount > 0) {
          ElMessage.success(`客户信息已同步：更新 ${ordersCount} 条发货单，${quotationsCount} 条报价单`)
        }
      } else {
        ElMessage.warning('客户信息同步部分失败，请查看日志')
      }
    }

    console.log('[客户同步] 同步完成:', syncResult)
    return syncResult

  } catch (error) {
    console.error('[客户同步] 同步失败:', error)
    syncResult.success = false
    syncResult.errors.push(error.message)

    if (logEnabled) {
      const log = createSyncLog(
        customer.id,
        customer.customer_name,
        changedFields,
        'failed',
        error.message
      )
      saveSyncLog(log)
    }

    if (showMessage) {
      ElMessage.error('客户信息同步失败: ' + error.message)
    }

    return syncResult
  }
}

/**
 * 获取字段变更列表
 * @param {Object} oldData - 旧数据
 * @param {Object} newData - 新数据
 * @returns {Array} 变更的字段列表
 */
export const getChangedFields = (oldData, newData) => {
  const changedFields = []
  const fieldsToCheck = [
    'customer_name',
    'contact_person',
    'contact_phone',
    'sales_person',
    'province',
    'city',
    'district',
    'detail_address'
  ]

  fieldsToCheck.forEach(field => {
    if (oldData[field] !== newData[field]) {
      changedFields.push(field)
    }
  })

  return changedFields
}

/**
 * 修复历史数据 - 将客户信息同步到所有关联的发货单和报价单
 * 用于修复初始化时 contact_name 为空的问题
 * @param {Object} customer - 客户对象
 * @returns {Object} 修复结果
 */
export const fixCustomerDataSync = async (customer) => {
  const result = {
    success: false,
    ordersUpdated: 0,
    quotationsUpdated: 0,
    message: ''
  }

  try {
    console.log(`[数据修复] 开始修复客户 "${customer.customer_name}" 的关联数据`)

    // 修复发货单 - 直接操作数据
    const ordersStr = localStorage.getItem('deliveryOrders')
    if (ordersStr) {
      const orders = JSON.parse(ordersStr)
      let ordersUpdated = false

      const updatedOrders = orders.map(order => {
        // 使用宽松比较，处理数字/字符串类型不一致问题
        if (order.customer_id == customer.id || String(order.customer_id) === String(customer.id)) {
          const updates = {}

          // 强制更新所有客户相关字段
          if (customer.customer_name) {
            updates.customer_name = customer.customer_name
          }
          if (customer.contact_person !== undefined) {
            updates.contact_name = customer.contact_person
          }
          if (customer.contact_phone !== undefined && customer.contact_phone !== '') {
            updates.contact_phone = customer.contact_phone
          }
          if (customer.sales_person) {
            updates.sales_person = customer.sales_person
          }

          console.log('[数据修复] 发货单更新:', {
            orderId: order.id,
            orderNo: order.order_no,
            updates: updates,
            customerPhone: customer.contact_phone
          })

          if (Object.keys(updates).length > 0) {
            ordersUpdated = true
            result.ordersUpdated++
            return { ...order, ...updates }
          }
        }
        return order
      })

      if (ordersUpdated) {
        localStorage.setItem('deliveryOrders', JSON.stringify(updatedOrders))
      }
    }

    // 修复报价单 - 直接操作数据
    const quotationsStr = localStorage.getItem('quotations')
    if (quotationsStr) {
      const quotations = JSON.parse(quotationsStr)
      let quotationsUpdated = false

      const updatedQuotations = quotations.map(quotation => {
        // 使用宽松比较，处理数字/字符串类型不一致问题
        if (quotation.customer_id == customer.id || String(quotation.customer_id) === String(customer.id)) {
          const updates = {}
          const orderUpdates = {}

          // 强制更新所有客户相关字段
          if (customer.customer_name) {
            updates.customer_name = customer.customer_name
            if (quotation.order) {
              orderUpdates.customer_name = customer.customer_name
            }
          }
          if (customer.contact_person !== undefined) {
            updates.contact_name = customer.contact_person
            if (quotation.order) {
              orderUpdates.contact_name = customer.contact_person
            }
          }
          if (customer.contact_phone !== undefined && customer.contact_phone !== '') {
            updates.contact_phone = customer.contact_phone
            if (quotation.order) {
              orderUpdates.contact_phone = customer.contact_phone
            }
          }
          if (customer.sales_person) {
            updates.sales_name = customer.sales_person
            if (quotation.order) {
              orderUpdates.sales_name = customer.sales_person
            }
          }

          if (Object.keys(updates).length > 0) {
            quotationsUpdated = true
            result.quotationsUpdated++
            return {
              ...quotation,
              ...updates,
              order: quotation.order ? { ...quotation.order, ...orderUpdates } : quotation.order
            }
          }
        }
        return quotation
      })

      if (quotationsUpdated) {
        localStorage.setItem('quotations', JSON.stringify(updatedQuotations))
      }
    }

    result.success = true
    result.message = `修复完成：更新 ${result.ordersUpdated} 条发货单，${result.quotationsUpdated} 条报价单`
    console.log('[数据修复]', result.message)

    return result
  } catch (error) {
    console.error('[数据修复] 失败:', error)
    result.message = '修复失败: ' + error.message
    return result
  }
}

/**
 * 修复所有客户的历史数据
 * @returns {Object} 修复结果
 */
export const fixAllCustomersData = async () => {
  const result = {
    success: false,
    totalCustomers: 0,
    totalOrdersUpdated: 0,
    totalQuotationsUpdated: 0,
    errors: []
  }

  try {
    const customersStr = localStorage.getItem('customers')
    if (!customersStr) {
      return { ...result, message: '没有找到客户数据' }
    }

    const customers = JSON.parse(customersStr)
    result.totalCustomers = customers.length

    console.log(`[批量修复] 开始修复 ${customers.length} 个客户的数据`)

    for (const customer of customers) {
      const fixResult = await fixCustomerDataSync(customer)
      if (fixResult.success) {
        result.totalOrdersUpdated += fixResult.ordersUpdated
        result.totalQuotationsUpdated += fixResult.quotationsUpdated
      } else {
        result.errors.push(`客户 ${customer.customer_name}: ${fixResult.message}`)
      }
    }

    result.success = true
    console.log('[批量修复] 完成:', result)
    return result
  } catch (error) {
    console.error('[批量修复] 失败:', error)
    result.errors.push(error.message)
    return result
  }
}

/**
 * 清除同步日志
 */
export const clearSyncLogs = () => {
  try {
    localStorage.removeItem(SYNC_LOG_KEY)
    return true
  } catch (error) {
    console.error('清除同步日志失败:', error)
    return false
  }
}

/**
 * 获取同步统计信息
 */
export const getSyncStats = () => {
  const logs = getSyncLogs()
  const total = logs.length
  const success = logs.filter(l => l.status === 'success').length
  const failed = logs.filter(l => l.status === 'failed').length
  const partial = logs.filter(l => l.status === 'partial').length

  return {
    total,
    success,
    failed,
    partial,
    successRate: total > 0 ? ((success / total) * 100).toFixed(2) + '%' : '0%'
  }
}

export default {
  syncCustomerToAll,
  syncCustomerToOrders,
  syncCustomerToQuotations,
  getChangedFields,
  getSyncLogs,
  clearSyncLogs,
  getSyncStats,
  fixCustomerDataSync,
  fixAllCustomersData
}
