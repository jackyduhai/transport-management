<template>
  <div class="products-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>产品管理</span>
          <el-button type="primary" @click="handleAdd">
            <el-icon class="el-icon--left"><Plus /></el-icon>
            添加产品
          </el-button>
        </div>
      </template>

      <!-- 搜索栏 -->
      <div class="search-bar">
        <el-input
          v-model="searchQuery"
          placeholder="搜索产品名称/SKU"
          clearable
          style="width: 300px"
        >
          <template #prefix>
            <el-icon><Search /></el-icon>
          </template>
        </el-input>
        <el-button type="primary" @click="handleSearch">
          <el-icon><Search /></el-icon>
        </el-button>
      </div>

      <!-- 产品表格 -->
      <el-table :data="productList" v-loading="loading" stripe>
        <el-table-column prop="product_code" label="产品编码" width="120" />
        <el-table-column prop="product_name" label="产品名称" min-width="200" />
        <el-table-column prop="sku" label="SKU" width="120" />
        <el-table-column prop="category" label="分类" width="120" />
        <el-table-column prop="unit_weight" label="单件重量(kg)" width="120">
          <template #default="{ row }">
            {{ row.unit_weight }} kg
          </template>
        </el-table-column>
        <el-table-column prop="unit_volume" label="单件体积(m³)" width="140">
          <template #default="{ row }">
            {{ row.unit_volume }} m³
          </template>
        </el-table-column>
        <el-table-column prop="created_at" label="创建时间" width="180" />
        <el-table-column label="操作" width="180" fixed="right">
          <template #default="{ row }">
            <el-button type="primary" link @click="handleEdit(row)">
              编辑
            </el-button>
            <el-button type="primary" link @click="handleView(row)">
              查看
            </el-button>
            <el-button type="danger" link @click="handleDelete(row)">
              删除
            </el-button>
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
      :title="dialogTitle"
      width="600px"
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="formRules"
        label-width="120px"
      >
        <el-form-item label="产品编码" prop="product_code">
          <el-input v-model="form.product_code" placeholder="系统自动生成" disabled />
        </el-form-item>
        <el-form-item label="产品名称" prop="product_name">
          <el-input v-model="form.product_name" placeholder="请输入产品名称" />
        </el-form-item>
        <el-form-item label="SKU" prop="sku">
          <el-input v-model="form.sku" placeholder="请输入SKU" />
        </el-form-item>
        <el-form-item label="分类" prop="category">
          <el-select v-model="form.category" placeholder="请选择分类" style="width: 100%">
            <el-option label="电子产品" value="电子产品" />
            <el-option label="家居用品" value="家居用品" />
            <el-option label="服装" value="服装" />
            <el-option label="食品" value="食品" />
            <el-option label="其他" value="其他" />
          </el-select>
        </el-form-item>
        <el-form-item label="单件重量(kg)" prop="unit_weight">
          <el-input-number v-model="form.unit_weight" :min="0" :precision="2" style="width: 100%" />
        </el-form-item>
        <el-form-item label="单件体积(m³)" prop="unit_volume">
          <el-input-number v-model="form.unit_volume" :min="0" :precision="2" style="width: 100%" />
        </el-form-item>
        <el-form-item label="规格说明" prop="specification">
          <el-input
            v-model="form.specification"
            type="textarea"
            rows="3"
            placeholder="请输入规格说明"
          />
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search } from '@element-plus/icons-vue'

const loading = ref(false)
const searchQuery = ref('')
const productList = ref([])
const currentPage = ref(1)
const pageSize = ref(20)
const total = ref(0)

const dialogVisible = ref(false)
const dialogTitle = ref('添加产品')
const formRef = ref()
const form = reactive({
  id: '',
  product_code: '',
  product_name: '',
  sku: '',
  category: '',
  unit_weight: 0,
  unit_volume: 0,
  specification: ''
})

const formRules = {
  product_name: [{ required: true, message: '请输入产品名称', trigger: 'blur' }],
  category: [{ required: true, message: '请选择分类', trigger: 'change' }],
  unit_weight: [{ required: true, message: '请输入单件重量', trigger: 'blur' }]
}

const fetchProducts = async () => {
  loading.value = true
  // 模拟 API 调用
  setTimeout(() => {
    productList.value = [
      {
        id: '1',
        product_code: 'P202603100001',
        product_name: '电子产品A型',
        sku: 'ELEC-A001',
        category: '电子产品',
        unit_weight: 2.5,
        unit_volume: 0.015,
        specification: '标准规格',
        created_at: '2026-03-10 10:00:00'
      },
      {
        id: '2',
        product_code: 'P202603100002',
        product_name: '家居用品B型',
        sku: 'HOME-B002',
        category: '家居用品',
        unit_weight: 5.0,
        unit_volume: 0.08,
        specification: '大件商品',
        created_at: '2026-03-10 10:00:00'
      }
    ]
    total.value = 2
    loading.value = false
  }, 500)
}

const handleSearch = () => {
  currentPage.value = 1
  fetchProducts()
}

const handleSizeChange = (val) => {
  pageSize.value = val
  fetchProducts()
}

const handleCurrentChange = (val) => {
  currentPage.value = val
  fetchProducts()
}

const handleAdd = () => {
  dialogTitle.value = '添加产品'
  Object.assign(form, {
    id: '',
    product_code: 'P' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + '0001',
    product_name: '',
    sku: '',
    category: '',
    unit_weight: 0,
    unit_volume: 0,
    specification: ''
  })
  dialogVisible.value = true
}

const handleEdit = (row) => {
  dialogTitle.value = '编辑产品'
  Object.assign(form, row)
  dialogVisible.value = true
}

const handleView = (row) => {
  ElMessage.info(`查看产品: ${row.product_name}`)
}

const handleDelete = (row) => {
  ElMessageBox.confirm(`确定要删除产品 "${row.product_name}" 吗？`, '提示', {
    confirmButtonText: '确定',
    cancelButtonText: '取消',
    type: 'warning'
  }).then(() => {
    ElMessage.success('删除成功')
    fetchProducts()
  })
}

const handleSubmit = async () => {
  await formRef.value.validate((valid) => {
    if (valid) {
      ElMessage.success(dialogTitle.value === '添加产品' ? '添加成功' : '更新成功')
      dialogVisible.value = false
      fetchProducts()
    }
  })
}

onMounted(() => {
  fetchProducts()
})
</script>

<style scoped>
.products-page {
  padding: 0;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.search-bar {
  margin-bottom: 20px;
  display: flex;
  gap: 10px;
}

.pagination {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}
</style>
