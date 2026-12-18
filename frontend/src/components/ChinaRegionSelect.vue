<template>
  <div class="china-region-select">
    <el-row :gutter="10">
      <el-col :span="8">
        <el-select
          v-model="selectedProvince"
          placeholder="选择省份"
          @change="handleProvinceChange"
          filterable
        >
          <el-option
            v-for="province in provinceOptions"
            :key="province.value"
            :label="province.label"
            :value="province.value"
          />
        </el-select>
      </el-col>
      <el-col :span="8">
        <el-select
          v-model="selectedCity"
          placeholder="选择城市"
          @change="handleCityChange"
          :disabled="!selectedProvince"
          filterable
        >
          <el-option
            v-for="city in cityOptions"
            :key="city.value"
            :label="city.label"
            :value="city.value"
          />
        </el-select>
      </el-col>
      <el-col :span="8">
        <el-select
          v-model="selectedDistrict"
          placeholder="选择区县"
          :disabled="!selectedCity"
          @change="handleDistrictChange"
          filterable
        >
          <el-option
            v-for="district in districtOptions"
            :key="district.value"
            :label="district.label"
            :value="district.value"
          />
        </el-select>
      </el-col>
    </el-row>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { regionData, codeToText } from 'element-china-area-data'

const props = defineProps({
  modelValue: {
    type: Object,
    default: () => ({
      province: '',
      provinceCode: '',
      city: '',
      cityCode: '',
      district: '',
      districtCode: ''
    })
  }
})

const emit = defineEmits(['update:modelValue', 'change'])

// 内部选中值
const selectedProvince = ref('')
const selectedCity = ref('')
const selectedDistrict = ref('')

// 省市区数据来自 element-china-area-data
const provinceOptions = computed(() => {
  return regionData.map(province => ({
    value: province.value,
    label: province.label
  }))
})

const cityOptions = computed(() => {
  if (!selectedProvince.value) return []
  const province = regionData.find(p => p.value === selectedProvince.value)
  return province?.children?.map(city => ({
    value: city.value,
    label: city.label
  })) || []
})

const districtOptions = computed(() => {
  if (!selectedProvince.value || !selectedCity.value) return []
  const province = regionData.find(p => p.value === selectedProvince.value)
  const city = province?.children?.find(c => c.value === selectedCity.value)
  return city?.children?.map(district => ({
    value: district.value,
    label: district.label
  })) || []
})

// 处理省份变化
const handleProvinceChange = (value) => {
  selectedCity.value = ''
  selectedDistrict.value = ''
  updateValue()
}

// 处理城市变化
const handleCityChange = (value) => {
  selectedDistrict.value = ''
  updateValue()
}

// 处理区县变化
const handleDistrictChange = (value) => {
  updateValue()
}

// 更新值
const updateValue = () => {
  const provinceName = selectedProvince.value ? codeToText[selectedProvince.value] : ''
  const cityName = selectedCity.value ? codeToText[selectedCity.value] : ''
  const districtName = selectedDistrict.value ? codeToText[selectedDistrict.value] : ''

  const value = {
    province: provinceName,
    provinceCode: selectedProvince.value,
    city: cityName,
    cityCode: selectedCity.value,
    district: districtName,
    districtCode: selectedDistrict.value
  }

  emit('update:modelValue', value)
  emit('change', value)
}

// 监听外部值变化
watch(() => props.modelValue, (newVal) => {
  if (newVal) {
    selectedProvince.value = newVal.provinceCode || ''
    selectedCity.value = newVal.cityCode || ''
    selectedDistrict.value = newVal.districtCode || ''
  }
}, { immediate: true, deep: true })
</script>

<style scoped>
.china-region-select {
  width: 100%;
}
</style>
