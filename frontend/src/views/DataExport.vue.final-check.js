// 完整模拟 DataExport.vue 的导出逻辑
(function fullExportCheck() {
  console.log('=== 完整导出检查 ===')
  
  // 1. 获取费用规则
  const getFeeRulesFromStorage = () => {
    const stored = localStorage.getItem('otherFeeRules_v2')
    if (stored) {
      const rulesV2 = JSON.parse(stored)
      const feeTypes = []
      rulesV2.forEach(rule => {
        feeTypes.push({
          id: rule.fee_type_id,
          name: rule.fee_type_name,
          fee_type_id: rule.fee_type_id,
          fee_type_name: rule.fee_type_name,
          unit: rule.unit
        })
      })
      return feeTypes
    }
    return []
  }
  
  // 2. 获取报价单
  const getQuotationsFromStorage = () => {
    const stored = localStorage.getItem('quotations')
    if (stored) {
      return JSON.parse(stored)
    }
    return []
  }
  
  const feeRules = getFeeRulesFromStorage()
  const quotations = getQuotationsFromStorage()
  
  console.log('费用规则:', feeRules.map(r => r.name))
  console.log('报价单数量:', quotations.length)
  
  // 3. 转换报价单数据（使用最新的逻辑，不使用 ...q）
  let allData = quotations.map(q => {
    let deliveryDate = q.delivery_date || (q.created_at ? q.created_at.split('T')[0] : '')
    if (deliveryDate && deliveryDate.includes(' ')) {
      deliveryDate = deliveryDate.split(' ')[0]
    }
    
    return {
      dataType: 'quotation',
      id: q.id,
      order_no: q.quotation_no || q.order_no,
      quotation_no: q.quotation_no,
      delivery_date: deliveryDate,
      display_date: deliveryDate,
      customer_name: q.customer_name,
      display_customer: q.customer_name,
      sales_person: q.sales_name,
      display_sales: q.sales_name,
      contact_name: q.contact_name,
      province: q.province,
      city: q.city,
      district: q.district,
      detail_address: q.detail_address,
      total_weight: q.actual_weight || q.charge_weight || 0,
      display_weight: q.actual_weight || q.charge_weight || 0,
      freight_amount: q.freight_amount || 0,
      display_freight: q.freight_amount || 0,
      other_fees: q.other_fees_details || q.other_fees || [],
      display_other_fees: q.other_fees_details || q.other_fees || [],
      other_fees_details: q.other_fees_details,
      total_amount: q.total_amount,
      created_at: q.created_at
    }
  })
  
  console.log('转换后的数据条数:', allData.length)
  if (allData.length > 0) {
    console.log('第一条数据的字段:', Object.keys(allData[0]))
  }
  
  // 4. 收集费用类型
  const usedFeeTypes = new Map()
  allData.forEach(order => {
    if (order.other_fees && order.other_fees.length > 0) {
      order.other_fees.forEach(fee => {
        let feeKey = fee.fee_rule_id || fee.fee_type_id
        let feeName = fee.fee_name || fee.fee_type_name
        
        let feeTypeId = feeKey
        if (feeKey && feeKey.includes('_')) {
          const parts = feeKey.split('_')
          if (parts.length >= 2 && parts[0] === 'FEE') {
            feeTypeId = parts[0] + '_' + parts[1]
          }
        }
        
        if (!feeName && feeTypeId) {
          const rule = feeRules.find(r => r.fee_type_id === feeTypeId || r.id === feeTypeId)
          feeName = rule ? (rule.fee_type_name || rule.name || '其他费用') : '其他费用'
        }
        
        if (feeName && (feeName.includes('默认区域') || feeName.includes('青岛') || feeName.includes('鞍钢') || feeName.includes('诸城') || feeName.includes('济南'))) {
          const rule = feeRules.find(r => r.fee_type_id === feeTypeId || r.id === feeTypeId)
          if (rule) {
            feeName = rule.fee_type_name || rule.name
          } else {
            return
          }
        }
        
        if (feeName && feeTypeId) {
          usedFeeTypes.set(feeTypeId, { id: feeTypeId, name: feeName })
        }
      })
    }
  })
  
  console.log('usedFeeTypes:', Array.from(usedFeeTypes.values()))
  
  // 5. 生成 allFeeTypes
  let allFeeTypes = Array.from(usedFeeTypes.values()).filter(feeType => {
    const name = feeType.name || ''
    return !name.includes('默认区域') && 
           !name.includes('青岛') && 
           !name.includes('鞍钢') &&
           !name.includes('诸城') &&
           !name.includes('济南')
  })
  
  console.log('allFeeTypes after filter:', allFeeTypes)
  
  if (allFeeTypes.length === 0) {
    allFeeTypes = feeRules
      .map(rule => ({ 
        id: rule.fee_type_id || rule.id, 
        name: rule.fee_type_name || rule.name || rule.fee_name 
      }))
      .filter(feeType => {
        const name = feeType.name || ''
        return !name.includes('默认区域') && 
               !name.includes('青岛') && 
               !name.includes('鞍钢') &&
               !name.includes('诸城') &&
               !name.includes('济南')
      })
    console.log('从 feeRules 生成的 allFeeTypes:', allFeeTypes)
  }
  
  // 6. 生成导出数据
  const exportData = allData.map(order => {
    const otherFeesTotal = order.other_fees ? order.other_fees.reduce((sum, fee) => sum + (parseFloat(fee.amount) || 0), 0) : 0
    const totalAmount = (parseFloat(order.freight_amount) || 0) + otherFeesTotal
    
    const baseData = {
      '配送日期': order.delivery_date,
      '客户名称': order.customer_name,
      '地址': (order.province || '') + (order.city || '') + (order.district || '') + (order.detail_address || ''),
      '销售': order.sales_person,
      '重量(kg)': order.display_weight || order.total_weight || 0,
      '费用总计': totalAmount.toFixed(2),
      '运费': order.freight_amount
    }
    
    allFeeTypes.forEach(feeType => {
      const fee = order.other_fees ? order.other_fees.find(f => {
        const feeRuleId = f.fee_rule_id || f.fee_type_id
        return feeRuleId === feeType.id || 
               (feeRuleId && feeRuleId.startsWith(feeType.id)) ||
               (feeType.id && feeType.id.startsWith(feeRuleId)) ||
               f.fee_name === feeType.name ||
               f.fee_type_name === feeType.name
      }) : null
      baseData[feeType.name] = fee ? parseFloat(fee.amount).toFixed(2) : ''
    })
    
    return baseData
  })
  
  console.log('生成的导出数据条数:', exportData.length)
  if (exportData.length > 0) {
    console.log('第一条导出数据的字段:', Object.keys(exportData[0]))
    console.log('第一条导出数据:', exportData[0])
  }
  
  // 7. 检查是否有区域配置列
  if (exportData.length > 0) {
    const columns = Object.keys(exportData[0])
    const regionColumns = columns.filter(col => 
      col.includes('默认') || col.includes('青岛') || col.includes('鞍钢') || col.includes('济南')
    )
    console.log('区域配置列:', regionColumns)
  }
})()
