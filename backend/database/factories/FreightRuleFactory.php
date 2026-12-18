<?php

namespace Database\Factories;

use App\Models\FreightRule;
use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FreightRule>
 */
class FreightRuleFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = FreightRule::class;

    public function definition(): array
    {
        return [
            'region_code' => '110000',
            'region_name' => '北京市',
            'region_level' => 'province',
            'vehicle_type_id' => VehicleType::factory(),
            'pricing_type' => 'unit_price',
            'price' => 100.00,
            'currency' => 'CNY',
            'is_active' => true,
            'effective_date' => null,
            'expiry_date' => null,
        ];
    }

    /**
     * 指定区域编码与价格
     */
    public function forRegion(string $regionCode, string $regionName, string $level, float $price): static
    {
        return $this->state(fn (array $attributes) => [
            'region_code' => $regionCode,
            'region_name' => $regionName,
            'region_level' => $level,
            'price' => $price,
        ]);
    }
}
