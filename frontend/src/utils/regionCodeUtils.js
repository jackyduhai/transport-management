/**
 * 国家标准行政区划编码工具模块
 * 统一使用《中华人民共和国行政区划代码》国家标准 (GB/T2260)
 * 编码格式：6位数字
 * - 前2位：省级编码
 * - 前4位：市级编码
 * - 6位：区县级编码
 */

import { regionData } from 'element-china-area-data'

// ==================== 数据构建 ====================

/**
 * 构建区域编码映射表
 * 提供编码到名称、名称到编码的快速查询
 */
const buildRegionMaps = () => {
  const codeToNameMap = new Map()
  const nameToCodeMap = new Map()
  const provinceMap = new Map()
  const cityMap = new Map()
  const districtMap = new Map()

  regionData.forEach(province => {
    // 省份
    codeToNameMap.set(province.value, province.label)
    nameToCodeMap.set(province.label, province.value)
    provinceMap.set(province.value, {
      code: province.value,
      name: province.label,
      cities: new Map()
    })

    province.children?.forEach(city => {
      // 城市
      codeToNameMap.set(city.value, city.label)
      nameToCodeMap.set(city.label, city.value)
      cityMap.set(city.value, {
        code: city.value,
        name: city.label,
        provinceCode: province.value,
        districts: new Map()
      })
      provinceMap.get(province.value).cities.set(city.value, cityMap.get(city.value))

      city.children?.forEach(district => {
        // 区县
        codeToNameMap.set(district.value, district.label)
        
        // 处理重复名称（如"铁西区"在多个城市都有）
        const existingCode = nameToCodeMap.get(district.label)
        if (existingCode) {
          // 如果已存在，转换为数组存储所有编码
          if (Array.isArray(existingCode)) {
            existingCode.push(district.value)
          } else {
            nameToCodeMap.set(district.label, [existingCode, district.value])
          }
        } else {
          nameToCodeMap.set(district.label, district.value)
        }
        
        districtMap.set(district.value, {
          code: district.value,
          name: district.label,
          cityCode: city.value,
          provinceCode: province.value
        })
        cityMap.get(city.value).districts.set(district.value, districtMap.get(district.value))
      })
    })
  })

  return {
    codeToNameMap,
    nameToCodeMap,
    provinceMap,
    cityMap,
    districtMap
  }
}

// 初始化映射表
const regionMaps = buildRegionMaps()

// ==================== 编码验证 ====================

/**
 * 验证编码格式是否正确
 * @param {string} code - 区域编码
 * @returns {boolean} 是否为有效的6位数字编码
 */
export const isValidRegionCode = (code) => {
  if (!code || typeof code !== 'string') return false
  return /^\d{6}$/.test(code)
}

/**
 * 获取编码级别
 * @param {string} code - 区域编码
 * @returns {string} 'province' | 'city' | 'district' | 'invalid'
 */
export const getRegionLevel = (code) => {
  if (!isValidRegionCode(code)) return 'invalid'
  
  // 省级：后4位为0000（如370000）
  if (code.endsWith('0000')) return 'province'
  
  // 市级：后2位为00（如370100）
  if (code.endsWith('00')) return 'city'
  
  // 区县级：6位完整编码（如370102）
  return 'district'
}

// ==================== 编码查询 ====================

/**
 * 根据编码获取区域名称
 * @param {string} code - 区域编码
 * @returns {string|null} 区域名称，未找到返回null
 */
export const getRegionNameByCode = (code) => {
  if (!isValidRegionCode(code)) return null
  return regionMaps.codeToNameMap.get(code) || null
}

/**
 * 标准化区域名称
 * 移除常见行政后缀，如"北京市"->"北京"，"内蒙古自治区"->"内蒙古"
 * @param {string} name - 区域名称
 * @returns {string} 标准化后的名称
 */
const normalizeRegionName = (name) => {
  if (!name || typeof name !== 'string') return ''
  return name.replace(/\s+/g, '').trim()
}

/**
 * 根据名称查找区域编码（支持后缀模糊匹配）
 * @param {string} name - 区域名称
 * @param {string[]} suffixes - 需要尝试去除的后缀列表
 * @returns {string|null} 区域编码
 */
const findCodeByNameWithSuffixes = (name, suffixes) => {
  if (!name) return null

  // 直接匹配
  let code = regionMaps.nameToCodeMap.get(name)
  if (code) {
    return Array.isArray(code) ? code[0] : code
  }

  // 去除后缀匹配
  for (const suffix of suffixes) {
    if (name.endsWith(suffix) && name.length > suffix.length) {
      const withoutSuffix = name.slice(0, -suffix.length)
      code = regionMaps.nameToCodeMap.get(withoutSuffix)
      if (code) {
        return Array.isArray(code) ? code[0] : code
      }
    }
  }

  return null
}

/**
 * 根据名称获取区域编码
 * @param {string} name - 区域名称
 * @returns {string|null} 区域编码，未找到返回null
 */
export const getRegionCodeByName = (name) => {
  if (!name || typeof name !== 'string') return null

  const normalizedName = normalizeRegionName(name)

  // 省份：支持"北京市"->"北京"，"内蒙古自治区"->"内蒙古"
  const provinceCode = findCodeByNameWithSuffixes(normalizedName, ['特别行政区', '自治区', '省', '市'])
  if (provinceCode && provinceCode.endsWith('0000')) {
    return provinceCode
  }

  // 城市：支持"北京市"->"北京"（市级）
  const cityCode = findCodeByNameWithSuffixes(normalizedName, ['地区', '盟', '州', '市'])
  if (cityCode && cityCode.endsWith('00') && !cityCode.endsWith('0000')) {
    return cityCode
  }

  // 区县：支持"门头沟区"->"门头沟区"，"密云县"->"密云"
  const districtCode = findCodeByNameWithSuffixes(normalizedName, ['区', '县', '市'])
  if (districtCode) {
    return districtCode
  }

  // 最后尝试任意级别匹配
  return findCodeByNameWithSuffixes(normalizedName, ['特别行政区', '自治区', '省', '地区', '盟', '州', '市', '区', '县'])
}

/**
 * 根据名称获取所有可能的区域编码（处理重复名称）
 * @param {string} name - 区域名称
 * @returns {string[]} 区域编码数组，未找到返回空数组
 */
export const getRegionCodesByName = (name) => {
  if (!name || typeof name !== 'string') return []
  const code = regionMaps.nameToCodeMap.get(normalizeRegionName(name))
  if (Array.isArray(code)) {
    return code
  }
  return code ? [code] : []
}

/**
 * 获取完整区域路径
 * @param {string} code - 区域编码（任意级别）
 * @returns {Object} { province: {code, name}, city: {code, name}, district: {code, name} }
 */
export const getRegionPath = (code) => {
  if (!isValidRegionCode(code)) return null
  
  const level = getRegionLevel(code)
  const result = {
    province: null,
    city: null,
    district: null
  }
  
  if (level === 'province') {
    const province = regionMaps.provinceMap.get(code)
    if (province) {
      result.province = { code: province.code, name: province.name }
    }
  } else if (level === 'city') {
    const city = regionMaps.cityMap.get(code)
    if (city) {
      result.city = { code: city.code, name: city.name }
      const province = regionMaps.provinceMap.get(city.provinceCode)
      if (province) {
        result.province = { code: province.code, name: province.name }
      }
    }
  } else if (level === 'district') {
    const district = regionMaps.districtMap.get(code)
    if (district) {
      result.district = { code: district.code, name: district.name }
      const city = regionMaps.cityMap.get(district.cityCode)
      if (city) {
        result.city = { code: city.code, name: city.name }
        const province = regionMaps.provinceMap.get(city.provinceCode)
        if (province) {
          result.province = { code: province.code, name: province.name }
        }
      }
    }
  }
  
  return result
}

/**
 * 获取区域完整名称（省+市+区）
 * @param {string} code - 区域编码
 * @param {string} separator - 分隔符，默认''
 * @returns {string} 完整区域名称
 */
export const getFullRegionName = (code, separator = '') => {
  const path = getRegionPath(code)
  if (!path) return ''
  
  const names = []
  if (path.province) names.push(path.province.name)
  if (path.city) names.push(path.city.name)
  if (path.district) names.push(path.district.name)
  
  return names.join(separator)
}

// ==================== 编码匹配 ====================

/**
 * 检查编码是否匹配（支持级别匹配）
 * 支持双向匹配：
 * 1. 上级编码可以匹配下级编码（省→市→区）
 * 2. 下级编码可以向上匹配上级规则（区→市→省）
 * @param {string} targetCode - 目标编码（如运费规则中的编码）
 * @param {string} matchCode - 待匹配编码（如发货单地址编码）
 * @returns {boolean} 是否匹配
 */
export const isRegionCodeMatch = (targetCode, matchCode) => {
  if (!isValidRegionCode(targetCode) || !isValidRegionCode(matchCode)) return false
  
  // 完全匹配
  if (targetCode === matchCode) return true
  
  const targetLevel = getRegionLevel(targetCode)
  const matchLevel = getRegionLevel(matchCode)
  
  // 情况1: 规则编码是上级，待匹配编码是下级
  // 省级编码可以匹配该省下的所有市和区
  if (targetLevel === 'province') {
    return matchCode.startsWith(targetCode.substring(0, 2))
  }
  
  // 市级编码可以匹配该市下的所有区
  if (targetLevel === 'city') {
    return matchCode.startsWith(targetCode.substring(0, 4))
  }
  
  // 情况2: 规则编码是下级，待匹配编码是上级（或同级）
  // 此时需要将待匹配编码向上级转换后再匹配
  // 例如：规则编码是东城区(110101)，待匹配编码是北京市(110000)，应该匹配
  // 例如：规则编码是东城区(110101)，待匹配编码是门头沟区(110109)，它们同属北京市，应该匹配
  
  // 获取待匹配编码的上级编码
  const matchProvinceCode = matchCode.substring(0, 2) + '0000'
  const matchCityCode = matchCode.substring(0, 4) + '00'
  
  // 获取规则编码的上级编码
  const targetProvinceCode = targetCode.substring(0, 2) + '0000'
  const targetCityCode = targetCode.substring(0, 4) + '00'
  
  // 如果两者同属一个省份，则匹配
  if (matchProvinceCode === targetProvinceCode) {
    return true
  }
  
  // 如果两者同属一个城市，则匹配
  if (matchCityCode === targetCityCode) {
    return true
  }
  
  return false
}

/**
 * 批量检查编码是否匹配任一规则编码
 * @param {string[]} ruleCodes - 规则编码数组
 * @param {string|string[]} matchCodes - 待匹配编码或编码数组
 * @returns {boolean} 是否匹配任一规则
 */
export const isRegionCodeMatchAny = (ruleCodes, matchCodes) => {
  if (!Array.isArray(ruleCodes) || !matchCodes) return false
  
  // 统一转换为数组
  const codesToMatch = Array.isArray(matchCodes) ? matchCodes : [matchCodes]
  if (codesToMatch.length === 0) return false
  
  // 检查任一待匹配编码是否匹配任一规则编码
  return codesToMatch.some(matchCode => 
    ruleCodes.some(ruleCode => isRegionCodeMatch(ruleCode, matchCode))
  )
}

// ==================== 编码转换 ====================

/**
 * 将名称转换为编码（支持批量）
 * @param {string|string[]} names - 区域名称或名称数组
 * @returns {string[]} 编码数组
 */
export const convertNamesToCodes = (names) => {
  if (!names) return []
  const nameArray = Array.isArray(names) ? names : [names]
  
  return nameArray
    .map(name => getRegionCodeByName(name))
    .filter(code => code !== null)
}

/**
 * 将编码转换为名称（支持批量）
 * @param {string|string[]} codes - 区域编码或编码数组
 * @returns {string[]} 名称数组
 */
export const convertCodesToNames = (codes) => {
  if (!codes) return []
  const codeArray = Array.isArray(codes) ? codes : [codes]
  
  return codeArray
    .map(code => getRegionNameByCode(code))
    .filter(name => name !== null)
}

// ==================== 数据迁移辅助 ====================

/**
 * 迁移旧数据：将包含名称和编码的数据转换为只包含编码
 * @param {Object} oldData - 旧数据对象，包含region_codes和region_names
 * @returns {Object} 新数据对象，只包含region_codes
 */
export const migrateRegionData = (oldData) => {
  if (!oldData) return null
  
  const newData = { ...oldData }
  
  // 如果已有region_codes，直接使用
  if (oldData.region_codes && Array.isArray(oldData.region_codes) && oldData.region_codes.length > 0) {
    // 验证并清理编码
    newData.region_codes = oldData.region_codes.filter(isValidRegionCode)
  } 
  // 如果没有region_codes但有region_names，将名称转换为编码
  else if (oldData.region_names && Array.isArray(oldData.region_names)) {
    newData.region_codes = convertNamesToCodes(oldData.region_names)
  }
  
  // 删除region_names字段
  delete newData.region_names
  
  return newData
}

/**
 * 批量迁移规则数据
 * @param {Object[]} rules - 规则数组
 * @returns {Object[]} 迁移后的规则数组
 */
export const migrateRulesData = (rules) => {
  if (!Array.isArray(rules)) return []
  
  return rules.map(rule => {
    const newRule = { ...rule }
    
    // 迁移区域配置
    if (rule.region_configs && Array.isArray(rule.region_configs)) {
      newRule.region_configs = rule.region_configs.map(config => migrateRegionData(config))
    }
    
    return newRule
  })
}

// ==================== 地址解析 ====================

/**
 * 从完整地址字符串中解析省、市、区信息
 * @param {string} address - 完整地址字符串（如"北京市辖区门头沟区经济技术开发区博兴路8号"）
 * @returns {Object} { province: {code, name}, city: {code, name}, district: {code, name}, detail_address: string }
 */
export const parseAddress = (address) => {
  if (!address || typeof address !== 'string') {
    return { province: null, city: null, district: null, detail_address: '' }
  }

  const cleanedAddress = address.trim()
  
  // 结果对象
  let result = {
    province: null,
    city: null,
    district: null,
    detail_address: cleanedAddress
  }

  // 遍历省份数据进行匹配
  for (const province of regionData) {
    const provinceName = province.label
    
    // 检查地址是否包含省份名称
    // 特殊处理：内蒙古自治区、广西壮族自治区、西藏自治区等
    // 以及北京市、上海市、天津市、重庆市等直辖市
    if (cleanedAddress.includes(provinceName)) {
      // 找到省份，移除省份名称后继续匹配城市
      let remainingAddress = cleanedAddress.replace(provinceName, '').trim()
      
      result.province = { code: province.value, name: provinceName }
      
      // 对于直辖市，可能有"市辖区"或"市"字样需要处理
      // 例如："北京市辖区门头沟区..." -> "门头沟区..."
      //       "北京市门头沟区..." -> "门头沟区..."
      const directCities = ['北京', '上海', '天津', '重庆']
      if (directCities.includes(provinceName)) {
        // 移除"市"或"市辖区"前缀
        if (remainingAddress.startsWith('市')) {
          remainingAddress = remainingAddress.substring(1).trim()
        }
        if (remainingAddress.startsWith('辖区')) {
          remainingAddress = remainingAddress.substring(2).trim()
        }
      }
      
      // 尝试匹配城市
      let matchedCity = null
      for (const city of (province.children || [])) {
        const cityName = city.label
        
        // 检查剩余地址是否包含城市名称
        if (remainingAddress.includes(cityName)) {
          matchedCity = city
          result.city = { code: city.value, name: cityName }
          
          // 移除城市名称后继续匹配区县
          let remainingForDistrict = remainingAddress.replace(cityName, '').trim()
          
          // 尝试匹配区县
          for (const district of (city.children || [])) {
            const districtName = district.label
            
            // 检查剩余地址是否包含区县名称
            if (remainingForDistrict.includes(districtName)) {
              result.district = { code: district.value, name: districtName }
              
              // 提取详细地址（区县之后的部分）
              const detailStartIndex = remainingForDistrict.indexOf(districtName) + districtName.length
              result.detail_address = remainingForDistrict.substring(detailStartIndex).trim()
              
              return result
            }
          }
          
          // 没找到区县，剩余部分作为详细地址
          result.detail_address = remainingForDistrict
          return result
        }
      }
      
      // 对于直辖市，如果没有匹配到城市（因为地址中可能是"市辖区"格式），
      // 直接使用第一个城市（如"北京市"）作为城市，然后继续匹配区县
      if (directCities.includes(provinceName) && !matchedCity && province.children?.length > 0) {
        const firstCity = province.children[0]
        result.city = { code: firstCity.value, name: firstCity.label }
        
        // 在第一个城市下匹配区县
        for (const district of (firstCity.children || [])) {
          const districtName = district.label
          
          if (remainingAddress.includes(districtName)) {
            result.district = { code: district.value, name: districtName }
            
            const detailStartIndex = remainingAddress.indexOf(districtName) + districtName.length
            result.detail_address = remainingAddress.substring(detailStartIndex).trim()
            
            return result
          }
        }
        
        // 没找到区县，剩余部分作为详细地址
        result.detail_address = remainingAddress
        return result
      }
      
      // 没找到城市，剩余部分作为详细地址
      result.detail_address = remainingAddress
      return result
    }
  }

  // 如果没匹配到省份，尝试用已知的省市区名称进行模糊匹配
  // 先尝试匹配区县（因为区县名称是唯一的）
  for (const province of regionData) {
    for (const city of (province.children || [])) {
      for (const district of (city.children || [])) {
        if (cleanedAddress.includes(district.label)) {
          result.province = { code: province.value, name: province.label }
          result.city = { code: city.value, name: city.label }
          result.district = { code: district.value, name: district.label }
          
          // 提取详细地址
          const matchIndex = cleanedAddress.indexOf(district.label) + district.label.length
          result.detail_address = cleanedAddress.substring(matchIndex).trim()
          
          return result
        }
      }
    }
  }

  // 尝试匹配城市
  for (const province of regionData) {
    for (const city of (province.children || [])) {
      if (cleanedAddress.includes(city.label)) {
        result.province = { code: province.value, name: province.label }
        result.city = { code: city.value, name: city.label }
        
        const matchIndex = cleanedAddress.indexOf(city.label) + city.label.length
        result.detail_address = cleanedAddress.substring(matchIndex).trim()
        
        return result
      }
    }
  }

  return result
}

/**
 * 从地址中提取区域编码数组（用于运费计算）
 * @param {string} address - 完整地址字符串
 * @returns {string[]} 区域编码数组（按优先级排序）
 */
export const getRegionCodesFromAddress = (address) => {
  const parsed = parseAddress(address)
  const codes = []
  
  if (parsed.district?.code) {
    codes.push(parsed.district.code)
  }
  if (parsed.city?.code) {
    codes.push(parsed.city.code)
  }
  if (parsed.province?.code) {
    codes.push(parsed.province.code)
  }
  
  return codes
}

// ==================== 导出所有函数 ====================

export default {
  // 验证
  isValidRegionCode,
  getRegionLevel,
  
  // 查询
  getRegionNameByCode,
  getRegionCodeByName,
  getRegionCodesByName,
  getRegionPath,
  getFullRegionName,
  
  // 匹配
  isRegionCodeMatch,
  isRegionCodeMatchAny,
  
  // 转换
  convertNamesToCodes,
  convertCodesToNames,
  
  // 解析
  parseAddress,
  getRegionCodesFromAddress,
  
  // 迁移
  migrateRegionData,
  migrateRulesData
}
