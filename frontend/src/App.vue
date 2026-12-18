<template>
  <router-view />
</template>

<script setup>
import { onMounted } from 'vue'

// 全局数据迁移：将所有吨单位转换为kg
const migrateAllData = () => {
  try {
    // 1. 迁移单位配置
    const unitConfig = localStorage.getItem('unitConfig')
    if (unitConfig) {
      try {
        const units = JSON.parse(unitConfig)
        if (units.per_weight) {
          const hasT = units.per_weight.some(u => u.code === 't' || u.code === '吨')
          if (hasT) {
            units.per_weight = units.per_weight.filter(u => u.code !== 't' && u.code !== '吨')
            if (!units.per_weight.some(u => u.code === 'kg')) {
              units.per_weight.unshift({ code: 'kg', name: 'kg', sort: 1 })
            }
            units.per_weight = units.per_weight.map(u => {
              if (u.code === 'kg') return { ...u, name: 'kg' }
              return u
            })
            localStorage.setItem('unitConfig', JSON.stringify(units))
            console.log('[数据迁移] 单位配置已更新：移除吨单位，统一使用kg')
          }
        }
      } catch (e) {
        console.warn('[数据迁移] 单位配置解析失败，跳过', e)
      }
    }

    // 2. 迁移运费规则
    const freightRules = localStorage.getItem('freightRules')
    if (freightRules) {
      try {
        const rules = JSON.parse(freightRules)
        let needsUpdate = false
        const migratedRules = rules.map(rule => {
          const newRule = { ...rule }
          if (newRule.tier_rules && newRule.tier_rules.length > 0) {
            const needsConversion = newRule.tier_rules.some(tier => 
              tier.min < 100 || (tier.max && tier.max < 100)
            )
            if (needsConversion) {
              newRule.tier_rules = newRule.tier_rules.map(tier => ({
                ...tier,
                min: tier.min * 1000,
                max: tier.max ? tier.max * 1000 : null
              }))
              needsUpdate = true
            }
          }
          return newRule
        })
        if (needsUpdate) {
          localStorage.setItem('freightRules', JSON.stringify(migratedRules))
          console.log('[数据迁移] 运费规则已更新：吨数值转换为kg')
        }
      } catch (e) {
        console.warn('[数据迁移] 运费规则解析失败，跳过', e)
      }
    }

    // 3. 迁移其他费用规则
    const otherFeeRules = localStorage.getItem('otherFeeRules')
    if (otherFeeRules) {
      try {
        const rules = JSON.parse(otherFeeRules)
        let needsUpdate = false
        const migratedRules = rules.map(rule => {
          const newRule = { ...rule }
          if (newRule.unit === 't') {
            newRule.unit = 'kg'
            needsUpdate = true
          }
          if (newRule.tiered_unit === 't') {
            newRule.tiered_unit = 'kg'
            if (newRule.tiered_rules && newRule.tiered_rules.length > 0) {
              newRule.tiered_rules = newRule.tiered_rules.map(tier => ({
                ...tier,
                max_value: tier.max_value > 0 ? tier.max_value * 1000 : tier.max_value
              }))
            }
            needsUpdate = true
          }
          return newRule
        })
        if (needsUpdate) {
          localStorage.setItem('otherFeeRules', JSON.stringify(migratedRules))
          console.log('[数据迁移] 其他费用规则已更新：吨单位转换为kg')
        }
      } catch (e) {
        console.warn('[数据迁移] 其他费用规则解析失败，跳过', e)
      }
    }

    // 4. 记录迁移版本
    localStorage.setItem('dataMigrationVersion', '1.0.0')
  } catch (error) {
    console.error('[数据迁移] 迁移过程发生错误', error)
  }
}

onMounted(() => {
  migrateAllData()
})
</script>

<style>
* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
  -webkit-font-smoothing: antialiased;
  -moz-osx-font-smoothing: grayscale;
  background-color: #f5f7fa;
  font-size: 14px;
  line-height: 1.6;
}

#app {
  min-height: 100vh;
}
</style>
