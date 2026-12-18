# 性能优化文档

## 前端性能优化

### 1. 代码分割（Code Splitting）

#### 路由懒加载
所有页面组件均采用懒加载方式，按需加载：

```javascript
// 路由配置中使用动态导入
const Customers = () => import(/* webpackChunkName: "customers" */ '@/views/Customers.vue')
```

#### 手动代码分割
Vite 配置中手动分割代码块：
- `vendor` - Vue、Vue Router、Pinia、Axios 等核心库
- `element-plus` - UI 组件库
- `icons` - 图标库
- `charts` - ECharts 图表库

### 2. 懒加载策略

#### 图片懒加载
使用自定义 `v-lazy` 指令实现图片懒加载：

```vue
<img v-lazy="imageUrl" alt="描述" />
```

#### 组件懒加载
异步组件配合加载状态：

```javascript
const AsyncComponent = defineAsyncComponent({
  loader: () => import('./HeavyComponent.vue'),
  loadingComponent: LoadingComponent,
  errorComponent: ErrorComponent,
  delay: 200,
  timeout: 3000
})
```

### 3. 资源优化

#### 构建优化
- **Terser 压缩**：移除 console、debugger，压缩代码
- **CSS 分割**：启用 CSS 代码分割
- **Tree Shaking**：自动移除未使用的代码
- **Brotli/Gzip**：启用压缩算法

#### 图片优化
- 使用 WebP 格式
- 响应式图片
- 懒加载
- 压缩（vite-plugin-imagemin）

### 4. 缓存策略

#### 浏览器缓存
| 资源类型 | 缓存策略 | 过期时间 |
|---------|---------|---------|
| JS/CSS | immutable | 1年 |
| 图片/字体 | immutable | 1年 |
| HTML | no-cache | 立即过期 |
| API | no-store | 立即过期 |

#### CDN 缓存
静态资源上传 CDN，配置长期缓存：
```
Cache-Control: public, max-age=31536000, immutable
```

### 5. 网络优化

#### 预加载关键资源
```html
<link rel="preload" href="/src/main.js" as="script">
<link rel="preload" href="/fonts/Inter-Regular.woff2" as="font">
```

#### DNS 预解析
```html
<link rel="dns-prefetch" href="//api.example.com">
<link rel="preconnect" href="//api.example.com" crossorigin>
```

### 6. 性能监控

#### 性能指标收集
- FCP (First Contentful Paint)
- LCP (Largest Contentful Paint)
- TTFB (Time To First Byte)
- 长任务监控

#### 内存监控
监控 JavaScript 堆内存使用情况，及时发现内存泄漏。

## 后端性能优化

### 1. 数据库优化

#### 查询优化
- 使用 QueryOptimizerService 自动优化查询
- 预加载关联模型，解决 N+1 问题
- 添加适当的数据库索引
- 使用分页查询，限制返回数据量

#### 缓存策略
- Redis 缓存常用数据
- 查询结果缓存
- 运费计算结果缓存
- OCR 识别结果缓存

### 2. 队列优化

#### 异步处理
- OCR 识别异步处理
- 数据导出异步处理
- 运费计算批量异步处理

#### 队列优先级
- `high` - OCR 识别、运费计算
- `medium` - 数据导出、报表生成
- `low` - 数据清理、日志处理

### 3. API 优化

#### 响应优化
- 选择特定字段，减少数据传输
- 使用缓存减少数据库查询
- 批量操作接口

#### 性能监控
- 请求耗时监控
- 慢查询检测
- API 性能统计

## 部署优化

### 1. Nginx 配置

#### Gzip 压缩
```nginx
gzip on;
gzip_types text/plain text/css application/json application/javascript;
gzip_min_length 1024;
```

#### 静态资源缓存
```nginx
location ~* \.(js|css|png|jpg|jpeg|gif|ico|svg)$ {
    expires 1y;
    add_header Cache-Control "public, immutable";
}
```

### 2. CDN 部署

#### 静态资源上传
- JS/CSS 文件
- 图片资源
- 字体文件

#### 配置说明
1. 构建项目：`npm run build`
2. 上传静态资源到 CDN
3. 配置 VITE_CDN_URL 环境变量
4. 部署 HTML 文件到主服务器

### 3. 环境变量

#### 生产环境 (.env.production)
```
VITE_API_BASE_URL=/api
VITE_CDN_URL=https://your-cdn-domain.com
VITE_ENABLE_COMPRESSION=true
VITE_ENABLE_GZIP=true
VITE_ENABLE_BROTLI=true
```

## 性能指标目标

| 指标 | 目标值 | 说明 |
|-----|-------|------|
| FCP | < 1.8s | 首次内容绘制 |
| LCP | < 2.5s | 最大内容绘制 |
| TTI | < 3.8s | 可交互时间 |
| TBT | < 200ms | 总阻塞时间 |
| CLS | < 0.1 | 累积布局偏移 |
| API 响应 | < 200ms | 接口平均响应时间 |

## 性能测试

### 构建分析
```bash
npm run build:analyze
```

### 性能测试工具
- Lighthouse
- WebPageTest
- Chrome DevTools Performance

## 优化检查清单

### 开发阶段
- [ ] 使用路由懒加载
- [ ] 图片使用懒加载
- [ ] 避免不必要的重渲染
- [ ] 使用虚拟滚动处理长列表
- [ ] 防抖/节流处理频繁事件

### 构建阶段
- [ ] 启用代码压缩
- [ ] 启用 CSS 分割
- [ ] 检查打包体积
- [ ] 分析依赖项

### 部署阶段
- [ ] 启用 Gzip/Brotli 压缩
- [ ] 配置静态资源缓存
- [ ] 使用 CDN 加速
- [ ] 启用 HTTPS
- [ ] 配置 HTTP/2

## 持续优化

1. **定期性能审计**：每月进行一次性能测试
2. **监控告警**：设置性能指标告警阈值
3. **用户反馈**：收集用户性能体验反馈
4. **技术升级**：及时更新依赖库版本
