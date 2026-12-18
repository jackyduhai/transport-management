<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class OrderItem extends Model
{
    use HasFactory;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'order_id',
        'goods_name',
        'quantity',
        'pieces',
        'unit_weight',
        'total_weight',
        'unit_volume',
        'total_volume',
        'main_unit',
        'batch_no',
        'location',
        'is_heat_preservation',
        'is_chartered',
        'is_dangerous',
        'is_free_freight',
        'item_remark',
    ];

    protected $casts = [
        'quantity' => 'integer',
        'pieces' => 'integer',
        'unit_weight' => 'decimal:3',
        'total_weight' => 'decimal:3',
        'unit_volume' => 'decimal:6',
        'total_volume' => 'decimal:6',
        'is_heat_preservation' => 'boolean',
        'is_chartered' => 'boolean',
        'is_dangerous' => 'boolean',
        'is_free_freight' => 'boolean',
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

    public function order()
    {
        return $this->belongsTo(DeliveryOrder::class, 'order_id');
    }
}
