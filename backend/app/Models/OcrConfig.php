<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class OcrConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'engine',
        'api_key',
        'secret_key',
        'access_key_id',
        'access_key_secret',
        'is_active',
        'last_updated_at',
        'updated_by',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'last_updated_at' => 'datetime',
    ];

    /**
     * 获取当前激活的OCR配置
     */
    public static function getActiveConfig(?string $engine = null): ?self
    {
        $query = self::where('is_active', true);

        if ($engine) {
            $query->where('engine', $engine);
        }

        return $query->orderByDesc('last_updated_at')->first();
    }

    /**
     * 设置API密钥（自动加密）
     */
    public function setApiKeyAttribute($value): void
    {
        $this->attributes['api_key'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * 获取API密钥（自动解密）
     */
    public function getApiKeyAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    /**
     * 设置Secret密钥（自动加密）
     */
    public function setSecretKeyAttribute($value): void
    {
        $this->attributes['secret_key'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * 获取Secret密钥（自动解密）
     */
    public function getSecretKeyAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    /**
     * 设置Access Key ID（自动加密）
     */
    public function setAccessKeyIdAttribute($value): void
    {
        $this->attributes['access_key_id'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * 获取Access Key ID（自动解密）
     */
    public function getAccessKeyIdAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    /**
     * 设置Access Key Secret（自动加密）
     */
    public function setAccessKeySecretAttribute($value): void
    {
        $this->attributes['access_key_secret'] = $value ? Crypt::encryptString($value) : null;
    }

    /**
     * 获取Access Key Secret（自动解密）
     */
    public function getAccessKeySecretAttribute($value): ?string
    {
        return $value ? Crypt::decryptString($value) : null;
    }

    /**
     * 获取脱敏后的API密钥
     */
    public function getMaskedApiKey(): ?string
    {
        $key = $this->api_key;
        if (!$key) return null;
        return substr($key, 0, 4) . '****' . substr($key, -4);
    }

    /**
     * 获取脱敏后的Secret密钥
     */
    public function getMaskedSecretKey(): ?string
    {
        $key = $this->secret_key;
        if (!$key) return null;
        return substr($key, 0, 4) . '****' . substr($key, -4);
    }
}
