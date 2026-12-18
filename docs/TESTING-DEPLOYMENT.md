# 运费计算系统 - 测试与部署文档

## 1. 测试策略

### 1.1 测试类型

| 测试类型 | 工具 | 覆盖范围 | 执行时机 |
|----------|------|----------|----------|
| 单元测试 | PHPUnit / Vitest | 单个函数/方法 | 开发阶段 |
| 集成测试 | PHPUnit / Cypress | API接口/组件交互 | 提交前 |
| 端到端测试 | Cypress / Playwright | 完整业务流程 | 发布前 |
| 性能测试 | Apache Bench / k6 | 系统性能指标 | 上线前 |

### 1.2 后端测试

#### 1.2.1 单元测试示例

```php
<?php
// tests/Unit/Services/FreightCalculationServiceTest.php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\FreightCalculationService;
use App\Models\DeliveryOrder;
use App\Models\PricingRule;

class FreightCalculationServiceTest extends TestCase
{
    protected $freightService;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->freightService = new FreightCalculationService();
    }
    
    /** @test */
    public function it_calculates_fixed_freight_correctly()
    {
        // 准备数据
        $order = DeliveryOrder::factory()->make([
            'province' => '广东省',
            'city' => '深圳市',
            'vehicle_type' => '4.2米'
        ]);
        
        PricingRule::factory()->create([
            'province' => '广东省',
            'city' => '深圳市',
            'vehicle_type' => '4.2米',
            'calculation_type' => 'fixed',
            'base_price' => 500.00
        ]);
        
        // 执行计算
        $result = $this->freightService->calculate($order);
        
        // 验证结果
        $this->assertEquals(500.00, $result['freight_amount']);
    }
    
    /** @test */
    public function it_applies_bulk_discount_correctly()
    {
        $order = DeliveryOrder::factory()->make();
        
        PricingRule::factory()->create([
            'calculation_type' => 'fixed',
            'base_price' => 1000.00,
            'is_bulk_discount' => true,
            'bulk_discount_rate' => 0.9
        ]);
        
        $result = $this->freightService->calculate($order);
        
        // 验证折扣后价格：1000 * 0.9 = 900
        $this->assertEquals(900.00, $result['freight_amount']);
    }
}
```

#### 1.2.2 API测试示例

```php
<?php
// tests/Feature/Api/CustomerControllerTest.php

namespace Tests\Feature\Api;

use Tests\TestCase;
use App\Models\User;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;

class CustomerControllerTest extends TestCase
{
    use RefreshDatabase;
    
    protected $user;
    
    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }
    
    /** @test */
    public function it_can_list_customers()
    {
        Customer::factory()->count(5)->create();
        
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/customers');
        
        $response->assertStatus(200)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'items' => [
                        '*' => ['id', 'name', 'phone', 'sales_person']
                    ],
                    'pagination'
                ]
            ]);
    }
    
    /** @test */
    public function it_can_create_customer()
    {
        $data = [
            'name' => '测试客户',
            'phone' => '13800138000',
            'sales_person' => '张三',
            'province' => '广东省',
            'city' => '深圳市'
        ];
        
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/customers', $data);
        
        $response->assertStatus(201)
            ->assertJson(['success' => true]);
        
        $this->assertDatabaseHas('customers', $data);
    }
    
    /** @test */
    public function it_validates_required_fields()
    {
        $response = $this->actingAs($this->user)
            ->postJson('/api/v1/customers', []);
        
        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'sales_person', 'province', 'city']);
    }
}
```

#### 1.2.3 运行测试

```bash
# 运行所有测试
php artisan test

# 运行特定测试文件
php artisan test tests/Unit/Services/FreightCalculationServiceTest.php

# 运行特定测试方法
php artisan test --filter=it_calculates_fixed_freight_correctly

# 生成测试覆盖率报告
php artisan test --coverage --coverage-html=coverage
```

### 1.3 前端测试

#### 1.3.1 组件测试示例

```javascript
// src/components/__tests__/RegionSelector.spec.js
import { describe, it, expect, vi } from 'vitest'
import { mount } from '@vue/test-utils'
import RegionSelector from '../RegionSelector.vue'
import * as api from '@/api/region'

// Mock API
vi.mock('@/api/region', () => ({
  getProvinces: vi.fn(() => Promise.resolve([
    { code: '440000', name: '广东省' }
  ])),
  getCities: vi.fn(() => Promise.resolve([
    { code: '440300', name: '深圳市' }
  ]))
}))

describe('RegionSelector', () => {
  it('renders province options correctly', async () => {
    const wrapper = mount(RegionSelector, {
      props: {
        modelValue: {}
      }
    })
    
    await wrapper.vm.$nextTick()
    
    const options = wrapper.findAll('.province-option')
    expect(options.length).toBeGreaterThan(0)
  })
  
  it('emits update event when selection changes', async () => {
    const wrapper = mount(RegionSelector, {
      props: {
        modelValue: {}
      }
    })
    
    await wrapper.find('.province-select').setValue('440000')
    
    expect(wrapper.emitted('update:modelValue')).toBeTruthy()
  })
})
```

#### 1.3.2 E2E测试示例

```javascript
// cypress/e2e/delivery-order.cy.js
describe('Delivery Order Management', () => {
  beforeEach(() => {
    cy.login('admin', 'password')
  })
  
  it('creates a new delivery order', () => {
    cy.visit('/orders/create')
    
    // 填写表单
    cy.get('[data-test=customer-select]').click()
    cy.get('.el-select-dropdown__item').first().click()
    
    cy.get('[data-test=delivery-date]').type('2024-03-20')
    cy.get('[data-test=vehicle-type]').select('4.2米')
    
    // 添加商品
    cy.get('[data-test=add-item]').click()
    cy.get('[data-test=product-name]').last().type('测试商品')
    cy.get('[data-test=quantity]').last().type('10')
    
    // 提交
    cy.get('[data-test=submit]').click()
    
    // 验证
    cy.url().should('include', '/orders')
    cy.contains('创建成功')
  })
  
  it('calculates freight automatically', () => {
    cy.visit('/orders/create')
    
    // 选择客户（触发地址填充）
    cy.get('[data-test=customer-select]').click()
    cy.get('.el-select-dropdown__item').first().click()
    
    // 等待运费计算
    cy.get('[data-test=freight-amount]', { timeout: 5000 })
      .should('not.have.value', '0')
  })
})
```

#### 1.3.3 运行前端测试

```bash
# 运行单元测试
npm run test:unit

# 运行组件测试
npm run test:components

# 运行E2E测试
npm run test:e2e

# 运行所有测试
npm run test
```

## 2. 部署指南

### 2.1 环境准备

#### 2.1.1 服务器要求

| 组件 | 最低配置 | 推荐配置 |
|------|----------|----------|
| CPU | 2核 | 4核+ |
| 内存 | 4GB | 8GB+ |
| 磁盘 | 50GB SSD | 100GB+ SSD |
| 带宽 | 5Mbps | 10Mbps+ |

#### 2.1.2 软件环境

```bash
# Ubuntu 22.04 LTS

# 更新系统
sudo apt update && sudo apt upgrade -y

# 安装基础工具
sudo apt install -y curl wget git unzip nginx

# 安装PHP 8.1
sudo apt install -y software-properties-common
sudo add-apt-repository ppa:ondrej/php
sudo apt update
sudo apt install -y php8.1 php8.1-fpm php8.1-mysql php8.1-sqlite3 \
    php8.1-mbstring php8.1-xml php8.1-bcmath php8.1-json php8.1-zip \
    php8.1-gd php8.1-curl

# 安装Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# 安装MySQL
sudo apt install -y mysql-server
sudo mysql_secure_installation

# 安装Redis（可选）
sudo apt install -y redis-server

# 安装Node.js
 curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs

# 安装Python（OCR依赖）
sudo apt install -y python3 python3-pip
pip3 install paddleocr paddlepaddle
```

### 2.2 生产环境部署

#### 2.2.1 代码部署

```bash
# 创建项目目录
sudo mkdir -p /var/www/truck
cd /var/www/truck

# 克隆代码（或使用CI/CD部署）
sudo git clone <repository-url> .

# 设置权限
sudo chown -R www-data:www-data /var/www/truck
sudo chmod -R 755 /var/www/truck
sudo chmod -R 775 /var/www/truck/backend/storage
sudo chmod -R 775 /var/www/truck/backend/bootstrap/cache
```

#### 2.2.2 后端配置

```bash
cd /var/www/truck/backend

# 安装依赖
sudo -u www-data composer install --no-dev --optimize-autoloader

# 配置环境
sudo -u www-data cp .env.production .env
sudo -u www-data nano .env

# 生成密钥
sudo -u www-data php artisan key:generate

# 运行迁移
sudo -u www-data php artisan migrate --force

# 优化
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache

# 创建存储链接
sudo -u www-data php artisan storage:link
```

**.env.production 示例：**

```env
APP_NAME=运费计算系统
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://truck.example.com

LOG_CHANNEL=daily
LOG_LEVEL=error

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=truck_production
DB_USERNAME=truck_user
DB_PASSWORD=your_secure_password

BROADCAST_DRIVER=log
CACHE_DRIVER=redis
FILESYSTEM_DISK=local
QUEUE_CONNECTION=redis
SESSION_DRIVER=redis
SESSION_LIFETIME=120

REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

OCR_ENGINE=paddle
OCR_LANGUAGE=ch
```

#### 2.2.3 前端构建

```bash
cd /var/www/truck/frontend

# 安装依赖
npm ci

# 构建生产版本
npm run build

# 确保构建输出目录存在
ls -la dist/
```

#### 2.2.4 Nginx配置

```nginx
# /etc/nginx/sites-available/truck
server {
    listen 80;
    server_name truck.example.com;
    return 301 https://$server_name$request_uri;
}

server {
    listen 443 ssl http2;
    server_name truck.example.com;
    
    root /var/www/truck/frontend/dist;
    index index.html;
    
    # SSL证书
    ssl_certificate /etc/nginx/ssl/truck.crt;
    ssl_certificate_key /etc/nginx/ssl/truck.key;
    ssl_protocols TLSv1.2 TLSv1.3;
    ssl_ciphers HIGH:!aNULL:!MD5;
    
    # 前端路由支持
    location / {
        try_files $uri $uri/ /index.html;
        expires 1d;
        add_header Cache-Control "public, immutable";
    }
    
    # 静态资源缓存
    location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg|woff|woff2)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }
    
    # API代理
    location /api {
        proxy_pass http://127.0.0.1:8000;
        proxy_http_version 1.1;
        proxy_set_header Upgrade $http_upgrade;
        proxy_set_header Connection 'upgrade';
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
        proxy_cache_bypass $http_upgrade;
    }
    
    # 存储文件访问
    location /storage {
        alias /var/www/truck/backend/storage/app/public;
    }
}
```

启用配置：

```bash
sudo ln -s /etc/nginx/sites-available/truck /etc/nginx/sites-enabled/
sudo nginx -t
sudo systemctl restart nginx
```

#### 2.2.5 PHP-FPM配置

```ini
; /etc/php/8.1/fpm/pool.d/www.conf

; 用户和组
user = www-data
group = www-data

; 监听方式
listen = /run/php/php8.1-fpm.sock
listen.owner = www-data
listen.group = www-data

; 进程管理
pm = dynamic
pm.max_children = 50
pm.start_servers = 5
pm.min_spare_servers = 5
pm.max_spare_servers = 35
pm.max_requests = 500

; 超时设置
request_timeout = 300
```

重启PHP-FPM：

```bash
sudo systemctl restart php8.1-fpm
```

#### 2.2.6 Supervisor配置（队列处理）

```ini
; /etc/supervisor/conf.d/truck-worker.conf
[program:truck-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/truck/backend/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/truck/backend/storage/logs/worker.log
stopwaitsecs=3600
```

启动Supervisor：

```bash
sudo supervisorctl reread
sudo supervisorctl update
sudo supervisorctl start truck-worker:*
```

### 2.3 Docker部署（可选）

#### 2.3.1 Docker Compose配置

```yaml
# docker-compose.yml
version: '3.8'

services:
  app:
    build:
      context: ./backend
      dockerfile: Dockerfile
    container_name: truck-app
    restart: unless-stopped
    working_dir: /var/www
    volumes:
      - ./backend:/var/www
      - ./docker/php/local.ini:/usr/local/etc/php/conf.d/local.ini
    networks:
      - truck-network
    depends_on:
      - mysql
      - redis

  nginx:
    image: nginx:alpine
    container_name: truck-nginx
    restart: unless-stopped
    ports:
      - "80:80"
      - "443:443"
    volumes:
      - ./backend:/var/www
      - ./frontend/dist:/var/www/frontend
      - ./docker/nginx:/etc/nginx/conf.d
      - ./docker/ssl:/etc/nginx/ssl
    networks:
      - truck-network
    depends_on:
      - app

  mysql:
    image: mysql:8.0
    container_name: truck-mysql
    restart: unless-stopped
    environment:
      MYSQL_DATABASE: truck
      MYSQL_ROOT_PASSWORD: your_root_password
      MYSQL_USER: truck_user
      MYSQL_PASSWORD: your_password
    volumes:
      - mysql-data:/var/lib/mysql
      - ./docker/mysql/my.cnf:/etc/mysql/my.cnf
    ports:
      - "3306:3306"
    networks:
      - truck-network

  redis:
    image: redis:alpine
    container_name: truck-redis
    restart: unless-stopped
    volumes:
      - redis-data:/data
    ports:
      - "6379:6379"
    networks:
      - truck-network

  queue-worker:
    build:
      context: ./backend
      dockerfile: Dockerfile
    container_name: truck-worker
    restart: unless-stopped
    command: php artisan queue:work --sleep=3 --tries=3
    working_dir: /var/www
    volumes:
      - ./backend:/var/www
    networks:
      - truck-network
    depends_on:
      - mysql
      - redis

volumes:
  mysql-data:
  redis-data:

networks:
  truck-network:
    driver: bridge
```

#### 2.3.2 Dockerfile

```dockerfile
# backend/Dockerfile
FROM php:8.1-fpm

# 安装依赖
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    git \
    curl \
    libonig-dev \
    libxml2-dev \
    libpq-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql mbstring zip exif pcntl bcmath opcache

# 安装Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# 设置工作目录
WORKDIR /var/www

# 复制代码
COPY . .

# 安装依赖
RUN composer install --no-dev --optimize-autoloader

# 设置权限
RUN chown -R www-data:www-data /var/www \
    && chmod -R 755 /var/www/storage \
    && chmod -R 755 /var/www/bootstrap/cache

# 暴露端口
EXPOSE 9000

CMD ["php-fpm"]
```

#### 2.3.3 部署命令

```bash
# 构建并启动
docker-compose up -d --build

# 运行迁移
docker-compose exec app php artisan migrate --force

# 查看日志
docker-compose logs -f app
```

## 3. 监控与维护

### 3.1 日志管理

```bash
# 查看应用日志
tail -f /var/www/truck/backend/storage/logs/laravel.log

# 查看Nginx日志
tail -f /var/log/nginx/access.log
tail -f /var/log/nginx/error.log

# 查看PHP-FPM日志
tail -f /var/log/php8.1-fpm.log

# 日志轮转配置
sudo logrotate -f /etc/logrotate.d/nginx
```

### 3.2 性能监控

```bash
# 安装监控工具（可选）
# Prometheus + Grafana
# 或 New Relic / Datadog

# 查看系统资源
htop
iostat -x 1

# 查看MySQL性能
mysqladmin -u root -p extended-status
mysqladmin -u root -p processlist
```

### 3.3 备份策略

```bash
# 数据库备份脚本
#!/bin/bash
# /var/www/truck/backup/backup.sh

DATE=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/var/backups/truck"
DB_NAME="truck_production"
DB_USER="backup_user"
DB_PASS="backup_password"

# 创建备份目录
mkdir -p $BACKUP_DIR

# 备份数据库
mysqldump -u$DB_USER -p$DB_PASS --single-transaction $DB_NAME | gzip > $BACKUP_DIR/db_$DATE.sql.gz

# 备份上传文件
tar -czf $BACKUP_DIR/storage_$DATE.tar.gz /var/www/truck/backend/storage/app

# 删除7天前的备份
find $BACKUP_DIR -name "*.gz" -mtime +7 -delete

# 同步到远程（可选）
rsync -avz $BACKUP_DIR remote-server:/backups/truck/
```

添加定时任务：

```bash
# 编辑crontab
crontab -e

# 每天凌晨2点执行备份
0 2 * * * /var/www/truck/backup/backup.sh >> /var/log/truck-backup.log 2>&1
```

### 3.4 更新部署

```bash
# 更新代码
cd /var/www/truck
sudo -u www-data git pull

# 更新后端
cd backend
sudo -u www-data composer install --no-dev --optimize-autoloader
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan config:cache
sudo -u www-data php artisan route:cache
sudo -u www-data php artisan view:cache

# 更新前端
cd ../frontend
npm ci
npm run build

# 重启服务
sudo systemctl restart php8.1-fpm
sudo systemctl restart nginx
```

## 4. 故障排查

### 4.1 常见问题

#### 4.1.1 500错误

```bash
# 检查PHP错误日志
tail -f /var/log/php8.1-fpm.log

# 检查Laravel日志
tail -f /var/www/truck/backend/storage/logs/laravel.log

# 检查权限
ls -la /var/www/truck/backend/storage/
```

#### 4.1.2 数据库连接失败

```bash
# 检查MySQL状态
sudo systemctl status mysql

# 检查连接
mysql -u truck_user -p -h 127.0.0.1 truck_production

# 检查防火墙
sudo ufw status
```

#### 4.1.3 OCR识别失败

```bash
# 检查Python环境
python3 --version
pip3 list | grep paddle

# 测试OCR
python3 -c "from paddleocr import PaddleOCR; print('OCR OK')"

# 检查模型文件
ls -la /var/www/truck/backend/storage/app/ocr_models/
```

### 4.2 性能优化

```bash
# 启用OPcache
sudo nano /etc/php/8.1/fpm/php.ini

# 添加配置
opcache.enable=1
opcache.memory_consumption=256
opcache.interned_strings_buffer=16
opcache.max_accelerated_files=10000
opcache.revalidate_freq=2
opcache.validate_timestamps=0  # 生产环境设为0

# 重启PHP-FPM
sudo systemctl restart php8.1-fpm
```

## 5. 安全加固

### 5.1 服务器安全

```bash
# 配置防火墙
sudo ufw default deny incoming
sudo ufw default allow outgoing
sudo ufw allow ssh
sudo ufw allow http
sudo ufw allow https
sudo ufw enable

# 安装Fail2ban
sudo apt install fail2ban
sudo systemctl enable fail2ban
```

### 5.2 应用安全

```bash
# 定期更新依赖
sudo -u www-data composer audit
cd /var/www/truck/frontend && npm audit

# 检查文件权限
find /var/www/truck -type f -perm /o+w -exec ls -la {} \;
find /var/www/truck -type d -perm /o+w -exec ls -la {} \;
```

## 6. 附录

### 6.1 环境变量清单

| 变量名 | 说明 | 示例 |
|--------|------|------|
| APP_ENV | 应用环境 | production |
| APP_DEBUG | 调试模式 | false |
| DB_CONNECTION | 数据库类型 | mysql |
| DB_HOST | 数据库主机 | 127.0.0.1 |
| DB_DATABASE | 数据库名 | truck_production |
| CACHE_DRIVER | 缓存驱动 | redis |
| QUEUE_CONNECTION | 队列驱动 | redis |
| OCR_ENGINE | OCR引擎 | paddle |

### 6.2 常用命令速查

```bash
# 应用命令
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan optimize:clear

# 数据库命令
php artisan migrate:fresh --seed
php artisan db:seed --class=UserSeeder

# 队列命令
php artisan queue:work
php artisan queue:restart

# 维护模式
php artisan down
php artisan up
```

### 6.3 联系支持

- **技术支持**: support@example.com
- **紧急联系**: +86-xxx-xxxx-xxxx
- **文档更新**: https://docs.truck.example.com
