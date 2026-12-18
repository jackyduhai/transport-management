<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class DeliveryOrder extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'orders';

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'customer_id',
        'customer_name',
        'customer_department_id',
        'vehicle_type_id',
        'order_no',
        'delivery_date',
        'sales_person',
        'source_order_no',
        'customer_short_name',
        'customer_contact',
        'province',
        'province_code',
        'city',
        'city_code',
        'district',
        'district_code',
        'detail_address',
        'contact_name',
        'contact_phone',
        'total_weight',
        'total_volume',
        'total_quantity',
        'freight_amount',
        'other_fees_amount',
        'packaging_fee',
        'insurance_fee',
        'upstairs_fee',
        'custom_fees',
        'other_fees_detail',
        'remark',
        'creator_id',
        'image_url',
        'image_recognized',
        'merge_status',
        'merge_group_id',
        'transport_no',
        'receipt_date',
        'receipt_time',
        'is_on_time',
        'is_damaged',
        'has_receipt',
        'not_on_time_reason',
    ];

    protected $casts = [
        'delivery_date' => 'date',
        'total_weight' => 'decimal:3',
        'total_volume' => 'decimal:6',
        'total_quantity' => 'integer',
        'freight_amount' => 'decimal:2',
        'packaging_fee' => 'decimal:2',
        'insurance_fee' => 'decimal:2',
        'upstairs_fee' => 'decimal:2',
        'custom_fees' => 'array',
        'other_fees_detail' => 'array',
        'image_recognized' => 'boolean',
        'receipt_date' => 'date',
        'receipt_time' => 'datetime',
        'is_on_time' => 'boolean',
        'is_damaged' => 'boolean',
        'has_receipt' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->order_no)) {
                $model->order_no = 'SO' . date('Ymd') . strtoupper(Str::random(6));
            }
        });
        // 保存后自动汇总：计算每个 item 的 total_weight 及订单总重量/体积/数量
        static::saved(function ($model) {
            $items = $model->items;
            if (!$items || $items->isEmpty()) {
                return;
            }
            $totalWeight = 0;
            $totalVolume = 0;
            $totalQuantity = 0;
            $itemsToUpdate = [];
            foreach ($items as $item) {
                $unitWeight = (float)($item->unit_weight ?? 0);
                $quantity = (float)($item->quantity ?? 0);
                $pieces = (int)($item->pieces ?? 0);
                $itemTotalWeight = (float)($item->total_weight ?? 0);
                // 兜底：total_weight 为 0 时，用 quantity（数量字段本身就是总重量），再回退 unit_weight × pieces
                $calcWeight = $itemTotalWeight;
                if ($calcWeight == 0) {
                    $calcWeight = $quantity ?: ($unitWeight * $pieces);
                }
                $unitVolume = (float)($item->unit_volume ?? 0);
                $itemTotalVolume = (float)($item->total_volume ?? 0);
                $calcVolume = $itemTotalVolume > 0 ? $itemTotalVolume : (($unitVolume * $quantity) ?: ($unitVolume * $pieces));
                // 只有和原始值不一致时才更新，避免不必要的 DB 重复触发事件
                if (round($itemTotalWeight, 3) != round($calcWeight, 3)
                    || round($itemTotalVolume, 6) != round($calcVolume, 6)
                ) {
                    $itemsToUpdate[$item->id] = [
                        'total_weight' => $calcWeight,
                        'total_volume' => $calcVolume,
                    ];
                }
                $totalWeight += $calcWeight;
                $totalVolume += $calcVolume;
                $totalQuantity += ($quantity ?: $pieces);
            }
            // 批量更新 items
            if (!empty($itemsToUpdate)) {
                foreach ($itemsToUpdate as $id => $data) {
                    \App\Models\OrderItem::where('id', $id)->update($data);
                }
            }
            // 更新订单主表总重量（避免 仅当差值超过 0.001 时才更新
            $currentTotalW = (float)($model->total_weight ?? 0);
            $currentTotalV = (float)($model->total_volume ?? 0);
            $currentTotalQ = (int)($model->total_quantity ?? 0);
            if (
                abs($currentTotalW - $totalWeight) > 0.001
                || abs($currentTotalV - $totalVolume) > 0.000001
                || $currentTotalQ != $totalQuantity
            ) {
                $model->withoutEvents(function () use ($model, $totalWeight, $totalVolume, $totalQuantity) {
                    $model->total_weight = $totalWeight;
                    $model->total_volume = $totalVolume;
                    $model->total_quantity = $totalQuantity;
                    $model->save();
                });
            }
        });
    }

    /**
     * 获取完整地址
     */
    public function getFullAddressAttribute(): string
    {
        $parts = array_filter([
            $this->province,
            $this->city,
            $this->district,
            $this->detail_address
        ]);
        return implode('', $parts);
    }

    // 客户管理模块已移除，取消 customer 关联
    // public function customer()
    // {
    //     return $this->belongsTo(Customer::class);
    // }

    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function customerDepartment()
    {
        return $this->belongsTo(CustomerDepartment::class, 'customer_department_id');
    }

    public function mergeGroup()
    {
        return $this->belongsTo(OrderMergeGroup::class, 'merge_group_id');
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class, 'order_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /**
     * 获取计费重量（减去免运费产品重量）
     */
    public function getChargeWeightAttribute(): float
    {
        $freeFreightWeight = $this->items()
            ->where('is_free_freight', true)
            ->sum('total_weight');

        return max(0, $this->total_weight - $freeFreightWeight);
    }
}
