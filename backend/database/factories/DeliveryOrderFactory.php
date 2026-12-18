<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\DeliveryOrder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DeliveryOrder>
 */
class DeliveryOrderFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = DeliveryOrder::class;

    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'customer_name' => fake()->company(),
            'order_no' => 'SO' . date('Ymd') . strtoupper(Str::random(6)),
            'delivery_date' => now()->toDateString(),
            'sales_person' => fake()->name(),
            'source_order_no' => strtoupper(Str::random(8)),
            'province' => '北京市',
            'province_code' => '110000',
            'city' => '北京市',
            'city_code' => '110100',
            'district' => '朝阳区',
            'district_code' => '110105',
            'detail_address' => fake()->address(),
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->numerify('1##########'),
            'total_weight' => 1000,
            'total_volume' => 0,
            'total_quantity' => 1,
            'freight_amount' => 0,
            'other_fees_amount' => 0,
            'merge_status' => 'none',
        ];
    }
}
