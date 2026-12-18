<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RegionSeeder::class,
            UserSeeder::class,
            CustomerSeeder::class,
            VehicleTypeSeeder::class,
            OtherFeeRuleSeeder::class,
            PricingRuleSeeder::class,
        ]);
    }
}
