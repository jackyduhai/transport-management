<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'customer_code',
        'customer_name',
        'contact_phone',
        'contact_person',
        'sales_person',
        'department',
        'province',
        'city',
        'district',
        'detail_address',
        'has_departments',
        'remark',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'has_departments' => 'boolean',
    ];

    public function departments()
    {
        return $this->hasMany(CustomerDepartment::class, 'customer_id');
    }

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->customer_code)) {
                $model->customer_code = 'C' . date('Ymd') . strtoupper(Str::random(4));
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

    public function deliveryOrders()
    {
        return $this->hasMany(DeliveryOrder::class);
    }
}
