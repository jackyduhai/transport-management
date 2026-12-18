<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;
use App\Models\QuotationHistory;
use App\Models\User;

class Quotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'order_id',
        'merge_group_id',
        'customer_id',
        'customer_name',
        'quotation_no',
        'rule_id',
        'charge_weight',
        'actual_weight',
        'volume_weight',
        'freight_details',
        'other_fees',
        'other_fees_total',
        'discount_amount',
        'freight_amount',
        'total_amount',
        'final_amount',
        'transport_cycle_days',
        'estimated_arrival_date',
        'status',
        'version',
        'remark',
        'sales_person',
        'contact_name',
        'contact_phone',
        'province',
        'province_code',
        'city',
        'city_code',
        'district',
        'district_code',
        'detail_address',
        'vehicle_type_id',
        'vehicle_type_name',
        'goods_name',
        'source_order_no',
        'delivery_date',
        'invoice_status',
        'invoice_date',
        'created_by',
    ];

    protected $casts = [
        'charge_weight' => 'decimal:3',
        'actual_weight' => 'decimal:3',
        'volume_weight' => 'decimal:3',
        'other_fees_total' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'freight_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'final_amount' => 'decimal:2',
        'transport_cycle_days' => 'integer',
        'version' => 'integer',
        'freight_details' => 'array',
        'other_fees' => 'array',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->quotation_no)) {
                $model->quotation_no = 'QUO-' . date('Ymd') . strtoupper(Str::random(6));
            }
        });

        // 删除报价单时记录历史，避免 NOT NULL 约束失败
        static::deleting(function ($model) {
            // API 使用 sanctum guard；同时保留多重兜底，确保 operated_by 始终有值
            $operatorId = Auth::guard('sanctum')->id()
                ?: Auth::id()
                ?: $model->created_by;

            // 兜底：取第一个管理员用户，确保历史记录可写入
            if (!$operatorId) {
                $operatorId = User::where('role', 'admin')->value('id');
            }

            // 极端兜底：仍无操作人时，取任意可用用户，避免数据库约束报错
            if (!$operatorId) {
                $operatorId = User::value('id');
            }

            QuotationHistory::create([
                'quotation_id' => $model->id,
                'version' => $model->version ?? 1,
                'operation_type' => 'delete',
                'operation_data' => $model->toArray(),
                'diff_data' => [],
                'operated_by' => $operatorId,
                'operated_at' => now(),
                'remark' => '删除报价单',
            ]);
        });
    }

    public function order()
    {
        return $this->belongsTo(DeliveryOrder::class, 'order_id');
    }

    public function mergeGroup()
    {
        return $this->belongsTo(OrderMergeGroup::class, 'merge_group_id');
    }

    public function rule()
    {
        return $this->belongsTo(PricingRule::class);
    }

    public function histories()
    {
        return $this->hasMany(QuotationHistory::class, 'quotation_id');
    }
}
