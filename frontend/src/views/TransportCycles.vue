<template>
  <div class="transport-cycles-page">
    <el-card>
      <template #header>
        <div class="card-header">
          <span>运输周期配置</span>
        </div>
      </template>

      <!-- 新增配置区 -->
      <div class="config-form-section">
        <div class="section-title">
          <el-icon><Location /></el-icon>
          <span>新增城市运输周期</span>
        </div>
        <el-form :inline="true" :model="addForm" class="config-form">
          <el-form-item label="省份">
            <el-select
              v-model="addForm.province_code"
              placeholder="请选择省份"
              clearable
              filterable
              style="width: 180px"
              @change="handleAddProvinceChange"
            >
              <el-option
                v-for="province in provinceList"
                :key="province.value"
                :label="province.label"
                :value="province.value"
              />
            </el-select>
          </el-form-item>

          <el-form-item label="城市">
            <el-select
              v-model="addForm.city_code"
              placeholder="不选则添加全省城市"
              clearable
              filterable
              :disabled="!addForm.province_code"
              style="width: 180px"
              @change="handleAddCityChange"
            >
              <el-option
                v-for="city in availableCityList"
                :key="city.value"
                :label="city.label"
                :value="city.value"
              />
            </el-select>
          </el-form-item>

          <el-form-item label="运输周期">
            <el-input-number
              v-model="addForm.cycle_days"
              :min="1"
              :max="365"
              :precision="0"
              :controls="true"
              style="width: 140px"
              placeholder="天数"
            />
            <span class="unit-text">天</span>
          </el-form-item>

          <el-form-item label="备注">
            <el-input
              v-model="addForm.remark"
              placeholder="可选填"
              clearable
              maxlength="255"
              style="width: 200px"
            />
          </el-form-item>

          <el-form-item>
            <el-button type="primary" :loading="adding" @click="handleAdd">
              <el-icon class="el-icon--left"><Plus /></el-icon>
              添加
            </el-button>
            <el-button @click="resetAddForm">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <!-- 筛选区 -->
      <div class="filter-section">
        <el-form :inline="true" :model="filterForm" class="filter-form">
          <el-form-item label="省份筛选">
            <el-select
              v-model="filterForm.province_code"
              placeholder="全部省份"
              clearable
              filterable
              style="width: 180px"
              @change="handleFilterChange"
            >
              <el-option
                v-for="province in provinceList"
                :key="province.value"
                :label="province.label"
                :value="province.value"
              />
            </el-select>
          </el-form-item>

          <el-form-item label="关键词">
            <el-input
              v-model="filterForm.keyword"
              placeholder="省份/城市名称"
              clearable
              style="width: 200px"
              @keyup.enter="handleFilterChange"
            />
          </el-form-item>

          <el-form-item>
            <el-button type="primary" @click="handleFilterChange">
              <el-icon><Search /></el-icon>
            </el-button>
            <el-button @click="resetFilter">重置</el-button>
          </el-form-item>
        </el-form>
      </div>

      <!-- 已配置列表 -->
      <el-table
        :data="cycleList"
        style="width: 100%"
        v-loading="loading"
        border
      >
        <el-table-column type="index" width="60" label="序号" align="center" />
        <el-table-column prop="province_name" label="省份" min-width="150" />
        <el-table-column prop="city_name" label="城市" min-width="150" />
        <el-table-column label="运输周期（天）" width="160" align="center">
          <template #default="{ row }">
            <el-input-number
              v-model="row.cycle_days"
              :min="1"
              :max="365"
              :precision="0"
              :controls="true"
              style="width: 110px"
              @change="(val) => handleDaysChange(row, val)"
            />
          </template>
        </el-table-column>
        <el-table-column label="启用状态" width="100" align="center">
          <template #default="{ row }">
            <el-switch
              v-model="row.is_active"
              :active-value="true"
              :inactive-value="false"
              @change="(val) => handleStatusChange(row, val)"
            />
          </template>
        </el-table-column>
        <el-table-column prop="remark" label="备注" min-width="200" show-overflow-tooltip />
        <el-table-column prop="updated_at" label="更新时间" width="160" align="center">
          <template #default="{ row }">
            {{ formatDateTime(row.updated_at) }}
          </template>
        </el-table-column>
        <el-table-column label="操作" width="120" fixed="right" align="center">
          <template #default="{ row }">
            <el-button type="danger" link size="small" @click="handleDelete(row)">
              <el-icon><Delete /></el-icon>删除
            </el-button>
          </template>
        </el-table-column>
      </el-table>

      <!-- 分页 -->
      <div class="pagination-container">
        <el-pagination
          v-model:current-page="currentPage"
          v-model:page-size="pageSize"
          :page-sizes="[10, 20, 50, 100]"
          :total="total"
          layout="total, sizes, prev, pager, next"
          @size-change="handleSizeChange"
          @current-change="handleCurrentChange"
        />
      </div>
    </el-card>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search, Delete, Location } from '@element-plus/icons-vue'
import { regionData } from 'element-china-area-data'
import axios from 'axios'

// 省份列表
const provinceList = computed(() => {
  return regionData.map(province => ({
    value: province.value,
    label: province.label
  }))
})

// 新增表单
const addForm = ref({
  province_code: '',
  province_name: '',
  city_code: '',
  city_name: '',
  cycle_days: 3,
  remark: '',
  is_active: true
})

// 新增时可选择的城市列表
const availableCityList = computed(() => {
  if (!addForm.value.province_code) return []
  const province = regionData.find(p => p.value === addForm.value.province_code)
  if (!province || !province.children) return []
  return province.children.map(city => ({
    value: city.value,
    label: city.label
  }))
})

// 筛选表单
const filterForm = ref({
  province_code: '',
  keyword: ''
})

// 列表数据
const cycleList = ref([])
const loading = ref(false)
const adding = ref(false)
const currentPage = ref(1)
const pageSize = ref(20)
const total = ref(0)

// 处理新增表单省份切换
const handleAddProvinceChange = (provinceCode) => {
  addForm.value.city_code = ''
  addForm.value.city_name = ''

  if (provinceCode) {
    const province = provinceList.value.find(p => p.value === provinceCode)
    addForm.value.province_name = province?.label || ''
  } else {
    addForm.value.province_name = ''
  }
}

// 处理新增表单城市切换
const handleAddCityChange = (cityCode) => {
  if (cityCode) {
    const city = availableCityList.value.find(c => c.value === cityCode)
    addForm.value.city_name = city?.label || ''
  } else {
    addForm.value.city_name = ''
  }
}

// 重置新增表单
const resetAddForm = () => {
  addForm.value = {
    province_code: '',
    province_name: '',
    city_code: '',
    city_name: '',
    cycle_days: 3,
    remark: '',
    is_active: true
  }
}

// 添加配置
const handleAdd = async () => {
  if (!addForm.value.province_code) {
    ElMessage.warning('请选择省份')
    return
  }
  if (!addForm.value.cycle_days || addForm.value.cycle_days < 1) {
    ElMessage.warning('请输入有效的运输周期天数')
    return
  }

  adding.value = true
  try {
    // 未选择城市时，批量添加该省份下所有城市
    if (!addForm.value.city_code) {
      const cities = availableCityList.value
      if (cities.length === 0) {
        ElMessage.warning('当前省份没有可添加的城市')
        adding.value = false
        return
      }

      const items = cities.map(city => ({
        province_code: addForm.value.province_code,
        province_name: addForm.value.province_name,
        city_code: city.value,
        city_name: city.label,
        cycle_days: addForm.value.cycle_days,
        remark: addForm.value.remark,
        is_active: true
      }))

      try {
        await axios.post('/api/transport-cycles/batch-update', { items })
      } catch (apiError) {
        // 后端不可用时保存到本地
        if (apiError.response?.status >= 500 || !apiError.response) {
          items.forEach(item => {
            saveCycleToStorage({
              ...item,
              id: `TC_${item.province_code}_${item.city_code}_${Date.now()}`,
              updated_at: new Date().toISOString()
            })
          })
        } else {
          throw apiError
        }
      }

      ElMessage.success(`已成功添加 ${items.length} 个城市`)
      resetAddForm()
      fetchCycles()
      adding.value = false
      return
    }

    // 选择城市时，添加单个城市
    await axios.post('/api/transport-cycles', addForm.value)

    // 同步更新本地缓存
    saveCycleToStorage({
      ...addForm.value,
      id: `TC_${addForm.value.province_code}_${addForm.value.city_code}_${Date.now()}`,
      updated_at: new Date().toISOString()
    })

    ElMessage.success('添加成功')
    resetAddForm()
    fetchCycles()
  } catch (error) {
    console.error('添加运输周期失败:', error)

    // 后端不可用时保存到本地
    if (error.response?.status >= 500 || !error.response) {
      saveCycleToStorage({
        ...addForm.value,
        id: `TC_${addForm.value.province_code}_${addForm.value.city_code}_${Date.now()}`,
        updated_at: new Date().toISOString()
      })
      ElMessage.success('已保存到本地')
      resetAddForm()
      fetchCycles()
    } else {
      ElMessage.error(error.response?.data?.message || '添加失败')
    }
  } finally {
    adding.value = false
  }
}

// 加载列表
const fetchCycles = async () => {
  loading.value = true
  try {
    const params = {
      page: currentPage.value,
      per_page: pageSize.value
    }

    if (filterForm.value.province_code) {
      params.province_code = filterForm.value.province_code
    }

    if (filterForm.value.keyword) {
      params.keyword = filterForm.value.keyword
    }

    const response = await axios.get('/api/transport-cycles', { params })
    cycleList.value = response.data?.data || []
    total.value = response.data?.meta?.total || 0
  } catch (error) {
    console.error('加载运输周期列表失败:', error)
    // 后端不可用时从本地加载
    cycleList.value = loadCyclesFromStorage()
    total.value = cycleList.value.length
  } finally {
    loading.value = false
  }
}

// 从 localStorage 加载（降级方案）
const loadCyclesFromStorage = () => {
  try {
    const stored = localStorage.getItem('transportCycles')
    if (stored) {
      let cycles = JSON.parse(stored)

      if (filterForm.value.province_code) {
        cycles = cycles.filter(c => c.province_code === filterForm.value.province_code)
      }

      if (filterForm.value.keyword) {
        const keyword = filterForm.value.keyword.toLowerCase()
        cycles = cycles.filter(c =>
          (c.province_name || '').toLowerCase().includes(keyword) ||
          (c.city_name || '').toLowerCase().includes(keyword)
        )
      }

      // 本地分页
      const start = (currentPage.value - 1) * pageSize.value
      const end = start + pageSize.value
      total.value = cycles.length
      return cycles.slice(start, end)
    }
  } catch (error) {
    console.error('读取本地运输周期配置失败:', error)
  }
  return []
}

// 保存单条到 localStorage
const saveCycleToStorage = (cycle) => {
  try {
    const stored = localStorage.getItem('transportCycles')
    const allCycles = stored ? JSON.parse(stored) : []

    // 移除同省份同城市的旧数据
    const filtered = allCycles.filter(c =>
      !(c.province_code === cycle.province_code && c.city_code === cycle.city_code)
    )

    filtered.push(cycle)
    localStorage.setItem('transportCycles', JSON.stringify(filtered))
  } catch (error) {
    console.error('保存本地运输周期配置失败:', error)
  }
}

// 从 localStorage 删除
const removeCycleFromStorage = (id) => {
  try {
    const stored = localStorage.getItem('transportCycles')
    if (stored) {
      const allCycles = JSON.parse(stored)
      const filtered = allCycles.filter(c => c.id !== id)
      localStorage.setItem('transportCycles', JSON.stringify(filtered))
    }
  } catch (error) {
    console.error('删除本地运输周期配置失败:', error)
  }
}

// 处理天数变更（即时保存）
const handleDaysChange = async (row, val) => {
  if (!val || val < 1) {
    ElMessage.warning('请输入有效的运输周期天数')
    return
  }

  const updatedCycle = {
    ...row,
    cycle_days: val,
    updated_at: new Date().toISOString()
  }

  try {
    if (row.id && !String(row.id).startsWith('TC_')) {
      await axios.put(`/api/transport-cycles/${row.id}`, {
        province_code: row.province_code,
        province_name: row.province_name,
        city_code: row.city_code,
        city_name: row.city_name,
        cycle_days: val,
        is_active: row.is_active,
        remark: row.remark
      })
    }

    saveCycleToStorage(updatedCycle)
    ElMessage.success('更新成功')
  } catch (error) {
    console.error('更新运输周期失败:', error)

    // 后端不可用时保存到本地
    if (error.response?.status >= 500 || !error.response) {
      saveCycleToStorage(updatedCycle)
      ElMessage.success('已保存到本地')
    } else {
      ElMessage.error(error.response?.data?.message || '更新失败')
    }
    fetchCycles()
  }
}

// 处理状态变更（即时保存）
const handleStatusChange = async (row, val) => {
  const updatedCycle = {
    ...row,
    is_active: val,
    updated_at: new Date().toISOString()
  }

  try {
    if (row.id && !String(row.id).startsWith('TC_')) {
      await axios.put(`/api/transport-cycles/${row.id}`, {
        province_code: row.province_code,
        province_name: row.province_name,
        city_code: row.city_code,
        city_name: row.city_name,
        cycle_days: row.cycle_days,
        is_active: val,
        remark: row.remark
      })
    }

    saveCycleToStorage(updatedCycle)
    ElMessage.success('状态更新成功')
  } catch (error) {
    console.error('更新状态失败:', error)

    // 后端不可用时保存到本地
    if (error.response?.status >= 500 || !error.response) {
      saveCycleToStorage(updatedCycle)
      ElMessage.success('已保存到本地')
    } else {
      ElMessage.error(error.response?.data?.message || '状态更新失败')
    }
    fetchCycles()
  }
}

// 删除配置
const handleDelete = async (row) => {
  try {
    await ElMessageBox.confirm(
      `确定要删除 "${row.province_name} - ${row.city_name}" 的运输周期配置吗？`,
      '提示',
      { type: 'warning' }
    )

    if (row.id && !String(row.id).startsWith('TC_')) {
      await axios.delete(`/api/transport-cycles/${row.id}`)
    }

    removeCycleFromStorage(row.id)
    ElMessage.success('删除成功')
    fetchCycles()
  } catch (error) {
    if (error === 'cancel') return
    console.error('删除运输周期失败:', error)

    if (error.response?.status >= 500 || !error.response) {
      removeCycleFromStorage(row.id)
      ElMessage.success('已从本地删除')
      fetchCycles()
    } else {
      ElMessage.error(error.response?.data?.message || '删除失败')
    }
  }
}

// 筛选
const handleFilterChange = () => {
  currentPage.value = 1
  fetchCycles()
}

const resetFilter = () => {
  filterForm.value = {
    province_code: '',
    keyword: ''
  }
  currentPage.value = 1
  fetchCycles()
}

// 分页
const handleSizeChange = (size) => {
  pageSize.value = size
  currentPage.value = 1
  fetchCycles()
}

const handleCurrentChange = (page) => {
  currentPage.value = page
  fetchCycles()
}

// 格式化时间
const formatDateTime = (value) => {
  if (!value) return '-'
  const date = new Date(value)
  if (isNaN(date.getTime())) return value
  return date.toLocaleString('zh-CN', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit'
  })
}

onMounted(() => {
  fetchCycles()
})
</script>

<style scoped>
.transport-cycles-page {
  padding: 20px;
}

.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 18px;
  font-weight: 600;
}

.config-form-section {
  margin-bottom: 20px;
  padding: 16px;
  background-color: #f5f7fa;
  border-radius: 4px;
}

.section-title {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 16px;
  font-weight: 600;
  color: #303133;
  margin-bottom: 16px;
}

.config-form {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.unit-text {
  margin-left: 8px;
  color: #606266;
}

.filter-section {
  margin-bottom: 16px;
  padding: 12px 0;
  border-bottom: 1px dashed #e4e7ed;
}

.pagination-container {
  margin-top: 20px;
  display: flex;
  justify-content: flex-end;
}
</style>
