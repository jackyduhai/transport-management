<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class OrderMergeGroup extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'merge_no',
        'customer_id',
        'customer_name',
        'customer_department_id',
        'province',
        'province_code',
        'city',
        'city_code',
        'district',
        'district_code',
        'detail_address',
        'total_weight',
        'total_quantity',
        'total_volume',
        'vehicle_type_id',
        'vehicle_type_name',
        'freight_amount',
        'other_fees_total',
        'total_amount',
        'quotation_id',
        'status',
        'match_type',
        'remark',
        'creator_id',
    ];

    protected $casts = [
        'total_weight' => 'decimal:3',
        'total_volume' => 'decimal:6',
        'total_quantity' => 'integer',
        'freight_amount' => 'decimal:2',
        'other_fees_total' => 'decimal:2',
        'total_amount' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->merge_no)) {
                $model->merge_no = 'MG-' . date('Ymd') . '-' . strtoupper(Str::random(6));
            }
        });
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function department()
    {
        return $this->belongsTo(CustomerDepartment::class, 'customer_department_id');
    }

    public function items()
    {
        return $this->hasMany(OrderMergeGroupItem::class, 'merge_group_id');
    }

    public function quotation()
    {
        return $this->belongsTo(Quotation::class, 'quotation_id');
    }

    public function deliveryOrders()
    {
        return $this->hasMany(DeliveryOrder::class, 'merge_group_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
