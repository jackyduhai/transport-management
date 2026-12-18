<?php

namespace Database\Seeders;

use App\Models\PricingRule;
use Illuminate\Database\Seeder;

class PricingRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'rule_name' => '华东地区标准运费',
                'priority' => 10,
                'pricing_type' => 'weight',
                'first_weight' => 1,
                'first_price' => 15,
                'continued_weight' => 1,
                'continued_price' => 5,
                'minimum_charge' => 15,
                'region_scope' => ['上海市', '江苏省', '浙江省', '安徽省'],
                'customer_levels' => ['regular', 'vip', 'enterprise'],
                'weight_range_min' => 0,
                'weight_range_max' => 1000,
            ],
            [
                'rule_name' => '华北地区标准运费',
                'priority' => 10,
                'pricing_type' => 'weight',
                'first_weight' => 1,
                'first_price' => 18,
                'continued_weight' => 1,
                'continued_price' => 6,
                'minimum_charge' => 18,
                'region_scope' => ['北京市', '天津市', '河北省', '山西省', '内蒙古自治区'],
                'customer_levels' => ['regular', 'vip', 'enterprise'],
                'weight_range_min' => 0,
                'weight_range_max' => 1000,
            ],
            [
                'rule_name' => '华南地区标准运费',
                'priority' => 10,
                'pricing_type' => 'weight',
                'first_weight' => 1,
                'first_price' => 16,
                'continued_weight' => 1,
                'continued_price' => 5.5,
                'minimum_charge' => 16,
                'region_scope' => ['广东省', '广西壮族自治区', '海南省'],
                'customer_levels' => ['regular', 'vip', 'enterprise'],
                'weight_range_min' => 0,
                'weight_range_max' => 1000,
            ],
            [
                'rule_name' => 'VIP客户优惠运费',
                'priority' => 20,
                'pricing_type' => 'weight',
                'first_weight' => 1,
                'first_price' => 12,
                'continued_weight' => 1,
                'continued_price' => 4,
                'minimum_charge' => 12,
                'region_scope' => ['上海市', '江苏省', '浙江省', '安徽省', '北京市', '广东省'],
                'customer_levels' => ['vip', 'enterprise'],
                'weight_range_min' => 0,
                'weight_range_max' => 1000,
            ],
            [
                'rule_name' => '大件货物运费',
                'priority' => 5,
                'pricing_type' => 'volume',
                'first_weight' => 0,
                'first_price' => 0,
                'continued_weight' => 1,
                'continued_price' => 800,
                'minimum_charge' => 100,
                'region_scope' => ['*'],
                'customer_levels' => ['regular', 'vip', 'enterprise'],
                'weight_range_min' => 0,
                'weight_range_max' => null,
            ],
        ];

        foreach ($rules as $data) {
            PricingRule::create($data);
        }
    }
}
