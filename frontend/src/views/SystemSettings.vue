<template>
  <div class="system-settings-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>系统设置</span>
        </div>
      </template>
      
      <div class="settings-grid">
        <!-- 单位管理 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/units')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #9c27b0, #ce93d8);">
            <el-icon size="40" color="#fff"><ScaleToOriginal /></el-icon>
          </div>
          <div class="setting-info">
            <h3>单位管理</h3>
            <p>自定义计费单位，支持增删改查</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 员工管理 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/employees')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #409eff, #79bbff);">
            <el-icon size="40" color="#fff"><UserFilled /></el-icon>
          </div>
          <div class="setting-info">
            <h3>员工管理</h3>
            <p>管理系统员工信息，支持增删改查操作</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 系统用户管理 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/users')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #ff6b6b, #ee5a6f);">
            <el-icon size="40" color="#fff"><UserFilled /></el-icon>
          </div>
          <div class="setting-info">
            <h3>系统用户管理</h3>
            <p>管理系统登录账号，支持添加管理员/操作员/查看者</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
        
        <!-- 角色管理 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/roles')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #67c23a, #95d475);">
            <el-icon size="40" color="#fff"><User /></el-icon>
          </div>
          <div class="setting-info">
            <h3>角色管理</h3>
            <p>定义系统角色，分配不同权限组合</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
        
        <!-- 权限管理 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/permissions')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #e6a23c, #eebe77);">
            <el-icon size="40" color="#fff"><Lock /></el-icon>
          </div>
          <div class="setting-info">
            <h3>权限管理</h3>
            <p>细粒度功能权限控制，确保系统安全</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
        
        <!-- 系统参数 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/system-params')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #f56c6c, #f89898);">
            <el-icon size="40" color="#fff"><Setting /></el-icon>
          </div>
          <div class="setting-info">
            <h3>系统参数</h3>
            <p>配置系统运行参数和基础设置</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 日志管理 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/log-management')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #909399, #b1b3b8);">
            <el-icon size="40" color="#fff"><Document /></el-icon>
          </div>
          <div class="setting-info">
            <h3>日志管理</h3>
            <p>查看系统操作日志和异常记录</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 数据备份 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/data-backup')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #409eff, #79bbff);">
            <el-icon size="40" color="#fff"><Download /></el-icon>
          </div>
          <div class="setting-info">
            <h3>数据备份</h3>
            <p>系统数据备份与恢复功能</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- 同步日志 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/sync-logs')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #10b981, #34d399);">
            <el-icon size="40" color="#fff"><Refresh /></el-icon>
          </div>
          <div class="setting-info">
            <h3>同步日志</h3>
            <p>查看客户数据同步日志和修复历史数据</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>

        <!-- OCR密钥管理 -->
        <el-card class="setting-card" shadow="hover" @click="$router.push('/ocr-config')">
          <div class="setting-icon" style="background: linear-gradient(135deg, #ff6b6b, #ee5a6f);">
            <el-icon size="40" color="#fff"><Key /></el-icon>
          </div>
          <div class="setting-info">
            <h3>OCR密钥管理</h3>
            <p>配置百度/腾讯云/阿里云OCR识别密钥</p>
          </div>
          <el-icon class="arrow-icon"><ArrowRight /></el-icon>
        </el-card>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { UserFilled, User, Lock, Setting, Document, Download, ArrowRight, ScaleToOriginal, Refresh, Key } from '@element-plus/icons-vue'
</script>

<style scoped lang="scss">
.system-settings-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 18px;
    font-weight: 600;
  }
  
  .settings-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
  }
  
  .setting-card {
    cursor: pointer;
    transition: all 0.3s;
    
    &:hover {
      transform: translateY(-5px);
      box-shadow: 0 8px 16px rgba(0, 0, 0, 0.1);
    }
    
    :deep(.el-card__body) {
      display: flex;
      align-items: center;
      padding: 24px;
    }
    
    .setting-icon {
      width: 64px;
      height: 64px;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 16px;
      flex-shrink: 0;
    }
    
    .setting-info {
      flex: 1;
      
      h3 {
        margin: 0 0 8px 0;
        font-size: 16px;
        color: #303133;
      }
      
      p {
        margin: 0;
        font-size: 13px;
        color: #909399;
        line-height: 1.5;
      }
    }
    
    .arrow-icon {
      font-size: 20px;
      color: #c0c4cc;
    }
  }
}

@media (max-width: 1200px) {
  .system-settings-page .settings-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 768px) {
  .system-settings-page .settings-grid {
    grid-template-columns: 1fr;
  }
}
</style>
