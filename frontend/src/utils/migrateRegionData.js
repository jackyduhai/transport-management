/**
 * 区域编码数据迁移脚本
 * 将历史数据中的 region_names 转换为 region_codes
 * 统一使用国家标准行政区划编码
 */

import {
  isValidRegionCode,
  convertNamesToCodes,
  migrateRegionData,
  migrateRulesData,
  getRegionNameByCode
} from './regionCodeUtils.js'

/**
 * 迁移V4运费规则数据
 * 将 region_names 转换为 region_codes，并删除 region_names 字段
 */
export function migrateV4FreightRules() {
  console.log('[数据迁移] 开始迁移V4运费规则数据...')
  
  try {
    // 读取现有规则
    const stored = localStorage.getItem('freightRules_v4')
    if (!stored) {
      console.log('[数据迁移] 没有找到V4规则数据，跳过迁移')
      return { success: true, message: '没有找到V4规则数据', migrated: 0 }
    }
    
    const rules = JSON.parse(stored)
    if (!Array.isArray(rules) || rules.length === 0) {
      console.log('[数据迁移] V4规则数据为空，跳过迁移')
      return { success: true, message: 'V4规则数据为空', migrated: 0 }
    }
    
    console.log(`[数据迁移] 找到 ${rules.length} 条规则，开始迁移...`)
    
    // 执行迁移
    const migratedRules = migrateRulesData(rules)
    
    // 统计迁移结果
    let migratedCount = 0
    let skippedCount = 0
    let errorCount = 0
    
    migratedRules.forEach((rule, index) => {
      try {
        const originalRule = rules[index]
        
        // 检查是否有 region_names 字段
        if (rule.region_configs) {
          rule.region_configs.forEach((config, configIndex) => {
            const originalConfig = originalRule.region_configs[configIndex]
            
            // 如果有 region_names 且没有 region_codes，或者 region_codes 为空
            if (originalConfig.region_names && originalConfig.region_names.length > 0) {
              if (!config.region_codes || config.region_codes.length === 0) {
                // 尝试转换名称到编码
                const codes = convertNamesToCodes(originalConfig.region_names)
                if (codes.length > 0) {
                  config.region_codes = codes
                  migratedCount++
                  console.log(`[数据迁移] 规则 ${rule.id} 的配置 "${config.name}" 已迁移:`, 
                    originalConfig.region_names, '->', codes)
                } else {
                  errorCount++
                  console.warn(`[数据迁移] 规则 ${rule.id} 的配置 "${config.name}" 迁移失败，无法转换名称:`, 
                    originalConfig.region_names)
                }
              } else {
                skippedCount++
                console.log(`[数据迁移] 规则 ${rule.id} 的配置 "${config.name}" 已存在编码，跳过:`, 
                  config.region_codes)
              }
            }
            
            // 删除 region_names 字段
            delete config.region_names
          })
        }
      } catch (error) {
        errorCount++
        console.error(`[数据迁移] 规则 ${rule.id} 迁移失败:`, error)
      }
    })
    
    // 保存迁移后的数据
    localStorage.setItem('freightRules_v4', JSON.stringify(migratedRules))
    
    console.log('[数据迁移] V4规则数据迁移完成')
    console.log(`  - 成功迁移: ${migratedCount} 个配置`)
    console.log(`  - 跳过: ${skippedCount} 个配置`)
    console.log(`  - 失败: ${errorCount} 个配置`)
    
    return {
      success: true,
      message: 'V4规则数据迁移完成',
      migrated: migratedCount,
      skipped: skippedCount,
      errors: errorCount
    }
  } catch (error) {
    console.error('[数据迁移] V4规则数据迁移失败:', error)
    return {
      success: false,
      message: 'V4规则数据迁移失败: ' + error.message,
      error: error
    }
  }
}

/**
 * 迁移V3运费规则数据
 */
export function migrateV3FreightRules() {
  console.log('[数据迁移] 开始迁移V3运费规则数据...')
  
  try {
    const stored = localStorage.getItem('freightRules_v3')
    if (!stored) {
      console.log('[数据迁移] 没有找到V3规则数据，跳过迁移')
      return { success: true, message: '没有找到V3规则数据', migrated: 0 }
    }
    
    const rules = JSON.parse(stored)
    if (!Array.isArray(rules) || rules.length === 0) {
      console.log('[数据迁移] V3规则数据为空，跳过迁移')
      return { success: true, message: 'V3规则数据为空', migrated: 0 }
    }
    
    console.log(`[数据迁移] 找到 ${rules.length} 条V3规则`)
    
    // V3规则通常使用 region_codes，检查并清理无效编码
    let cleanedCount = 0
    
    rules.forEach(rule => {
      if (rule.region_codes && Array.isArray(rule.region_codes)) {
        const originalCodes = [...rule.region_codes]
        rule.region_codes = rule.region_codes.filter(isValidRegionCode)
        
        if (rule.region_codes.length !== originalCodes.length) {
          cleanedCount++
          console.log(`[数据迁移] V3规则 ${rule.id} 已清理无效编码:`, 
            originalCodes, '->', rule.region_codes)
        }
      }
    })
    
    // 保存清理后的数据
    localStorage.setItem('freightRules_v3', JSON.stringify(rules))
    
    console.log('[数据迁移] V3规则数据迁移完成')
    console.log(`  - 清理了 ${cleanedCount} 条规则`)
    
    return {
      success: true,
      message: 'V3规则数据迁移完成',
      migrated: cleanedCount
    }
  } catch (error) {
    console.error('[数据迁移] V3规则数据迁移失败:', error)
    return {
      success: false,
      message: 'V3规则数据迁移失败: ' + error.message,
      error: error
    }
  }
}

/**
 * 迁移发货单地址数据
 * 确保所有发货单使用标准的6位编码
 */
export function migrateDeliveryOrders() {
  console.log('[数据迁移] 开始迁移发货单地址数据...')
  
  try {
    const stored = localStorage.getItem('deliveryOrders')
    if (!stored) {
      console.log('[数据迁移] 没有找到发货单数据，跳过迁移')
      return { success: true, message: '没有找到发货单数据', migrated: 0 }
    }
    
    const orders = JSON.parse(stored)
    if (!Array.isArray(orders) || orders.length === 0) {
      console.log('[数据迁移] 发货单数据为空，跳过迁移')
      return { success: true, message: '发货单数据为空', migrated: 0 }
    }
    
    console.log(`[数据迁移] 找到 ${orders.length} 条发货单`)
    
    let migratedCount = 0
    let errorCount = 0
    
    orders.forEach(order => {
      try {
        // 检查并修复省市区编码
        const fields = ['province_code', 'city_code', 'district_code']
        let hasChanges = false
        
        fields.forEach(field => {
          if (order[field]) {
            // 如果编码不是6位数字，尝试转换
            if (!isValidRegionCode(order[field])) {
              // 尝试从名称获取编码
              const code = getRegionNameByCode(order[field])
              if (code) {
                order[field] = code
                hasChanges = true
              }
            }
          }
        })
        
        if (hasChanges) {
          migratedCount++
          console.log(`[数据迁移] 发货单 ${order.order_no || order.id} 已修复编码`)
        }
      } catch (error) {
        errorCount++
        console.error(`[数据迁移] 发货单 ${order.order_no || order.id} 迁移失败:`, error)
      }
    })
    
    // 保存迁移后的数据
    localStorage.setItem('deliveryOrders', JSON.stringify(orders))
    
    console.log('[数据迁移] 发货单数据迁移完成')
    console.log(`  - 成功迁移: ${migratedCount} 条发货单`)
    console.log(`  - 失败: ${errorCount} 条发货单`)
    
    return {
      success: true,
      message: '发货单数据迁移完成',
      migrated: migratedCount,
      errors: errorCount
    }
  } catch (error) {
    console.error('[数据迁移] 发货单数据迁移失败:', error)
    return {
      success: false,
      message: '发货单数据迁移失败: ' + error.message,
      error: error
    }
  }
}

/**
 * 执行所有数据迁移
 */
export function migrateAllData() {
  console.log('========================================')
  console.log('[数据迁移] 开始执行所有数据迁移')
  console.log('========================================')
  
  const results = {
    v4Rules: migrateV4FreightRules(),
    v3Rules: migrateV3FreightRules(),
    deliveryOrders: migrateDeliveryOrders()
  }
  
  console.log('========================================')
  console.log('[数据迁移] 所有数据迁移完成')
  console.log('========================================')
  console.log('迁移结果:')
  console.log('  V4规则:', results.v4Rules.success ? '成功' : '失败', 
    `(${results.v4Rules.migrated || 0} 个配置)`)
  console.log('  V3规则:', results.v3Rules.success ? '成功' : '失败',
    `(${results.v3Rules.migrated || 0} 条规则)`)
  console.log('  发货单:', results.deliveryOrders.success ? '成功' : '失败',
    `(${results.deliveryOrders.migrated || 0} 条)`)
  
  return results
}

/**
 * 检查数据是否需要迁移
 */
export function checkMigrationNeeded() {
  console.log('[数据迁移] 检查是否需要迁移...')
  
  const checks = {
    v4Rules: false,
    v3Rules: false,
    deliveryOrders: false
  }
  
  // 检查V4规则
  const v4Stored = localStorage.getItem('freightRules_v4')
  if (v4Stored) {
    const rules = JSON.parse(v4Stored)
    if (Array.isArray(rules)) {
      rules.forEach(rule => {
        if (rule.region_configs) {
          rule.region_configs.forEach(config => {
            if (config.region_names && config.region_names.length > 0) {
              checks.v4Rules = true
            }
          })
        }
      })
    }
  }
  
  // 检查V3规则
  const v3Stored = localStorage.getItem('freightRules_v3')
  if (v3Stored) {
    const rules = JSON.parse(v3Stored)
    if (Array.isArray(rules)) {
      rules.forEach(rule => {
        if (rule.region_codes && Array.isArray(rule.region_codes)) {
          if (rule.region_codes.some(code => !isValidRegionCode(code))) {
            checks.v3Rules = true
          }
        }
      })
    }
  }
  
  // 检查发货单
  const ordersStored = localStorage.getItem('deliveryOrders')
  if (ordersStored) {
    const orders = JSON.parse(ordersStored)
    if (Array.isArray(orders)) {
      orders.forEach(order => {
        if ((order.province_code && !isValidRegionCode(order.province_code)) ||
            (order.city_code && !isValidRegionCode(order.city_code)) ||
            (order.district_code && !isValidRegionCode(order.district_code))) {
          checks.deliveryOrders = true
        }
      })
    }
  }
  
  const needMigration = checks.v4Rules || checks.v3Rules || checks.deliveryOrders
  
  console.log('[数据迁移] 检查结果:')
  console.log('  V4规则需要迁移:', checks.v4Rules)
  console.log('  V3规则需要迁移:', checks.v3Rules)
  console.log('  发货单需要迁移:', checks.deliveryOrders)
  console.log('  总体:', needMigration ? '需要迁移' : '不需要迁移')
  
  return {
    needed: needMigration,
    details: checks
  }
}

// 默认导出
export default {
  migrateV4FreightRules,
  migrateV3FreightRules,
  migrateDeliveryOrders,
  migrateAllData,
  checkMigrationNeeded
}
