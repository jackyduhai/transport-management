<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class DatabaseCompatibilityProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        try {
            // 检测当前数据库驱动
            $driver = DB::getDriverName();
            
            // 设置默认字符串长度（MySQL索引限制）
            if ($driver === 'mysql') {
                Schema::defaultStringLength(191);
            }
            
            // 注册自定义数据库宏
            $this->registerDatabaseMacros();
        } catch (\Exception $e) {
            // 数据库连接失败时跳过（开发环境可能缺少驱动）
            \Log::warning('Database connection skipped: ' . $e->getMessage());
        }
    }
    
    /**
     * 注册数据库兼容性宏
     */
    protected function registerDatabaseMacros(): void
    {
        // 获取当前数据库类型
        DB::macro('dbType', function () {
            return DB::getDriverName();
        });
        
        // 检查是否为 SQLite
        DB::macro('isSQLite', function () {
            return DB::getDriverName() === 'sqlite';
        });
        
        // 检查是否为 MySQL
        DB::macro('isMySQL', function () {
            return DB::getDriverName() === 'mysql';
        });
        
        // 获取数据库特定的日期格式
        DB::macro('dateFormat', function () {
            return DB::getDriverName() === 'sqlite' 
                ? 'Y-m-d H:i:s' 
                : 'Y-m-d H:i:s';
        });
        
        // JSON 查询兼容
        DB::macro('jsonExtract', function ($column, $path) {
            if (DB::getDriverName() === 'sqlite') {
                return DB::raw("json_extract({$column}, '{$path}')");
            }
            return DB::raw("JSON_UNQUOTE(JSON_EXTRACT({$column}, '{$path}'))");
        });
        
        // JSON 包含查询兼容
        DB::macro('jsonContains', function ($column, $value) {
            if (DB::getDriverName() === 'sqlite') {
                return DB::raw("{$column} LIKE '%\"{$value}\"%'");
            }
            return DB::raw("JSON_CONTAINS({$column}, '\"{$value}\"')");
        });
    }
}
