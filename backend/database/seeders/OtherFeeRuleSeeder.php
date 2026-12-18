<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\OtherFeeRule;

class OtherFeeRuleSeeder extends Seeder
{
    public function run(): void
    {
        $feeRules = [
            [
                'fee_code' => 'UNLOADING',
                'fee_name' => '卸货费',
                'pricing_type' => 'per_time',
                'unit_price' => 50,
                'unit' => '次',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'fee_code' => 'DELIVERY',
                'fee_name' => '送货费',
                'pricing_type' => 'per_time',
                'unit_price' => 30,
                'unit' => '次',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'fee_code' => 'TRANSFER',
                'fee_name' => '中转费',
                'pricing_type' => 'per_time',
                'unit_price' => 20,
                'unit' => '次',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'fee_code' => 'RETURN_TANK',
                'fee_name' => '返空罐',
                'pricing_type' => 'per_time',
                'unit_price' => 15,
                'unit' => '次',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],
            [
                'fee_code' => 'WORKBENCH',
                'fee_name' => '上工作台',
                'pricing_type' => 'per_time',
                'unit_price' => 10,
                'unit' => '次',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 5,
            ],
            [
                'fee_code' => 'RETURN_PALLET',
                'fee_name' => '返塑料托盘',
                'pricing_type' => 'per_time',
                'unit_price' => 5,
                'unit' => '次',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($feeRules as $rule) {
            OtherFeeRule::firstOrCreate(
                ['fee_code' => $rule['fee_code']],
                $rule
            );
        }
    }
}
