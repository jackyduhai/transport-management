import { defineConfig } from 'vite'
import vue from '@vitejs/plugin-vue'
import { resolve } from 'path'
import { visualizer } from 'rollup-plugin-visualizer'

// https://vitejs.dev/config/
export default defineConfig(({ mode }) => {
  const isProduction = mode === 'production'

  return {
    base: '/',
    plugins: [
      vue(),
      // 打包分析（仅在构建时启用）
      isProduction && visualizer({
        open: false,
        gzipSize: true,
        brotliSize: true,
        filename: 'dist/stats.html',
      }),
    ].filter(Boolean),

    resolve: {
      alias: {
        '@': resolve(__dirname, 'src'),
      },
    },

    server: {
      port: 5174,
      proxy: {
        '/api.php': {
          target: 'http://localhost:8000',
          changeOrigin: true,
        },
        '/api': {
          target: 'http://localhost:8000',
          changeOrigin: true,
        },
      },
      // 启用压缩
      compress: true,
    },

    build: {
      outDir: 'dist',
      assetsDir: 'assets',
      
      // 代码分割配置
      rollupOptions: {
        output: {
          // 手动代码分割 - 避免循环依赖
          manualChunks(id) {
            // 将 node_modules 中的依赖分包
            if (id.includes('node_modules')) {
              // Vue 生态核心库（包含 Vue、Vue Router、Pinia、Element Plus）
              // 这些库之间有依赖关系，必须放在同一个 chunk 中避免循环依赖
              if (
                id.includes('vue') ||
                id.includes('vue-router') ||
                id.includes('pinia') ||
                id.includes('element-plus')
              ) {
                return 'vue-core'
              }
              // Element Plus 图标
              if (id.includes('@element-plus/icons-vue')) {
                return 'icons'
              }
              // ECharts
              if (id.includes('echarts') || id.includes('vue-echarts') || id.includes('zrender')) {
                return 'charts'
              }
              // 其他工具库
              if (id.includes('axios') || id.includes('dayjs')) {
                return 'utils'
              }
            }
          },
          // 资源文件命名
          chunkFileNames: 'assets/js/[name]-[hash].js',
          entryFileNames: 'assets/js/[name]-[hash].js',
          assetFileNames: (assetInfo) => {
            const info = assetInfo.name.split('.')
            const ext = info[info.length - 1]
            if (/\.(png|jpe?g|gif|svg|webp|ico)$/i.test(assetInfo.name)) {
              return 'assets/images/[name]-[hash][extname]'
            }
            if (/\.(css)$/i.test(assetInfo.name)) {
              return 'assets/css/[name]-[hash][extname]'
            }
            if (/\.(woff2?|eot|ttf|otf)$/i.test(assetInfo.name)) {
              return 'assets/fonts/[name]-[hash][extname]'
            }
            return 'assets/[name]-[hash][extname]'
          },
        },
      },

      // 启用代码压缩
      minify: 'terser',
      terserOptions: {
        compress: {
          drop_console: isProduction,
          drop_debugger: isProduction,
          pure_funcs: ['console.log', 'console.info'],
        },
        format: {
          comments: false,
        },
      },

      // 启用 CSS 代码分割
      cssCodeSplit: true,

      // 生成 source map（生产环境禁用）
      sourcemap: !isProduction,

      // 启用 brotli 压缩
      brotliSize: true,

      //  chunk 大小警告阈值
      chunkSizeWarningLimit: 1000,
    },

    // 优化依赖预构建
    optimizeDeps: {
      include: [
        'vue',
        'vue-router',
        'pinia',
        'axios',
        'element-plus',
        '@element-plus/icons-vue',
        'dayjs',
        'echarts',
        'vue-echarts',
      ],
      exclude: [],
    },

    // CSS 配置
    css: {
      devSourcemap: true,
      preprocessorOptions: {
        scss: {
          additionalData: `@use "@/styles/variables.scss" as *;`,
        },
      },
    },

    // 实验性功能
    experimental: {
      // 启用 renderBuiltUrl 以支持 CDN
      renderBuiltUrl(filename, { hostType }) {
        // 生产环境使用 CDN
        if (isProduction && process.env.VITE_CDN_URL) {
          return `${process.env.VITE_CDN_URL}/${filename}`
        }
        return { relative: true }
      },
    },
  }
})
