<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class OtherFeeRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'fee_code',
        'fee_name',
        'pricing_type',
        'unit_price',
        'unit',
        'is_preset',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'is_preset' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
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

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopePreset($query)
    {
        return $query->where('is_preset', true);
    }

    /**
     * 计算费用
     */
    public function calculateFee(float $quantity, float $weight = 0): float
    {
        switch ($this->pricing_type) {
            case 'per_time':
            case 'per_batch':
                return $this->unit_price;
            case 'per_weight':
                return $this->unit_price * $weight;
            case 'per_quantity':
                return $this->unit_price * $quantity;
            default:
                return 0;
        }
    }
}
