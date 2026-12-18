<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class TransportCycle extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'province_code',
        'province_name',
        'city_code',
        'city_name',
        'cycle_days',
        'is_active',
        'remark',
    ];

    protected $casts = [
        'cycle_days' => 'integer',
        'is_active' => 'boolean',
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

    /**
     * 根据省份代码和城市代码查找运输周期
     */
    public static function findByRegion(string $provinceCode, string $cityCode): ?self
    {
        return self::active()
            ->where('province_code', $provinceCode)
            ->where('city_code', $cityCode)
            ->first();
    }

    /**
     * 根据省份名称和城市名称查找运输周期
     */
    public static function findByRegionName(string $provinceName, string $cityName): ?self
    {
        return self::active()
            ->where('province_name', $provinceName)
            ->where('city_name', $cityName)
            ->first();
    }
}
