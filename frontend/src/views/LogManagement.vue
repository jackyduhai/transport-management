<template>
  <div class="log-management-page">
    <div class="page-header">
      <h2>日志管理</h2>
      <el-button type="danger" @click="handleClear">
        <el-icon><Delete /></el-icon>
        清空日志
      </el-button>
    </div>

    <el-card class="search-card">
      <el-form :inline="true" :model="searchForm" class="search-form">
        <el-form-item label="操作类型">
          <el-select v-model="searchForm.type" placeholder="全部类型" clearable>
            <el-option label="登录" value="login" />
            <el-option label="新增" value="create" />
            <el-option label="修改" value="update" />
            <el-option label="删除" value="delete" />
            <el-option label="导出" value="export" />
            <el-option label="其他" value="other" />
          </el-select>
        </el-form-item>
        <el-form-item label="操作人员">
          <el-input v-model="searchForm.operator" placeholder="操作人员" clearable />
        </el-form-item>
        <el-form-item label="日期范围">
          <el-date-picker
            v-model="searchForm.dateRange"
            type="daterange"
            range-separator="至"
            start-placeholder="开始日期"
            end-placeholder="结束日期"
            value-format="YYYY-MM-DD"
          />
        </el-form-item>
        <el-form-item>
          <el-button type="primary" @click="handleSearch">
            <el-icon><Search /></el-icon>
            搜索
          </el-button>
          <el-button @click="resetSearch">
            <el-icon><Refresh /></el-icon>
            重置
          </el-button>
        </el-form-item>
      </el-form>
    </el-card>

    <el-card class="table-card">
      <div class="table-wrapper">
        <el-table
          :data="logs"
          v-loading="loading"
          stripe
          :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266', height: '44px' }"
          :cell-style="{ padding: '10px 0' }"
          max-height="600"
          class="data-table"
        >
          <el-table-column type="index" label="序号" width="50" align="center" />
          <el-table-column prop="time" label="操作时间" width="160" sortable />
          <el-table-column prop="operator" label="操作人员" width="100" />
          <el-table-column prop="type" label="操作类型" width="90" align="center">
            <template #default="{ row }">
              <el-tag :type="getTypeTag(row.type)" size="small">
                {{ getTypeText(row.type) }}
              </el-tag>
            </template>
          </el-table-column>
          <el-table-column prop="module" label="操作模块" width="120" />
          <el-table-column prop="content" label="操作内容" min-width="200" show-overflow-tooltip />
          <el-table-column prop="ip" label="IP地址" width="130" />
          <el-table-column prop="status" label="状态" width="80" align="center">
            <template #default="{ row }">
              <el-tag :type="row.status === 'success' ? 'success' : 'danger'" size="small">
                {{ row.status === 'success' ? '成功' : '失败' }}
              </el-tag>
            </template>
          </el-table-column>
        </el-table>
      </div>

      <el-pagination
        v-model:current-page="pagination.page"
        v-model:page-size="pagination.pageSize"
        :total="pagination.total"
        :page-sizes="[10, 20, 50, 100]"
        layout="total, sizes, prev, pager, next, jumper"
        @size-change="handleSizeChange"
        @current-change="handlePageChange"
        class="pagination"
      />
    </el-card>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Delete, Search, Refresh } from '@element-plus/icons-vue'

const loading = ref(false)
const logs = ref([])

const searchForm = reactive({
  type: '',
  operator: '',
  dateRange: []
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0
})

const typeMap = {
  login: { text: '登录', tag: 'primary' },
  create: { text: '新增', tag: 'success' },
  update: { text: '修改', tag: 'warning' },
  delete: { text: '删除', tag: 'danger' },
  export: { text: '导出', tag: 'info' },
  other: { text: '其他', tag: '' }
}

const getTypeText = (type) => typeMap[type]?.text || type
const getTypeTag = (type) => typeMap[type]?.tag || ''

const generateMockLogs = () => {
  const modules = ['发货单', '客户管理', '员工管理', '系统设置', '数据导出']
  const contents = [
    '创建发货单 DO20240301001',
    '修改客户信息 张三',
    '删除员工 李四',
    '导出数据报表',
    '用户登录系统',
    '修改系统参数',
    '创建新客户 王五',
    '删除发货单 DO20240301002'
  ]
  const operators = ['admin', '张三', '李四', '王五']
  const types = Object.keys(typeMap)

  const mockLogs = []
  for (let i = 0; i < 85; i++) {
    const date = new Date()
    date.setMinutes(date.getMinutes() - i * 30)
    mockLogs.push({
      id: i + 1,
      time: date.toLocaleString('zh-CN'),
      operator: operators[Math.floor(Math.random() * operators.length)],
      type: types[Math.floor(Math.random() * types.length)],
      module: modules[Math.floor(Math.random() * modules.length)],
      content: contents[Math.floor(Math.random() * contents.length)],
      ip: `192.168.1.${Math.floor(Math.random() * 255)}`,
      status: Math.random() > 0.1 ? 'success' : 'fail'
    })
  }
  return mockLogs
}

const loadLogs = () => {
  loading.value = true
  setTimeout(() => {
    const allLogs = generateMockLogs()
    let filtered = allLogs

    if (searchForm.type) {
      filtered = filtered.filter(log => log.type === searchForm.type)
    }
    if (searchForm.operator) {
      filtered = filtered.filter(log => log.operator.includes(searchForm.operator))
    }
    if (searchForm.dateRange && searchForm.dateRange.length === 2) {
      filtered = filtered.filter(log => {
        const logDate = log.time.split(' ')[0]
        return logDate >= searchForm.dateRange[0] && logDate <= searchForm.dateRange[1]
      })
    }

    pagination.total = filtered.length
    const start = (pagination.page - 1) * pagination.pageSize
    const end = start + pagination.pageSize
    logs.value = filtered.slice(start, end)
    loading.value = false
  }, 300)
}

const handleSearch = () => {
  pagination.page = 1
  loadLogs()
}

const resetSearch = () => {
  searchForm.type = ''
  searchForm.operator = ''
  searchForm.dateRange = []
  handleSearch()
}

const handleSizeChange = (size) => {
  pagination.pageSize = size
  loadLogs()
}

const handlePageChange = (page) => {
  pagination.page = page
  loadLogs()
}

const handleClear = () => {
  ElMessageBox.confirm('确定要清空所有日志吗？此操作不可恢复', '警告', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    logs.value = []
    pagination.total = 0
    ElMessage.success('日志已清空')
  })
}

onMounted(() => {
  loadLogs()
})
</script>

<style scoped lang="scss">
.log-management-page {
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

.search-card {
  margin-bottom: 20px;
}

.search-form {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
}

.table-card {
  margin-bottom: 20px;

  .table-wrapper {
    border-radius: 8px;
    overflow: hidden;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
  }

  .data-table {
    font-size: 13px;

    :deep(.el-table__header) {
      th {
        background-color: #f5f7fa !important;
        font-weight: 600;
        color: #606266;
        border-bottom: 1px solid #e4e7ed;

        .cell {
          line-height: 20px;
        }
      }
    }

    :deep(.el-table__row) {
      transition: background-color 0.2s;

      &:hover {
        background-color: #f5f7fa !important;
      }

      td {
        border-bottom: 1px solid #ebeef5;
      }

      &:nth-child(even) {
        background-color: #fafafa;
      }
    }
  }
}

.pagination {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}
</style>
