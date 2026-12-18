<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderMergeGroupItem extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'merge_group_id',
        'order_id',
        'order_no',
        'customer_department_id',
        'department_name',
        'weight',
        'quantity',
        'volume',
        'sequence',
    ];

    protected $casts = [
        'weight' => 'decimal:3',
        'volume' => 'decimal:6',
        'quantity' => 'integer',
        'sequence' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
        });
    }

    public function mergeGroup()
    {
        return $this->belongsTo(OrderMergeGroup::class, 'merge_group_id');
    }

    public function order()
    {
        return $this->belongsTo(DeliveryOrder::class, 'order_id');
    }

    public function department()
    {
        return $this->belongsTo(CustomerDepartment::class, 'customer_department_id');
    }
}
