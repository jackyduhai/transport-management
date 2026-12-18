# 国家标准行政区划编码使用规范

## 1. 概述

### 1.1 目的
本文档旨在统一系统中行政区划编码的使用标准，确保数据一致性、准确性和可维护性。

### 1.2 适用范围
- 运费规则配置
- 发货单地址管理
- 客户地址管理
- 所有涉及区域选择的业务模块

### 1.3 编码标准
统一使用《中华人民共和国行政区划代码》国家标准 (GB/T2260)
- **编码格式**：6位数字
- **数据来源**：`element-china-area-data` 库

## 2. 编码结构

### 2.1 编码层级
```
370000  - 山东省（省级，后4位为0000）
370100  - 济南市（市级，后2位为00）
370102  - 历下区（区县级，6位完整编码）
```

### 2.2 编码规则
| 级别 | 编码格式 | 示例 | 说明 |
|------|----------|------|------|
| 省级 | XX0000 | 370000 | 山东省 |
| 市级 | XXXX00 | 370100 | 济南市 |
| 区县级 | XXXXXX | 370102 | 历下区 |

## 3. 数据存储规范

### 3.1 数据库字段命名
```php
// 发货单地址表
province_code      // 省级编码
province_name      // 省级名称（可选，建议通过编码实时查询）
city_code          // 市级编码
city_name          // 市级名称（可选）
district_code      // 区县级编码
district_name      // 区县级名称（可选）
```

### 3.2 运费规则存储
```javascript
// 推荐格式 - 只存储编码
{
  region_configs: [
    {
      region_codes: ['370100', '370200'],  // 只存储编码数组
      // region_names 字段已废弃，不再存储
      pricing_type: 'tiered',
      // ...
    }
  ]
}
```

### 3.3 禁止的存储方式
```javascript
// ❌ 不推荐 - 同时存储编码和名称
{
  region_codes: ['370100'],
  region_names: ['济南市']  // 冗余数据，容易不一致
}

// ❌ 不推荐 - 只存储名称
{
  region_names: ['济南市']  // 无法精确匹配
}
```

## 4. 编码使用规范

### 4.1 前端使用规范

#### 4.1.1 导入工具模块
```javascript
import {
  isValidRegionCode,
  getRegionNameByCode,
  getRegionCodeByName,
  isRegionCodeMatch,
  isRegionCodeMatchAny,
  getFullRegionName
} from '@/utils/regionCodeUtils.js'
```

#### 4.1.2 编码验证
```javascript
// 验证编码格式
if (!isValidRegionCode(code)) {
  console.error('无效的区域编码:', code)
}
```

#### 4.1.3 编码查询
```javascript
// 编码转名称
const name = getRegionNameByCode('370100')  // '济南市'

// 名称转编码
const code = getRegionCodeByName('济南市')  // '370100'

// 获取完整路径
const path = getRegionPath('370102')
// { province: {code: '370000', name: '山东省'}, city: {...}, district: {...} }
```

#### 4.1.4 编码匹配
```javascript
// 检查是否匹配（支持级别匹配）
isRegionCodeMatch('370000', '370102')  // true，省级编码匹配该省下的所有区
isRegionCodeMatch('370100', '370102')  // true，市级编码匹配该市下的所有区
isRegionCodeMatch('370102', '370102')  // true，完全匹配

// 批量匹配
isRegionCodeMatchAny(['370100', '370200'], '370102')  // true
```

### 4.2 后端使用规范

#### 4.2.1 数据验证
```php
// 验证编码格式
if (!preg_match('/^\d{6}$/', $regionCode)) {
    throw new ValidationException('无效的区域编码格式');
}
```

#### 4.2.2 数据查询
```php
// 通过编码获取名称
$regionName = Region::getNameByCode($regionCode);

// 通过名称获取编码
$regionCode = Region::getCodeByName($regionName);
```

## 5. 业务场景规范

### 5.1 运费规则配置
1. **配置页面**：使用级联选择器选择省-市-区县
2. **数据存储**：只存储选中的编码数组
3. **规则匹配**：使用 `isRegionCodeMatchAny()` 进行匹配

### 5.2 发货单地址
1. **地址选择**：使用标准省市区选择组件
2. **数据存储**：存储 `province_code`, `city_code`, `district_code`
3. **地址显示**：通过编码实时查询名称显示

### 5.3 运费计算
1. **匹配逻辑**：只使用编码匹配，不使用名称
2. **级别匹配**：支持省级匹配该省所有市、市级匹配该市所有区
3. **优先顺序**：精确匹配 > 市级匹配 > 省级匹配

## 6. 数据迁移规范

### 6.1 迁移时机
- 系统升级时
- 发现数据不一致时
- 新增业务模块时

### 6.2 迁移步骤
1. **备份数据**：迁移前备份所有相关数据
2. **执行迁移**：使用 `migrateRulesData()` 函数
3. **验证数据**：检查迁移后的数据完整性
4. **清理数据**：删除废弃的 `region_names` 字段

### 6.3 迁移代码示例
```javascript
import { migrateRulesData } from '@/utils/regionCodeUtils.js'

// 读取现有规则
const oldRules = JSON.parse(localStorage.getItem('freightRules_v4'))

// 执行迁移
const newRules = migrateRulesData(oldRules)

// 保存迁移后的数据
localStorage.setItem('freightRules_v4', JSON.stringify(newRules))
```

## 7. 常见问题处理

### 7.1 编码找不到对应的名称
**原因**：使用了非标准编码或编码已变更
**处理**：
1. 检查编码格式是否正确
2. 查询国家统计局最新编码表
3. 更新 `element-china-area-data` 库

### 7.2 同名地区匹配错误
**原因**：不同城市下有同名的区县（如"铁西区"）
**处理**：
1. 使用完整6位编码存储
2. 不使用名称进行匹配
3. 显示时使用完整路径（省+市+区）

### 7.3 历史数据编码不一致
**原因**：早期数据使用不同编码标准
**处理**：
1. 建立编码映射表
2. 批量转换历史数据
3. 统一使用新编码标准

## 8. 编码维护

### 8.1 定期更新
- 关注国家统计局编码更新
- 及时更新 `element-china-area-data` 库
- 检查并修复数据不一致

### 8.2 数据监控
- 监控编码匹配失败的情况
- 定期检查数据完整性
- 建立编码使用统计

## 9. 附录

### 9.1 常用编码示例
| 编码 | 名称 | 级别 |
|------|------|------|
| 110000 | 北京市 | 省级 |
| 310000 | 上海市 | 省级 |
| 370000 | 山东省 | 省级 |
| 370100 | 济南市 | 市级 |
| 370200 | 青岛市 | 市级 |
| 370102 | 历下区 | 区县级 |

### 9.2 相关文件
- `frontend/src/utils/regionCodeUtils.js` - 编码工具模块
- `backend/data/regions.php` - 后端区域数据
- `frontend/src/components/RegionSelector.vue` - 区域选择组件

### 9.3 参考文档
- [国家统计局行政区划代码](https://www.stats.gov.cn/)
- [GB/T 2260-2007 中华人民共和国行政区划代码](http://www.gb688.cn/)
- [element-china-area-data 文档](https://github.com/Plortinus/element-china-area-data)

---

**文档版本**：v1.0  
**最后更新**：2026-03-21  
**维护人员**：技术团队
