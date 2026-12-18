<template>
  <div class="system-params-page">
    <div class="page-header">
      <h2>系统参数</h2>
      <el-button type="primary" @click="handleSave">
        <el-icon><Check /></el-icon>
        保存设置
      </el-button>
    </div>

    <el-card class="settings-card">
      <template #header>
        <div class="card-header">
          <span>基础设置</span>
        </div>
      </template>
      <el-form :model="form" label-width="180px" class="settings-form">
        <el-form-item label="公司名称">
          <el-input v-model="form.company_name" placeholder="请输入公司名称" />
        </el-form-item>
        <el-form-item label="系统名称">
          <el-input v-model="form.system_name" placeholder="请输入系统名称" />
        </el-form-item>
        <el-form-item label="联系电话">
          <el-input v-model="form.contact_phone" placeholder="请输入联系电话" />
        </el-form-item>
        <el-form-item label="公司地址">
          <el-input v-model="form.company_address" type="textarea" :rows="2" placeholder="请输入公司地址" />
        </el-form-item>
      </el-form>
    </el-card>

  </div>
</template>

<script setup>
import { reactive, onMounted } from 'vue'
import { ElMessage } from 'element-plus'
import { Check } from '@element-plus/icons-vue'

const form = reactive({
  // 基础设置
  company_name: '',
  system_name: '物流管理系统',
  contact_phone: '',
  company_address: ''
})

const loadSettings = () => {
  const saved = localStorage.getItem('system_params')
  if (saved) {
    const data = JSON.parse(saved)
    Object.assign(form, data)
  }
}

const handleSave = () => {
  localStorage.setItem('system_params', JSON.stringify(form))
  // 触发自定义事件通知其他组件更新
  window.dispatchEvent(new CustomEvent('system-params-updated', {
    detail: { system_name: form.system_name }
  }))
  ElMessage.success('系统参数保存成功')
}

onMounted(() => {
  loadSettings()
})
</script>

<style scoped lang="scss">
.system-params-page {
  padding: 20px;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;

  h2 {
    margin: 0;
    font-size: 20px;
    font-weight: 600;
    color: #1f2329;
  }
}

.settings-card {
  margin-bottom: 20px;

  .card-header {
    font-weight: 600;
    color: #303133;
  }
}

.settings-form {
  max-width: 600px;

  .form-tip {
    margin-left: 10px;
    color: #909399;
    font-size: 13px;
  }
}
</style>
