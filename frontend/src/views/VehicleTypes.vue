<template>
  <div class="vehicle-types-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>车型管理</span>
          <el-button type="primary" @click="handleAdd">
            <el-icon class="el-icon--left"><Plus /></el-icon>
            添加车型
          </el-button>
        </div>
      </template>

      <!-- 车型列表 -->
      <el-table
        :data="vehicleTypes"
        v-loading="loading"
        stripe
        row-key="id"
        :key="tableKey"
      >
        <el-table-column prop="sort_order" label="排序" width="70" align="center" sortable />
        <el-table-column prop="name" label="车型名称" min-width="200">
          <template #default="{ row }">
            <span class="vehicle-name">{{ row.name }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="description" label="说明" min-width="250">
          <template #default="{ row }">
            <span class="text-secondary">{{ row.description || '-' }}</span>
          </template>
        </el-table-column>
        <el-table-column prop="is_active" label="状态" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-model="row.is_active"
              @change="(val) => handleStatusChange(row, val)"
            />
          </template>
        </el-table-column>
        <el-table-column label="操作" width="150" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">
              编辑
            </el-button>
            <el-button type="danger" link @click="handleDelete(row)">
              删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>
    </el-card>

    <!-- 添加/编辑对话框 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑车型' : '添加车型'"
      width="500px"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="100px"
      >
        <el-form-item label="车型名称" prop="name">
          <el-input v-model="form.name" placeholder="请输入车型名称" />
        </el-form-item>
        <el-form-item label="说明">
          <el-input
            v-model="form.description"
            type="textarea"
            :rows="3"
            placeholder="请输入车型说明"
          />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="form.sort_order" :min="0" :max="999" />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.is_active">
            <el-radio :value="true">启用</el-radio>
            <el-radio :value="false">禁用</el-radio>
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
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus } from '@element-plus/icons-vue'
import { useVehicleTypes } from '../composables/useVehicleTypes.js'

// 使用新的车型管理组合式函数
const {
  loading,
  vehicleTypes,
  fetchVehicleTypes,
  addVehicleType,
  updateVehicleType,
  deleteVehicleType
} = useVehicleTypes()

const dialogVisible = ref(false)
const isEdit = ref(false)
const submitting = ref(false)
const formRef = ref(null)
const tableKey = ref(0)

const form = ref({
  name: '',
  description: '',
  sort_order: 0,
  is_active: true,
})

const rules = {
  name: [
    { required: true, message: '请输入车型名称', trigger: 'blur' },
    { min: 2, max: 50, message: '长度在 2 到 50 个字符', trigger: 'blur' },
  ],
}

// 添加车型
const handleAdd = () => {
  isEdit.value = false
  form.value = {
    name: '',
    description: '',
    sort_order: vehicleTypes.value.length + 1,
    is_active: true,
  }
  dialogVisible.value = true
}

// 编辑车型
const handleEdit = (row) => {
  isEdit.value = true
  form.value = {
    id: row.id,
    name: row.name,
    description: row.description,
    sort_order: row.sort_order,
    is_active: row.is_active,
  }
  dialogVisible.value = true
}

// 提交表单
const handleSubmit = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  submitting.value = true
  try {
    // 清理表单数据
    const submitData = {
      name: form.value.name?.trim().replace(/\s+/g, ' ') || '',
      description: form.value.description?.trim() || '',
      sort_order: form.value.sort_order,
      is_active: form.value.is_active,
    }

    if (isEdit.value) {
      await updateVehicleType(form.value.id, submitData)
    } else {
      await addVehicleType(submitData)
    }

    dialogVisible.value = false
    tableKey.value++ // 强制刷新表格
  } catch (error) {
    console.error('保存车型失败:', error)
  } finally {
    submitting.value = false
  }
}

// 删除车型
const handleDelete = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除车型 "${row.name}" 吗？`,
      '确认删除',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    await deleteVehicleType(row.id)
    tableKey.value++ // 强制刷新表格
  } catch (error) {
    if (error !== 'cancel') {
      console.error('删除车型失败:', error)
    }
  }
}

// 状态变更
const handleStatusChange = async (row, val) => {
  try {
    await updateVehicleType(row.id, { is_active: val })
  } catch (error) {
    console.error('更新状态失败:', error)
    row.is_active = !val
  }
}

onMounted(() => {
  fetchVehicleTypes()
})
</script>

<style scoped lang="scss">
.vehicle-types-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .text-secondary {
    color: var(--el-text-color-secondary);
  }

  .vehicle-name {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: inline-block;
    max-width: 100%;
  }

  :deep(.el-table) {
    .cell {
      white-space: nowrap;
    }
  }
}
</style>
