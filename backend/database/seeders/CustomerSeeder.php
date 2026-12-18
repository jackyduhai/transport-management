<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Customer;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'customer_name' => '广州科技有限公司',
                'contact_phone' => '13800138001',
                'contact_person' => '张经理',
                'sales_person' => '李销售',
                'department' => '销售一部',
                'province' => '广东省',
                'city' => '广州市',
                'district' => '天河区',
                'detail_address' => '天河路100号科技大厦',
            ],
            [
                'customer_name' => '深圳贸易公司',
                'contact_phone' => '13900139002',
                'contact_person' => '王总',
                'sales_person' => '赵销售',
                'department' => '销售二部',
                'province' => '广东省',
                'city' => '深圳市',
                'district' => '福田区',
                'detail_address' => '福田街道200号贸易中心',
            ],
            [
                'customer_name' => '东莞制造厂',
                'contact_phone' => '13700137003',
                'contact_person' => '刘厂长',
                'sales_person' => '陈销售',
                'department' => '销售一部',
                'province' => '广东省',
                'city' => '东莞市',
                'district' => '南城街道',
                'detail_address' => '南城大道300号工业园',
            ],
            [
                'customer_name' => '杭州电子商务',
                'contact_phone' => '13600136004',
                'contact_person' => '孙经理',
                'sales_person' => '周销售',
                'department' => '销售三部',
                'province' => '浙江省',
                'city' => '杭州市',
                'district' => '西湖区',
                'detail_address' => '文三路400号电商园',
            ],
            [
                'customer_name' => '上海进出口公司',
                'contact_phone' => '13500135005',
                'contact_person' => '钱总',
                'sales_person' => '吴销售',
                'department' => '销售二部',
                'province' => '上海市',
                'city' => '上海市',
                'district' => '浦东新区',
                'detail_address' => '陆家嘴500号金融中心',
            ],
        ];

        foreach ($customers as $customer) {
            Customer::create($customer);
        }
    }
}
