<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FreightRulesExport implements FromCollection, WithHeadings, WithMapping, WithStyles
{
    protected $rules;

    public function __construct($rules)
    {
        $this->rules = $rules;
    }

    public function collection()
    {
        return $this->rules;
    }

    public function headings(): array
    {
        return [
            '区域代码',
            '区域名称',
            '区域级别',
            '车型',
            '计费类型',
            '价格',
            '货币',
            '生效日期',
            '失效日期',
            '更新时间',
        ];
    }

    public function map($rule): array
    {
        $regionLevelMap = [
            'province' => '省级',
            'city' => '市级',
            'district' => '区级',
        ];

        $pricingTypeMap = [
            'unit_price' => '单价（元/kg）',
            'fixed_price' => '固定价（元）',
        ];

        return [
            $rule->region_code,
            $rule->region_name,
            $regionLevelMap[$rule->region_level] ?? $rule->region_level,
            $rule->vehicleType->name ?? '',
            $pricingTypeMap[$rule->pricing_type] ?? $rule->pricing_type,
            $rule->price,
            $rule->currency,
            $rule->effective_date ? $rule->effective_date->format('Y-m-d') : '',
            $rule->expiry_date ? $rule->expiry_date->format('Y-m-d') : '',
            $rule->updated_at->format('Y-m-d H:i:s'),
        ];
    }

    public function styles(Worksheet $sheet)
    {
        return [
            1 => [
                'font' => ['bold' => true],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => 'E8F1FF'],
                ],
            ],
        ];
    }
}
