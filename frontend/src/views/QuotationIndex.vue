<template>
  <div class="quotation-index-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>报价管理</span>
        </div>
      </template>

      <div class="quotation-grid">
        <!-- 报价单管理 -->
        <el-card class="quotation-card" shadow="hover" @click="$router.push('/quotation-list')">
          <div class="quotation-icon" style="background: linear-gradient(135deg, #409eff, #79bbff);">
            <el-icon size="40" color="#fff"><Money /></el-icon>
          </div>
          <div class="quotation-info">
            <h3>报价单管理</h3>
            <p>查看、创建、编辑和管理所有报价单，支持批量设置发票状态</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 合并计费 -->
        <el-card class="quotation-card" shadow="hover" @click="$router.push('/order-merge')">
          <div class="quotation-icon" style="background: linear-gradient(135deg, #67c23a, #95d475);">
            <el-icon size="40" color="#fff"><Connection /></el-icon>
          </div>
          <div class="quotation-info">
            <h3>合并计费</h3>
            <p>将多个发货单合并为一个报价单，统一计算运费和附加费用</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 合并记录 -->
        <el-card class="quotation-card" shadow="hover" @click="$router.push('/order-merge-records')">
          <div class="quotation-icon" style="background: linear-gradient(135deg, #e6a23c, #eebe77);">
            <el-icon size="40" color="#fff"><DocumentCopy /></el-icon>
          </div>
          <div class="quotation-info">
            <h3>合并记录</h3>
            <p>查看历史合并计费记录，支持取消合并和查看关联报价单</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 回执单对比 -->
        <el-card class="quotation-card" shadow="hover" @click="$router.push('/receipt-comparison')">
          <div class="quotation-icon" style="background: linear-gradient(135deg, #9b59b6, #c39bd3);">
            <el-icon size="40" color="#fff"><DocumentChecked /></el-icon>
          </div>
          <div class="quotation-info">
            <h3>回执单对比</h3>
            <p>对比发货单与回执信息，跟踪交付及时率与货损情况</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { Money, Connection, DocumentCopy, DocumentChecked, ArrowRight } from '@element-plus/icons-vue'
</script>

<style scoped lang="scss">
.quotation-index-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 18px;
    font-weight: 600;
  }

  .quotation-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 20px;
  }

  .quotation-card {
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

    .quotation-icon {
      width: 80px;
      height: 80px;
      border-radius: 16px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 20px;
      flex-shrink: 0;
    }

    .quotation-info {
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
  .quotation-index-page .quotation-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .quotation-index-page .quotation-grid {
    grid-template-columns: 1fr;
  }
}
</style>
