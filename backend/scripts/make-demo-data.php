<?php
/**
 * 演示数据生成器 —— 为开源仓库提供开箱即用的展示数据
 * 用法：php scripts/make-demo-data.php
 * 说明：生成覆盖「最近 90 天」的发货单、报价单、运输周期与其他费用规则，
 *       使数据看板与列表页在默认筛选下有可见的业务数据。
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

echo "== 生成演示数据 ==\n";

$today = new DateTime('today');
$now   = new DateTime('now');

// ---------- 1. 车型（补齐缺失的） ----------
$vehicleTypes = [
    ['code' => 'NORMAL',     'name' => '常温车', 'description' => '普通货物运输'],
    ['code' => 'INSULATED',  'name' => '保温车', 'description' => '需要保温的货物'],
    ['code' => 'REFRIGERATED','name' => '冷藏车', 'description' => '需要冷藏的货物'],
    ['code' => 'SPECIAL',    'name' => '专车',   'description' => '专车专送服务'],
];
$vtIds = [];
foreach ($vehicleTypes as $i => $v) {
    $existing = DB::table('vehicle_types')->where('code', $v['code'])->first();
    if ($existing) { $vtIds[$v['code']] = $existing->id; continue; }
    $id = (string) Str::uuid();
    DB::table('vehicle_types')->insert([
        'id' => $id, 'code' => $v['code'], 'name' => $v['name'], 'description' => $v['description'],
        'is_preset' => 1, 'is_active' => 1, 'sort_order' => $i + 1,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $vtIds[$v['code']] = $id;
}
echo "车型: " . count($vtIds) . " 条\n";

// ---------- 2. 客户（补齐销售/部门/地址等字段） ----------
$customers = [
    ['code' => 'KH001', 'name' => '广州华联食品有限公司', 'person' => '张经理', 'phone' => '13800138001', 'sales' => '李销售', 'dept' => '销售一部', 'prov' => '广东省', 'provCode' => '440000', 'city' => '广州市', 'cityCode' => '440100', 'dist' => '天河区', 'distCode' => '440106', 'addr' => '天河路100号科技大厦A栋'],
    ['code' => 'KH002', 'name' => '深圳前海贸易有限公司', 'person' => '王总',   'phone' => '13900139002', 'sales' => '赵销售', 'dept' => '销售二部', 'prov' => '广东省', 'provCode' => '440000', 'city' => '深圳市', 'cityCode' => '440300', 'dist' => '福田区', 'distCode' => '440304', 'addr' => '福田街道200号贸易中心12层'],
    ['code' => 'KH003', 'name' => '东莞精工制造厂',       'person' => '刘厂长', 'phone' => '13700137003', 'sales' => '陈销售', 'dept' => '销售一部', 'prov' => '广东省', 'provCode' => '440000', 'city' => '东莞市', 'cityCode' => '441900', 'dist' => '南城街道', 'distCode' => '441901', 'addr' => '南城大道300号工业园3号厂房'],
    ['code' => 'KH004', 'name' => '杭州云选电子商务',     'person' => '孙经理', 'phone' => '13600136004', 'sales' => '周销售', 'dept' => '销售三部', 'prov' => '浙江省', 'provCode' => '330000', 'city' => '杭州市', 'cityCode' => '330100', 'dist' => '西湖区', 'distCode' => '330106', 'addr' => '文三路400号电商园B座'],
    ['code' => 'KH005', 'name' => '上海港口进出口集团',   'person' => '钱总',   'phone' => '13500135005', 'sales' => '吴销售', 'dept' => '销售二部', 'prov' => '上海市', 'provCode' => '310000', 'city' => '上海市', 'cityCode' => '310100', 'dist' => '浦东新区', 'distCode' => '310115', 'addr' => '陆家嘴环路500号金融中心'],
    ['code' => 'KH006', 'name' => '北京京诚商贸有限公司', 'person' => '马经理', 'phone' => '13400134006', 'sales' => '李销售', 'dept' => '销售一部', 'prov' => '北京市', 'provCode' => '110000', 'city' => '北京市', 'cityCode' => '110100', 'dist' => '朝阳区', 'distCode' => '110105', 'addr' => '建国路88号SOHO现代城C座'],
    ['code' => 'KH007', 'name' => '成都锦城冷链物流',     'person' => '郑总',   'phone' => '13300133007', 'sales' => '赵销售', 'dept' => '销售二部', 'prov' => '四川省', 'provCode' => '510000', 'city' => '成都市', 'cityCode' => '510100', 'dist' => '武侯区', 'distCode' => '510107', 'addr' => '天府大道北段966号'],
];
$custIds = [];
foreach ($customers as $c) {
    $existing = DB::table('customers')->where('customer_code', $c['code'])->first();
    if ($existing) { $custIds[$c['code']] = $existing->id; continue; }
    $id = (string) Str::uuid();
    DB::table('customers')->insert([
        'id' => $id, 'customer_code' => $c['code'], 'customer_name' => $c['name'],
        'contact_phone' => $c['phone'], 'contact_person' => $c['person'],
        'sales_person' => $c['sales'], 'department' => $c['dept'],
        'province' => $c['prov'], 'city' => $c['city'], 'district' => $c['dist'],
        'detail_address' => $c['addr'], 'is_active' => 1,
        'created_at' => $now, 'updated_at' => $now,
    ]);
    $custIds[$c['code']] = $id;
}
echo "客户: " . count($custIds) . " 条\n";

// ---------- 3. 运费规则（按省/市/区三级 × 车型） ----------
DB::table('freight_rules')->delete();
$ruleRows = [];
$regions = [
    ['440000', '广东省', 'province'], ['440100', '广州市', 'city'], ['440300', '深圳市', 'city'],
    ['330000', '浙江省', 'province'], ['310000', '上海市', 'province'], ['110000', '北京市', 'province'],
    ['510000', '四川省', 'province'],
];
$pricing = ['NORMAL' => 38, 'INSULATED' => 46, 'REFRIGERATED' => 58, 'SPECIAL' => 72];
$seq = 0;
foreach ($regions as $r) {
    foreach ($pricing as $vcode => $base) {
        $price = $r[2] === 'province' ? $base : ($r[2] === 'city' ? $base + 6 : $base + 10);
        $seq++;
        $ruleRows[] = [
            'id' => (string) Str::uuid(),
            'region_code' => $r[0], 'region_name' => $r[1], 'region_level' => $r[2],
            'vehicle_type_id' => $vtIds[$vcode],
            'pricing_type' => 'unit_price', 'price' => $price, 'currency' => 'CNY',
            'is_active' => 1, 'effective_date' => '2026-01-01', 'expiry_date' => '2027-12-31',
            'created_at' => $now, 'updated_at' => $now,
        ];
    }
}
DB::table('freight_rules')->insert($ruleRows);
echo "运费规则: " . count($ruleRows) . " 条\n";

// ---------- 4. 其他费用规则 ----------
DB::table('other_fee_rules')->delete();
$fees = [
    ['PACKAGING', '包装费',     'per_time',   25,  '次',  1],
    ['INSURANCE', '保价费',     'per_weight', 0.5, 'kg',  2],
    ['UPSTAIRS',  '上楼费',     'per_time',   40,  '次',  3],
    ['COLD_FEE',  '冷藏附加费', 'per_weight', 1.2, 'kg',  4],
    ['NIGHT_DELIVERY', '夜间配送费', 'per_time', 80, '次', 5],
];
$feeRows = [];
foreach ($fees as $f) {
    $feeRows[] = [
        'id' => (string) Str::uuid(), 'fee_code' => $f[0], 'fee_name' => $f[1],
        'pricing_type' => $f[2], 'unit_price' => $f[3], 'unit' => $f[4],
        'is_preset' => $f[5], 'is_active' => 1, 'sort_order' => $f[5],
        'created_at' => $now, 'updated_at' => $now,
    ];
}
DB::table('other_fee_rules')->insert($feeRows);
echo "其他费用规则: " . count($feeRows) . " 条\n";

// ---------- 5. 运输周期 ----------
DB::table('transport_cycles')->delete();
$cycles = [
    ['440000', '广东省', '440100', '广州市', 1], ['440000', '广东省', '440300', '深圳市', 1],
    ['440000', '广东省', '441900', '东莞市', 1], ['330000', '浙江省', '330100', '杭州市', 2],
    ['310000', '上海市', '310100', '上海市', 2], ['110000', '北京市', '110100', '北京市', 3],
    ['510000', '四川省', '510100', '成都市', 4],
];
$cycRows = [];
foreach ($cycles as $c) {
    $cycRows[] = [
        'id' => (string) Str::uuid(), 'province_code' => $c[0], 'province_name' => $c[1],
        'city_code' => $c[2], 'city_name' => $c[3], 'cycle_days' => $c[4],
        'is_active' => 1, 'remark' => '', 'created_at' => $now, 'updated_at' => $now,
    ];
}
DB::table('transport_cycles')->insert($cycRows);
echo "运输周期: " . count($cycRows) . " 条\n";

// ---------- 6. 发货单 + 明细（最近 90 天） ----------
$goods = [
    ['生鲜牛乳', 12.5, 0.018, '箱'], ['冷冻牛肉卷', 22.0, 0.026, '箱'], ['有机蔬菜礼盒', 5.5, 0.012, '箱'],
    ['冷鲜猪肉分割件', 18.0, 0.022, '箱'], ['进口车厘子', 8.0, 0.009, '盒'], ['巴沙鱼柳', 15.0, 0.019, '箱'],
    ['低温酸奶', 9.0, 0.014, '箱'], ['速冻水饺', 11.0, 0.016, '袋'],
];
$vtCodes = array_keys($vtIds);
$orderRows = []; $itemRows = []; $quoteRows = [];
$seq = 0;
for ($d = 0; $d < 90; $d++) {
    $perDay = 1 + ($d % 3);              // 每天 1~3 张
    for ($k = 0; $k < $perDay; $k++) {
        $cust = $customers[($d * 3 + $k) % count($customers)];
        $vtCode = $vtCodes[($d + $k) % count($vtCodes)];
        $date = (clone $today)->modify("-{$d} days")->format('Y-m-d');
        $seq++;

        $items = [];
        $itemCount = 1 + ($seq % 3);
        $totW = 0; $totV = 0; $totQ = 0;
        for ($i = 0; $i < $itemCount; $i++) {
            $g = $goods[($seq + $i) % count($goods)];
            $qty = 5 + (($seq * 7 + $i * 13) % 40);
            $tw  = round($g[1] * $qty, 1);
            $tv  = round($g[2] * $qty, 3);
            $items[] = ['goods_name' => $g[0], 'quantity' => $qty, 'unit_weight' => $g[1], 'total_weight' => $tw, 'unit_volume' => $g[2], 'total_volume' => $tv, 'main_unit' => $g[3]];
            $totW += $tw; $totV += $tv; $totQ += $qty;
        }

        $basePrice = $pricing[$vtCode];
        $freight = round($basePrice * $totW, 2);
        $packFee = 25; $insFee = round(0.5 * $totW, 2);
        $otherTotal = $packFee + $insFee;

        $oid = (string) Str::uuid();
        $orderNo = 'SYP-FH-' . date('Ymd', strtotime($date)) . strtoupper(substr(Str::random(4), 0, 4));
        $orderRows[] = [
            'id' => $oid, 'customer_id' => $custIds[$cust['code']], 'customer_name' => $cust['name'],
            'vehicle_type_id' => $vtIds[$vtCode], 'order_no' => $orderNo,
            'delivery_date' => $date, 'sales_person' => $cust['sales'],
            'customer_short_name' => mb_substr($cust['name'], 0, 4),
            'customer_contact' => $cust['person'],
            'province' => $cust['prov'], 'province_code' => $cust['provCode'],
            'city' => $cust['city'], 'city_code' => $cust['cityCode'],
            'district' => $cust['dist'], 'district_code' => $cust['distCode'],
            'detail_address' => $cust['addr'], 'contact_name' => $cust['person'], 'contact_phone' => $cust['phone'],
            'total_weight' => $totW, 'total_volume' => $totV, 'total_quantity' => $totQ,
            'freight_amount' => $freight, 'other_fees_amount' => $otherTotal,
            'packaging_fee' => $packFee, 'insurance_fee' => $insFee,
            'image_recognized' => 1, 'merge_status' => 'none',
            'creator_id' => 'admin-demo', 'created_at' => $date . ' 09:' . str_pad($k * 17, 2, '0', STR_PAD_LEFT) . ':00', 'updated_at' => $now,
        ];
        foreach ($items as $it) {
            $itemRows[] = array_merge($it, [
                'id' => (string) Str::uuid(), 'order_id' => $oid, 'pieces' => 1,
                'batch_no' => 'B' . date('ymd', strtotime($date)),
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // 报价单（由发货单生成）
        $cycleDays = ['广东省' => 1, '浙江省' => 2, '上海市' => 2, '北京市' => 3, '四川省' => 4][$cust['prov']] ?? 2;
        $estDate = date('Y-m-d', strtotime($date . " +{$cycleDays} days"));
        $total = round($freight + $otherTotal, 2);
        $quoteRows[] = [
            'id' => (string) Str::uuid(), 'order_id' => $oid, 'customer_id' => $custIds[$cust['code']],
            'quotation_no' => 'QUO-' . date('Ymd', strtotime($date)) . strtoupper(substr(Str::random(4), 0, 4)),
            'customer_name' => $cust['name'], 'sales_person' => $cust['sales'],
            'contact_name' => $cust['person'], 'contact_phone' => $cust['phone'],
            'province' => $cust['prov'], 'province_code' => $cust['provCode'],
            'city' => $cust['city'], 'city_code' => $cust['cityCode'],
            'district' => $cust['dist'], 'district_code' => $cust['distCode'],
            'detail_address' => $cust['addr'],
            'vehicle_type_id' => $vtIds[$vtCode],
            'vehicle_type_name' => ['NORMAL' => '常温车', 'INSULATED' => '保温车', 'REFRIGERATED' => '冷藏车', 'SPECIAL' => '专车'][$vtCode],
            'goods_name' => $items[0]['goods_name'],
            'source_order_no' => $orderNo, 'delivery_date' => $date,
            'invoice_status' => $seq % 3 === 0 ? 'invoiced' : 'uninvoiced',
            'charge_weight' => $totW, 'actual_weight' => $totW, 'volume_weight' => $totV,
            'freight_amount' => $freight, 'other_fees' => json_encode([['name' => '包装费', 'amount' => $packFee], ['name' => '保价费', 'amount' => $insFee]], JSON_UNESCAPED_UNICODE),
            'other_fees_total' => $otherTotal, 'discount_amount' => 0,
            'total_amount' => $total, 'final_amount' => $total,
            'transport_cycle_days' => $cycleDays, 'estimated_arrival_date' => $estDate,
            'status' => 'confirmed', 'version' => 1,
            'created_by' => 'admin-demo',
            'created_at' => $date . ' 10:00:00', 'updated_at' => $now,
        ];
    }
}

// 按外键依赖顺序清理：先子表后主表
DB::statement('PRAGMA foreign_keys = OFF');
DB::table('order_items')->delete();
DB::table('quotations')->delete();
DB::table('order_merge_group_items')->delete();
DB::table('order_merge_groups')->delete();
DB::table('orders')->delete();
DB::statement('PRAGMA foreign_keys = ON');

// 插入主表（orders），再插入子表（items、quotations）
DB::table('orders')->insert($orderRows);
DB::table('order_items')->insert($itemRows);
DB::table('quotations')->insert($quoteRows);

echo "发货单: " . count($orderRows) . " 条 / 明细 " . count($itemRows) . " 条\n";
echo "报价单: " . count($quoteRows) . " 条\n";

// ---------- 7. 回执单对比（部分订单已回执） ----------
$receiptCount = 0;
foreach (DB::table('orders')->limit(20)->get() as $o) {
    $rDate = date('Y-m-d', strtotime($o->delivery_date . ' +' . (1 + ($receiptCount % 3)) . ' days'));
    DB::table('orders')->where('id', $o->id)->update([
        'transport_no' => 'SF' . strtoupper(substr(Str::random(10), 0, 10)),
        'receipt_date' => $rDate,
        'receipt_time' => $rDate . ' 15:30:00',
        'is_on_time' => 1,
        'is_damaged' => $receiptCount % 7 === 0 ? 1 : 0,
        'has_receipt' => 1,
    ]);
    $receiptCount++;
}
echo "已回执订单: $receiptCount 条\n";

echo "\n== 完成 ==\n";
foreach (['orders', 'order_items', 'quotations', 'customers', 'vehicle_types', 'freight_rules', 'other_fee_rules', 'transport_cycles'] as $t) {
    echo str_pad($t, 22) . DB::table($t)->count() . PHP_EOL;
}
