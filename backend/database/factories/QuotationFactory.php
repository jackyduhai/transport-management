<?php

namespace Database\Factories;

use App\Models\DeliveryOrder;
use App\Models\Quotation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Quotation>
 */
class QuotationFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Quotation::class;

    public function definition(): array
    {
        $chargeWeight = 1000;
        $freightAmount = 100;

        return [
            'order_id' => DeliveryOrder::factory(),
            'customer_name' => fake()->company(),
            'quotation_no' => 'QUO-' . date('Ymd') . strtoupper(Str::random(6)),
            'sales_person' => fake()->name(),
            'contact_name' => fake()->name(),
            'contact_phone' => fake()->numerify('1##########'),
            'province' => '北京市',
            'province_code' => '110000',
            'city' => '北京市',
            'city_code' => '110100',
            'district' => '朝阳区',
            'district_code' => '110105',
            'detail_address' => fake()->address(),
            'charge_weight' => $chargeWeight,
            'actual_weight' => $chargeWeight,
            'volume_weight' => 0,
            'other_fees_total' => 0,
            'discount_amount' => 0,
            'freight_amount' => $freightAmount,
            'total_amount' => $freightAmount,
            'final_amount' => $freightAmount,
            'status' => 'confirmed',
            'version' => 1,
        ];
    }
}
