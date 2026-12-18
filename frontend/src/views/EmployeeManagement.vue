<template>
  <div class="employee-management-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>员工管理</span>
          <el-button type="primary" @click="handleAdd">
            <el-icon class="el-icon--left"><Plus /></el-icon>
            添加员工
          </el-button>
        </div>
      </template>

      <!-- 搜索栏 -->
      <div class="search-bar">
        <el-input
          v-model="searchQuery"
          placeholder="搜索员工姓名/手机号"
          clearable
          style="width: 300px"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-select v-model="statusFilter" placeholder="状态" clearable style="width: 120px">
          <el-option label="在职" value="active" />
          <el-option label="离职" value="inactive" />
        </el-select>
        <el-select v-model="departmentFilter" placeholder="部门" clearable style="width: 150px">
          <el-option v-for="dept in departments" :key="dept.id" :label="dept.name" :value="dept.id" />
        </el-select>
        <el-button type="primary" @click="handleSearch">
          <el-icon><Search /></el-icon>
        </el-button>
        <el-button @click="resetSearch">重置</el-button>
      </div>

      <!-- 员工表格 -->
      <el-table :data="employeeList" v-loading="loading" stripe border>
        <el-table-column type="index" label="序号" width="60" align="center" />
        <el-table-column prop="name" label="姓名" width="120" />
        <el-table-column prop="department_name" label="部门" width="120" />
        <el-table-column prop="phone" label="手机号" width="130" />
        <el-table-column prop="status" label="状态" width="80">
          <template #default="{ row }">
            <el-tag v-if="row.status === 'active'" type="success">在职</el-tag>
            <el-tag v-else type="info">离职</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="180" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">编辑</el-button>
            <el-button type="primary" link @click="handleView(row)">查看</el-button>
            <el-button type="danger" link @click="handleDelete(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- 分页 -->
      <div class="pagination">
        <el-pagination
          v-model:current-page="currentPage"
          v-model:page-size="pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="total"
          layout="total, sizes, prev, pager, next, jumper"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>

    <!-- 添加/编辑对话框 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑员工' : '添加员工'"
      width="500px"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="80px"
      >
        <el-form-item label="姓名" prop="name">
          <el-input v-model="form.name" placeholder="请输入姓名" />
        </el-form-item>
        
        <el-form-item label="部门" prop="department_id">
          <el-select v-model="form.department_id" placeholder="选择部门" style="width: 100%">
            <el-option v-for="dept in departments" :key="dept.id" :label="dept.name" :value="dept.id" />
          </el-select>
        </el-form-item>
        
        <el-form-item label="手机号" prop="phone">
          <el-input v-model="form.phone" placeholder="请输入手机号" />
        </el-form-item>
        
        <el-form-item label="状态" prop="status">
          <el-radio-group v-model="form.status">
            <el-radio label="active">在职</el-radio>
            <el-radio label="inactive">离职</el-radio>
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

    <!-- 查看详情对话框 -->
    <el-dialog
      v-model="viewDialogVisible"
      title="员工详情"
      width="400px"
    >
      <el-descriptions :column="1" border>
        <el-descriptions-item label="姓名">{{ currentEmployee.name }}</el-descriptions-item>
        <el-descriptions-item label="部门">{{ currentEmployee.department_name }}</el-descriptions-item>
        <el-descriptions-item label="手机号">{{ currentEmployee.phone }}</el-descriptions-item>
        <el-descriptions-item label="状态">
          <el-tag v-if="currentEmployee.status === 'active'" type="success">在职</el-tag>
          <el-tag v-else type="info">离职</el-tag>
        </el-descriptions-item>
      </el-descriptions>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search } from '@element-plus/icons-vue'
import axios from 'axios'

const loading = ref(false)
const employeeList = ref([])
const departments = ref([
  { id: 1, name: '销售部' },
  { id: 2, name: '运营部' },
  { id: 3, name: '财务部' },
  { id: 4, name: '技术部' },
  { id: 5, name: '人事部' }
])

// 搜索筛选
const searchQuery = ref('')
const statusFilter = ref('')
const departmentFilter = ref('')

// 分页
const currentPage = ref(1)
const pageSize = ref(20)
const total = ref(0)

// 对话框
const dialogVisible = ref(false)
const viewDialogVisible = ref(false)
const isEdit = ref(false)
const submitting = ref(false)
const formRef = ref(null)
const currentEmployee = ref({})

const form = ref({
  name: '',
  department_id: '',
  phone: '',
  status: 'active'
})

const rules = {
  name: [
    { required: true, message: '请输入姓名', trigger: 'blur' }
  ],
  department_id: [
    { required: true, message: '请选择部门', trigger: 'change' }
  ],
  phone: [
    { pattern: /^1[3-9]\d{9}$/, message: '手机号格式不正确', trigger: 'blur' }
  ]
}

// 从 localStorage 获取员工数据
const getEmployeesFromStorage = () => {
  const stored = localStorage.getItem('employees')
  if (stored) {
    return JSON.parse(stored)
  }
  // 默认数据
  const defaultData = [
    { id: 1, employee_no: 'E001', name: '杜海', gender: 'male', department_id: 1, department_name: '销售部', position: '销售经理', phone: '13800138001', email: 'duhai@example.com', entry_date: '2023-01-15', status: 'active', remark: '' },
    { id: 2, employee_no: 'E002', name: '李四', gender: 'female', department_id: 1, department_name: '销售部', position: '销售专员', phone: '13800138002', email: 'lisi@example.com', entry_date: '2023-03-20', status: 'active', remark: '' },
    { id: 3, employee_no: 'E003', name: '王五', gender: 'male', department_id: 2, department_name: '运营部', position: '运营主管', phone: '13800138003', email: 'wangwu@example.com', entry_date: '2022-08-10', status: 'active', remark: '' },
    { id: 4, employee_no: 'E004', name: '赵六', gender: 'female', department_id: 3, department_name: '财务部', position: '会计', phone: '13800138004', email: 'zhaoliu@example.com', entry_date: '2023-06-01', status: 'inactive', remark: '' }
  ]
  localStorage.setItem('employees', JSON.stringify(defaultData))
  return defaultData
}

// 保存员工数据到 localStorage
const saveEmployeesToStorage = (data) => {
  localStorage.setItem('employees', JSON.stringify(data))
}

// 获取员工列表
const fetchEmployees = async () => {
  loading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))

    let data = getEmployeesFromStorage()

    // 添加部门名称
    data = data.map(emp => {
      const dept = departments.value.find(d => d.id === emp.department_id)
      return { ...emp, department_name: dept ? dept.name : '' }
    })

    // 筛选
    let filtered = data
    if (searchQuery.value) {
      const query = searchQuery.value.toLowerCase()
      filtered = filtered.filter(e =>
        e.name.toLowerCase().includes(query) ||
        e.phone.includes(query)
      )
    }
    if (statusFilter.value) {
      filtered = filtered.filter(e => e.status === statusFilter.value)
    }
    if (departmentFilter.value) {
      filtered = filtered.filter(e => e.department_id === departmentFilter.value)
    }

    employeeList.value = filtered
    total.value = filtered.length
  } catch (error) {
    console.error('获取员工列表失败:', error)
    ElMessage.error('获取员工列表失败')
  } finally {
    loading.value = false
  }
}

// 搜索
const handleSearch = () => {
  currentPage.value = 1
  fetchEmployees()
}

// 重置搜索
const resetSearch = () => {
  searchQuery.value = ''
  statusFilter.value = ''
  departmentFilter.value = ''
  currentPage.value = 1
  fetchEmployees()
}

// 添加员工
const handleAdd = () => {
  isEdit.value = false
  form.value = {
    name: '',
    department_id: '',
    phone: '',
    status: 'active'
  }
  dialogVisible.value = true
}

// 编辑员工
const handleEdit = (row) => {
  isEdit.value = true
  form.value = { ...row }
  dialogVisible.value = true
}

// 查看员工
const handleView = (row) => {
  currentEmployee.value = { ...row }
  viewDialogVisible.value = true
}

// 删除员工
const handleDelete = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除员工 "${row.name}" 吗？`,
      '确认删除',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }
    )

    let employees = getEmployeesFromStorage()
    employees = employees.filter(e => e.id !== row.id)
    saveEmployeesToStorage(employees)

    ElMessage.success('删除成功')
    fetchEmployees()
  } catch (error) {
    if (error !== 'cancel') {
      console.error('删除失败:', error)
      ElMessage.error('删除失败')
    }
  }
}

// 提交表单
const handleSubmit = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  submitting.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))

    let employees = getEmployeesFromStorage()

    if (isEdit.value) {
      // 编辑员工
      const index = employees.findIndex(e => e.id === form.value.id)
      if (index !== -1) {
        const dept = departments.value.find(d => d.id === form.value.department_id)
        employees[index] = {
          ...form.value,
          department_name: dept ? dept.name : ''
        }
      }
    } else {
      // 新增员工
      const maxId = employees.length > 0 ? Math.max(...employees.map(e => e.id)) : 0
      const dept = departments.value.find(d => d.id === form.value.department_id)
      const newEmployee = {
        ...form.value,
        id: maxId + 1,
        department_name: dept ? dept.name : ''
      }
      employees.push(newEmployee)
    }

    saveEmployeesToStorage(employees)
    ElMessage.success(isEdit.value ? '员工更新成功' : '员工创建成功')
    dialogVisible.value = false
    fetchEmployees()
  } catch (error) {
    console.error('保存失败:', error)
    ElMessage.error('保存失败')
  } finally {
    submitting.value = false
  }
}

// 分页
const handleSizeChange = (size) => {
  pageSize.value = size
  fetchEmployees()
}

const handleCurrentChange = (page) => {
  currentPage.value = page
  fetchEmployees()
}

onMounted(() => {
  fetchEmployees()
})
</script>

<style scoped lang="scss">
.employee-management-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  
  .search-bar {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
  }
  
  .pagination {
    display: flex;
    justify-content: flex-end;
    margin-top: 20px;
  }
}
</style>
