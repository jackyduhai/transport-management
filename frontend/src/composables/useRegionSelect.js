// 省市区选择器组合式函数 - 统一处理省市区选择逻辑
import { ref, computed } from 'vue'
import { regionData, codeToText } from 'element-china-area-data'

/**
 * 获取级联选择器可用的地区树（code/name/children 格式）
 */
export function getRegionTree() {
  const convert = (nodes) => {
    return nodes?.map(node => ({
      code: node.value,
      name: node.label,
      children: node.children ? convert(node.children) : undefined
    })) || []
  }
  return convert(regionData)
}

/**
 * 省市区选择器组合式函数
 * @param {Object} options - 配置选项
 * @param {boolean} options.includeCode - 是否包含区域代码（默认true）
 * @returns {Object} 省市区选择器相关方法和数据
 */
export function useRegionSelect(options = {}) {
  const { includeCode = true } = options

  // 选中的省市区代码
  const selectedProvince = ref('')
  const selectedCity = ref('')
  const selectedDistrict = ref('')

  // 省份列表
  const provinceOptions = computed(() => {
    return regionData.map(province => ({
      code: province.value,
      name: province.label,
      value: includeCode ? province.value : province.label,
      label: province.label
    }))
  })

  // 城市列表
  const cityOptions = computed(() => {
    if (!selectedProvince.value) return []
    const province = regionData.find(p => p.value === selectedProvince.value)
    return province?.children?.map(city => ({
      code: city.value,
      name: city.label,
      value: includeCode ? city.value : city.label,
      label: city.label
    })) || []
  })

  // 区县列表
  const districtOptions = computed(() => {
    if (!selectedProvince.value || !selectedCity.value) return []
    const province = regionData.find(p => p.value === selectedProvince.value)
    const city = province?.children?.find(c => c.value === selectedCity.value)
    return city?.children?.map(district => ({
      code: district.value,
      name: district.label,
      value: includeCode ? district.value : district.label,
      label: district.label
    })) || []
  })

  // 处理省份变化
  const handleProvinceChange = (value) => {
    selectedCity.value = ''
    selectedDistrict.value = ''
    return getRegionValue()
  }

  // 处理城市变化
  const handleCityChange = (value) => {
    selectedDistrict.value = ''
    return getRegionValue()
  }

  // 处理区县变化
  const handleDistrictChange = (value) => {
    return getRegionValue()
  }

  // 获取区域值对象
  const getRegionValue = () => {
    const provinceName = selectedProvince.value ? codeToText[selectedProvince.value] : ''
    const cityName = selectedCity.value ? codeToText[selectedCity.value] : ''
    const districtName = selectedDistrict.value ? codeToText[selectedDistrict.value] : ''

    return {
      province: provinceName,
      provinceCode: selectedProvince.value,
      city: cityName,
      cityCode: selectedCity.value,
      district: districtName,
      districtCode: selectedDistrict.value,
      fullAddress: [provinceName, cityName, districtName].filter(Boolean).join('')
    }
  }

  // 设置区域值（用于编辑时回显）
  const setRegionValue = (value) => {
    if (value) {
      selectedProvince.value = value.provinceCode || ''
      selectedCity.value = value.cityCode || ''
      selectedDistrict.value = value.districtCode || ''
    }
  }

  // 重置选择
  const resetRegion = () => {
    selectedProvince.value = ''
    selectedCity.value = ''
    selectedDistrict.value = ''
  }

  return {
    // 选中值
    selectedProvince,
    selectedCity,
    selectedDistrict,
    // 选项列表
    provinceOptions,
    cityOptions,
    districtOptions,
    // 方法
    handleProvinceChange,
    handleCityChange,
    handleDistrictChange,
    getRegionValue,
    setRegionValue,
    resetRegion
  }
}

export default useRegionSelect
