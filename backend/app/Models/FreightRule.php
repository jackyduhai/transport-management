<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class FreightRule extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'region_code',
        'region_name',
        'region_level',
        'vehicle_type_id',
        'pricing_type',
        'price',
        'currency',
        'is_active',
        'effective_date',
        'expiry_date',
    ];

    protected $casts = [
        'pricing_type' => 'string',
        'price' => 'decimal:2',
        'is_active' => 'boolean',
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
        });
    }

    public function vehicleType()
    {
        return $this->belongsTo(VehicleType::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('effective_date')
                    ->orWhere('effective_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('expiry_date')
                    ->orWhere('expiry_date', '>=', now());
            });
    }

    /**
     * 批量打折
     */
    public static function batchDiscount(array $regionCodes, array $vehicleTypeIds, float $discountRate)
    {
        return self::whereIn('region_code', $regionCodes)
            ->whereIn('vehicle_type_id', $vehicleTypeIds)
            ->update(['price' => DB::raw("price * {$discountRate}")]);
    }

    /**
     * 批量指定价格
     */
    public static function batchSetPrice(array $regionCodes, array $vehicleTypeIds, string $pricingType, float $price)
    {
        return self::whereIn('region_code', $regionCodes)
            ->whereIn('vehicle_type_id', $vehicleTypeIds)
            ->update([
                'pricing_type' => $pricingType,
                'price' => $price
            ]);
    }
}
