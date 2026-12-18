<template>
  <div class="district-selector">
    <!-- 搜索框 -->
    <div class="search-box">
      <el-input
        v-model="searchKeyword"
        placeholder="搜索城市或区域名称"
        clearable
        :prefix-icon="Search"
        @input="handleSearchInput"
        @keydown.down.prevent="handleKeyDown"
        @keydown.up.prevent="handleKeyUp"
        @keydown.enter.prevent="handleKeyEnter"
        @focus="isSearchFocused = true"
        @blur="handleSearchBlur"
      />
      <!-- 搜索结果下拉框 -->
      <div v-show="showSearchResults" class="search-results">
        <div v-if="searchLoading" class="search-loading">
          <el-icon class="is-loading"><Loading /></el-icon>
          <span>搜索中...</span>
        </div>
        <div v-else-if="searchResults.length === 0 && searchKeyword" class="search-empty">
          <el-empty description="未找到匹配的城市或区域" :image-size="60" />
        </div>
        <div v-else class="search-list">
          <div
            v-for="(item, index) in searchResults"
            :key="item.code"
            class="search-item"
            :class="{ 
              active: index === activeSearchIndex,
              disabled: item.disabled 
            }"
            @click="handleSearchItemClick(item)"
            @mouseenter="activeSearchIndex = index"
          >
            <div class="search-item-path">{{ item.path }}</div>
            <div class="search-item-name">{{ item.name }}</div>
            <div class="search-item-status">
              <el-tag v-if="item.disabled" type="danger" size="small">已被占用</el-tag>
              <template v-else-if="item.type === 'province' || item.type === 'city'">
                <el-tag v-if="item.selected" type="success" size="small">已全选</el-tag>
                <el-tag v-else-if="item.selectedDistricts > 0" type="warning" size="small">
                  已选{{ item.selectedDistricts }}/{{ item.totalDistricts }}
                </el-tag>
                <el-tag v-else type="info" size="small">共{{ item.totalDistricts }}个区县</el-tag>
              </template>
              <el-tag v-else-if="item.selected" type="success" size="small">已选择</el-tag>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 已选区域展示 - 按省、市分组 -->
    <div class="selected-districts">
      <div class="section-title">已选区域 ({{ selectedDistricts.length }})</div>
      <div v-if="selectedDistricts.length === 0" class="empty-selection">
        <el-tag type="info" size="small">请选择区域</el-tag>
      </div>
      <div v-else class="grouped-districts">
        <div v-for="(provinceGroup, provinceName) in groupedSelectedDistricts" :key="provinceName" class="province-group">
          <div class="province-header">
            <span class="province-name">{{ provinceName }}</span>
            <el-button link type="primary" size="small" @click="removeProvinceDistricts(provinceGroup.districts)">
              删除该省
            </el-button>
          </div>
          <div class="city-groups">
            <div v-for="(cityGroup, cityName) in provinceGroup.cities" :key="cityName" class="city-group">
              <div class="city-header">
                <span class="city-name">{{ cityName }}</span>
                <span class="district-count">({{ cityGroup.districts.length }})</span>
                <el-button link type="danger" size="small" @click="removeCityDistricts(cityGroup.districts)">
                  <el-icon><Delete /></el-icon>
                </el-button>
              </div>
              <div class="district-tags">
                <el-tag
                  v-for="district in cityGroup.districts"
                  :key="district.code"
                  closable
                  @close="removeDistrict(district)"
                  size="small"
                  type="primary"
                  class="district-tag"
                >
                  {{ district.name || codeToText[district.code] || district.code }}
                </el-tag>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- 区域选择器 -->
    <div class="selector-panel">
      <!-- 省份选择 -->
      <div class="panel-column">
        <div class="column-header">省份</div>
        <div class="column-content">
          <div
            v-for="province in provinces"
            :key="province.code"
            class="select-item"
            :class="{ active: selectedProvince?.code === province.code }"
            @click="selectProvince(province)"
          >
            <el-checkbox
              :model-value="isProvinceSelected(province)"
              @change="(val) => toggleProvince(province, val)"
              @click.stop
            />
            <span class="item-name">{{ province.name }}</span>
            <span class="item-count">({{ getProvinceSelectedCount(province) }}/{{ province.children?.length || 0 }})</span>
          </div>
        </div>
      </div>

      <!-- 城市选择 -->
      <div class="panel-column">
        <div class="column-header">城市</div>
        <div class="column-content">
          <div v-if="!selectedProvince" class="empty-tip">请先选择省份</div>
          <div
            v-for="city in selectedProvince?.children || []"
            :key="city.code"
            class="select-item"
            :class="{ active: selectedCity?.code === city.code }"
            @click="selectCity(city)"
          >
            <el-checkbox
              :model-value="isCitySelected(city)"
              @change="(val) => toggleCity(city, val)"
              @click.stop
            />
            <span class="item-name">{{ city.name }}</span>
            <span class="item-count">({{ getCitySelectedCount(city) }}/{{ city.children?.length || 0 }})</span>
          </div>
        </div>
      </div>

      <!-- 区县选择 -->
      <div class="panel-column">
        <div class="column-header">区县</div>
        <div class="column-content">
          <div v-if="!selectedCity" class="empty-tip">请先选择城市</div>
          <div
            v-for="district in selectedCity?.children || []"
            :key="district.code"
            :data-district-code="district.code"
            class="select-item"
            :class="{ 
              active: isDistrictSelected(district),
              disabled: isDistrictDisabled(district)
            }"
            @click="!isDistrictDisabled(district) && toggleDistrict(district)"
          >
            <el-checkbox
              :model-value="isDistrictSelected(district)"
              :disabled="isDistrictDisabled(district)"
              @change="toggleDistrict(district)"
              @click.stop
            />
            <span class="item-name">{{ district.name }}</span>
            <el-tag v-if="isDistrictDisabled(district)" type="danger" size="small" class="conflict-tag">
              已被占用
            </el-tag>
          </div>
        </div>
      </div>
    </div>

    <!-- 冲突提示 -->
    <div v-if="conflicts.length > 0" class="conflict-warning">
      <el-alert
        :title="`检测到 ${conflicts.length} 个区域冲突`"
        type="warning"
        :closable="false"
      >
        <div class="conflict-list">
          <div v-for="conflict in conflicts" :key="conflict.region_code" class="conflict-item">
            {{ conflict.region_name }} - 已被规则"{{ conflict.rule_name }}"占用
          </div>
        </div>
      </el-alert>
    </div>

    <!-- 操作按钮 -->
    <div class="selector-actions">
      <el-button @click="clearAll">清空选择</el-button>
      <el-button type="primary" @click="confirmSelection" :disabled="conflicts.length > 0">
        确认选择 ({{ selectedDistricts.length }}个区域)
      </el-button>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, nextTick } from 'vue'
import { Delete, Search, Loading } from '@element-plus/icons-vue'
import { regionData, codeToText } from 'element-china-area-data'

const props = defineProps({
  modelValue: {
    type: Array,
    default: () => []
  },
  excludeRegions: {
    type: Array,
    default: () => []
  },
  conflictMap: {
    type: Object,
    default: () => ({})
  },
  currentRuleId: {
    type: [Number, String],
    default: null
  }
})

const emit = defineEmits(['update:modelValue', 'confirm', 'conflict'])

// 处理后的省份数据（包含区县）
const provinces = computed(() => {
  if (!regionData || !Array.isArray(regionData)) {
    console.error('regionData is not available:', regionData)
    return []
  }
  return regionData.map(province => ({
    code: province.value,
    name: province.label,
    children: province.children?.map(city => ({
      code: city.value,
      name: city.label,
      children: city.children?.map(district => ({
        code: district.value,
        name: district.label,
        cityCode: city.value,
        cityName: city.label,
        provinceCode: province.value,
        provinceName: province.label
      })) || []
    })) || []
  }))
})

// 当前选中的省份和城市
const selectedProvince = ref(null)
const selectedCity = ref(null)

// 已选区县
const selectedDistricts = ref([...(props.modelValue || [])])

// 搜索相关
const searchKeyword = ref('')
const searchResults = ref([])
const searchLoading = ref(false)
const activeSearchIndex = ref(-1)
const isSearchFocused = ref(false)
const searchDebounceTimer = ref(null)

// 是否显示搜索结果
const showSearchResults = computed(() => {
  return isSearchFocused.value && (searchLoading.value || searchResults.value.length > 0 || (searchKeyword.value && searchResults.value.length === 0))
})

// 处理搜索输入（防抖）
const handleSearchInput = () => {
  // 清除之前的定时器
  if (searchDebounceTimer.value) {
    clearTimeout(searchDebounceTimer.value)
  }
  
  // 重置选中索引
  activeSearchIndex.value = -1
  
  // 如果关键词为空，清空结果
  if (!searchKeyword.value.trim()) {
    searchResults.value = []
    searchLoading.value = false
    return
  }
  
  // 显示加载状态
  searchLoading.value = true
  
  // 防抖搜索
  searchDebounceTimer.value = setTimeout(() => {
    performSearch()
  }, 300)
}

// 执行搜索
const performSearch = () => {
  const keyword = searchKeyword.value.trim().toLowerCase()
  if (!keyword) {
    searchResults.value = []
    searchLoading.value = false
    return
  }

  const results = []

  // 遍历所有省份、城市进行模糊匹配
  provinces.value.forEach(province => {
    // 搜索省份
    if (province.name.toLowerCase().includes(keyword)) {
      // 省份匹配时，添加省份本身作为可选项
      const provinceSelected = isProvinceSelected(province)
      const provinceDisabled = isProvinceDisabled(province)
      results.push({
        code: province.code,
        name: province.name,
        path: '省份',
        type: 'province',
        province: province,
        disabled: provinceDisabled,
        selected: provinceSelected,
        totalDistricts: getProvinceDistrictCount(province),
        selectedDistricts: getProvinceSelectedCount(province)
      })
    }

    // 搜索城市
    province.children?.forEach(city => {
      if (city.name.toLowerCase().includes(keyword)) {
        // 城市匹配时，添加城市本身作为可选项
        const citySelected = isCitySelected(city)
        const cityDisabled = isCityDisabled(city)
        results.push({
          code: city.code,
          name: city.name,
          path: `${province.name} > 城市`,
          type: 'city',
          province: province,
          city: city,
          disabled: cityDisabled,
          selected: citySelected,
          totalDistricts: city.children?.length || 0,
          selectedDistricts: getCitySelectedCount(city)
        })
      }

      // 搜索区县
      city.children?.forEach(district => {
        if (district.name.toLowerCase().includes(keyword)) {
          results.push({
            code: district.code,
            name: district.name,
            path: `${province.name} > ${city.name}`,
            type: 'district',
            province: province,
            city: city,
            district: district,
            disabled: isDistrictDisabled(district),
            selected: isDistrictSelected(district)
          })
        }
      })
    })
  })

  // 去重（基于区域代码）
  const uniqueResults = []
  const seenCodes = new Set()
  results.forEach(item => {
    if (!seenCodes.has(item.code)) {
      seenCodes.add(item.code)
      uniqueResults.push(item)
    }
  })

  searchResults.value = uniqueResults
  searchLoading.value = false

  // 如果有结果，默认选中第一个
  if (uniqueResults.length > 0) {
    activeSearchIndex.value = 0
  }
}

// 获取省份下的区县总数
const getProvinceDistrictCount = (province) => {
  if (!province.children) return 0
  return province.children.reduce((sum, city) => sum + (city.children?.length || 0), 0)
}

// 获取省份下已选的区县数
const getProvinceSelectedCount = (province) => {
  if (!province.children) return 0
  return province.children.reduce((sum, city) => sum + getCitySelectedCount(city), 0)
}

// 判断城市是否被禁用（城市下所有区县都被禁用）
const isCityDisabled = (city) => {
  if (!city.children || city.children.length === 0) return false
  // 如果城市下所有未选中的区县都被禁用，则城市被禁用
  const unselectedDistricts = city.children.filter(d => !isDistrictSelected(d))
  if (unselectedDistricts.length === 0) return false // 全部已选中，不禁用
  return unselectedDistricts.every(d => isDistrictDisabled(d))
}

// 判断省份是否被禁用（省份下所有区县都被禁用）
const isProvinceDisabled = (province) => {
  if (!province.children || province.children.length === 0) return false
  // 如果省份下所有未选中的区县都被禁用，则省份被禁用
  let unselectedCount = 0
  for (const city of province.children) {
    if (city.children) {
      for (const district of city.children) {
        if (!isDistrictSelected(district)) {
          unselectedCount++
          if (!isDistrictDisabled(district)) {
            return false // 有一个未选中的区县可用，省份可用
          }
        }
      }
    }
  }
  return unselectedCount > 0 // 有未选中的且全部禁用，则省份禁用
}

// 处理搜索失焦
const handleSearchBlur = () => {
  // 延迟隐藏，以便点击搜索结果
  setTimeout(() => {
    isSearchFocused.value = false
  }, 200)
}

// 键盘导航 - 向下
const handleKeyDown = () => {
  if (searchResults.value.length === 0) return
  activeSearchIndex.value = (activeSearchIndex.value + 1) % searchResults.value.length
}

// 键盘导航 - 向上
const handleKeyUp = () => {
  if (searchResults.value.length === 0) return
  activeSearchIndex.value = (activeSearchIndex.value - 1 + searchResults.value.length) % searchResults.value.length
}

// 键盘导航 - 回车确认
const handleKeyEnter = () => {
  if (activeSearchIndex.value >= 0 && activeSearchIndex.value < searchResults.value.length) {
    const item = searchResults.value[activeSearchIndex.value]
    handleSearchItemClick(item)
  }
}

// 点击搜索结果项
const handleSearchItemClick = (item) => {
  if (item.disabled) return

  // 根据类型执行不同的选择逻辑
  if (item.type === 'province') {
    // 选择整个省份
    const isSelected = isProvinceSelected(item.province)
    toggleProvince(item.province, !isSelected)
    // 切换到该省份
    selectedProvince.value = item.province
  } else if (item.type === 'city') {
    // 选择整个城市
    const isSelected = isCitySelected(item.city)
    toggleCity(item.city, !isSelected)
    // 切换到该省份和城市
    selectedProvince.value = item.province
    selectedCity.value = item.city
  } else {
    // 选择区县
    // 切换到对应的省份和城市
    selectedProvince.value = item.province
    selectedCity.value = item.city

    // 切换区域选择状态
    toggleDistrict(item.district)

    // 滚动到对应的区域
    nextTick(() => {
      const districtElement = document.querySelector(`[data-district-code="${item.code}"]`)
      if (districtElement) {
        districtElement.scrollIntoView({ behavior: 'smooth', block: 'center' })
      }
    })
  }

  // 刷新搜索结果状态
  performSearch()
}

// 按省、市分组显示已选区域
const groupedSelectedDistricts = computed(() => {
  const groups = {}
  
  if (!selectedDistricts.value || !Array.isArray(selectedDistricts.value)) {
    return groups
  }
  
  selectedDistricts.value.forEach(district => {
    // 跳过无效的区域数据
    if (!district || !district.code) {
      console.warn('Invalid district data:', district)
      return
    }
    
    const info = districtNameMap.value[district.code]
    if (info) {
      const provinceName = info.provinceName
      const cityName = info.cityName
      const districtName = info.name
      
      if (!groups[provinceName]) {
        groups[provinceName] = {
          districts: [],
          cities: {}
        }
      }
      
      if (!groups[provinceName].cities[cityName]) {
        groups[provinceName].cities[cityName] = {
          districts: []
        }
      }
      
      groups[provinceName].districts.push(district)
      groups[provinceName].cities[cityName].districts.push({
        ...district,
        name: districtName
      })
    } else {
      // 如果找不到信息，放入"其他"分组
      const otherName = '其他'
      if (!groups[otherName]) {
        groups[otherName] = {
          districts: [],
          cities: { '未知': { districts: [] } }
        }
      }
      groups[otherName].districts.push(district)
      groups[otherName].cities['未知'].districts.push(district)
    }
  })
  
  return groups
})

// 冲突列表（排除当前规则已占用的区域）
// 支持新的 conflictMap 结构: { vehicleTypeId: { regionCode: { rule_id, rule_name } } }
const conflicts = computed(() => {
  const list = []
  selectedDistricts.value.forEach(district => {
    // 检查所有车型下的冲突
    const vehicleTypeIds = Object.keys(props.conflictMap)
    for (const vehicleTypeId of vehicleTypeIds) {
      const vehicleMap = props.conflictMap[vehicleTypeId]
      const conflict = vehicleMap?.[district.code]
      // 只统计非当前规则占用的区域
      if (conflict && conflict.rule_id !== props.currentRuleId) {
        // 避免重复添加同一区域的冲突
        const existingIndex = list.findIndex(c => c.region_code === district.code && c.rule_id === conflict.rule_id)
        if (existingIndex === -1) {
          list.push({
            region_code: district.code,
            region_name: district.name,
            vehicle_type_id: vehicleTypeId,
            ...conflict
          })
        }
      }
    }
  })
  return list
})

// 监听外部值变化
watch(() => props.modelValue, (newVal) => {
  selectedDistricts.value = [...(newVal || [])]
}, { deep: true })

// 区域代码到名称的映射（从原始数据构建）
const districtNameMap = computed(() => {
  const map = {}
  if (!regionData || !Array.isArray(regionData)) {
    return map
  }
  regionData.forEach(province => {
    province.children?.forEach(city => {
      city.children?.forEach(district => {
        map[district.value] = {
          code: district.value,
          name: district.label,
          cityName: city.label,
          provinceName: province.label
        }
      })
    })
  })
  return map
})

// 获取区域显示名称
const getDistrictDisplayName = (district) => {
  if (!district) return ''
  const code = district.code
  
  // 使用 codeToText 获取省市区名称
  if (codeToText[code]) {
    // 尝试构建完整路径
    const districtName = codeToText[code]
    // 查找区县对应的城市和省份
    for (const province of regionData) {
      for (const city of province.children || []) {
        for (const d of city.children || []) {
          if (d.value === code) {
            return `${province.label} > ${city.label} > ${districtName}`
          }
        }
      }
    }
    return districtName
  }
  
  // 优先从 districtNameMap 查找
  const info = districtNameMap.value[code]
  if (info) {
    return `${info.provinceName} > ${info.cityName} > ${info.name}`
  }
  
  // 尝试从 provinces 中查找
  for (const province of provinces.value) {
    for (const city of province.children || []) {
      for (const d of city.children || []) {
        if (d.code === code) {
          return `${province.name} > ${city.name} > ${d.name}`
        }
      }
    }
  }
  
  // 如果有完整信息，显示完整路径
  if (district.provinceName && district.cityName && district.name) {
    return `${district.provinceName} > ${district.cityName} > ${district.name}`
  }
  
  // 如果只有名称且不是纯数字，直接显示名称
  if (district.name && district.name !== code && !/^\d+$/.test(district.name)) {
    return district.name
  }
  
  //  fallback 返回代码
  return code
}

// 选择省份
const selectProvince = (province) => {
  selectedProvince.value = province
  selectedCity.value = null
}

// 选择城市
const selectCity = (city) => {
  selectedCity.value = city
}

// 判断是否选中
const isDistrictSelected = (district) => {
  return selectedDistricts.value.some(d => d.code === district.code)
}

const isCitySelected = (city) => {
  if (!city.children || city.children.length === 0) return false
  return city.children.every(district => isDistrictSelected(district))
}

const isProvinceSelected = (province) => {
  if (!province.children || province.children.length === 0) return false
  return province.children.every(city => isCitySelected(city))
}

// 判断是否禁用（被其他规则占用）
const isDistrictDisabled = (district) => {
  return props.excludeRegions.includes(district.code) && !isDistrictSelected(district)
}

// 获取选中数量
const getCitySelectedCount = (city) => {
  if (!city.children) return 0
  return city.children.filter(d => isDistrictSelected(d)).length
}

// 切换选择
const toggleDistrict = (district) => {
  const index = selectedDistricts.value.findIndex(d => d.code === district.code)
  if (index >= 0) {
    selectedDistricts.value.splice(index, 1)
  } else {
    selectedDistricts.value.push(district)
  }
  emit('update:modelValue', selectedDistricts.value)
}

const toggleCity = (city, checked) => {
  if (!city.children) return
  city.children.forEach(district => {
    const isSelected = isDistrictSelected(district)
    if (checked && !isSelected && !isDistrictDisabled(district)) {
      selectedDistricts.value.push(district)
    } else if (!checked && isSelected) {
      const index = selectedDistricts.value.findIndex(d => d.code === district.code)
      if (index >= 0) selectedDistricts.value.splice(index, 1)
    }
  })
  emit('update:modelValue', selectedDistricts.value)
}

const toggleProvince = (province, checked) => {
  if (!province.children) return
  province.children.forEach(city => {
    toggleCity(city, checked)
  })
}

// 移除已选
const removeDistrict = (district) => {
  const index = selectedDistricts.value.findIndex(d => d.code === district.code)
  if (index >= 0) {
    selectedDistricts.value.splice(index, 1)
    emit('update:modelValue', selectedDistricts.value)
  }
}

// 移除整个省的所有区县
const removeProvinceDistricts = (districts) => {
  const codesToRemove = new Set(districts.map(d => d.code))
  selectedDistricts.value = selectedDistricts.value.filter(d => !codesToRemove.has(d.code))
  emit('update:modelValue', selectedDistricts.value)
}

// 移除整个城市的所有区县
const removeCityDistricts = (districts) => {
  const codesToRemove = new Set(districts.map(d => d.code))
  selectedDistricts.value = selectedDistricts.value.filter(d => !codesToRemove.has(d.code))
  emit('update:modelValue', selectedDistricts.value)
}

// 清空选择
const clearAll = () => {
  selectedDistricts.value = []
  emit('update:modelValue', selectedDistricts.value)
}

// 确认选择
const confirmSelection = () => {
  if (conflicts.value.length > 0) {
    emit('conflict', conflicts.value)
    return
  }
  emit('confirm', selectedDistricts.value)
}
</script>

<style scoped>
.district-selector {
  padding: 16px;
}

/* 搜索框样式 */
.search-box {
  position: relative;
  margin-bottom: 16px;
}

.search-results {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  margin-top: 4px;
  max-height: 300px;
  overflow-y: auto;
  background: #fff;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  box-shadow: 0 2px 12px 0 rgba(0, 0, 0, 0.1);
  z-index: 100;
}

.search-loading {
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 20px;
  color: #909399;
  gap: 8px;
}

.search-empty {
  padding: 20px;
}

.search-list {
  padding: 4px 0;
}

.search-item {
  padding: 10px 16px;
  cursor: pointer;
  border-bottom: 1px solid #f0f0f0;
  transition: background 0.2s;
  display: flex;
  align-items: center;
  gap: 8px;
}

.search-item:last-child {
  border-bottom: none;
}

.search-item:hover,
.search-item.active {
  background: #f5f7fa;
}

.search-item.disabled {
  opacity: 0.6;
  cursor: not-allowed;
  background: #f5f5f5;
}

.search-item-path {
  font-size: 12px;
  color: #909399;
  flex-shrink: 0;
}

.search-item-name {
  font-size: 14px;
  color: #303133;
  flex: 1;
}

.selected-districts {
  margin-bottom: 16px;
  padding: 12px;
  background: #f5f7fa;
  border-radius: 4px;
}

.section-title {
  font-weight: 600;
  margin-bottom: 8px;
  color: #303133;
}

.district-tags {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
}

.district-tag {
  margin: 0;
}

/* 分组显示样式 */
.empty-selection {
  padding: 12px 0;
}

.grouped-districts {
  max-height: 300px;
  overflow-y: auto;
}

.province-group {
  margin-bottom: 16px;
  padding: 12px;
  background: #fff;
  border-radius: 4px;
  border: 1px solid #e4e7ed;
}

.province-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  padding-bottom: 8px;
  border-bottom: 1px solid #ebeef5;
}

.province-name {
  font-weight: 600;
  font-size: 14px;
  color: #303133;
}

.city-groups {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.city-group {
  padding: 8px;
  background: #f5f7fa;
  border-radius: 4px;
}

.city-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 8px;
}

.city-name {
  font-weight: 500;
  font-size: 13px;
  color: #606266;
}

.district-count {
  font-size: 12px;
  color: #909399;
}

.selector-panel {
  display: flex;
  gap: 16px;
  height: 400px;
  border: 1px solid #dcdfe6;
  border-radius: 4px;
  overflow: hidden;
}

.panel-column {
  flex: 1;
  display: flex;
  flex-direction: column;
  border-right: 1px solid #e4e7ed;
}

.panel-column:last-child {
  border-right: none;
}

.column-header {
  padding: 12px 16px;
  background: #f5f7fa;
  font-weight: 600;
  color: #303133;
  border-bottom: 1px solid #e4e7ed;
}

.column-content {
  flex: 1;
  overflow-y: auto;
  padding: 8px 0;
}

.select-item {
  display: flex;
  align-items: center;
  padding: 8px 16px;
  cursor: pointer;
  transition: background 0.2s;
}

.select-item:hover {
  background: #f5f7fa;
}

.select-item.active {
  background: #ecf5ff;
  color: #409eff;
}

.select-item.disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.item-name {
  flex: 1;
  margin-left: 8px;
}

.item-count {
  color: #909399;
  font-size: 12px;
}

.conflict-tag {
  margin-left: 8px;
}

.empty-tip {
  padding: 40px;
  text-align: center;
  color: #909399;
}

.conflict-warning {
  margin-top: 16px;
}

.conflict-list {
  margin-top: 8px;
}

.conflict-item {
  padding: 4px 0;
  color: #e6a23c;
}

.selector-actions {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
  gap: 12px;
}
</style>
