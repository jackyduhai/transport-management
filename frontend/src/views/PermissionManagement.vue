<template>
  <div class="permission-management-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>权限管理</span>
          <el-button type="primary" @click="handleAdd">
            <el-icon class="el-icon--left"><Plus /></el-icon>
            添加权限
          </el-button>
        </div>
      </template>

      <!-- 权限树形表格 -->
      <el-table
        :data="permissionList"
        v-loading="loading"
        stripe
        border
        row-key="id"
        default-expand-all
        :tree-props="{ children: 'children', hasChildren: 'hasChildren' }"
      >
        <el-table-column prop="name" label="权限名称" min-width="200">
          <template #default="{ row }">
            <el-icon v-if="row.icon" size="16" style="margin-right: 5px;">
              <component :is="row.icon" />
            </el-icon>
            <span>{{ row.name }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="code" label="权限编码" width="200" />
        <el-table-column prop="type" label="类型" width="100">
          <template #default="{ row }">
            <el-tag v-if="row.type === 'menu'" type="primary">菜单</el-tag>
            <el-tag v-else-if="row.type === 'button'" type="success">按钮</el-tag>
            <el-tag v-else type="info">接口</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="path" label="路径/标识" min-width="200" show-overflow-tooltip />
        <el-table-column prop="sort_order" label="排序" width="80" align="center" />
        <el-table-column prop="status" label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-model="row.status"
              active-value="active"
              inactive-value="inactive"
              @change="handleStatusChange(row)"
            />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="200" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleAddChild(row)">添加子项</el-button>
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-button type="danger" link @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <!-- 添加/编辑对话框 -->
    <el-dialog
      v-model="dialogVisible"
      :title="dialogTitle"
      width="500px"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="100px"
      >
        <el-form-item label="上级权限" v-if="form.parent_id">
          <el-input v-model="form.parent_name" disabled />
        </el-form-item>
        <el-form-item label="权限名称" prop="name">
          <el-input v-model="form.name" placeholder="请输入权限名称" />
        </el-form-item>
        <el-form-item label="权限编码" prop="code">
          <el-input v-model="form.code" placeholder="请输入权限编码" />
        </el-form-item>
        <el-form-item label="权限类型" prop="type">
          <el-radio-group v-model="form.type">
            <el-radio label="menu">菜单</el-radio>
            <el-radio label="button">按钮</el-radio>
            <el-radio label="api">接口</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="路径/标识" prop="path">
          <el-input v-model="form.path" placeholder="菜单路径或接口标识" />
        </el-form-item>
        <el-form-item label="图标" prop="icon" v-if="form.type === 'menu'">
          <el-input v-model="form.icon" placeholder="请输入图标名称" />
        </el-form-item>
        <el-form-item label="排序" prop="sort_order">
          <el-input-number v-model="form.sort_order" :min="0" :max="999" />
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio label="active">启用</el-radio>
            <el-radio label="inactive">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="描述" prop="description">
          <el-input
            v-model="form.description"
            type="textarea"
            :rows="3"
            placeholder="请输入权限描述"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit" :loading="submitting">
          确定
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus } from '@element-plus/icons-vue'

const loading = ref(false)
const permissionList = ref([])

// 对话框
const dialogVisible = ref(false)
const isEdit = ref(false)
const isAddChild = ref(false)
const submitting = ref(false)
const formRef = ref(null)

const form = ref({
  parent_id: null,
  parent_name: '',
  name: '',
  code: '',
  type: 'menu',
  path: '',
  icon: '',
  sort_order: 0,
  status: 'active',
  description: ''
})

const rules = {
  name: [
    { required: true, message: '请输入权限名称', trigger: 'blur' }
  ],
  code: [
    { required: true, message: '请输入权限编码', trigger: 'blur' },
    { pattern: /^[a-z_:]+$/, message: '编码只能包含小写字母、冒号和下划线', trigger: 'blur' }
  ],
  type: [
    { required: true, message: '请选择权限类型', trigger: 'change' }
  ]
}

const dialogTitle = computed(() => {
  if (isAddChild.value) return '添加子权限'
  return isEdit.value ? '编辑权限' : '添加权限'
})

// 获取权限列表
const fetchPermissions = async () => {
  loading.value = true
  try {
    // 模拟数据
    await new Promise(resolve => setTimeout(resolve, 500))
    
    permissionList.value = [
      {
        id: 'dashboard',
        name: '数据看板',
        code: 'dashboard',
        type: 'menu',
        path: '/dashboard',
        icon: 'Odometer',
        sort_order: 1,
        status: 'active',
        children: [
          { id: 'dashboard:view', name: '查看数据看板', code: 'dashboard:view', type: 'button', path: '', sort_order: 1, status: 'active' },
          { id: 'dashboard:export', name: '导出报表', code: 'dashboard:export', type: 'button', path: '', sort_order: 2, status: 'active' }
        ]
      },
      {
        id: 'orders',
        name: '发货单管理',
        code: 'orders',
        type: 'menu',
        path: '/orders',
        icon: 'Document',
        sort_order: 2,
        status: 'active',
        children: [
          { id: 'orders:view', name: '查看发货单', code: 'orders:view', type: 'button', path: '', sort_order: 1, status: 'active' },
          { id: 'orders:create', name: '创建发货单', code: 'orders:create', type: 'button', path: '', sort_order: 2, status: 'active' },
          { id: 'orders:edit', name: '编辑发货单', code: 'orders:edit', type: 'button', path: '', sort_order: 3, status: 'active' },
          { id: 'orders:delete', name: '删除发货单', code: 'orders:delete', type: 'button', path: '', sort_order: 4, status: 'active' }
        ]
      },
      {
        id: 'quotations',
        name: '报价管理',
        code: 'quotations',
        type: 'menu',
        path: '/quotations',
        icon: 'Money',
        sort_order: 3,
        status: 'active',
        children: [
          { id: 'quotations:view', name: '查看报价', code: 'quotations:view', type: 'button', path: '', sort_order: 1, status: 'active' },
          { id: 'quotations:create', name: '创建报价', code: 'quotations:create', type: 'button', path: '', sort_order: 2, status: 'active' },
          { id: 'quotations:edit', name: '编辑报价', code: 'quotations:edit', type: 'button', path: '', sort_order: 3, status: 'active' }
        ]
      },
      {
        id: 'rules',
        name: '报价规则',
        code: 'rules',
        type: 'menu',
        path: '/rules',
        icon: 'Setting',
        sort_order: 4,
        status: 'active',
        children: [
          { id: 'rules:view', name: '查看规则', code: 'rules:view', type: 'button', path: '', sort_order: 1, status: 'active' },
          { id: 'rules:manage', name: '管理规则', code: 'rules:manage', type: 'button', path: '', sort_order: 2, status: 'active' }
        ]
      },
      {
        id: 'system',
        name: '系统设置',
        code: 'system',
        type: 'menu',
        path: '/system-settings',
        icon: 'Tools',
        sort_order: 5,
        status: 'active',
        children: [
          { id: 'system:employee', name: '员工管理', code: 'system:employee', type: 'button', path: '', sort_order: 1, status: 'active' },
          { id: 'system:role', name: '角色管理', code: 'system:role', type: 'button', path: '', sort_order: 2, status: 'active' },
          { id: 'system:permission', name: '权限管理', code: 'system:permission', type: 'button', path: '', sort_order: 3, status: 'active' }
        ]
      }
    ]
  } catch (error) {
    console.error('获取权限列表失败:', error)
    ElMessage.error('获取权限列表失败')
  } finally {
    loading.value = false
  }
}

// 添加权限
const handleAdd = () => {
  isEdit.value = false
  isAddChild.value = false
  form.value = {
    parent_id: null,
    parent_name: '',
    name: '',
    code: '',
    type: 'menu',
    path: '',
    icon: '',
    sort_order: 0,
    status: 'active',
    description: ''
  }
  dialogVisible.value = true
}

// 添加子权限
const handleAddChild = (row) => {
  isEdit.value = false
  isAddChild.value = true
  form.value = {
    parent_id: row.id,
    parent_name: row.name,
    name: '',
    code: '',
    type: 'button',
    path: '',
    icon: '',
    sort_order: 0,
    status: 'active',
    description: ''
  }
  dialogVisible.value = true
}

// 编辑权限
const handleEdit = (row) => {
  isEdit.value = true
  isAddChild.value = false
  form.value = { ...row }
  dialogVisible.value = true
}

// 删除权限
const handleDelete = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除权限 "${row.name}" 吗？`,
      '确认删除',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )
    ElMessage.success('删除成功')
    fetchPermissions()
  } catch (error) {
    if (error !== 'cancel') {
      console.error('删除失败:', error)
      ElMessage.error('删除失败')
    }
  }
}

// 状态变更
const handleStatusChange = async (row) => {
  try {
    ElMessage.success('状态更新成功')
  } catch (error) {
    console.error('更新状态失败:', error)
    ElMessage.error('更新状态失败')
    row.status = row.status === 'active' ? 'inactive' : 'active'
  }
}

// 提交表单
const handleSubmit = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  submitting.value = true
  try {
    // 模拟提交
    await new Promise(resolve => setTimeout(resolve, 500))
    
    ElMessage.success(isEdit.value ? '权限更新成功' : '权限创建成功')
    dialogVisible.value = false
    fetchPermissions()
  } catch (error) {
    console.error('保存失败:', error)
    ElMessage.error('保存失败')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchPermissions()
})
</script>

<style scoped lang="scss">
.permission-management-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
}
</style>
