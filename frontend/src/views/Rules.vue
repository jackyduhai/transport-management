<template>
  <div class="rules-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>报价规则</span>
        </div>
      </template>
      
      <div class="rules-grid">
        <!-- 车型管理 -->
        <el-card class="rule-card" shadow="hover" @click="$router.push('/vehicle-types')">
          <div class="rule-icon" style="background: linear-gradient(135deg, #409eff, #79bbff);">
            <el-icon size="40" color="#fff"><Van /></el-icon>
          </div>
          <div class="rule-info">
            <h3>车型管理</h3>
            <p>管理系统中的车型信息，设置车型代码、载重、尺寸等参数</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
        
        <!-- 运费规则 -->
        <el-card class="rule-card" shadow="hover" @click="$router.push('/freight-rules')">
          <div class="rule-icon" style="background: linear-gradient(135deg, #67c23a, #95d475);">
            <el-icon size="40" color="#fff"><MapLocation /></el-icon>
          </div>
          <div class="rule-info">
            <h3>运费规则</h3>
            <p>配置不同区域、不同车型之间的运费计算规则和价格</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
        
        <!-- 其他费用 -->
        <el-card class="rule-card" shadow="hover" @click="$router.push('/other-fee-rules')">
          <div class="rule-icon" style="background: linear-gradient(135deg, #e6a23c, #eebe77);">
            <el-icon size="40" color="#fff"><PriceTag /></el-icon>
          </div>
          <div class="rule-info">
            <h3>其他费用</h3>
            <p>配置附加费用规则，如保险费、装卸费、等待费等</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 运输周期 -->
        <el-card class="rule-card" shadow="hover" @click="$router.push('/transport-cycles')">
          <div class="rule-icon" style="background: linear-gradient(135deg, #409eff, #79bbff);">
            <el-icon size="40" color="#fff"><Timer /></el-icon>
          </div>
          <div class="rule-info">
            <h3>运输周期</h3>
            <p>为不同省份和城市配置运输周期天数，用于报价单预计到达时间计算</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { Van, MapLocation, PriceTag, Timer, ArrowRight } from '@element-plus/icons-vue'
</script>

<style scoped lang="scss">
.rules-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 18px;
    font-weight: 600;
  }
  
  .rules-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
  }
  
  .rule-card {
    cursor: pointer;
    transition: all 0.3s;
    
    &:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
    }
    
    :deep(.el-card__body) {
      display: flex;
      align-items: center;
      padding: 30px;
    }
    
    .rule-icon {
      width: 80px;
      height: 80px;
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 20px;
      flex-shrink: 0;
    }
    
    .rule-info {
      flex: 1;
      
      h3 {
        margin: 0 0 10px 0;
        font-size: 18px;
        color: #303133;
      }
      
      p {
        margin: 0;
        font-size: 14px;
        color: #909399;
        line-height: 1.6;
      }
    }
    
    .arrow-icon {
      font-size: 24px;
      color: #c0c4cc;
    }
  }
}

@media (max-width: 1200px) {
  .rules-page .rules-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .rules-page .rules-grid {
    grid-template-columns: 1fr;
  }
}
</style>
