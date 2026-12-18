<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Schema\Blueprint;

trait HasDatabaseCompatibility
{
    /**
     * 获取当前数据库驱动名称
     */
    protected function dbDriver(): string
    {
        return DB::getDriverName();
    }
    
    /**
     * 检查是否为 SQLite
     */
    protected function isSQLite(): bool
    {
        return $this->dbDriver() === 'sqlite';
    }
    
    /**
     * 检查是否为 MySQL
     */
    protected function isMySQL(): bool
    {
        return $this->dbDriver() === 'mysql';
    }
    
    /**
     * 获取兼容的 UUID 列定义
     */
    protected function uuidColumn(Blueprint $table, string $name = 'id'): void
    {
        if ($this->isSQLite()) {
            // SQLite 使用 TEXT 存储 UUID
            $table->string($name, 36)->primary();
        } else {
            // MySQL 使用 CHAR(36) 存储 UUID
            $table->char($name, 36)->primary();
        }
    }
    
    /**
     * 获取兼容的外键 UUID 列定义
     */
    protected function foreignUuidColumn(Blueprint $table, string $name): void
    {
        if ($this->isSQLite()) {
            $table->string($name, 36)->index();
        } else {
            $table->char($name, 36)->index();
        }
    }
    
    /**
     * 获取兼容的 JSON 列定义
     */
    protected function jsonColumn(Blueprint $table, string $name, bool $nullable = true): void
    {
        if ($this->isSQLite()) {
            // SQLite 使用 TEXT 存储 JSON
            $nullable 
                ? $table->text($name)->nullable()
                : $table->text($name);
        } else {
            $nullable
                ? $table->json($name)->nullable()
                : $table->json($name);
        }
    }
    
    /**
     * 获取兼容的 ENUM 列定义
     */
    protected function enumColumn(Blueprint $table, string $name, array $values, ?string $default = null): void
    {
        if ($this->isSQLite()) {
            // SQLite 不支持 ENUM，使用 TEXT + CHECK 约束
            $col = $table->string($name, 50);
            if ($default !== null) {
                $col->default($default);
            }
        } else {
            $col = $table->enum($name, $values);
            if ($default !== null) {
                $col->default($default);
            }
        }
    }
    
    /**
     * 获取兼容的 DECIMAL 列定义
     */
    protected function decimalColumn(Blueprint $table, string $name, int $total = 10, int $places = 2, $default = 0): void
    {
        $table->decimal($name, $total, $places)->default($default);
    }
    
    /**
     * 获取兼容的软删除列定义
     */
    protected function softDeletesCompatible(Blueprint $table): void
    {
        if ($this->isSQLite()) {
            $table->dateTime('deleted_at')->nullable();
        } else {
            $table->softDeletes();
        }
    }
    
    /**
     * 获取兼容的时间戳列定义
     */
    protected function timestampsCompatible(Blueprint $table): void
    {
        if ($this->isSQLite()) {
            $table->dateTime('created_at')->default(DB::raw('CURRENT_TIMESTAMP'));
            $table->dateTime('updated_at')->default(DB::raw('CURRENT_TIMESTAMP'));
        } else {
            $table->timestamps();
        }
    }
    
    /**
     * 获取兼容的 ON UPDATE 时间戳
     */
    protected function timestampOnUpdate(Blueprint $table, string $name = 'updated_at'): void
    {
        if ($this->isMySQL()) {
            $table->timestamp($name)->default(DB::raw('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'));
        } else {
            $table->dateTime($name)->default(DB::raw('CURRENT_TIMESTAMP'));
        }
    }
    
    /**
     * 获取数据库特定的日期格式
     */
    protected function dateFormat(): string
    {
        return 'Y-m-d H:i:s';
    }
    
    /**
     * 获取数据库特定的当前时间表达式
     */
    protected function nowExpression(): string
    {
        return $this->isSQLite() 
            ? "datetime('now')" 
            : 'NOW()';
    }
    
    /**
     * 获取数据库特定的 UUID 生成表达式
     */
    protected function uuidExpression(): string
    {
        return $this->isSQLite()
            ? "lower(hex(randomblob(16)))"
            : 'UUID()';
    }
    
    /**
     * 获取 JSON 查询表达式
     */
    protected function jsonExtract(string $column, string $path): string
    {
        if ($this->isSQLite()) {
            return "json_extract({$column}, '{$path}')";
        }
        return "JSON_UNQUOTE(JSON_EXTRACT({$column}, '{$path}'))";
    }
    
    /**
     * 获取 JSON 包含条件
     */
    protected function jsonContains(string $column, string $value): string
    {
        if ($this->isSQLite()) {
            return "{$column} LIKE '%\"{$value}\"%'";
        }
        return "JSON_CONTAINS({$column}, '\"{$value}\"')";
    }
}
