<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class PricingRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'rule_name',
        'rule_code',
        'priority',
        'status',
        'pricing_type',
        'first_weight',
        'first_price',
        'continued_weight',
        'continued_price',
        'minimum_charge',
        'region_scope',
        'product_types',
        'customer_levels',
        'weight_range_min',
        'weight_range_max',
        'effective_date',
        'expiry_date',
        'remark',
    ];

    protected $casts = [
        'priority' => 'integer',
        'first_weight' => 'decimal:3',
        'first_price' => 'decimal:2',
        'continued_weight' => 'decimal:3',
        'continued_price' => 'decimal:2',
        'minimum_charge' => 'decimal:2',
        'weight_range_min' => 'decimal:3',
        'weight_range_max' => 'decimal:3',
        'region_scope' => 'array',
        'product_types' => 'array',
        'customer_levels' => 'array',
        'effective_date' => 'date',
        'expiry_date' => 'date',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = (string) Str::uuid();
            }
            if (empty($model->rule_code)) {
                $model->rule_code = 'RULE-' . date('Ymd') . strtoupper(Str::random(4));
            }
        });
    }

    public function quotations()
    {
        return $this->hasMany(Quotation::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
            ->where(function ($q) {
                $q->whereNull('effective_date')
                    ->orWhere('effective_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', now());
            });
    }
}
