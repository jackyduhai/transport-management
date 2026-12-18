// 数据迁移工具 - 系统迁移专用
// 用于将V3/V1数据迁移到V4/V2格式

/**
 * 备份现有数据
 */
export function backupData() {
  const now = new Date()
  const timestamp = now.toISOString().replace(/[:.]/g, '-')
  const displayTime = now.toLocaleString('zh-CN')
  
  // 备份V3运费规则
  const v3Data = localStorage.getItem('freightRules_v3')
  if (v3Data) {
    localStorage.setItem(`freightRules_v3_backup_${timestamp}`, v3Data)
    console.log(`[备份] V3运费规则已备份: freightRules_v3_backup_${timestamp}`)
  }
  
  // 备份V1其他费用规则
  const v1Data = localStorage.getItem('otherFeeRules')
  if (v1Data) {
    localStorage.setItem(`otherFeeRules_backup_${timestamp}`, v1Data)
    console.log(`[备份] V1其他费用规则已备份: otherFeeRules_backup_${timestamp}`)
  }
  
  // 备份V4运费规则（如果存在）
  const v4Data = localStorage.getItem('freightRules_v4')
  if (v4Data) {
    localStorage.setItem(`freightRules_v4_backup_${timestamp}`, v4Data)
    console.log(`[备份] V4运费规则已备份: freightRules_v4_backup_${timestamp}`)
  }
  
  // 备份V2其他费用规则（如果存在）
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  if (v2Data) {
    localStorage.setItem(`otherFeeRules_v2_backup_${timestamp}`, v2Data)
    console.log(`[备份] V2其他费用规则已备份: otherFeeRules_v2_backup_${timestamp}`)
  }
  
  return displayTime
}

/**
 * 执行数据迁移
 */
export function executeMigration() {
  const results = {
    freightRules: { success: false, from: 0, to: 0, errors: [] },
    otherFeeRules: { success: false, from: 0, to: 0, errors: [] }
  }
  
  try {
    // 迁移运费规则 V3 -> V4
    const v3Data = localStorage.getItem('freightRules_v3')
    if (v3Data) {
      const v3Rules = JSON.parse(v3Data)
      results.freightRules.from = v3Rules.length
      
      const v4Rules = migrateFreightRulesV3ToV4(v3Rules)
      localStorage.setItem('freightRules_v4', JSON.stringify(v4Rules))
      
      results.freightRules.to = v4Rules.length
      results.freightRules.success = true
      console.log(`[迁移] 运费规则: ${v3Rules.length}条 -> ${v4Rules.length}条`)
    } else {
      results.freightRules.success = true
      results.freightRules.message = '无V3数据需要迁移'
    }
  } catch (error) {
    results.freightRules.errors.push(error.message)
    console.error('[迁移错误] 运费规则迁移失败:', error)
  }
  
  try {
    // 迁移其他费用规则 V1 -> V2
    const v1Data = localStorage.getItem('otherFeeRules')
    if (v1Data) {
      const v1Rules = JSON.parse(v1Data)
      results.otherFeeRules.from = v1Rules.length
      
      const v2Rules = migrateOtherFeeRulesV1ToV2(v1Rules)
      localStorage.setItem('otherFeeRules_v2', JSON.stringify(v2Rules))
      
      results.otherFeeRules.to = v2Rules.length
      results.otherFeeRules.success = true
      console.log(`[迁移] 其他费用规则: ${v1Rules.length}条 -> ${v2Rules.length}条`)
    } else {
      results.otherFeeRules.success = true
      results.otherFeeRules.message = '无V1数据需要迁移'
    }
  } catch (error) {
    results.otherFeeRules.errors.push(error.message)
    console.error('[迁移错误] 其他费用规则迁移失败:', error)
  }
  
  return results
}

/**
 * 迁移运费规则 V3 -> V4
 */
function migrateFreightRulesV3ToV4(v3Rules) {
  const v4Rules = []
  
  v3Rules.forEach(v3Rule => {
    const vehiclePrices = v3Rule.vehicle_prices || []
    
    vehiclePrices.forEach(vp => {
      // 为每个车型创建一个V4规则
      const v4Rule = {
        id: `${v3Rule.id}_${vp.vehicle_type_id}`,
        vehicle_type_id: vp.vehicle_type_id,
        region_configs: [{
          name: '默认区域配置',
          region_codes: v3Rule.region_codes || [],
          region_names: v3Rule.region_names || [],
          pricing_type: vp.pricing_type || 'tiered',
          tiered_rules: vp.tiered_rules || [],
          fixed_tiered_rules: vp.fixed_tiered_rules || [],
          flat_price: vp.flat_price || 0
        }],
        is_active: v3Rule.is_active !== false,
        remark: v3Rule.remark || '',
        created_at: v3Rule.created_at || new Date().toISOString(),
        updated_at: v3Rule.updated_at || new Date().toISOString(),
        pending_changes: v3Rule.pending_changes || []
      }
      
      v4Rules.push(v4Rule)
    })
  })
  
  // 合并相同车型和相同计费方式的规则
  return mergeSimilarFreightRules(v4Rules)
}

/**
 * 合并相似的运费规则
 */
function mergeSimilarFreightRules(rules) {
  const merged = []
  const grouped = {}
  
  rules.forEach(rule => {
    const key = `${rule.vehicle_type_id}_${rule.is_active}`
    if (!grouped[key]) {
      grouped[key] = []
    }
    grouped[key].push(rule)
  })
  
  Object.values(grouped).forEach(group => {
    if (group.length === 1) {
      merged.push(group[0])
    } else {
      // 合并区域配置
      const baseRule = group[0]
      const allRegionConfigs = group.flatMap(r => r.region_configs || [])
      
      // 按区域代码合并
      const regionMap = {}
      allRegionConfigs.forEach(config => {
        const key = config.region_codes?.join(',') || 'global'
        if (!regionMap[key]) {
          regionMap[key] = config
        }
      })
      
      merged.push({
        ...baseRule,
        region_configs: Object.values(regionMap),
        updated_at: new Date().toISOString()
      })
    }
  })
  
  return merged
}

/**
 * 迁移其他费用规则 V1 -> V2
 */
function migrateOtherFeeRulesV1ToV2(v1Rules) {
  const feeTypeMap = {}
  
  v1Rules.forEach(v1Rule => {
    const feeTypeId = v1Rule.fee_type_id || v1Rule.id
    const feeTypeName = v1Rule.fee_name || v1Rule.fee_type_name
    
    if (!feeTypeMap[feeTypeId]) {
      feeTypeMap[feeTypeId] = {
        id: feeTypeId,
        fee_type_id: feeTypeId,
        fee_type_name: feeTypeName,
        region_configs: [],
        is_active: v1Rule.is_active !== false,
        sort_order: v1Rule.sort_order || 0,
        created_at: v1Rule.created_at || new Date().toISOString(),
        updated_at: v1Rule.updated_at || new Date().toISOString()
      }
    }
    
    // 添加区域配置
    const regionConfig = {
      region_codes: v1Rule.region_codes || (v1Rule.region_code ? [v1Rule.region_code] : []),
      region_names: v1Rule.region_names || (v1Rule.region_name ? [v1Rule.region_name] : []),
      pricing_type: v1Rule.pricing_type || 'per_time',
      unit_price: v1Rule.unit_price || 0,
      unit: v1Rule.unit || '次',
      tiered_rules: v1Rule.tiered_rules || []
    }
    
    feeTypeMap[feeTypeId].region_configs.push(regionConfig)
  })
  
  return Object.values(feeTypeMap)
}

/**
 * 验证迁移结果
 */
export function verifyMigration() {
  const results = {
    freightRules: { valid: false, count: 0, errors: [] },
    otherFeeRules: { valid: false, count: 0, errors: [] }
  }
  
  // 验证运费规则
  const v4Data = localStorage.getItem('freightRules_v4')
  if (v4Data) {
    try {
      const v4Rules = JSON.parse(v4Data)
      results.freightRules.count = v4Rules.length
      
      // 验证数据结构
      v4Rules.forEach((rule, index) => {
        if (!rule.vehicle_type_id) {
          results.freightRules.errors.push(`规则${index}: 缺少车型ID`)
        }
        if (!Array.isArray(rule.region_configs)) {
          results.freightRules.errors.push(`规则${index}: region_configs格式错误`)
        }
      })
      
      results.freightRules.valid = results.freightRules.errors.length === 0
    } catch (error) {
      results.freightRules.errors.push('数据解析失败: ' + error.message)
    }
  }
  
  // 验证其他费用规则
  const v2Data = localStorage.getItem('otherFeeRules_v2')
  if (v2Data) {
    try {
      const v2Rules = JSON.parse(v2Data)
      results.otherFeeRules.count = v2Rules.length
      
      // 验证数据结构
      v2Rules.forEach((rule, index) => {
        if (!rule.fee_type_id) {
          results.otherFeeRules.errors.push(`规则${index}: 缺少费用类型ID`)
        }
        if (!Array.isArray(rule.region_configs)) {
          results.otherFeeRules.errors.push(`规则${index}: region_configs格式错误`)
        }
      })
      
      results.otherFeeRules.valid = results.otherFeeRules.errors.length === 0
    } catch (error) {
      results.otherFeeRules.errors.push('数据解析失败: ' + error.message)
    }
  }
  
  return results
}

/**
 * 回滚迁移
 */
export function rollbackMigration(displayTime) {
  // 查找所有备份
  const allKeys = Object.keys(localStorage)
  
  // 找到最新的V3备份
  const v3Backups = allKeys.filter(k => k.startsWith('freightRules_v3_backup_')).sort()
  if (v3Backups.length > 0) {
    const latestV3Backup = v3Backups[v3Backups.length - 1]
    const v3Backup = localStorage.getItem(latestV3Backup)
    if (v3Backup) {
      localStorage.setItem('freightRules_v3', v3Backup)
      console.log('[回滚] V3运费规则已恢复')
    }
  }
  
  // 找到最新的V1备份
  const v1Backups = allKeys.filter(k => k.startsWith('otherFeeRules_backup_') && !k.includes('_v2_')).sort()
  if (v1Backups.length > 0) {
    const latestV1Backup = v1Backups[v1Backups.length - 1]
    const v1Backup = localStorage.getItem(latestV1Backup)
    if (v1Backup) {
      localStorage.setItem('otherFeeRules', v1Backup)
      console.log('[回滚] V1其他费用规则已恢复')
    }
  }
  
  // 删除V4/V2数据
  localStorage.removeItem('freightRules_v4')
  localStorage.removeItem('otherFeeRules_v2')
  
  console.log('[回滚] V4/V2数据已清除')
}

export default {
  backupData,
  executeMigration,
  verifyMigration,
  rollbackMigration
}
