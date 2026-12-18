<template>
  <div class="ocr-config-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <div class="header-left">
            <el-icon size="20"><Setting /></el-icon>
            <span>OCR密钥管理</span>
          </div>
          <el-tag v-if="config.engine" type="success">{{ engineLabel }}</el-tag>
        </div>
      </template>

      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="120px"
        class="config-form"
      >
        <!-- OCR引擎选择 -->
        <el-form-item label="OCR引擎" prop="engine">
          <el-select v-model="form.engine" placeholder="请选择OCR引擎" style="width: 300px;">
            <el-option label="百度OCR" value="baidu" />
            <el-option label="腾讯云OCR" value="tencent" />
            <el-option label="阿里云OCR" value="aliyun" />
          </el-select>
          <div class="form-tip">选择您要使用的OCR识别引擎</div>
        </el-form-item>

        <!-- API密钥 -->
        <el-form-item label="API Key" prop="api_key">
          <el-input
            v-model="form.api_key"
            type="password"
            show-password
            placeholder="请输入API Key"
            style="width: 400px;"
          />
          <div class="form-tip">
            <span v-if="config.api_key">当前密钥：{{ config.api_key }}</span>
            <span v-else>请输入从OCR服务商获取的API Key</span>
          </div>
        </el-form-item>

        <!-- Secret密钥 -->
        <el-form-item label="Secret Key" prop="secret_key">
          <el-input
            v-model="form.secret_key"
            type="password"
            show-password
            placeholder="请输入Secret Key"
            style="width: 400px;"
          />
          <div class="form-tip">
            <span v-if="config.secret_key">当前密钥：{{ config.secret_key }}</span>
            <span v-else>请输入从OCR服务商获取的Secret Key</span>
          </div>
        </el-form-item>

        <!-- 操作按钮 -->
        <el-form-item>
          <el-button type="primary" @click="handleTest" :loading="testing">
            <el-icon><Connection /></el-icon>
            测试连接
          </el-button>
          <el-button type="success" @click="handleSave" :loading="saving">
            <el-icon><Check /></el-icon>
            保存配置
          </el-button>
          <el-button @click="handleReset">
            <el-icon><RefreshRight /></el-icon>
            重置
          </el-button>
        </el-form-item>
      </el-form>

      <!-- 配置说明 -->
      <el-divider />
      <div class="config-help">
        <h4>配置说明</h4>
        <el-collapse v-model="activeCollapse">
          <el-collapse-item title="百度OCR配置指南" name="baidu">
            <ol>
              <li>访问 <el-link type="primary" href="https://ai.baidu.com/tech/ocr" target="_blank">百度AI开放平台</el-link></li>
              <li>注册并登录百度账号</li>
              <li>创建应用，获取 API Key 和 Secret Key</li>
              <li>在通用文字识别服务中开通权限</li>
              <li>将获取的密钥填入上方表单</li>
            </ol>
          </el-collapse-item>
          <el-collapse-item title="腾讯云OCR配置指南" name="tencent">
            <ol>
              <li>访问 <el-link type="primary" href="https://cloud.tencent.com/product/ocr" target="_blank">腾讯云OCR</el-link></li>
              <li>注册并登录腾讯云账号</li>
              <li>开通文字识别服务</li>
              <li>在API密钥管理中获取 SecretId 和 SecretKey</li>
            </ol>
          </el-collapse-item>
          <el-collapse-item title="阿里云OCR配置指南" name="aliyun">
            <ol>
              <li>访问 <el-link type="primary" href="https://www.aliyun.com/product/ocr" target="_blank">阿里云OCR</el-link></li>
              <li>注册并登录阿里云账号</li>
              <li>开通文字识别服务</li>
              <li>在AccessKey管理中获取 AccessKey ID 和 AccessKey Secret</li>
            </ol>
          </el-collapse-item>
        </el-collapse>
      </div>

      <!-- 操作日志 -->
      <el-divider />
      <div class="operation-logs">
        <h4>操作日志</h4>
        <el-table :data="logs" style="width: 100%" v-loading="logsLoading">
          <el-table-column prop="created_at" label="操作时间" width="180">
            <template #default="{ row }">
              {{ formatDateTime(row.created_at) }}
            </template>
          </el-table-column>
          <el-table-column prop="user.name" label="操作人员" width="120" />
          <el-table-column prop="action" label="操作类型" width="100">
            <template #default="{ row }">
              <el-tag :type="getActionType(row.action)">{{ getActionLabel(row.action) }}</el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="description" label="操作描述" />
          <el-table-column prop="ip_address" label="IP地址" width="140" />
        </el-table>
        <div class="pagination-wrapper">
          <el-pagination
            v-model:current-page="currentPage"
            v-model:page-size="pageSize"
            :total="total"
            :page-sizes="[10, 20, 50]"
            layout="total, sizes, prev, pager, next"
            @size-change="handleSizeChange"
            @current-change="handleCurrentChange"
          />
        </div>
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Setting, Connection, Check, RefreshRight } from '@element-plus/icons-vue'
import axios from 'axios'

// 表单引用
const formRef = ref(null)

// 加载状态
const loading = ref(false)
const testing = ref(false)
const saving = ref(false)
const logsLoading = ref(false)

// 当前配置
const config = reactive({
  engine: '',
  api_key: '',
  secret_key: '',
  last_updated_at: null
})

// 表单数据
const form = reactive({
  engine: 'baidu',
  api_key: '',
  secret_key: ''
})

// 表单验证规则
const rules = {
  engine: [
    { required: true, message: '请选择OCR引擎', trigger: 'change' }
  ],
  api_key: [
    { required: true, message: '请输入API Key', trigger: 'blur' },
    { min: 10, message: 'API Key长度不能少于10位', trigger: 'blur' }
  ],
  secret_key: [
    { required: true, message: '请输入Secret Key', trigger: 'blur' },
    { min: 10, message: 'Secret Key长度不能少于10位', trigger: 'blur' }
  ]
}

// 折叠面板
const activeCollapse = ref(['baidu'])

// 日志数据
const logs = ref([])
const currentPage = ref(1)
const pageSize = ref(10)
const total = ref(0)

// 引擎标签
const engineLabel = computed(() => {
  const labels = {
    baidu: '百度OCR',
    tencent: '腾讯云OCR',
    aliyun: '阿里云OCR'
  }
  return labels[config.engine] || config.engine
})

// 获取当前配置
const fetchConfig = async () => {
  loading.value = true
  try {
    const response = await axios.get('/api/ocr-config')
    if (response.data.success) {
      const data = response.data.data
      config.engine = data.engine
      config.api_key = data.api_key
      config.secret_key = data.secret_key
      config.last_updated_at = data.last_updated_at

      // 更新表单
      form.engine = data.engine
    }
  } catch (error) {
    if (error.response?.status !== 404) {
      ElMessage.error('获取配置失败：' + (error.response?.data?.message || error.message))
    }
  } finally {
    loading.value = false
  }
}

// 测试连接
const handleTest = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  testing.value = true
  try {
    const response = await axios.post('/api/ocr-config/test', form)
    if (response.data.success) {
      ElMessage.success(response.data.message)
    } else {
      ElMessage.error(response.data.message)
    }
  } catch (error) {
    ElMessage.error('测试失败：' + (error.response?.data?.message || error.message))
  } finally {
    testing.value = false
  }
}

// 保存配置
const handleSave = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  // 确认对话框
  try {
    await ElMessageBox.confirm(
      '确定要更新OCR密钥配置吗？更新后将立即生效。',
      '确认保存',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )
  } catch {
    return
  }

  saving.value = true
  try {
    const response = await axios.put('/api/ocr-config', form)
    if (response.data.success) {
      ElMessage.success('配置保存成功')
      // 更新显示的配置
      config.engine = response.data.data.engine
      config.api_key = response.data.data.api_key
      config.secret_key = response.data.data.secret_key
      config.last_updated_at = response.data.data.last_updated_at
      // 清空表单密码
      form.api_key = ''
      form.secret_key = ''
      // 刷新日志
      fetchLogs()
    } else {
      ElMessage.error(response.data.message)
    }
  } catch (error) {
    ElMessage.error('保存失败：' + (error.response?.data?.message || error.message))
  } finally {
    saving.value = false
  }
}

// 重置表单
const handleReset = () => {
  formRef.value.resetFields()
  form.engine = config.engine || 'baidu'
}

// 获取操作日志
const fetchLogs = async () => {
  logsLoading.value = true
  try {
    const response = await axios.get('/api/ocr-config/logs', {
      params: {
        page: currentPage.value,
        per_page: pageSize.value
      }
    })
    if (response.data.success) {
      logs.value = response.data.data.data
      total.value = response.data.data.total
    }
  } catch (error) {
    ElMessage.error('获取日志失败：' + (error.response?.data?.message || error.message))
  } finally {
    logsLoading.value = false
  }
}

// 分页处理
const handleSizeChange = (val) => {
  pageSize.value = val
  fetchLogs()
}

const handleCurrentChange = (val) => {
  currentPage.value = val
  fetchLogs()
}

// 格式化日期时间
const formatDateTime = (datetime) => {
  if (!datetime) return '-'
  return new Date(datetime).toLocaleString('zh-CN')
}

// 获取操作类型标签
const getActionLabel = (action) => {
  const labels = {
    'CREATE': '创建',
    'UPDATE': '更新',
    'DELETE': '删除',
    'TEST': '测试'
  }
  return labels[action] || action
}

// 获取操作类型样式
const getActionType = (action) => {
  const types = {
    'CREATE': 'success',
    'UPDATE': 'warning',
    'DELETE': 'danger',
    'TEST': 'info'
  }
  return types[action] || 'info'
}

// 页面加载时获取数据
onMounted(() => {
  fetchConfig()
  fetchLogs()
})
</script>

<style scoped lang="scss">
.ocr-config-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    .header-left {
      display: flex;
      align-items: center;
      gap: 8px;
      font-size: 18px;
      font-weight: 600;
    }
  }

  .config-form {
    max-width: 600px;
    margin: 20px 0;

    .form-tip {
      margin-top: 4px;
      font-size: 12px;
      color: #909399;
    }
  }

  .config-help {
    margin: 20px 0;

    h4 {
      margin: 0 0 16px 0;
      font-size: 16px;
      color: #303133;
    }

    ol {
      padding-left: 20px;
      line-height: 2;
      color: #606266;
    }
  }

  .operation-logs {
    margin-top: 20px;

    h4 {
      margin: 0 0 16px 0;
      font-size: 16px;
      color: #303133;
    }

    .pagination-wrapper {
      margin-top: 20px;
      display: flex;
      justify-content: flex-end;
    }
  }
}
</style>
