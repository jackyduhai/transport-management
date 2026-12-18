<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\VehicleType;

class VehicleTypeSeeder extends Seeder
{
    public function run(): void
    {
        $vehicleTypes = [
            [
                'code' => 'NORMAL',
                'name' => '常温车',
                'description' => '普通货物运输',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'INSULATED',
                'name' => '保温车',
                'description' => '需要保温的货物',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'REFRIGERATED',
                'name' => '冷藏车',
                'description' => '需要冷藏的货物',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'code' => 'SPECIAL',
                'name' => '专车',
                'description' => '专车专送服务',
                'is_preset' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        foreach ($vehicleTypes as $type) {
            VehicleType::firstOrCreate(
                ['code' => $type['code']],
                $type
            );
        }
    }
}
