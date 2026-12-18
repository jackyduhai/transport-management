// 简化检查
(function simpleCheck() {
  console.log('=== 简化检查 ===')
  
  // 获取报价单
  const stored = localStorage.getItem('quotations')
  if (!stored) {
    console.log('没有报价单数据')
    return
  }
  
  const quotations = JSON.parse(stored)
  console.log('报价单数量:', quotations.length)
  
  if (quotations.length === 0) {
    console.log('报价单为空')
    return
  }
  
  const q = quotations[0]
  console.log('第一个报价单的所有字段:')
  Object.keys(q).forEach(key => {
    console.log('  - ' + key)
  })
  
  // 检查是否有区域配置相关的字段
  console.log('\n检查区域配置字段:')
  let foundRegionField = false
  Object.keys(q).forEach(key => {
    if (key.includes('默认') || key.includes('青岛') || key.includes('鞍钢') || key.includes('济南') || key.includes('区域')) {
      console.log('  !!! 找到区域配置字段:', key, '=', q[key])
      foundRegionField = true
    }
  })
  
  if (!foundRegionField) {
    console.log('  没有找到区域配置字段')
  }
  
  // 检查 other_fees_details
  console.log('\nother_fees_details:', q.other_fees_details)
  console.log('other_fees:', q.other_fees)
  
})()
