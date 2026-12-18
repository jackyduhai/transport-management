<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @var string
     */
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'customer_code' => 'C' . strtoupper(Str::random(8)),
            'customer_name' => fake()->company(),
            'contact_phone' => fake()->numerify('1##########'),
            'contact_person' => fake()->name(),
            'sales_person' => fake()->name(),
            'department' => fake()->randomElement(['一部', '二部', '三部']),
            'province' => '北京市',
            'city' => '北京市',
            'district' => '朝阳区',
            'detail_address' => fake()->address(),
            'has_departments' => false,
            'remark' => null,
            'is_active' => true,
        ];
    }
}
