<template>
  <div class="role-management-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>角色管理</span>
          <el-button type="primary" @click="handleAdd">
            <el-icon class="el-icon--left"><Plus /></el-icon>
            添加角色
          </el-button>
        </div>
      </template>

      <!-- 角色列表 -->
      <el-table :data="roleList" v-loading="loading" stripe border>
        <el-table-column type="index" label="序号" width="60" align="center" />
        <el-table-column prop="role_code" label="角色编码" width="120" />
        <el-table-column prop="role_name" label="角色名称" width="150" />
        <el-table-column prop="description" label="描述" min-width="200" show-overflow-tooltip />
        <el-table-column prop="user_count" label="用户数量" width="100" align="center" />
        <el-table-column prop="is_system" label="系统角色" width="100" align="center">
          <template #default="{ row }">
            <el-tag v-if="row.is_system" type="danger">是</el-tag>
            <el-tag v-else type="info">否</el-tag>
          </template>
        </el-table-column>
        <el-table-column prop="status" label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-model="row.status"
              active-value="active"
              inactive-value="inactive"
              :disabled="row.is_system"
              @change="handleStatusChange(row)"
            />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="250" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-button type="primary" link @click="handlePermission(row)">权限配置</el-button>
            <el-button type="danger" link @click="handleDelete(row)" :disabled="row.is_system">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <!-- 添加/编辑对话框 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑角色' : '添加角色'"
      width="500px"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="100px"
      >
        <el-form-item label="角色编码" prop="role_code">
          <el-input v-model="form.role_code" placeholder="请输入角色编码" :disabled="isEdit && form.is_system" />
        </el-form-item>
        <el-form-item label="角色名称" prop="role_name">
          <el-input v-model="form.role_name" placeholder="请输入角色名称" />
        </el-form-item>
        <el-form-item label="描述" prop="description">
          <el-input
            v-model="form.description"
            type="textarea"
            :rows="3"
            placeholder="请输入角色描述"
          />
        </el-form-item>
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio label="active">启用</el-radio>
            <el-radio label="inactive">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit" :loading="submitting">
          确定
        </el-button>
      </template>
    </el-dialog>

    <!-- 权限配置对话框 -->
    <el-dialog
      v-model="permissionDialogVisible"
      title="权限配置"
      width="600px"
    >
      <el-tree
        ref="permissionTree"
        :data="permissionTreeData"
        show-checkbox
        node-key="id"
        :default-checked-keys="checkedPermissions"
        :props="{ label: 'name', children: 'children' }"
      />
      <template #footer>
        <el-button @click="permissionDialogVisible = false">取消</el-button>
        <el-button type="primary" @click="savePermissions" :loading="savingPermissions">
          保存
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
const roleList = ref([])

// 对话框
const dialogVisible = ref(false)
const permissionDialogVisible = ref(false)
const isEdit = ref(false)
const submitting = ref(false)
const savingPermissions = ref(false)
const formRef = ref(null)
const permissionTree = ref(null)
const currentRole = ref({})
const checkedPermissions = ref([])

const form = ref({
  role_code: '',
  role_name: '',
  description: '',
  status: 'active'
})

const rules = {
  role_code: [
    { required: true, message: '请输入角色编码', trigger: 'blur' },
    { pattern: /^[A-Z_]+$/, message: '编码只能包含大写字母和下划线', trigger: 'blur' }
  ],
  role_name: [
    { required: true, message: '请输入角色名称', trigger: 'blur' }
  ]
}

// 权限树数据
const permissionTreeData = ref([
  {
    id: 'dashboard',
    name: '数据看板',
    children: [
      { id: 'dashboard:view', name: '查看' },
      { id: 'dashboard:export', name: '导出' }
    ]
  },
  {
    id: 'orders',
    name: '发货单管理',
    children: [
      { id: 'orders:view', name: '查看' },
      { id: 'orders:create', name: '创建' },
      { id: 'orders:edit', name: '编辑' },
      { id: 'orders:delete', name: '删除' }
    ]
  },
  {
    id: 'quotations',
    name: '报价管理',
    children: [
      { id: 'quotations:view', name: '查看' },
      { id: 'quotations:create', name: '创建' },
      { id: 'quotations:edit', name: '编辑' },
      { id: 'quotations:delete', name: '删除' }
    ]
  },
  {
    id: 'rules',
    name: '报价规则',
    children: [
      { id: 'rules:view', name: '查看' },
      { id: 'rules:manage', name: '管理' }
    ]
  },
  {
    id: 'system',
    name: '系统设置',
    children: [
      { id: 'system:employee', name: '员工管理' },
      { id: 'system:role', name: '角色管理' },
      { id: 'system:permission', name: '权限管理' }
    ]
  }
])

// 获取角色列表
const fetchRoles = async () => {
  loading.value = true
  try {
    // 模拟数据
    await new Promise(resolve => setTimeout(resolve, 500))
    
    roleList.value = [
      { id: 1, role_code: 'ADMIN', role_name: '系统管理员', description: '拥有所有权限', user_count: 2, is_system: true, status: 'active' },
      { id: 2, role_code: 'SALES_MANAGER', role_name: '销售经理', description: '管理销售团队，查看所有报价', user_count: 3, is_system: false, status: 'active' },
      { id: 3, role_code: 'SALES', role_name: '销售人员', description: '创建报价和管理客户', user_count: 10, is_system: false, status: 'active' },
      { id: 4, role_code: 'OPERATOR', role_name: '运营人员', description: '管理发货单和运费规则', user_count: 5, is_system: false, status: 'active' },
      { id: 5, role_code: 'FINANCE', role_name: '财务人员', description: '查看报表和财务数据', user_count: 2, is_system: false, status: 'inactive' }
    ]
  } catch (error) {
    console.error('获取角色列表失败:', error)
    ElMessage.error('获取角色列表失败')
  } finally {
    loading.value = false
  }
}

// 添加角色
const handleAdd = () => {
  isEdit.value = false
  form.value = {
    role_code: '',
    role_name: '',
    description: '',
    status: 'active'
  }
  dialogVisible.value = true
}

// 编辑角色
const handleEdit = (row) => {
  isEdit.value = true
  form.value = { ...row }
  dialogVisible.value = true
}

// 权限配置
const handlePermission = (row) => {
  currentRole.value = { ...row }
  // 模拟加载该角色的权限
  checkedPermissions.value = ['dashboard:view', 'orders:view', 'quotations:view']
  permissionDialogVisible.value = true
}

// 保存权限
const savePermissions = async () => {
  savingPermissions.value = true
  try {
    const checkedKeys = permissionTree.value.getCheckedKeys()
    const halfCheckedKeys = permissionTree.value.getHalfCheckedKeys()
    
    // 模拟保存
    await new Promise(resolve => setTimeout(resolve, 500))
    
    ElMessage.success('权限配置保存成功')
    permissionDialogVisible.value = false
  } catch (error) {
    console.error('保存权限失败:', error)
    ElMessage.error('保存权限失败')
  } finally {
    savingPermissions.value = false
  }
}

// 删除角色
const handleDelete = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除角色 "${row.role_name}" 吗？`,
      '确认删除',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )
    ElMessage.success('删除成功')
    fetchRoles()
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
    
    ElMessage.success(isEdit.value ? '角色更新成功' : '角色创建成功')
    dialogVisible.value = false
    fetchRoles()
  } catch (error) {
    console.error('保存失败:', error)
    ElMessage.error('保存失败')
  } finally {
    submitting.value = false
  }
}

onMounted(() => {
  fetchRoles()
})
</script>

<style scoped lang="scss">
.role-management-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
}
</style>
