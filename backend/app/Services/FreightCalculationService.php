<?php

namespace App\Services;

use App\Models\FreightRule;
use App\Models\VehicleType;
use App\Models\OtherFeeRule;
use App\Models\Province;
use App\Models\City;
use App\Models\District;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * 运费计算服务 - PRD-003 版本
 * 
 * 核心功能：
 * 1. 区域 × 车型矩阵匹配
 * 2. 免运费产品处理（不计入计费重量）
 * 3. 单一计费规则（单价/固定价）
 * 4. 其他费用自动计算
 */
class FreightCalculationService
{
    /**
     * 计算运费（PRD-003 版本）
     *
     * @param array $data 发货单数据
     * @return array
     */
    public function calculate(array $data): array
    {
        $startTime = microtime(true);
        
        try {
            // 提取参数
            $province = $data['province'] ?? '';
            $city = $data['city'] ?? '';
            $district = $data['district'] ?? '';
            $vehicleTypeId = $data['vehicle_type_id'] ?? null;
            $items = $data['items'] ?? [];
            $otherFees = $data['other_fees'] ?? [];
            
            // 支持从前端传入规则配置（用于数据库不可用时）
            $frontendRules = $data['freight_rules'] ?? null;

            // 计算总重量和免运费产品重量
            $weightInfo = $this->calculateWeights($items);
            $totalWeight = $weightInfo['total_weight'];
            $freeFreightWeight = $weightInfo['free_freight_weight'];
            $chargeWeight = $weightInfo['charge_weight'];

            // 查找匹配的运费规则（仅使用服务端配置）
            $rule = $this->findMatchingRule($province, $city, $district, $vehicleTypeId);

            if (!$rule) {
                return [
                    'success' => false,
                    'message' => '未找到匹配的运费规则，请先配置该区域和车型的运费规则',
                    'debug' => [
                        'province' => $province,
                        'city' => $city,
                        'district' => $district,
                        'vehicle_type_id' => $vehicleTypeId,
                        'frontend_rules_received' => !empty($frontendRules),
                        'frontend_rules_count' => is_array($frontendRules) ? count($frontendRules) : 0,
                    ],
                ];
            }

            // 计算运费
            $freightAmount = $this->calculateFreightAmount($rule, $chargeWeight);

            // 计算其他费用
            $otherFeesResult = $this->calculateOtherFees($otherFees, $chargeWeight, count($items));

            // 计算总金额
            $totalAmount = $freightAmount + $otherFeesResult['total'];

            $duration = (microtime(true) - $startTime) * 1000;
            
            Log::info('Freight calculation completed', [
                'duration_ms' => round($duration, 2),
                'province' => $province,
                'city' => $city,
                'vehicle_type_id' => $vehicleTypeId,
                'charge_weight' => $chargeWeight,
                'freight_amount' => $freightAmount,
            ]);

            return [
                'success' => true,
                'data' => [
                    // 重量信息
                    'total_weight' => round($totalWeight, 3),
                    'free_freight_weight' => round($freeFreightWeight, 3),
                    'charge_weight' => round($chargeWeight, 3),
                    
                    // 运费信息
                    'freight_rule_id' => $rule->id,
                    'vehicle_type_name' => $rule->vehicleType->name ?? '未知车型',
                    'pricing_type' => $rule->pricing_type,
                    'unit_price' => $rule->pricing_type === 'unit_price' ? round($rule->price, 2) : null,
                    'fixed_price' => $rule->pricing_type === 'fixed_price' ? round($rule->price, 2) : null,
                    'freight_amount' => round($freightAmount, 2),
                    
                    // 其他费用
                    'other_fees' => $otherFeesResult['details'],
                    'other_fees_total' => round($otherFeesResult['total'], 2),
                    
                    // 合计
                    'total_amount' => round($totalAmount, 2),
                    
                    // 免运费产品明细
                    'free_freight_items' => $weightInfo['free_freight_items'],
                ],
            ];

        } catch (\Exception $e) {
            Log::error('Freight calculation failed: ' . $e->getMessage(), [
                'data' => $data,
                'trace' => $e->getTraceAsString(),
            ]);

            return [
                'success' => false,
                'message' => '运费计算失败：' . $e->getMessage(),
            ];
        }
    }

    /**
     * 计算重量信息（处理免运费产品）
     *
     * @param array $items 产品明细
     * @return array
     */
    protected function calculateWeights(array $items): array
    {
        $totalWeight = 0;
        $freeFreightWeight = 0;
        $freeFreightItems = [];

        foreach ($items as $item) {
            $itemWeight = (float) ($item['total_weight'] ?? 0);
            // 兜底：如果 total_weight 为 0，用 quantity（数量字段本身就是总重量），再回退 unit_weight × pieces
            if ($itemWeight == 0) {
                $unitWeight = (float) ($item['unit_weight'] ?? 0);
                $quantity = (int) ($item['quantity'] ?? 0);
                $pieces = (int) ($item['pieces'] ?? 0);
                $calcWeight = $quantity ?: ($unitWeight * $pieces);
                if ($calcWeight > 0) {
                    $itemWeight = $calcWeight;
                }
            }
            $totalWeight += $itemWeight;

            // 检查是否免运费
            if (!empty($item['is_free_freight'])) {
                $freeFreightWeight += $itemWeight;
                $freeFreightItems[] = [
                    'goods_name' => $item['goods_name'] ?? '',
                    'weight' => round($itemWeight, 3),
                ];
            }
        }

        // 计费重量 = 总重量 - 免运费产品重量
        $chargeWeight = max(0, $totalWeight - $freeFreightWeight);

        return [
            'total_weight' => $totalWeight,
            'free_freight_weight' => $freeFreightWeight,
            'charge_weight' => $chargeWeight,
            'free_freight_items' => $freeFreightItems,
        ];
    }

    /**
     * 查找匹配的运费规则
     * 
     * 匹配逻辑：
     * 1. 优先精确匹配（区/县级别）
     * 2. 其次市级匹配
     * 3. 再次省级匹配
     * 4. 支持中文名称自动转换为标准编码
     * 5. 支持区域编码向上级匹配（区县可匹配所属市/省规则）
     * 6. 最后使用默认规则
     *
     * @param string $province 省份（编码或名称）
     * @param string $city 城市（编码或名称）
     * @param string $district 区县（编码或名称）
     * @param string|null $vehicleTypeId 车型ID
     * @return FreightRule|null
     */
    protected function findMatchingRule(string $province, string $city, string $district, ?string $vehicleTypeId): ?FreightRule
    {
        // 标准化区域编码（支持中文名称和6位数字编码）
        $regionCodes = $this->normalizeRegionCodes($province, $city, $district);

        Log::info('Finding matching freight rule', [
            'raw_province' => $province,
            'raw_city' => $city,
            'raw_district' => $district,
            'vehicle_type_id' => $vehicleTypeId,
            'normalized_region_codes' => $regionCodes,
        ]);

        // 定义查找规则的内部函数，避免重复代码
        $findRuleForVehicle = function ($targetVehicleTypeId) use ($regionCodes) {
            foreach ($regionCodes as $regionCode) {
                if (empty($regionCode)) {
                    continue;
                }

                // 1. 精确匹配当前级别
                $rule = FreightRule::active()
                    ->where('region_code', $regionCode)
                    ->where('vehicle_type_id', $targetVehicleTypeId)
                    ->first();

                Log::info('Searching rule for region', [
                    'region_code' => $regionCode,
                    'vehicle_type_id' => $targetVehicleTypeId,
                    'match_type' => 'exact',
                    'found' => $rule ? true : false,
                ]);

                if ($rule) {
                    return $rule;
                }

                // 2. 向上级匹配：区县编码可匹配所属市/省规则
                $parentCodes = $this->getParentRegionCodes($regionCode);
                foreach ($parentCodes as $parentCode) {
                    $rule = FreightRule::active()
                        ->where('region_code', $parentCode)
                        ->where('vehicle_type_id', $targetVehicleTypeId)
                        ->first();

                    Log::info('Searching rule for parent region', [
                        'region_code' => $regionCode,
                        'parent_code' => $parentCode,
                        'vehicle_type_id' => $targetVehicleTypeId,
                        'match_type' => 'parent',
                        'found' => $rule ? true : false,
                    ]);

                    if ($rule) {
                        return $rule;
                    }
                }
            }

            // 查找默认规则（使用 DEFAULT 作为区域代码）
            $defaultRule = FreightRule::active()
                ->where('region_code', 'DEFAULT')
                ->where('vehicle_type_id', $targetVehicleTypeId)
                ->first();

            Log::info('Searching default rule', [
                'vehicle_type_id' => $targetVehicleTypeId,
                'found' => $defaultRule ? true : false,
            ]);

            return $defaultRule;
        };

        // 记录原始车型ID，并判断其是否有效
        $originalVehicleTypeId = $vehicleTypeId;
        $originalVehicleExists = $vehicleTypeId ? VehicleType::where('id', $vehicleTypeId)->exists() : false;

        // 步骤1：如果原始车型ID有效，优先用原始车型查找规则
        if ($originalVehicleExists) {
            Log::info('Trying original vehicle type', ['vehicle_type_id' => $originalVehicleTypeId]);
            $rule = $findRuleForVehicle($originalVehicleTypeId);
            if ($rule) {
                return $rule;
            }
        }

        // 步骤2：如果原始车型无效或没找到规则，回退到默认车型（常温车）
        $defaultVehicleType = VehicleType::where('code', 'NORMAL')->first()
            ?? VehicleType::where('name', '常温车')->first()
            ?? VehicleType::first();
        $defaultVehicleTypeId = $defaultVehicleType?->id;

        if ($defaultVehicleTypeId) {
            Log::info('Trying default vehicle type', [
                'original_vehicle_type_id' => $originalVehicleTypeId,
                'default_vehicle_type_id' => $defaultVehicleTypeId,
            ]);
            $rule = $findRuleForVehicle($defaultVehicleTypeId);
            if ($rule) {
                return $rule;
            }
        }

        // 步骤3：兜底方案，尝试所有可用车型
        Log::info('Trying all available vehicle types as fallback', [
            'original_vehicle_type_id' => $originalVehicleTypeId,
        ]);
        $allVehicleTypes = VehicleType::pluck('id')->toArray();
        foreach ($allVehicleTypes as $alternateVehicleTypeId) {
            if ($alternateVehicleTypeId === $originalVehicleTypeId || $alternateVehicleTypeId === $defaultVehicleTypeId) {
                continue;
            }
            $rule = $findRuleForVehicle($alternateVehicleTypeId);
            if ($rule) {
                Log::info('Found rule with alternate vehicle type', [
                    'alternate_vehicle_type_id' => $alternateVehicleTypeId,
                ]);
                return $rule;
            }
        }

        Log::warning('No matching freight rule found for any vehicle type', [
            'region_codes' => $regionCodes,
            'original_vehicle_type_id' => $originalVehicleTypeId,
        ]);

        return null;
    }

    /**
     * 标准化区域编码
     * 支持中文名称和6位数字编码，返回按优先级排序的编码数组
     *
     * @param string $province 省份（编码或名称）
     * @param string $city 城市（编码或名称）
     * @param string $district 区县（编码或名称）
     * @return array 区域编码数组（区县 -> 市 -> 省）
     */
    protected function normalizeRegionCodes(string $province, string $city, string $district): array
    {
        $codes = [];

        $districtCode = $this->normalizeRegionCode($district, 'district');
        $cityCode = $this->normalizeRegionCode($city, 'city');
        $provinceCode = $this->normalizeRegionCode($province, 'province');

        // 直辖市特殊处理：city 为"市辖区"或空时，使用省级编码作为市级编码
        if (empty($cityCode) && $provinceCode && in_array(substr($provinceCode, 0, 2), ['11', '12', '31', '50'])) {
            $cityCode = substr($provinceCode, 0, 2) . '0100';
        }

        if ($districtCode) {
            $codes[] = $districtCode;
        }
        if ($cityCode) {
            $codes[] = $cityCode;
        }
        if ($provinceCode) {
            $codes[] = $provinceCode;
        }

        return array_values(array_unique(array_filter($codes)));
    }

    /**
     * 标准化单个区域编码
     * 支持6位数字编码或中文名称
     *
     * @param mixed $value 区域编码或名称
     * @param string $level 级别：province/city/district
     * @return string|null 6位数字编码
     */
    protected function normalizeRegionCode($value, string $level): ?string
    {
        if (empty($value) || !is_string($value)) {
            return null;
        }

        $value = trim($value);

        // 已经是6位数字编码
        if (preg_match('/^\d{6}$/', $value)) {
            return $value;
        }

        // 2位数字编码（省级简码）补全为省级编码，如 11 -> 110000
        if (preg_match('/^\d{2}$/', $value)) {
            return $value . '0000';
        }

        // 4位数字编码（市级简码）补全为市级编码，如 1101 -> 110100
        if (preg_match('/^\d{4}$/', $value)) {
            return $value . '00';
        }

        // 标准化名称：移除多余空格和常见后缀
        $normalizedValue = str_replace([' '], '', $value);

        switch ($level) {
            case 'province':
                return $this->findProvinceCode($normalizedValue);

            case 'city':
                return $this->findCityCode($normalizedValue);

            case 'district':
                return $this->findDistrictCode($normalizedValue);
        }

        return null;
    }

    /**
     * 查找省份编码
     */
    protected function findProvinceCode(string $name): ?string
    {
        if (empty($name)) {
            return null;
        }

        // 直接匹配
        $province = Province::where('name', $name)->first();
        if ($province) {
            return $province->code;
        }

        // 去除后缀匹配：北京市 -> 北京，内蒙古自治区 -> 内蒙古
        $withoutSuffix = preg_replace('/(市|省|自治区|特别行政区)$/', '', $name);
        if ($withoutSuffix && $withoutSuffix !== $name) {
            $province = Province::where('name', $withoutSuffix)->first();
            if ($province) {
                return $province->code;
            }
        }

        // 模糊匹配
        $province = Province::where('name', 'like', $name . '%')
            ->orWhere('name', 'like', '%' . $name)
            ->first();

        return $province?->code;
    }

    /**
     * 查找城市编码
     */
    protected function findCityCode(string $name): ?string
    {
        if (empty($name)) {
            return null;
        }

        // 忽略"市辖区"等无意义名称
        if (in_array($name, ['市辖区', '辖区', '县', '市'])) {
            return null;
        }

        $city = City::where('name', $name)->first();
        if ($city) {
            return $city->code;
        }

        // 去除后缀匹配：北京市 -> 北京
        $withoutSuffix = preg_replace('/(市|地区|盟)$/', '', $name);
        if ($withoutSuffix && $withoutSuffix !== $name) {
            $city = City::where('name', $withoutSuffix)->first();
            if ($city) {
                return $city->code;
            }
        }

        $city = City::where('name', 'like', $name . '%')
            ->orWhere('name', 'like', '%' . $name)
            ->first();

        return $city?->code;
    }

    /**
     * 查找区县编码
     */
    protected function findDistrictCode(string $name): ?string
    {
        if (empty($name)) {
            return null;
        }

        $district = District::where('name', $name)->first();
        if ($district) {
            return $district->code;
        }

        // 去除后缀匹配
        $withoutSuffix = preg_replace('/(区|县|市)$/', '', $name);
        if ($withoutSuffix && $withoutSuffix !== $name) {
            $district = District::where('name', $withoutSuffix)->first();
            if ($district) {
                return $district->code;
            }
        }

        $district = District::where('name', 'like', $name . '%')
            ->orWhere('name', 'like', '%' . $name)
            ->first();

        return $district?->code;
    }

    /**
     * 获取区域编码的上级编码
     * 例如：110109 -> [110100, 110000]
     *
     * @param string $regionCode 6位区域编码
     * @return array 上级编码数组
     */
    protected function getParentRegionCodes(string $regionCode): array
    {
        $parents = [];

        if (!preg_match('/^\d{6}$/', $regionCode)) {
            return $parents;
        }

        $provinceCode = substr($regionCode, 0, 2) . '0000';
        $cityCode = substr($regionCode, 0, 4) . '00';

        // 添加市级编码（如果不是当前编码）
        if ($cityCode !== $regionCode) {
            $parents[] = $cityCode;
        }

        // 添加省级编码（如果不是当前编码）
        if ($provinceCode !== $regionCode && $provinceCode !== $cityCode) {
            $parents[] = $provinceCode;
        }

        return $parents;
    }

    /**
     * 从前端传入的规则中查找匹配规则
     *
     * @param string $province 省份代码
     * @param string $city 城市代码
     * @param string $district 区县代码
     * @param string|null $vehicleTypeId 车型ID
     * @param array $frontendRules 前端传入的规则列表
     * @return object|null 返回模拟的 FreightRule 对象
     */
    protected function findMatchingRuleFromFrontend(string $province, string $city, string $district, ?string $vehicleTypeId, array $frontendRules): ?object
    {
        // 标准化区域编码（支持编码、名称、2/4/6位简码），按 区县 -> 市 -> 省 排序
        $regionCodes = $this->normalizeRegionCodes($province, $city, $district);

        // 统一前端规则格式：支持 V4（vehicle_type_id + region_configs）和 V3/归一化格式（vehicle_prices）
        $normalizedRules = [];
        foreach ($frontendRules as $rule) {
            if (!empty($rule['region_configs']) && !empty($rule['vehicle_type_id'])) {
                foreach ($rule['region_configs'] as $config) {
                    $pricingType = $config['pricing_type'] ?? 'tiered';
                    // V4 中固定阶梯使用 fixed_tiered，后端逻辑使用 fixed_price
                    if ($pricingType === 'fixed_tiered') {
                        $pricingType = 'fixed_price';
                    }
                    $normalizedRules[] = [
                        'id' => $rule['id'] ?? 'FRONTEND_' . uniqid(),
                        'region_codes' => $config['region_codes'] ?? [],
                        'region_names' => $config['region_names'] ?? [],
                        'vehicle_prices' => [[
                            'vehicle_type_id' => $rule['vehicle_type_id'],
                            'pricing_type' => $pricingType,
                            'tiered_rules' => $config['tiered_rules'] ?? [],
                            'fixed_tiered_rules' => $config['fixed_tiered_rules'] ?? [],
                            'flat_price' => $config['flat_price'] ?? 0,
                        ]],
                    ];
                }
            } else {
                $normalizedRules[] = $rule;
            }
        }

        Log::info('Finding matching rule from frontend', [
            'province' => $province,
            'city' => $city,
            'district' => $district,
            'vehicle_type_id' => $vehicleTypeId,
            'region_codes' => $regionCodes,
            'frontend_rules_count' => count($frontendRules),
            'normalized_rules_count' => count($normalizedRules),
        ]);

        // 如果没有指定车型，尝试找默认车型
        if (!$vehicleTypeId) {
            $vehicleTypeId = 'DEFAULT';
        }

        // 收集原始区域名称，用于代码缺失时按名称兜底匹配
        $regionNames = array_values(array_filter([$province, $city, $district]));

        // 按优先级查找规则
        foreach ($regionCodes as $regionCode) {
            foreach ($normalizedRules as $rule) {
                $ruleRegionCodes = $rule['region_codes'] ?? [];
                $ruleRegionNames = $rule['region_names'] ?? [];
                $ruleVehiclePrices = $rule['vehicle_prices'] ?? [];

                // 优先按区域代码匹配；代码匹配不到时，按区域名称兜底匹配
                $codeMatched = in_array($regionCode, $ruleRegionCodes);
                $nameMatched = !empty(array_intersect($regionNames, $ruleRegionNames));

                if (!$codeMatched && !$nameMatched) {
                    continue;
                }

                // 确定返回的区域信息
                $matchedRegionCode = $regionCode;
                $matchedRegionName = null;
                if ($codeMatched) {
                    $nameIndex = array_search($regionCode, $ruleRegionCodes);
                    if ($nameIndex !== false && isset($ruleRegionNames[$nameIndex])) {
                        $matchedRegionName = $ruleRegionNames[$nameIndex];
                    }
                }
                if (!$matchedRegionName && $nameMatched) {
                    $commonNames = array_values(array_intersect($regionNames, $ruleRegionNames));
                    $matchedRegionName = $commonNames[0];
                }
                if (!$matchedRegionCode && $matchedRegionName) {
                    $matchedRegionCode = $matchedRegionName;
                }

                // 查找匹配的车型价格配置
                foreach ($ruleVehiclePrices as $vehiclePrice) {
                    if ($vehiclePrice['vehicle_type_id'] === $vehicleTypeId) {
                        // 计算价格
                        $price = 0;
                        $pricingType = 'unit_price';

                        if (($vehiclePrice['pricing_type'] === 'tiered' || $vehiclePrice['pricing_type'] === 'unit_price') && !empty($vehiclePrice['tiered_rules'])) {
                            $price = $vehiclePrice['tiered_rules'][0]['price'] ?? 0;
                            $pricingType = 'unit_price';
                        } elseif (($vehiclePrice['pricing_type'] === 'fixed_price' || $vehiclePrice['pricing_type'] === 'fixed_tiered') && !empty($vehiclePrice['fixed_tiered_rules'])) {
                            $price = $vehiclePrice['fixed_tiered_rules'][0]['price'] ?? 0;
                            $pricingType = 'fixed_price';
                        } elseif ($vehiclePrice['pricing_type'] === 'flat_price' || !empty($vehiclePrice['flat_price'])) {
                            $price = $vehiclePrice['flat_price'] ?? 0;
                            $pricingType = 'fixed_price';
                        }

                        // 返回模拟的 FreightRule 对象
                        return (object) [
                            'id' => $rule['id'] ?? 'FRONTEND_' . uniqid(),
                            'region_code' => $matchedRegionCode,
                            'region_name' => $matchedRegionName ?: $matchedRegionCode,
                            'vehicle_type_id' => $vehicleTypeId,
                            'pricing_type' => $pricingType,
                            'price' => $price,
                            'vehicleType' => (object) ['name' => '车型'],
                        ];
                    }
                }
            }
        }

        return null;
    }

    /**
     * 计算运费金额
     *
     * @param object $rule 运费规则（模型或前端模拟对象）
     * @param float $chargeWeight 计费重量
     * @return float
     */
    protected function calculateFreightAmount(object $rule, float $chargeWeight): float
    {
        if ($rule->pricing_type === 'unit_price') {
            // 单价模式：运费 = 计费重量 × 单价
            return $chargeWeight * $rule->price;
        } else {
            // 固定价模式：运费 = 固定价格
            return $rule->price;
        }
    }

    /**
     * 计算其他费用
     *
     * @param array $otherFees 其他费用列表
     * @param float $chargeWeight 计费重量
     * @param int $itemCount 商品数量
     * @return array
     */
    protected function calculateOtherFees(array $otherFees, float $chargeWeight, int $itemCount): array
    {
        $details = [];
        $total = 0;

        foreach ($otherFees as $fee) {
            $ruleId = $fee['rule_id'] ?? null;
            $quantity = (float) ($fee['quantity'] ?? 1);

            if (!$ruleId) {
                continue;
            }

            // 获取费用规则
            $rule = OtherFeeRule::find($ruleId);
            if (!$rule || !$rule->is_active) {
                continue;
            }

            // 计算费用
            $amount = $this->calculateSingleOtherFee($rule, $chargeWeight, $itemCount, $quantity);

            $details[] = [
                'rule_id' => $rule->id,
                'fee_code' => $rule->fee_code,
                'fee_name' => $rule->fee_name,
                'pricing_type' => $rule->pricing_type,
                'unit_price' => round($rule->unit_price, 2),
                'quantity' => $quantity,
                'amount' => round($amount, 2),
            ];

            $total += $amount;
        }

        return [
            'details' => $details,
            'total' => $total,
        ];
    }

    /**
     * 计算单个其他费用
     *
     * @param OtherFeeRule $rule 费用规则
     * @param float $chargeWeight 计费重量
     * @param int $itemCount 商品数量
     * @param float $quantity 费用数量
     * @return float
     */
    protected function calculateSingleOtherFee(OtherFeeRule $rule, float $chargeWeight, int $itemCount, float $quantity): float
    {
        switch ($rule->pricing_type) {
            case 'per_time':
                // 按次计费
                return $rule->unit_price * $quantity;
            
            case 'per_weight':
                // 按重量计费
                return $rule->unit_price * $chargeWeight;
            
            case 'per_quantity':
                // 按数量计费
                return $rule->unit_price * $itemCount;
            
            case 'per_batch':
                // 按批次计费（每单算一批）
                return $rule->unit_price;
            
            default:
                return $rule->unit_price * $quantity;
        }
    }

    /**
     * 批量计算运费（用于导出等场景）
     *
     * @param array $orders 发货单列表
     * @return array
     */
    public function batchCalculate(array $orders): array
    {
        $results = [];
        
        foreach ($orders as $order) {
            $results[] = $this->calculate($order);
        }

        return $results;
    }
}
