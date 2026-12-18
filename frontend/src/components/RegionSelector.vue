<template>
  <div class="region-selector">
    <!-- 搜索框 -->
    <div class="search-box">
      <el-input
        v-model="searchKeyword"
        placeholder="搜索省/市/区"
        clearable
        :prefix-icon="Search"
        @input="handleSearch"
      />
    </div>

    <!-- 已选区域展示 -->
    <div v-if="selectedRegions.length > 0" class="selected-regions">
      <div class="selected-header">
        <span>已选区域 ({{ selectedRegions.length }})</span>
        <el-button link type="primary" size="small" @click="clearAll">清空</el-button>
      </div>
      <div class="selected-tags">
        <el-tag
          v-for="region in selectedRegions.slice(0, 10)"
          :key="region.code"
          closable
          size="small"
          @close="removeRegion(region)"
        >
          {{ region.name }}
        </el-tag>
        <el-tag v-if="selectedRegions.length > 10" size="small" type="info">
          +{{ selectedRegions.length - 10 }}
        </el-tag>
      </div>
    </div>

    <!-- 区域选择面板 - 上下结构 -->
    <div v-if="!searchKeyword" class="region-panel">
      <!-- 第一行：大区选择 -->
      <div class="region-groups">
        <div
          v-for="group in regionGroups"
          :key="group.name"
          :class="['group-item', { active: currentGroup === group.name }]"
          @click="currentGroup = group.name"
        >
          <el-checkbox
            :model-value="isGroupSelected(group)"
            :indeterminate="isGroupIndeterminate(group)"
            @change="(val) => toggleGroup(group, val)"
            @click.stop
          />
          <span class="group-name">{{ group.name }}</span>
          <span class="group-count" :class="{ 'has-selected': getGroupSelectedCount(group) > 0 }">
            ({{ getGroupSelectedCount(group) }}/{{ group.provinces.length }})
          </span>
        </div>
      </div>

      <!-- 第二行：省市区三级联动 -->
      <div class="cascade-area">
        <!-- 省份选择 -->
        <div class="cascade-column">
          <div class="column-title">
            <el-checkbox
              :model-value="isAllProvincesSelected"
              :indeterminate="isProvincesIndeterminate"
              @change="toggleAllProvinces"
            >
              全选省份
            </el-checkbox>
          </div>
          <div class="column-content">
            <div
              v-for="province in currentProvinces"
              :key="province.code"
              :class="['cascade-item', { active: currentProvince?.code === province.code }]"
              @click="selectProvince(province)"
            >
              <el-checkbox
                :model-value="isProvinceSelected(province)"
                :indeterminate="isProvinceIndeterminate(province)"
                @change="(val) => toggleProvince(province, val)"
                @click.stop
              />
              <span class="item-name">{{ province.name }}</span>
              <el-icon v-if="hasChildren(province)" class="item-arrow"><ArrowRight /></el-icon>
            </div>
          </div>
        </div>

        <!-- 城市选择 -->
        <div v-if="currentProvince" class="cascade-column">
          <div class="column-title">
            <el-checkbox
              :model-value="isAllCitiesSelected"
              :indeterminate="isCitiesIndeterminate"
              @change="toggleAllCities"
            >
              全选{{ currentProvince.name }}城市
            </el-checkbox>
          </div>
          <div class="column-content">
            <div
              v-for="city in currentCities"
              :key="city.code"
              :class="['cascade-item', { active: currentCity?.code === city.code }]"
              @click="selectCity(city)"
            >
              <el-checkbox
                :model-value="isCitySelected(city)"
                :indeterminate="isCityIndeterminate(city)"
                @change="(val) => toggleCity(city, val)"
                @click.stop
              />
              <span class="item-name">{{ city.name }}</span>
              <el-icon v-if="hasChildren(city)" class="item-arrow"><ArrowRight /></el-icon>
            </div>
          </div>
        </div>

        <!-- 区县选择 -->
        <div v-if="currentCity && currentDistricts.length > 0" class="cascade-column">
          <div class="column-title">
            <el-checkbox
              :model-value="isAllDistrictsSelected"
              :indeterminate="isDistrictsIndeterminate"
              @change="toggleAllDistricts"
            >
              全选{{ currentCity.name }}区县
            </el-checkbox>
          </div>
          <div class="column-content">
            <div
              v-for="district in currentDistricts"
              :key="district.code"
              class="cascade-item"
            >
              <el-checkbox
                :model-value="isDistrictSelected(district)"
                @change="(val) => toggleDistrict(district, val)"
              >
                {{ district.name }}
              </el-checkbox>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 搜索结果 -->
    <div v-else class="search-results">
      <div v-if="searchResults.length === 0" class="no-results">
        <el-empty description="未找到匹配的区域" />
      </div>
      <div v-else class="results-list">
        <div
          v-for="result in searchResults"
          :key="result.code"
          class="result-item"
        >
          <el-checkbox
            :model-value="isRegionSelected(result)"
            @change="(val) => toggleRegion(result, val)"
          >
            {{ result.name }}
            <span class="result-path">{{ result.path }}</span>
          </el-checkbox>
        </div>
      </div>
    </div>

    <!-- 底部操作 -->
    <div class="footer-actions">
      <el-button @click="handleCancel">取消</el-button>
      <el-button type="primary" @click="handleConfirm">
        确定 ({{ selectedRegions.length }})
      </el-button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { Search, ArrowRight } from '@element-plus/icons-vue'
import { regionData, codeToText } from 'element-china-area-data'

const props = defineProps({
  modelValue: {
    type: Array,
    default: () => []
  }
})

const emit = defineEmits(['update:modelValue', 'confirm', 'cancel'])

// 使用 element-china-area-data 的完整数据
const allProvinces = computed(() => {
  return regionData.map(province => ({
    code: province.value,
    name: province.label,
    region: getRegionGroup(province.value)
  }))
})

// 大区分组 - 使用 element-china-area-data 的 2 位代码
const regionGroups = [
  { name: '华东', provinces: ['31', '32', '33', '34', '35', '36', '37'] },
  { name: '华南', provinces: ['44', '45', '46'] },
  { name: '华中', provinces: ['41', '42', '43'] },
  { name: '华北', provinces: ['11', '12', '13', '14', '15'] },
  { name: '东北', provinces: ['21', '22', '23'] },
  { name: '西南', provinces: ['50', '51', '52', '53', '54'] },
  { name: '西北', provinces: ['61', '62', '63', '64', '65'] },
  { name: '其他', provinces: ['71', '81', '82'] }
]

// 获取省份所属大区
function getRegionGroup(provinceCode) {
  const group = regionGroups.find(g => g.provinces.includes(provinceCode))
  return group?.name || '其他'
}

// 状态
const searchKeyword = ref('')
const currentGroup = ref('华东')
const currentProvince = ref(null)
const currentCity = ref(null)
const selectedRegions = ref([...props.modelValue])

// 监听外部值变化
watch(() => props.modelValue, (newVal) => {
  selectedRegions.value = [...newVal]
}, { deep: true })

// 当前大区的省份
const currentProvinces = computed(() => {
  const group = regionGroups.find(g => g.name === currentGroup.value)
  if (!group) return []
  return allProvinces.value.filter(p => group.provinces.includes(p.code))
})

// 当前省份的城市
const currentCities = computed(() => {
  if (!currentProvince.value) return []
  const province = regionData.find(p => p.value === currentProvince.value.code)
  return province?.children?.map(city => ({
    code: city.value,
    name: city.label
  })) || []
})

// 当前城市的区县
const currentDistricts = computed(() => {
  if (!currentProvince.value || !currentCity.value) return []
  const province = regionData.find(p => p.value === currentProvince.value.code)
  const city = province?.children?.find(c => c.value === currentCity.value.code)
  return city?.children?.map(district => ({
    code: district.value,
    name: district.label
  })) || []
})

// 判断是否有子节点
const hasChildren = (item) => {
  const province = regionData.find(p => p.value === item.code)
  if (province) return province.children && province.children.length > 0
  const prov = regionData.find(p => p.children?.some(c => c.value === item.code))
  if (prov) {
    const city = prov.children.find(c => c.value === item.code)
    return city?.children && city.children.length > 0
  }
  return false
}

// 搜索功能
const searchResults = computed(() => {
  if (!searchKeyword.value) return []
  const keyword = searchKeyword.value.toLowerCase()
  const results = []
  
  regionData.forEach(province => {
    // 搜索省份
    if (province.label.toLowerCase().includes(keyword)) {
      results.push({
        code: province.value,
        name: province.label,
        path: province.label,
        type: 'province'
      })
    }
    
    // 搜索城市
    province.children?.forEach(city => {
      if (city.label.toLowerCase().includes(keyword)) {
        results.push({
          code: city.value,
          name: city.label,
          path: `${province.label} > ${city.label}`,
          type: 'city'
        })
      }
      
      // 搜索区县
      city.children?.forEach(district => {
        if (district.label.toLowerCase().includes(keyword)) {
          results.push({
            code: district.value,
            name: district.label,
            path: `${province.label} > ${city.label} > ${district.label}`,
            type: 'district'
          })
        }
      })
    })
  })
  
  return results.slice(0, 50) // 限制结果数量
})

// 选中状态判断
const isRegionSelected = (region) => {
  return selectedRegions.value.some(r => r.code === region.code)
}

const isProvinceSelected = (province) => {
  const cities = getProvinceCities(province)
  if (cities.length === 0) {
    return isRegionSelected(province)
  }
  return cities.every(c => isCitySelected(c))
}

const isProvinceIndeterminate = (province) => {
  const cities = getProvinceCities(province)
  if (cities.length === 0) return false
  const selectedCount = cities.filter(c => isCitySelected(c)).length
  return selectedCount > 0 && selectedCount < cities.length
}

const isCitySelected = (city) => {
  const districts = getCityDistricts(city)
  if (districts.length === 0) {
    return isRegionSelected(city)
  }
  return districts.every(d => isDistrictSelected(d))
}

const isCityIndeterminate = (city) => {
  const districts = getCityDistricts(city)
  if (districts.length === 0) return false
  const selectedCount = districts.filter(d => isDistrictSelected(d)).length
  return selectedCount > 0 && selectedCount < districts.length
}

const isDistrictSelected = (district) => {
  return isRegionSelected(district)
}

// 获取省份下的所有城市
const getProvinceCities = (province) => {
  const prov = regionData.find(p => p.value === province.code)
  return prov?.children?.map(city => ({
    code: city.value,
    name: city.label
  })) || []
}

// 获取城市下的所有区县
const getCityDistricts = (city) => {
  for (const province of regionData) {
    const c = province.children?.find(c => c.value === city.code)
    if (c) {
      return c.children?.map(district => ({
        code: district.value,
        name: district.label
      })) || []
    }
  }
  return []
}

// 全选状态
const isAllProvincesSelected = computed(() => {
  return currentProvinces.value.length > 0 && currentProvinces.value.every(p => isProvinceSelected(p))
})

const isProvincesIndeterminate = computed(() => {
  const selectedCount = currentProvinces.value.filter(p => isProvinceSelected(p)).length
  return selectedCount > 0 && selectedCount < currentProvinces.value.length
})

const isAllCitiesSelected = computed(() => {
  return currentCities.value.length > 0 && currentCities.value.every(c => isCitySelected(c))
})

const isCitiesIndeterminate = computed(() => {
  const selectedCount = currentCities.value.filter(c => isCitySelected(c)).length
  return selectedCount > 0 && selectedCount < currentCities.value.length
})

const isAllDistrictsSelected = computed(() => {
  return currentDistricts.value.length > 0 && currentDistricts.value.every(d => isDistrictSelected(d))
})

const isDistrictsIndeterminate = computed(() => {
  const selectedCount = currentDistricts.value.filter(d => isDistrictSelected(d)).length
  return selectedCount > 0 && selectedCount < currentDistricts.value.length
})

// 大区选中状态
const isGroupSelected = (group) => {
  const provinces = allProvinces.value.filter(p => group.provinces.includes(p.code))
  return provinces.length > 0 && provinces.every(p => isProvinceSelected(p))
}

const isGroupIndeterminate = (group) => {
  const provinces = allProvinces.value.filter(p => group.provinces.includes(p.code))
  const selectedCount = provinces.filter(p => isProvinceSelected(p)).length
  return selectedCount > 0 && selectedCount < provinces.length
}

const getGroupSelectedCount = (group) => {
  const provinces = allProvinces.value.filter(p => group.provinces.includes(p.code))
  return provinces.filter(p => isProvinceSelected(p)).length
}

// 切换选中
const toggleRegion = (region, selected) => {
  if (selected) {
    if (!isRegionSelected(region)) {
      selectedRegions.value.push(region)
    }
  } else {
    selectedRegions.value = selectedRegions.value.filter(r => r.code !== region.code)
  }
}

const toggleProvince = (province, selected) => {
  const cities = getProvinceCities(province)
  if (cities.length === 0) {
    toggleRegion(province, selected)
  } else {
    cities.forEach(c => toggleCity(c, selected))
  }
}

const toggleCity = (city, selected) => {
  const districts = getCityDistricts(city)
  if (districts.length === 0) {
    toggleRegion(city, selected)
  } else {
    districts.forEach(d => toggleDistrict(d, selected))
  }
}

const toggleDistrict = (district, selected) => {
  toggleRegion(district, selected)
}

const toggleGroup = (group, selected) => {
  const provinces = allProvinces.value.filter(p => group.provinces.includes(p.code))
  provinces.forEach(p => toggleProvince(p, selected))
}

const toggleAllProvinces = (selected) => {
  currentProvinces.value.forEach(p => toggleProvince(p, selected))
}

const toggleAllCities = (selected) => {
  currentCities.value.forEach(c => toggleCity(c, selected))
}

const toggleAllDistricts = (selected) => {
  currentDistricts.value.forEach(d => toggleDistrict(d, selected))
}

// 选择操作
const selectProvince = (province) => {
  currentProvince.value = province
  currentCity.value = null
}

const selectCity = (city) => {
  currentCity.value = city
}

// 其他操作
const removeRegion = (region) => {
  selectedRegions.value = selectedRegions.value.filter(r => r.code !== region.code)
}

const clearAll = () => {
  selectedRegions.value = []
}

const handleSearch = () => {
  // 搜索逻辑已在 computed 中实现
}

const handleCancel = () => {
  emit('cancel')
}

const handleConfirm = () => {
  emit('update:modelValue', selectedRegions.value)
  emit('confirm', selectedRegions.value)
}
</script>

<style scoped>
.region-selector {
  display: flex;
  flex-direction: column;
  height: 600px;
}

.search-box {
  padding: 10px;
  border-bottom: 1px solid #e4e7ed;
}

.selected-regions {
  padding: 10px;
  border-bottom: 1px solid #e4e7ed;
  background-color: #f5f7fa;
  max-height: 100px;
  overflow-y: auto;
}

.selected-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  font-size: 14px;
  color: #606266;
}

.selected-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 5px;
}

.region-panel {
  flex: 1;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

/* 大区选择 - 横向排列 */
.region-groups {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  padding: 10px;
  border-bottom: 1px solid #e4e7ed;
  background-color: #fafafa;
}

.group-item {
  display: flex;
  align-items: center;
  gap: 5px;
  padding: 5px 10px;
  cursor: pointer;
  border-radius: 4px;
  font-size: 13px;
  border: 1px solid #dcdfe6;
  background-color: #fff;
}

.group-item:hover {
  background-color: #f5f7fa;
}

.group-item.active {
  background-color: #ecf5ff;
  border-color: #409eff;
  color: #409eff;
}

.group-count {
  font-size: 11px;
  color: #909399;
}

.group-count.has-selected {
  color: #409eff;
  font-weight: bold;
}

/* 省市区三级联动 - 横向排列 */
.cascade-area {
  flex: 1;
  display: flex;
  overflow: hidden;
}

.cascade-column {
  flex: 1;
  border-right: 1px solid #e4e7ed;
  overflow: hidden;
  display: flex;
  flex-direction: column;
}

.cascade-column:last-child {
  border-right: none;
}

.column-title {
  padding: 10px;
  border-bottom: 1px solid #e4e7ed;
  background-color: #f5f7fa;
  font-size: 13px;
  font-weight: 500;
}

.column-content {
  flex: 1;
  overflow-y: auto;
  padding: 5px 0;
}

.cascade-item {
  display: flex;
  align-items: center;
  gap: 5px;
  padding: 8px 10px;
  cursor: pointer;
  font-size: 13px;
}

.cascade-item:hover {
  background-color: #f5f7fa;
}

.cascade-item.active {
  background-color: #ecf5ff;
  color: #409eff;
}

.item-name {
  flex: 1;
}

.item-arrow {
  font-size: 12px;
  color: #909399;
}

/* 搜索结果 */
.search-results {
  flex: 1;
  overflow-y: auto;
  padding: 10px;
}

.no-results {
  padding: 40px 0;
}

.results-list {
  display: flex;
  flex-direction: column;
  gap: 5px;
}

.result-item {
  padding: 8px;
  border: 1px solid #e4e7ed;
  border-radius: 4px;
}

.result-path {
  font-size: 12px;
  color: #909399;
  margin-left: 5px;
}

/* 底部操作 */
.footer-actions {
  padding: 10px;
  border-top: 1px solid #e4e7ed;
  display: flex;
  justify-content: flex-end;
  gap: 10px;
}
</style>
