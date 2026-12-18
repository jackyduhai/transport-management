<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Province;
use App\Models\City;
use App\Models\District;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        // 省份数据
        $provinces = [
            ['code' => '110000', 'name' => '北京市'],
            ['code' => '120000', 'name' => '天津市'],
            ['code' => '130000', 'name' => '河北省'],
            ['code' => '140000', 'name' => '山西省'],
            ['code' => '150000', 'name' => '内蒙古自治区'],
            ['code' => '210000', 'name' => '辽宁省'],
            ['code' => '220000', 'name' => '吉林省'],
            ['code' => '230000', 'name' => '黑龙江省'],
            ['code' => '310000', 'name' => '上海市'],
            ['code' => '320000', 'name' => '江苏省'],
            ['code' => '330000', 'name' => '浙江省'],
            ['code' => '340000', 'name' => '安徽省'],
            ['code' => '350000', 'name' => '福建省'],
            ['code' => '360000', 'name' => '江西省'],
            ['code' => '370000', 'name' => '山东省'],
            ['code' => '410000', 'name' => '河南省'],
            ['code' => '420000', 'name' => '湖北省'],
            ['code' => '430000', 'name' => '湖南省'],
            ['code' => '440000', 'name' => '广东省'],
            ['code' => '450000', 'name' => '广西壮族自治区'],
            ['code' => '460000', 'name' => '海南省'],
            ['code' => '500000', 'name' => '重庆市'],
            ['code' => '510000', 'name' => '四川省'],
            ['code' => '520000', 'name' => '贵州省'],
            ['code' => '530000', 'name' => '云南省'],
            ['code' => '540000', 'name' => '西藏自治区'],
            ['code' => '610000', 'name' => '陕西省'],
            ['code' => '620000', 'name' => '甘肃省'],
            ['code' => '630000', 'name' => '青海省'],
            ['code' => '640000', 'name' => '宁夏回族自治区'],
            ['code' => '650000', 'name' => '新疆维吾尔自治区'],
            ['code' => '710000', 'name' => '台湾省'],
            ['code' => '810000', 'name' => '香港特别行政区'],
            ['code' => '820000', 'name' => '澳门特别行政区'],
        ];

        foreach ($provinces as $province) {
            Province::create($province);
        }

        // 主要城市数据（示例）
        $cities = [
            // 北京市
            ['code' => '110100', 'name' => '北京市', 'province_code' => '110000'],
            // 上海市
            ['code' => '310100', 'name' => '上海市', 'province_code' => '310000'],
            // 天津市
            ['code' => '120100', 'name' => '天津市', 'province_code' => '120000'],
            // 重庆市
            ['code' => '500100', 'name' => '重庆市', 'province_code' => '500000'],
            // 广东省
            ['code' => '440100', 'name' => '广州市', 'province_code' => '440000'],
            ['code' => '440300', 'name' => '深圳市', 'province_code' => '440000'],
            ['code' => '440600', 'name' => '佛山市', 'province_code' => '440000'],
            ['code' => '441900', 'name' => '东莞市', 'province_code' => '440000'],
            // 江苏省
            ['code' => '320100', 'name' => '南京市', 'province_code' => '320000'],
            ['code' => '320200', 'name' => '无锡市', 'province_code' => '320000'],
            ['code' => '320500', 'name' => '苏州市', 'province_code' => '320000'],
            // 浙江省
            ['code' => '330100', 'name' => '杭州市', 'province_code' => '330000'],
            ['code' => '330200', 'name' => '宁波市', 'province_code' => '330000'],
            ['code' => '330300', 'name' => '温州市', 'province_code' => '330000'],
            // 山东省
            ['code' => '370100', 'name' => '济南市', 'province_code' => '370000'],
            ['code' => '370200', 'name' => '青岛市', 'province_code' => '370000'],
            // 河南省
            ['code' => '410100', 'name' => '郑州市', 'province_code' => '410000'],
            // 湖北省
            ['code' => '420100', 'name' => '武汉市', 'province_code' => '420000'],
            // 湖南省
            ['code' => '430100', 'name' => '长沙市', 'province_code' => '430000'],
            // 四川省
            ['code' => '510100', 'name' => '成都市', 'province_code' => '510000'],
            // 陕西省
            ['code' => '610100', 'name' => '西安市', 'province_code' => '610000'],
            // 福建省
            ['code' => '350100', 'name' => '福州市', 'province_code' => '350000'],
            ['code' => '350200', 'name' => '厦门市', 'province_code' => '350000'],
        ];

        foreach ($cities as $city) {
            City::create($city);
        }

        // 主要区县数据（示例）
        $districts = [
            // 广州市
            ['code' => '440103', 'name' => '荔湾区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440104', 'name' => '越秀区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440105', 'name' => '海珠区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440106', 'name' => '天河区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440111', 'name' => '白云区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440112', 'name' => '黄埔区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440113', 'name' => '番禺区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440114', 'name' => '花都区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440115', 'name' => '南沙区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440117', 'name' => '从化区', 'city_code' => '440100', 'province_code' => '440000'],
            ['code' => '440118', 'name' => '增城区', 'city_code' => '440100', 'province_code' => '440000'],
            // 深圳市
            ['code' => '440303', 'name' => '罗湖区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440304', 'name' => '福田区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440305', 'name' => '南山区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440306', 'name' => '宝安区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440307', 'name' => '龙岗区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440308', 'name' => '盐田区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440309', 'name' => '龙华区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440310', 'name' => '坪山区', 'city_code' => '440300', 'province_code' => '440000'],
            ['code' => '440311', 'name' => '光明区', 'city_code' => '440300', 'province_code' => '440000'],
        ];

        foreach ($districts as $district) {
            District::create($district);
        }
    }
}
