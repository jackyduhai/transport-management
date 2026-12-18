import { ref, computed } from 'vue'
import { ElMessage } from 'element-plus'
import { useEventBus, VEHICLE_EVENTS } from './useEventBus.js'
import { getVehicleTypes as apiGetVehicleTypes, createVehicleType as apiCreateVehicleType, updateVehicleType as apiUpdateVehicleType, deleteVehicleType as apiDeleteVehicleType } from '@/api/vehicleTypes'

// 全局车型缓存
const vehicleCache = ref([])
const cacheInitialized = ref(false)

// 从 localStorage 获取车型数据
export const getVehicleTypesFromStorage = () => {
  const stored = localStorage.getItem('vehicleTypes')
  if (stored) {
    return JSON.parse(stored)
  }
  const defaultVehicleTypes = [
    { id: 1, name: '常温车', code: 'VT_001', description: '普通常温运输车辆', sort_order: 1, is_active: true, created_at: new Date().toISOString() },
    { id: 2, name: '冷藏车', code: 'VT_002', description: '冷链运输专用车辆', sort_order: 2, is_active: true, created_at: new Date().toISOString() },
    { id: 3, name: '4.2米厢式货车', code: 'VT_003', description: '4.2米厢式货车', sort_order: 3, is_active: true, created_at: new Date().toISOString() },
    { id: 4, name: '6.8米厢式货车', code: 'VT_004', description: '6.8米厢式货车', sort_order: 4, is_active: true, created_at: new Date().toISOString() },
    { id: 5, name: '9.6米厢式货车', code: 'VT_005', description: '9.6米厢式货车', sort_order: 5, is_active: true, created_at: new Date().toISOString() },
    { id: 6, name: '13米平板', code: 'VT_006', description: '13米平板货车', sort_order: 6, is_active: true, created_at: new Date().toISOString() },
    { id: 7, name: '17.5米平板', code: 'VT_007', description: '17.5米平板货车', sort_order: 7, is_active: true, created_at: new Date().toISOString() },
    { id: 8, name: '冷链车', code: 'VT_008', description: '冷链运输专用车辆', sort_order: 8, is_active: true, created_at: new Date().toISOString() },
    { id: 9, name: '包车', code: 'VT_009', description: '包车运输', sort_order: 9, is_active: true, created_at: new Date().toISOString() }
  ]
  localStorage.setItem('vehicleTypes', JSON.stringify(defaultVehicleTypes))
  return defaultVehicleTypes
}

// 保存车型数据到 localStorage
const saveVehicleTypesToStorage = (data) => {
  localStorage.setItem('vehicleTypes', JSON.stringify(data))
}

// 旧版整数 ID → 车型名称映射（兼容旧规则中的数据）
const LEGACY_ID_TO_NAME = {
  1: '常温车',
  2: '冷藏车',
  3: '4.2米厢式货车',
  4: '6.8米厢式货车',
  5: '9.6米厢式货车',
  6: '13米平板',
  7: '17.5米平板',
  8: '冷链车',
  9: '包车'
}

// 获取车型名称（按序查找：缓存 → localStorage → 旧版 ID 名称查找）
export const getVehicleTypeNameById = (vehicleTypeId) => {
  if (!vehicleTypeId) return ''
  if (vehicleCache.value.length > 0) {
    const vehicle = vehicleCache.value.find(v => v.id === vehicleTypeId || v.id?.toString() === vehicleTypeId?.toString())
    if (vehicle) return vehicle.name
  }
  const vehicleTypes = getVehicleTypesFromStorage()
  const vehicle = vehicleTypes.find(v => v.id === vehicleTypeId || v.id?.toString() === vehicleTypeId?.toString())
  if (vehicle) return vehicle.name
  if (LEGACY_ID_TO_NAME[vehicleTypeId]) {
    const legacyName = LEGACY_ID_TO_NAME[vehicleTypeId]
    const apiMatch = vehicleCache.value.find(v => v.name === legacyName)
    return apiMatch?.name || legacyName
  }
  return ''
}

// 获取车型完整信息（按序查找：缓存 → localStorage → 旧版 ID 名称查找）
export const getVehicleTypeById = (vehicleTypeId) => {
  if (!vehicleTypeId) return null
  if (vehicleCache.value.length > 0) {
    const found = vehicleCache.value.find(v => v.id === vehicleTypeId || v.id?.toString() === vehicleTypeId?.toString())
    if (found) return found
  }
  const vehicleTypes = getVehicleTypesFromStorage()
  const found = vehicleTypes.find(v => v.id === vehicleTypeId || v.id?.toString() === vehicleTypeId?.toString())
  if (found) return found
  if (LEGACY_ID_TO_NAME[vehicleTypeId]) {
    const legacyName = LEGACY_ID_TO_NAME[vehicleTypeId]
    const apiMatch = vehicleCache.value.find(v => v.name === legacyName)
    return apiMatch || null
  }
  return null
}

// 车型管理组合式函数
export function useVehicleTypes() {
  const loading = ref(false)
  const { emit } = useEventBus()

  // 初始化缓存
  const initCache = () => {
    if (!cacheInitialized.value) {
      vehicleCache.value = getVehicleTypesFromStorage()
      cacheInitialized.value = true
    }
  }

  // 获取车型列表（优先从后端 API 加载，失败回退到 localStorage）
  const fetchVehicleTypes = async () => {
    loading.value = true
    try {
      try {
        const res = await apiGetVehicleTypes()
        if (res.success) {
          vehicleCache.value = Array.isArray(res.data) ? res.data : []
          cacheInitialized.value = true
          console.log('从后端 API 加载车型:', vehicleCache.value.length, '条')
          return vehicleCache.value
        }
      } catch (apiError) {
        console.warn('后端车型列表获取失败，回退到 localStorage:', apiError.message)
      }
      vehicleCache.value = getVehicleTypesFromStorage()
      vehicleCache.value.sort((a, b) => (a.sort_order ?? Infinity) - (b.sort_order ?? Infinity))
      cacheInitialized.value = true
      console.log('从 localStorage 加载车型:', vehicleCache.value.length, '条')
      return vehicleCache.value
    } finally {
      loading.value = false
    }
  }

  // 添加车型
  const addVehicleType = async (data) => {
    try {
      const submitData = { ...data, code: data.code || 'VT_' + Date.now() }
      try {
        const res = await apiCreateVehicleType(submitData)
        if (res.success) {
          vehicleCache.value = [...(await fetchVehicleTypes())]
          emit(VEHICLE_EVENTS.TYPE_ADDED, res.data)
          ElMessage.success('车型创建成功')
          return res.data
        }
        ElMessage.error(res.message || '添加失败')
        return false
      } catch (apiError) {
        if (apiError.response?.data?.message) {
          ElMessage.error(apiError.response.data.message)
          return false
        }
        console.warn('后端添加车型失败（网络错误），使用本地存储:', apiError.message)
        const vehicleTypes = getVehicleTypesFromStorage()
        const maxId = vehicleTypes.length > 0 ? Math.max(...vehicleTypes.map(v => v.id)) : 0
        const newVehicle = { id: maxId + 1, ...submitData, created_at: new Date().toISOString() }
        vehicleTypes.push(newVehicle)
        saveVehicleTypesToStorage(vehicleTypes)
        vehicleCache.value = [...vehicleTypes]
        emit(VEHICLE_EVENTS.TYPE_ADDED, newVehicle)
        ElMessage.success('车型创建成功')
        return newVehicle
      }
    } catch (error) {
      console.error('添加车型失败:', error)
      ElMessage.error('添加失败')
      throw error
    }
  }

  // 更新车型
  const updateVehicleType = async (id, data) => {
    try {
      const oldVehicle = vehicleCache.value.find(v => v.id?.toString() === id?.toString()) || getVehicleTypesFromStorage().find(v => v.id?.toString() === id?.toString())
      if (!oldVehicle) throw new Error('车型不存在')
      
      try {
        const res = await apiUpdateVehicleType(id, data)
        if (res.success) {
          vehicleCache.value = [...(await fetchVehicleTypes())]
          if (oldVehicle && oldVehicle.name !== data.name) {
            emit(VEHICLE_EVENTS.NAME_CHANGED, { id, oldName: oldVehicle.name, newName: data.name, vehicle: res.data })
          }
          emit(VEHICLE_EVENTS.TYPE_UPDATED, res.data)
          ElMessage.success('车型更新成功')
          return res.data
        }
        ElMessage.error(res.message || '更新失败')
        return false
      } catch (apiError) {
        if (apiError.response?.data?.message) {
          ElMessage.error(apiError.response.data.message)
          return false
        }
        console.warn('后端更新车型失败（网络错误），使用本地存储:', apiError.message)
        const vehicleTypes = getVehicleTypesFromStorage()
        const index = vehicleTypes.findIndex(v => v.id?.toString() === id?.toString())
        if (index === -1) {
          ElMessage.error('后端更新失败，请检查网络连接')
          return false
        }
        const updatedVehicle = { ...vehicleTypes[index], ...data }
        vehicleTypes[index] = updatedVehicle
        saveVehicleTypesToStorage(vehicleTypes)
        vehicleCache.value = [...vehicleTypes]
        if (oldVehicle && oldVehicle.name !== data.name) {
          emit(VEHICLE_EVENTS.NAME_CHANGED, { id, oldName: oldVehicle.name, newName: data.name, vehicle: updatedVehicle })
        }
        emit(VEHICLE_EVENTS.TYPE_UPDATED, updatedVehicle)
        ElMessage.success('车型更新成功')
        return updatedVehicle
      }
    } catch (error) {
      console.error('更新车型失败:', error)
      ElMessage.error('更新失败')
      throw error
    }
  }

  // 删除车型
  const deleteVehicleType = async (id) => {
    try {
      const vehicle = vehicleCache.value.find(v => v.id?.toString() === id?.toString()) || getVehicleTypesFromStorage().find(v => v.id?.toString() === id?.toString())
      if (!vehicle) throw new Error('车型不存在')
      
      try {
        const res = await apiDeleteVehicleType(id)
        if (res.success) {
          vehicleCache.value = [...(await fetchVehicleTypes())]
          emit(VEHICLE_EVENTS.TYPE_DELETED, { id, vehicle })
          ElMessage.success('删除成功')
          return true
        }
        ElMessage.error(res.message || '删除失败')
        return false
      } catch (apiError) {
        if (apiError.response?.data?.message) {
          if (apiError.response.status === 404) {
            const vehicleTypes = getVehicleTypesFromStorage()
            const newList = vehicleTypes.filter(v => v.id?.toString() !== id?.toString())
            if (newList.length < vehicleTypes.length) {
              saveVehicleTypesToStorage(newList)
              vehicleCache.value = [...newList]
              emit(VEHICLE_EVENTS.TYPE_DELETED, { id, vehicle })
              ElMessage.success('删除成功')
              return true
            }
          }
          ElMessage.error(apiError.response.data.message)
          return false
        }
        console.warn('后端删除车型失败（网络错误），回退到本地存储:', apiError.message)
        const vehicleTypes = getVehicleTypesFromStorage()
        const newList = vehicleTypes.filter(v => v.id?.toString() !== id?.toString())
        if (newList.length === vehicleTypes.length) {
          ElMessage.error('后端删除失败，请检查网络连接')
          return false
        }
        saveVehicleTypesToStorage(newList)
        vehicleCache.value = [...newList]
        emit(VEHICLE_EVENTS.TYPE_DELETED, { id, vehicle })
        ElMessage.success('删除成功')
        return true
      }
    } catch (error) {
      console.error('删除车型失败:', error)
      ElMessage.error('删除失败')
      throw error
    }
  }

  // 根据ID获取车型名称（响应式）
  const getVehicleName = (vehicleTypeId) => {
    initCache()
    const vehicle = vehicleCache.value.find(v => v.id === vehicleTypeId || v.id?.toString() === vehicleTypeId?.toString())
    return vehicle?.name || ''
  }

  // 计算属性：启用的车型列表
  const activeVehicleTypes = computed(() => {
    initCache()
    return vehicleCache.value.filter(v => v.is_active !== false)
  })

  // 计算属性：所有车型列表
  const allVehicleTypes = computed(() => {
    initCache()
    return vehicleCache.value
  })

  return {
    loading,
    vehicleTypes: allVehicleTypes,
    activeVehicleTypes,
    fetchVehicleTypes,
    addVehicleType,
    updateVehicleType,
    deleteVehicleType,
    getVehicleName,
    getVehicleTypeById,
    getVehicleTypeNameById
  }
}

export default useVehicleTypes
