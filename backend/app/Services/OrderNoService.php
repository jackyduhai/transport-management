<?php

namespace App\Services;

class OrderNoService
{
    /**
     * 规范化发货单号格式。
     *
     * 将形如以下格式统一为 SYP-FH-{数字}：
     *   - SYP-FH202606240471
     *   - SYP-FH-202606240472
     *   - SYPFH202606240471
     *   - SYP_FH_202606240471
     *
     * 不符合 SYP-FH 前缀规则的单号保持原样返回。
     *
     * @param string|null $orderNo
     * @return string|null
     */
    public static function normalize(?string $orderNo): ?string
    {
        if ($orderNo === null) {
            return null;
        }

        $orderNo = trim($orderNo);
        if ($orderNo === '') {
            return '';
        }

        // 匹配 SYP-FH 前缀及其变体，后面紧跟数字
        if (preg_match('/^(SYP)[\s\-_]*(FH)[\s\-_]*(\d+)$/i', $orderNo, $matches)) {
            return strtoupper($matches[1]) . '-' . strtoupper($matches[2]) . '-' . $matches[3];
        }

        return $orderNo;
    }
}
