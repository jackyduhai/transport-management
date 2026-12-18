<template>
  <div class="unit-management-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>单位管理</span>
          <div class="header-actions">
            <el-button type="info" @click="goToOtherFeeRules">
              <el-icon class="el-icon--left"><Money /></el-icon>
              返回费用规则
            </el-button>
            <el-button type="primary" @click="handleAdd">
              <el-icon class="el-icon--left"><Plus /></el-icon>
              添加单位
            </el-button>
          </div>
        </div>
      </template>

      <!-- 单位分类标签页 -->
      <el-tabs v-model="activeTab" type="border-card">
        <el-tab-pane label="按次计费" name="per_time">
          <UnitList :units="units.per_time" :pricing-type="'per_time'" @edit="handleEdit" @delete="handleDelete" />
        </el-tab-pane>
        <el-tab-pane label="按重量计费" name="per_weight">
          <UnitList :units="units.per_weight" :pricing-type="'per_weight'" @edit="handleEdit" @delete="handleDelete" />
        </el-tab-pane>
        <el-tab-pane label="按数量计费" name="per_quantity">
          <UnitList :units="units.per_quantity" :pricing-type="'per_quantity'" @edit="handleEdit" @delete="handleDelete" />
        </el-tab-pane>
        <el-tab-pane label="按批次计费" name="per_batch">
          <UnitList :units="units.per_batch" :pricing-type="'per_batch'" @edit="handleEdit" @delete="handleDelete" />
        </el-tab-pane>
      </el-tabs>
    </el-card>

    <!-- 添加/编辑对话框 -->
    <el-dialog
      v-model="dialogVisible"
      :title="isEdit ? '编辑单位' : '添加单位'"
      width="500px"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="120px"
      >
        <el-form-item label="计费方式" prop="pricing_type">
          <el-select v-model="form.pricing_type" placeholder="选择计费方式" style="width: 100%" :disabled="isEdit">
            <el-option label="按次计费" value="per_time" />
            <el-option label="按重量计费" value="per_weight" />
            <el-option label="按数量计费" value="per_quantity" />
            <el-option label="按批次计费" value="per_batch" />
          </el-select>
        </el-form-item>
        <el-form-item label="单位代码" prop="code">
          <el-input v-model="form.code" placeholder="如：件、箱、吨" :disabled="isEdit && form.is_preset" />
          <div class="form-tip">单位代码用于系统内部存储，建议使用简洁的汉字或字母</div>
        </el-form-item>
        <el-form-item label="单位名称" prop="name">
          <el-input v-model="form.name" placeholder="如：件、箱、吨" />
          <div class="form-tip">单位名称用于界面显示</div>
        </el-form-item>
        <el-form-item label="排序" prop="sort">
          <el-input-number v-model="form.sort" :min="0" :max="999" />
        </el-form-item>
        <el-form-item v-if="form.pricing_type === 'per_weight'" label="换算率">
          <el-input-number v-model="form.conversionRate" :min="1" :precision="0" placeholder="相对于基准单位的换算率" />
          <div class="form-tip">相对于基准单位(kg)的换算率，如：1吨=1000kg，则换算率为1000</div>
        </el-form-item>
        <el-form-item v-if="form.pricing_type === 'per_weight'" label="基准单位">
          <el-select v-model="form.baseUnit" placeholder="选择基准单位" style="width: 100%">
            <el-option label="kg" value="kg" />
          </el-select>
          <div class="form-tip">选择该单位的基准单位，用于价格换算</div>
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
import { useRouter, useRoute } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Money } from '@element-plus/icons-vue'
import UnitList from '../components/UnitList.vue'
import { useUnits } from '../composables/useUnits.js'

const router = useRouter()
const activeTab = ref('per_time')

const dialogVisible = ref(false)
const isEdit = ref(false)
const submitting = ref(false)
const formRef = ref(null)

const { units, refreshUnits, addUnit, update, remove } = useUnits()

const form = ref({
  pricing_type: 'per_time',
  code: '',
  name: '',
  sort: 0,
  conversionRate: null,
  baseUnit: null,
})

const rules = {
  pricing_type: [{ required: true, message: '请选择计费方式', trigger: 'change' }],
  code: [
    { required: true, message: '请输入单位代码', trigger: 'blur' },
    { min: 1, max: 10, message: '长度在 1 到 10 个字符', trigger: 'blur' },
  ],
  name: [
    { required: true, message: '请输入单位名称', trigger: 'blur' },
    { min: 1, max: 10, message: '长度在 1 到 10 个字符', trigger: 'blur' },
  ],
  sort: [{ required: true, message: '请输入排序', trigger: 'blur' }],
}

// 添加单位
const handleAdd = () => {
  isEdit.value = false
  form.value = {
    pricing_type: activeTab.value,
    code: '',
    name: '',
    sort: (units.value[activeTab.value]?.length || 0) + 1,
    conversionRate: null,
    baseUnit: null,
  }
  dialogVisible.value = true
}

// 返回其它费用规则页面
const goToOtherFeeRules = () => {
  router.push('/other-fee-rules')
}

// 编辑单位
const handleEdit = (row, pricingType) => {
  isEdit.value = true
  form.value = {
    pricing_type: pricingType,
    code: row.code,
    name: row.name,
    sort: row.sort,
    is_preset: row.is_preset,
    conversionRate: row.conversionRate || null,
    baseUnit: row.baseUnit || null,
  }
  dialogVisible.value = true
}

// 提交表单
const handleSubmit = async () => {
  const valid = await formRef.value.validate().catch(() => false)
  if (!valid) return

  submitting.value = true
  try {
    const unitConfig = {
      code: form.value.code,
      name: form.value.name,
      sort: form.value.sort,
    }
    
    // 重量单位特殊处理
    if (form.value.pricing_type === 'per_weight') {
      if (form.value.conversionRate) {
        unitConfig.conversionRate = form.value.conversionRate
      }
      if (form.value.baseUnit) {
        unitConfig.baseUnit = form.value.baseUnit
      }
    }

    if (isEdit.value) {
      // 编辑单位
      update(form.value.pricing_type, form.value.code, unitConfig)
      ElMessage.success('单位更新成功')
    } else {
      // 新增单位
      addUnit(form.value.pricing_type, unitConfig)
      ElMessage.success('单位添加成功')
    }
    
    dialogVisible.value = false
    refreshUnits()
  } catch (error) {
    console.error('保存单位失败:', error)
    ElMessage.error(error.message || '保存失败')
  } finally {
    submitting.value = false
  }
}

// 删除单位
const handleDelete = async (row, pricingType) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除单位 "${row.name}" 吗？`,
      '确认删除',
      {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning',
      }
    )
    
    remove(pricingType, row.code)
    ElMessage.success('删除成功')
    refreshUnits()
  } catch (error) {
    if (error !== 'cancel') {
      console.error('删除单位失败:', error)
      ElMessage.error(error.message || '删除失败')
    }
  }
}

onMounted(() => {
  refreshUnits()
})
</script>

<style scoped lang="scss">
.unit-management-page {
  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;

    .header-actions {
      display: flex;
      gap: 12px;
    }
  }

  .form-tip {
    font-size: 12px;
    color: #909399;
    margin-top: 4px;
  }
}
</style>
