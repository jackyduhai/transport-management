<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'product_name' => '电子产品A型',
                'sku' => 'ELEC-A001',
                'category' => '电子产品',
                'unit_weight' => 0.5,
                'unit_volume' => 0.002,
                'specification' => '10x10x5cm',
            ],
            [
                'product_name' => '家居用品B型',
                'sku' => 'HOME-B001',
                'category' => '家居用品',
                'unit_weight' => 1.2,
                'unit_volume' => 0.008,
                'specification' => '20x15x10cm',
            ],
            [
                'product_name' => '服装C型',
                'sku' => 'CLOTH-C001',
                'category' => '服装',
                'unit_weight' => 0.3,
                'unit_volume' => 0.001,
                'specification' => '30x20x2cm',
            ],
            [
                'product_name' => '食品D型',
                'sku' => 'FOOD-D001',
                'category' => '食品',
                'unit_weight' => 0.8,
                'unit_volume' => 0.003,
                'specification' => '15x10x8cm',
            ],
            [
                'product_name' => '图书E型',
                'sku' => 'BOOK-E001',
                'category' => '图书',
                'unit_weight' => 0.4,
                'unit_volume' => 0.0015,
                'specification' => '25x18x3cm',
            ],
        ];

        foreach ($products as $data) {
            Product::create($data);
        }
    }
}
