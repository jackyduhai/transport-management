<?php

namespace Database\Factories;

use App\Models\VehicleType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<VehicleType>
 */
class VehicleTypeFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = VehicleType::class;

    public function definition(): array
    {
        static $seq = 0;
        $seq++;

        return [
            'code' => 'VT' . strtoupper(Str::random(6)) . $seq,
            'name' => fake()->randomElement(['常温车', '冷藏车', '保温车', '专车']),
            'description' => fake()->sentence(),
            'is_preset' => false,
            'is_active' => true,
            'sort_order' => $seq,
        ];
    }

    /**
     * 预设车型（运费计算的默认兜底车型）
     */
    public function preset(): static
    {
        return $this->state(fn (array $attributes) => [
            'code' => 'NORMAL',
            'name' => '常温车',
            'is_preset' => true,
        ]);
    }
}
