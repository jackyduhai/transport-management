<template>
  <div class="customers-page">
    <el-card class="search-card">
      <div class="search-bar">
        <div class="search-row">
          <el-form :inline="true" :model="searchForm" class="filter-form">
            <el-form-item label="关键词">
              <el-input
                v-model="searchForm.keyword"
                placeholder="客户名称/编码/联系人/销售"
                clearable
                style="width: 200px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="客户名称">
              <el-input
                v-model="searchForm.customer_name"
                placeholder="客户名称"
                clearable
                style="width: 180px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="销售">
              <el-select
                v-model="searchForm.sales_person_id"
                placeholder="请选择销售"
                clearable
                style="width: 140px"
              >
                <el-option
                  v-for="emp in employees"
                  :key="emp.id"
                  :label="emp.name"
                  :value="emp.id"
                />
              </el-select>
            </el-form-item>
            <el-form-item label="部门">
              <el-input
                v-model="searchForm.department"
                placeholder="部门名称"
                clearable
                style="width: 140px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
          </el-form>
        </div>
        <div class="search-row">
          <el-form :inline="true" :model="searchForm" class="filter-form">
            <el-form-item label="联系人">
              <el-input
                v-model="searchForm.contact_person"
                placeholder="联系人姓名"
                clearable
                style="width: 140px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="联系电话">
              <el-input
                v-model="searchForm.contact_phone"
                placeholder="联系电话"
                clearable
                style="width: 150px"
                @keyup.enter="handleSearch"
              />
            </el-form-item>
            <el-form-item label="省市区">
              <el-cascader
                v-model="searchForm.regionFilter"
                :options="regionData"
                :props="{ value: 'value', label: 'label', children: 'children' }"
                placeholder="请选择省市区"
                clearable
                style="width: 220px"
              />
            </el-form-item>
            <el-form-item class="search-btns">
              <el-button type="primary" @click="handleSearch">
                <el-icon><Search /></el-icon>
                搜索
              </el-button>
              <el-button @click="resetSearch">
                <el-icon><Refresh /></el-icon>
                重置
              </el-button>
              <el-button type="primary" @click="showAddDialog" class="add-customer-btn">
                <el-icon><Plus /></el-icon>
                新增客户
              </el-button>
            </el-form-item>
          </el-form>
        </div>
      </div>
    </el-card>

    <el-card class="table-card">
      <div class="table-wrapper">
        <el-table
          :data="customers"
          v-loading="loading"
          stripe
          :header-cell-style="{ background: '#f5f7fa', fontWeight: 600, color: '#606266', height: '44px' }"
          :cell-style="{ padding: '10px 0' }"
          max-height="600"
          class="data-table"
        >
          <el-table-column type="index" label="序号" width="50" align="center" fixed="left" />
          <el-table-column prop="customer_name" label="客户名称" min-width="160" show-overflow-tooltip sortable />
          <el-table-column prop="contact_person" label="联系人" width="100" />
          <el-table-column prop="contact_phone" label="联系电话" width="120" />
          <el-table-column label="销售人员" width="100" align="center">
            <template #default="{ row }">
              {{ getEmployeeNameById(row.sales_person_id) || row.sales_person || '-' }}
            </template>
          </el-table-column>
          <el-table-column prop="department" label="部门" width="100" />
          <el-table-column label="地址" min-width="180" show-overflow-tooltip>
            <template #default="{ row }">
              {{ getFullAddress(row) }}
            </template>
          </el-table-column>
          <el-table-column label="操作" width="120" align="center" fixed="right">
            <template #default="{ row }">
              <el-button type="primary" link size="small" @click="handleEdit(row)">
                <el-icon><Edit /></el-icon>
                编辑
              </el-button>
              <el-button type="danger" link size="small" @click="handleDelete(row)">
                <el-icon><Delete /></el-icon>
                删除
              </el-button>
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

    <!-- 新增/编辑客户弹窗 -->
    <el-dialog
      v-model="dialogVisible"
      :title="dialogTitle"
      width="700px"
      destroy-on-close
    >
      <el-form
        ref="formRef"
        :model="form"
        :rules="rules"
        label-width="100px"
        class="customer-form"
      >
        <el-row :gutter="20">
          <el-col :span="12">
            <el-form-item label="客户名称" prop="customer_name">
              <el-input v-model="form.customer_name" placeholder="请输入客户名称" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="销售人员" prop="sales_person_id">
              <el-select
                v-model="form.sales_person_id"
                placeholder="请选择销售人员"
                clearable
                style="width: 100%"
                @change="handleSalesPersonChange"
              >
                <el-option
                  v-for="emp in employees"
                  :key="emp.id"
                  :label="emp.name"
                  :value="emp.id"
                />
              </el-select>
            </el-form-item>
          </el-col>
        </el-row>

        <el-row :gutter="20">
          <el-col :span="12">
            <el-form-item label="默认联系人" prop="contact_person">
              <el-input v-model="form.contact_person" placeholder="请输入默认联系人" />
            </el-form-item>
          </el-col>
          <el-col :span="12">
            <el-form-item label="默认电话" prop="contact_phone">
              <el-input v-model="form.contact_phone" placeholder="请输入默认联系电话" />
            </el-form-item>
          </el-col>
        </el-row>

        <!-- 客户默认地址信息 -->
        <el-divider content-position="left">
          <span style="font-size: 14px; font-weight: 500;">默认地址信息</span>
          <span style="font-size: 12px; color: #909399; margin-left: 10px;">（无部门时将使用此地址）</span>
        </el-divider>

        <el-form-item label="省市区" prop="address">
          <el-row :gutter="10" class="address-row">
            <el-col :span="8">
              <el-select
                v-model="form.province"
                placeholder="选择省份"
                @change="handleProvinceChange"
              >
                <el-option
                  v-for="province in provinces"
                  :key="province.code"
                  :label="province.name"
                  :value="province.name"
                />
              </el-select>
            </el-col>
            <el-col :span="8">
              <el-select
                v-model="form.city"
                placeholder="选择城市"
                @change="handleCityChange"
              >
                <el-option
                  v-for="city in cities"
                  :key="city.code"
                  :label="city.name"
                  :value="city.name"
                />
              </el-select>
            </el-col>
            <el-col :span="8">
              <el-select
                v-model="form.district"
                placeholder="选择区县"
              >
                <el-option
                  v-for="district in districts"
                  :key="district.code"
                  :label="district.name"
                  :value="district.name"
                />
              </el-select>
            </el-col>
          </el-row>
        </el-form-item>

        <el-form-item label="详细地址" prop="detail_address">
          <el-input
            v-model="form.detail_address"
            type="textarea"
            :rows="2"
            placeholder="请输入详细地址"
          />
        </el-form-item>

        <!-- 部门管理 -->
        <el-divider content-position="left">
          <span style="font-size: 14px; font-weight: 500;">部门管理</span>
          <el-button type="primary" link size="small" @click="addDepartment" style="margin-left: 10px;">
            <el-icon><Plus /></el-icon>添加部门
          </el-button>
        </el-divider>

        <div v-if="form.departments.length === 0" class="empty-departments">
          <el-alert type="info" :closable="false" show-icon>
            <template #title>
              暂无部门信息，将使用企业默认地址和联系方式
            </template>
          </el-alert>
        </div>

        <div v-for="(dept, index) in form.departments" :key="index" class="department-item">
          <el-card shadow="never" class="department-card">
            <template #header>
              <div class="department-header">
                <span>部门 {{ index + 1 }}</span>
                <el-button type="danger" link size="small" @click="removeDepartment(index)">
                  <el-icon><Delete /></el-icon>删除
                </el-button>
              </div>
            </template>

            <el-row :gutter="20">
              <el-col :span="12">
                <el-form-item :label="`部门名称`" :prop="`departments.${index}.name`" :rules="{ required: true, message: '请输入部门名称', trigger: 'blur' }">
                  <el-input v-model="dept.name" placeholder="请输入部门名称" />
                </el-form-item>
              </el-col>
              <el-col :span="12">
                <el-form-item :label="`联系人`">
                  <el-input v-model="dept.contact_person" placeholder="请输入联系人" />
                </el-form-item>
              </el-col>
            </el-row>

            <el-row :gutter="20">
              <el-col :span="12">
                <el-form-item :label="`联系电话`">
                  <el-input v-model="dept.contact_phone" placeholder="请输入联系电话" />
                </el-form-item>
              </el-col>
              <el-col :span="12">
                <el-form-item :label="`销售人员`">
                  <el-select
                    v-model="dept.sales_person_id"
                    placeholder="请选择销售人员"
                    clearable
                    style="width: 100%"
                    @change="(val) => handleDeptSalesPersonChange(index, val)"
                  >
                    <el-option
                      v-for="emp in employees"
                      :key="emp.id"
                      :label="emp.name"
                      :value="emp.id"
                    />
                  </el-select>
                </el-form-item>
              </el-col>
            </el-row>

            <el-form-item label="省市区">
              <el-row :gutter="10" class="address-row">
                <el-col :span="8">
                  <el-select
                    v-model="dept.province"
                    placeholder="选择省份"
                    @change="handleDeptProvinceChange(index)"
                  >
                    <el-option
                      v-for="province in provinces"
                      :key="province.code"
                      :label="province.name"
                      :value="province.name"
                    />
                  </el-select>
                </el-col>
                <el-col :span="8">
                  <el-select
                    v-model="dept.city"
                    placeholder="选择城市"
                    @change="handleDeptCityChange(index)"
                    :disabled="!dept.province"
                  >
                    <el-option
                      v-for="city in deptCities[index] || []"
                      :key="city.code"
                      :label="city.name"
                      :value="city.name"
                    />
                  </el-select>
                </el-col>
                <el-col :span="8">
                  <el-select
                    v-model="dept.district"
                    placeholder="选择区县"
                    :disabled="!dept.city"
                  >
                    <el-option
                      v-for="district in deptDistricts[index] || []"
                      :key="district.code"
                      :label="district.name"
                      :value="district.name"
                    />
                  </el-select>
                </el-col>
              </el-row>
            </el-form-item>

            <el-form-item label="详细地址">
              <el-input
                v-model="dept.detail_address"
                type="textarea"
                :rows="2"
                placeholder="请输入详细地址"
              />
            </el-form-item>
          </el-card>
        </div>

        <el-form-item label="备注" prop="remark">
          <el-input
            v-model="form.remark"
            type="textarea"
            :rows="2"
            placeholder="请输入备注"
          />
        </el-form-item>

        <el-divider />

        <el-form-item label="状态" prop="is_active" class="status-form-item">
          <el-switch
            v-model="form.is_active"
            active-text="启用"
            inactive-text="禁用"
          />
        </el-form-item>
      </el-form>

      <template #footer>
        <el-button @click="dialogVisible = false">取消</el-button>
        <el-button type="primary" @click="handleSubmit" :loading="submitLoading">
          确定
        </el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { Plus, Search, Refresh, Edit, Delete } from '@element-plus/icons-vue'
import { regionData, codeToText } from 'element-china-area-data'
import axios from 'axios'
import { syncCustomerToAll, getChangedFields } from '../services/customerSyncService.js'

const loading = ref(false)
const submitLoading = ref(false)
const dialogVisible = ref(false)
const dialogTitle = ref('新增客户')
const formRef = ref(null)
const isEdit = ref(false)
const currentId = ref(null)

const customers = ref([])
const employees = ref([])

// 区域数据
const provinces = computed(() => {
  return regionData.map(province => ({
    code: province.value,
    name: province.label
  }))
})

const cities = ref([])
const districts = ref([])

// 部门的区域数据
const deptCities = ref([])
const deptDistricts = ref([])

const searchForm = reactive({
  keyword: '',
  customer_name: '',
  contact_person: '',
  contact_phone: '',
  sales_person_id: '',
  department: '',
  regionFilter: []
})

const pagination = reactive({
  page: 1,
  pageSize: 20,
  total: 0
})

const form = reactive({
  customer_name: '',
  contact_person: '',
  contact_phone: '',
  sales_person_id: '',
  sales_person: '',
  province: '',
  city: '',
  district: '',
  detail_address: '',
  remark: '',
  is_active: true,
  departments: []
})

const rules = {
  customer_name: [
    { required: true, message: '请输入客户名称', trigger: 'blur' },
    { max: 100, message: '长度不超过100个字符', trigger: 'blur' }
  ]
}

// 从 localStorage 获取客户数据
const getCustomersFromStorage = () => {
  try {
    const stored = localStorage.getItem('customers')
    if (stored) {
      const parsed = JSON.parse(stored)
      // 验证数据是否为数组
      if (Array.isArray(parsed)) {
        console.log('从 localStorage 读取客户数据:', parsed.length, '条')
        return parsed
      }
    }
  } catch (error) {
    console.error('读取 localStorage 客户数据失败:', error)
  }

  // 如果没有存储数据，返回空数组（不再自动创建默认数据）
  console.log('没有客户数据，返回空数组')
  return []
}

// 初始化默认客户数据（仅在首次访问时调用）
const initDefaultCustomers = () => {
  const defaultCustomers = [
    {
      id: 1,
      customer_name: '鞍山钢铁',
      contact_person: '张经理',
      contact_phone: '13800138001',
      province: '辽宁省',
      city: '鞍山市',
      district: '铁西区',
      detail_address: '鞍钢股份东门',
      sales_person: '杜海',
      sales_person_id: 1,
      is_active: true,
      created_at: new Date().toISOString()
    }
  ]

  try {
    const stored = localStorage.getItem('customers')
    if (!stored) {
      console.log('首次访问，创建默认客户数据')
      localStorage.setItem('customers', JSON.stringify(defaultCustomers))
      return defaultCustomers
    }
  } catch (error) {
    console.error('初始化默认客户数据失败:', error)
  }
  return null
}

// 保存客户数据到 localStorage
const saveCustomersToStorage = (data) => {
  try {
    localStorage.setItem('customers', JSON.stringify(data))
    console.log('客户数据已保存到 localStorage:', data.length, '条')
    return true
  } catch (error) {
    console.error('保存客户数据到 localStorage 失败:', error)
    ElMessage.error('保存失败：' + error.message)
    return false
  }
}

// 获取客户列表
const fetchCustomers = async () => {
  loading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))

    let data = []
    let backendLoaded = false

    // 优先从后端加载
    try {
      const response = await axios.get('/api/customers', { params: { per_page: 1000, _t: Date.now() } })
      if (response.data?.success) {
        const backendData = response.data.data?.data || response.data.data || []
        data = backendData.map(item => ({
          ...item,
          id: item.id,
          departments: item.departments || []
        }))
        // 同步到 localStorage
        saveCustomersToStorage(data)
        backendLoaded = true
      }
    } catch (error) {
      console.log('后端客户列表不可用，使用本地数据:', error)
    }

    if (!backendLoaded) {
      data = getCustomersFromStorage()
    }

    // 搜索筛选
    if (searchForm.keyword) {
      const keyword = searchForm.keyword.toLowerCase()
      data = data.filter(c =>
        c.customer_name.toLowerCase().includes(keyword) ||
        c.contact_person?.toLowerCase().includes(keyword) ||
        c.customer_code?.toLowerCase().includes(keyword) ||
        c.sales_person?.toLowerCase().includes(keyword)
      )
    }

    if (searchForm.customer_name) {
      const keyword = searchForm.customer_name.toLowerCase()
      data = data.filter(c => c.customer_name.toLowerCase().includes(keyword))
    }

    if (searchForm.contact_person) {
      const keyword = searchForm.contact_person.toLowerCase()
      data = data.filter(c => c.contact_person?.toLowerCase().includes(keyword))
    }

    if (searchForm.contact_phone) {
      const keyword = searchForm.contact_phone
      data = data.filter(c => c.contact_phone?.includes(keyword))
    }

    if (searchForm.sales_person_id) {
      data = data.filter(c => c.sales_person_id === searchForm.sales_person_id)
    }

    if (searchForm.department) {
      const keyword = searchForm.department.toLowerCase()
      data = data.filter(c => {
        if (c.department && c.department.toLowerCase().includes(keyword)) return true
        const departments = c.departments || []
        return departments.some(dept => dept.name && dept.name.toLowerCase().includes(keyword))
      })
    }

    if (searchForm.regionFilter && searchForm.regionFilter.length > 0) {
      const [provinceCode, cityCode, districtCode] = searchForm.regionFilter
      data = data.filter(c => {
        const province = c.province || ''
        const city = c.city || ''
        const district = c.district || ''
        if (provinceCode && province !== codeToText[provinceCode]) return false
        if (cityCode && city !== codeToText[cityCode]) return false
        if (districtCode && district !== codeToText[districtCode]) return false
        return true
      })
    }

    // 分页
    const start = (pagination.page - 1) * pagination.pageSize
    const end = start + pagination.pageSize
    customers.value = data.slice(start, end)
    pagination.total = data.length
  } catch (error) {
    console.error('获取客户列表失败:', error)
    ElMessage.error('获取客户列表失败')
  } finally {
    loading.value = false
  }
}

// 根据员工ID获取员工名称
const getEmployeeNameById = (employeeId) => {
  if (!employeeId) return ''
  const employee = employees.value.find(emp => emp.id === employeeId)
  return employee ? employee.name : ''
}

// 从 localStorage 获取员工列表（销售人员）
const fetchEmployees = async () => {
  try {
    await new Promise(resolve => setTimeout(resolve, 100))

    // 从 localStorage 读取员工数据
    const stored = localStorage.getItem('employees')
    if (stored) {
      const allEmployees = JSON.parse(stored)
      // 只返回在职员工
      employees.value = allEmployees
        .filter(emp => emp.status === 'active')
        .map(emp => ({ id: emp.id, name: emp.name }))
    } else {
      // 默认数据
      employees.value = [
        { id: 1, name: '杜海' },
        { id: 2, name: '李四' },
        { id: 3, name: '王五' },
        { id: 4, name: '赵六' }
      ]
    }
  } catch (error) {
    console.error('获取员工列表失败:', error)
    // 使用默认数据
    employees.value = [
      { id: 1, name: '杜海' },
      { id: 2, name: '李四' },
      { id: 3, name: '王五' },
      { id: 4, name: '赵六' }
    ]
  }
}

// 销售人员变更
const handleSalesPersonChange = (employeeId) => {
  if (employeeId) {
    const employee = employees.value.find(emp => emp.id === employeeId)
    if (employee) {
      form.sales_person = employee.name
    }
  } else {
    form.sales_person = ''
  }
}

// 部门销售人员变更
const handleDeptSalesPersonChange = (index, employeeId) => {
  const dept = form.departments[index]
  if (employeeId) {
    const employee = employees.value.find(emp => emp.id === employeeId)
    if (employee) {
      dept.sales_person = employee.name
    }
  } else {
    dept.sales_person = ''
  }
}

// 获取城市列表（从 regionData）
const fetchCities = (provinceCode) => {
  if (!provinceCode) {
    cities.value = []
    return
  }
  const province = regionData.find(p => p.value === provinceCode)
  if (province && province.children) {
    cities.value = province.children.map(city => ({
      code: city.value,
      name: city.label
    }))
  } else {
    cities.value = []
  }
}

// 获取区县列表（从 regionData）
const fetchDistricts = (cityCode) => {
  if (!cityCode) {
    districts.value = []
    return
  }
  for (const province of regionData) {
    if (province.children) {
      const city = province.children.find(c => c.value === cityCode)
      if (city && city.children) {
        districts.value = city.children.map(district => ({
          code: district.value,
          name: district.label
        }))
        return
      }
    }
  }
  districts.value = []
}

// 省份变化
const handleProvinceChange = (value) => {
  form.city = ''
  form.district = ''
  cities.value = []
  districts.value = []
  if (value) {
    const province = provinces.value.find(p => p.name === value)
    if (province) {
      fetchCities(province.code)
    }
  }
}

// 城市变化
const handleCityChange = (value) => {
  form.district = ''
  districts.value = []
  if (value) {
    const city = cities.value.find(c => c.name === value)
    if (city) {
      fetchDistricts(city.code)
    }
  }
}

// 部门省份变化
const handleDeptProvinceChange = (index) => {
  const dept = form.departments[index]
  dept.city = ''
  dept.district = ''

  // 确保数组存在
  if (!deptCities.value[index]) deptCities.value[index] = []
  if (!deptDistricts.value[index]) deptDistricts.value[index] = []

  deptCities.value[index] = []
  deptDistricts.value[index] = []

  if (dept.province) {
    const province = provinces.value.find(p => p.name === dept.province)
    if (province) {
      const provinceData = regionData.find(p => p.value === province.code)
      if (provinceData && provinceData.children) {
        deptCities.value[index] = provinceData.children.map(city => ({
          code: city.value,
          name: city.label
        }))
      }
    }
  }
}

// 部门城市变化
const handleDeptCityChange = (index) => {
  const dept = form.departments[index]
  dept.district = ''

  if (!deptDistricts.value[index]) deptDistricts.value[index] = []
  deptDistricts.value[index] = []

  if (dept.city) {
    const cityItem = deptCities.value[index]?.find(c => c.name === dept.city)
    if (cityItem) {
      for (const province of regionData) {
        if (province.children) {
          const cityData = province.children.find(c => c.value === cityItem.code)
          if (cityData && cityData.children) {
            deptDistricts.value[index] = cityData.children.map(district => ({
              code: district.value,
              name: district.label
            }))
            return
          }
        }
      }
    }
  }
}

// 添加部门
const addDepartment = () => {
  form.departments.push({
    name: '',
    contact_person: '',
    contact_phone: '',
    sales_person_id: '',
    sales_person: '',
    province: '',
    city: '',
    district: '',
    detail_address: ''
  })
  // 为新部门初始化城市区县数组
  deptCities.value.push([])
  deptDistricts.value.push([])
}

// 删除部门
const removeDepartment = (index) => {
  form.departments.splice(index, 1)
  deptCities.value.splice(index, 1)
  deptDistricts.value.splice(index, 1)
}

// 获取完整地址
const getFullAddress = (row) => {
  const parts = [row.province, row.city, row.district, row.detail_address].filter(Boolean)
  return parts.join('')
}

// 搜索
const handleSearch = () => {
  pagination.page = 1
  fetchCustomers()
}

// 重置搜索
const resetSearch = () => {
  searchForm.keyword = ''
  searchForm.customer_name = ''
  searchForm.contact_person = ''
  searchForm.contact_phone = ''
  searchForm.sales_person_id = ''
  searchForm.department = ''
  searchForm.regionFilter = []
  pagination.page = 1
  fetchCustomers()
}

// 分页
const handleSizeChange = (size) => {
  pagination.pageSize = size
  fetchCustomers()
}

const handlePageChange = (page) => {
  pagination.page = page
  fetchCustomers()
}

// 显示新增弹窗
const showAddDialog = () => {
  isEdit.value = false
  dialogTitle.value = '新增客户'
  currentId.value = null
  resetForm()
  dialogVisible.value = true
}

// 编辑
const handleEdit = (row) => {
  isEdit.value = true
  dialogTitle.value = '编辑客户'
  currentId.value = row.id

  // 确保 departments 字段存在，并确保销售人员信息正确
  const rowData = { 
    ...row, 
    departments: row.departments || [],
    sales_person_id: row.sales_person_id || '',
    sales_person: row.sales_person || ''
  }
  Object.assign(form, rowData)

  // 加载城市和区县
  if (form.province) {
    const province = provinces.value.find(p => p.name === form.province)
    if (province) {
      fetchCities(province.code)
      if (form.city) {
        const city = cities.value.find(c => c.name === form.city)
        if (city) {
          fetchDistricts(city.code)
        }
      }
    }
  }

  // 加载部门的区域数据
  deptCities.value = []
  deptDistricts.value = []
  if (form.departments && form.departments.length > 0) {
    form.departments.forEach((dept, index) => {
      deptCities.value[index] = []
      deptDistricts.value[index] = []

      if (dept.province) {
        const province = provinces.value.find(p => p.name === dept.province)
        if (province) {
          const provinceData = regionData.find(p => p.value === province.code)
          if (provinceData && provinceData.children) {
            deptCities.value[index] = provinceData.children.map(city => ({
              code: city.value,
              name: city.label
            }))

            if (dept.city) {
              const cityItem = deptCities.value[index].find(c => c.name === dept.city)
              if (cityItem) {
                for (const p of regionData) {
                  if (p.children) {
                    const cityData = p.children.find(c => c.value === cityItem.code)
                    if (cityData && cityData.children) {
                      deptDistricts.value[index] = cityData.children.map(district => ({
                        code: district.value,
                        name: district.label
                      }))
                      break
                    }
                  }
                }
              }
            }
          }
        }
      }
    })
  }

  dialogVisible.value = true
}

// 删除
const handleDelete = (row) => {
  ElMessageBox.confirm(
    `确定要删除客户 "${row.customer_name}" 吗？`,
    '确认删除',
    {
      confirmButtonText: '确定',
      cancelButtonText: '取消',
      type: 'warning'
    }
  ).then(async () => {
    try {
      // 优先调用后端 API 删除
      const res = await axios.delete(`/api/customers/${row.id}`)
      if (res.data.success) {
        ElMessage.success('删除成功')
        fetchCustomers()
        return
      }
      ElMessage.error(res.data.message || '删除失败')
    } catch (error) {
      console.error('后端删除失败，回退到本地删除:', error)

      // 后端失败时回退到 localStorage
      let customers = getCustomersFromStorage()
      customers = customers.filter(c => c.id !== row.id)
      saveCustomersToStorage(customers)

      ElMessage.success('本地删除成功')
      fetchCustomers()
    }
  }).catch(() => {})
}

// 提交表单
const handleSubmit = async () => {
  const valid = await formRef.value?.validate().catch(() => false)
  if (!valid) {
    console.log('表单验证失败')
    return
  }

  submitLoading.value = true
  try {
    await new Promise(resolve => setTimeout(resolve, 300))

    // 准备提交数据
    const submitData = {
      customer_name: form.customer_name,
      contact_person: form.contact_person,
      contact_phone: form.contact_phone,
      sales_person_id: form.sales_person_id,
      sales_person: form.sales_person,
      province: form.province,
      city: form.city,
      district: form.district,
      detail_address: form.detail_address,
      remark: form.remark,
      is_active: form.is_active,
      departments: form.departments.map(dept => ({
        name: dept.name,
        contact_person: dept.contact_person,
        contact_phone: dept.contact_phone,
        sales_person_id: dept.sales_person_id,
        sales_person: dept.sales_person,
        province: dept.province,
        city: dept.city,
        district: dept.district,
        detail_address: dept.detail_address
      }))
    }

    console.log('准备保存客户数据:', submitData)
    console.log('当前模式:', isEdit.value ? '编辑' : '新增')
    console.log('当前客户ID:', currentId.value)

    let customers = getCustomersFromStorage()
    console.log('保存前客户数量:', customers.length)

    let oldCustomerData = null
    let changedFields = []

    if (isEdit.value) {
      // 编辑客户
      const index = customers.findIndex(c => c.id === currentId.value)
      console.log('找到客户索引:', index)
      if (index !== -1) {
        oldCustomerData = { ...customers[index] }
        const oldName = customers[index].customer_name
        customers[index] = { ...customers[index], ...submitData }
        console.log(`客户名称从 "${oldName}" 修改为 "${submitData.customer_name}"`)
        console.log('更新后的客户数据:', customers[index])

        // 检测变更的字段
        changedFields = getChangedFields(oldCustomerData, submitData)
        console.log('变更的字段:', changedFields)
      } else {
        throw new Error('未找到要编辑的客户')
      }
    } else {
      // 新增客户
      const maxId = customers.length > 0 ? Math.max(...customers.map(c => c.id)) : 0
      const newCustomer = {
        id: maxId + 1,
        ...submitData,
        created_at: new Date().toISOString()
      }
      customers.push(newCustomer)
      console.log('新增客户:', newCustomer)
    }

    saveCustomersToStorage(customers)
    console.log('客户数据已保存到 localStorage')

    // 同步到后端（异步，不阻塞主流程）
    const customerToSync = isEdit.value
      ? customers.find(c => c.id === currentId.value)
      : customers[customers.length - 1]
    if (customerToSync) {
      syncCustomerToBackend(customerToSync)
    }

    // 验证保存是否成功
    const verifyCustomers = getCustomersFromStorage()
    console.log('保存后客户数量:', verifyCustomers.length)

    if (isEdit.value) {
      const verifyIndex = verifyCustomers.findIndex(c => c.id === currentId.value)
      if (verifyIndex !== -1) {
        const savedName = verifyCustomers[verifyIndex].customer_name
        if (savedName === submitData.customer_name) {
          console.log('验证成功：客户名称已正确保存')
        } else {
          console.error('验证失败：客户名称不匹配', savedName, '!==', submitData.customer_name)
        }
      }

      // 同步客户信息到关联模块
      if (changedFields.length > 0) {
        const updatedCustomer = verifyCustomers.find(c => c.id === currentId.value)
        if (updatedCustomer) {
          console.log('[客户管理] 开始同步客户信息到关联模块...')
          // 异步执行同步，不阻塞主流程
          setTimeout(async () => {
            await syncCustomerToAll(updatedCustomer, changedFields)
          }, 0)
        }
      }
    }

    ElMessage.success(isEdit.value ? '更新成功' : '创建成功')
    dialogVisible.value = false
    fetchCustomers()
  } catch (error) {
    console.error('保存客户失败:', error)
    ElMessage.error('保存失败: ' + (error.message || '未知错误'))
  } finally {
    submitLoading.value = false
  }
}

// 同步客户数据到后端
const syncCustomerToBackend = async (customer) => {
  try {
    const customerData = {
      customer_name: customer.customer_name,
      contact_person: customer.contact_person,
      contact_phone: customer.contact_phone,
      sales_person_id: customer.sales_person_id,
      sales_person: customer.sales_person,
      province: customer.province,
      city: customer.city,
      district: customer.district,
      detail_address: customer.detail_address,
      has_departments: (customer.departments || []).length > 0,
      remark: customer.remark,
      is_active: customer.is_active !== false,
    }

    let customerId = customer.id
    const isTempId = typeof customerId === 'number' && customerId < 1000000

    // 如果ID是临时数字ID，尝试创建新客户
    if (!isEdit.value || isTempId) {
      try {
        const createRes = await axios.post('/api/customers', customerData)
        if (createRes.data?.success && createRes.data?.data?.id) {
          customerId = createRes.data.data.id
          // 更新本地存储的ID
          const customers = getCustomersFromStorage()
          const index = customers.findIndex(c => c.id === customer.id)
          if (index !== -1) {
            customers[index].id = customerId
            saveCustomersToStorage(customers)
          }
        }
      } catch (createError) {
        console.error('后端创建客户失败，尝试更新:', createError)
        // 如果创建失败，可能是已存在，尝试更新
        if (isEdit.value) {
          await axios.put(`/api/customers/${customerId}`, customerData)
        }
      }
    } else {
      // 编辑已有客户
      await axios.put(`/api/customers/${customerId}`, customerData)
    }

    // 同步部门数据
    if (customerId) {
      const departments = (customer.departments || []).map(dept => ({
        id: dept.id,
        name: dept.name,
        contact_person: dept.contact_person,
        contact_phone: dept.contact_phone,
        sales_person_id: dept.sales_person_id,
        sales_person: dept.sales_person,
        province: dept.province,
        province_code: dept.province_code,
        city: dept.city,
        city_code: dept.city_code,
        district: dept.district,
        district_code: dept.district_code,
        detail_address: dept.detail_address,
        is_default: dept.is_default || false,
        is_active: dept.is_active !== false,
      }))

      await axios.post(`/api/customers/${customerId}/departments/sync`, { departments })
    }

    console.log('客户数据已同步到后端:', customerId)
  } catch (error) {
    console.error('同步客户到后端失败:', error)
  }
}

// 重置表单
const resetForm = () => {
  form.customer_name = ''
  form.contact_person = ''
  form.contact_phone = ''
  form.sales_person_id = ''
  form.sales_person = ''
  form.province = ''
  form.city = ''
  form.district = ''
  form.detail_address = ''
  form.remark = ''
  form.is_active = true
  form.departments = []
  cities.value = []
  districts.value = []
  deptCities.value = []
  deptDistricts.value = []
}

onMounted(() => {
  // 首次访问时初始化默认数据
  initDefaultCustomers()
  fetchCustomers()
  fetchEmployees()
})
</script>

<style scoped>
.customers-page {
  padding: 20px;
}

.search-card {
  margin-bottom: 20px;

  :deep(.el-card__header) {
    padding: 0;
    border-bottom: none;
  }

  :deep(.el-card__body) {
    padding: 20px;
  }
}

.search-bar {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.search-bar .search-row {
  display: flex;
  align-items: flex-start;
  padding-bottom: 16px;
  border-bottom: 1px dashed #e4e7ed;
}

.search-bar .search-row:last-child {
  padding-bottom: 0;
  border-bottom: none;
}

.search-bar .filter-form {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 16px;
  width: 100%;
}

.search-bar .filter-form :deep(.el-form-item) {
  margin: 0;
  flex: 0 0 calc(25% - 12px);
  min-width: 220px;
}

.search-bar .filter-form :deep(.el-form-item__label) {
  padding-right: 8px;
  font-size: 13px;
  color: #606266;
  font-weight: 500;
}

.search-bar .filter-form :deep(.el-input),
.search-bar .filter-form :deep(.el-select),
.search-bar .filter-form :deep(.el-cascader) {
  width: 100% !important;
}

.search-bar .filter-form :deep(.el-form-item.search-btns) {
  margin-left: auto;
  flex: 1 1 auto;
  min-width: 260px;
}

.search-bar .filter-form :deep(.el-form-item.search-btns .el-form-item__content) {
  display: flex;
  align-items: center;
  gap: 8px;
  justify-content: flex-end;
  width: 100%;
}

@media screen and (max-width: 1200px) {
  .search-bar .filter-form :deep(.el-form-item) {
    flex: 0 0 calc(33.333% - 11px);
  }
}

@media screen and (max-width: 992px) {
  .search-bar .filter-form :deep(.el-form-item) {
    flex: 0 0 calc(50% - 8px);
  }
}

@media screen and (max-width: 768px) {
  .search-bar .search-row {
    flex-direction: column;
  }

  .search-bar .filter-form :deep(.el-form-item) {
    flex: 1 1 100%;
    width: 100%;
    min-width: auto;
    flex-direction: column;
    align-items: flex-start;
  }

  .search-bar .filter-form :deep(.el-form-item__label) {
    width: 100% !important;
    text-align: left !important;
    justify-content: flex-start !important;
    padding-bottom: 6px;
  }

  .search-bar .filter-form :deep(.el-form-item__content) {
    width: 100%;
  }

  .search-bar .filter-form :deep(.el-form-item.search-btns) {
    margin-left: 0;
    width: 100%;
    margin-top: 8px;
    min-width: auto;
  }

  .search-bar .filter-form :deep(.el-form-item.search-btns .el-form-item__content) {
    justify-content: flex-start;
    width: 100%;
  }

  .search-bar .filter-form :deep(.el-form-item.search-btns .el-button) {
    flex: 1;
  }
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

.address-row {
  width: 100%;
}

.customer-form {
  padding: 10px 0;
}

.empty-departments {
  margin: 15px 0;
}

.department-item {
  margin-bottom: 15px;
}

.department-card {
  border: 1px solid #e4e7ed;
}

.department-card :deep(.el-card__header) {
  padding: 10px 15px;
  background-color: #f5f7fa;
}

.department-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: 500;
}

.status-form-item {
  margin-bottom: 0;

  :deep(.el-form-item__content) {
    display: flex;
    align-items: center;
  }
}
</style>
