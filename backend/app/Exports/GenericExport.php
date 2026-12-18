<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * 通用数据导出类
 */
class GenericExport implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    /**
     * 导出数据
     */
    protected $data;

    /**
     * 表头
     */
    protected $headings;

    /**
     * 创建导出实例
     */
    public function __construct(array $data)
    {
        $this->data = $data;
        
        // 自动提取表头
        if (!empty($data)) {
            $this->headings = array_keys($data[0]);
        } else {
            $this->headings = [];
        }
    }

    /**
     * 返回数据数组
     */
    public function array(): array
    {
        return $this->data;
    }

    /**
     * 返回表头
     */
    public function headings(): array
    {
        return $this->headings;
    }

    /**
     * 设置样式
     */
    public function styles(Worksheet $sheet)
    {
        // 表头样式
        $sheet->getStyle('A1:' . $sheet->getHighestColumn() . '1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => 'solid',
                'startColor' => ['rgb' => '3370FF'],
            ],
            'alignment' => [
                'horizontal' => 'center',
                'vertical' => 'center',
            ],
        ]);

        // 自动调整行高
        $sheet->getRowDimension(1)->setRowHeight(25);

        // 数据区域样式
        $lastRow = $sheet->getHighestRow();
        $lastColumn = $sheet->getHighestColumn();
        
        if ($lastRow > 1) {
            $sheet->getStyle('A2:' . $lastColumn . $lastRow)->applyFromArray([
                'alignment' => [
                    'vertical' => 'center',
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => 'thin',
                        'color' => ['rgb' => 'E5E6EB'],
                    ],
                ],
            ]);

            // 隔行变色
            for ($row = 2; $row <= $lastRow; $row++) {
                if ($row % 2 == 0) {
                    $sheet->getStyle('A' . $row . ':' . $lastColumn . $row)->applyFromArray([
                        'fill' => [
                            'fillType' => 'solid',
                            'startColor' => ['rgb' => 'F7F8FA'],
                        ],
                    ]);
                }
            }
        }

        return [];
    }

    /**
     * 设置列宽
     */
    public function columnWidths(): array
    {
        $widths = [];
        $column = 'A';
        
        foreach ($this->headings as $heading) {
            // 根据内容长度自动计算列宽
            $width = $this->calculateColumnWidth($heading);
            $widths[$column] = $width;
            $column++;
        }

        return $widths;
    }

    /**
     * 计算列宽
     */
    protected function calculateColumnWidth(string $heading): int
    {
        $length = mb_strlen($heading);
        
        // 根据字符长度计算列宽
        if ($length <= 5) {
            return 12;
        } elseif ($length <= 10) {
            return 18;
        } elseif ($length <= 15) {
            return 25;
        } else {
            return 30;
        }
    }
}
