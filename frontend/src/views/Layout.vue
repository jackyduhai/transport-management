<template>
  <el-container class="layout-container">
    <el-aside :width="sidebarWidth + 'px'" class="sidebar">
      <div class="logo">
        <el-icon size="32" color="#fff"><component :is="iconComponents.Box" /></el-icon>
        <span class="logo-text" v-show="!isCollapse">{{ systemName }}</span>
      </div>

      <el-menu
        :default-active="$route.path"
        router
        class="sidebar-menu"
        background-color="#304156"
        text-color="#bfcbd9"
        active-text-color="#409EFF"
        :collapse="isCollapse"
        :collapse-transition="false"
      >
        <template v-for="route in sortedMenuRoutes" :key="route.path">
          <!-- 有子菜单的项 -->
          <el-sub-menu v-if="route.children && route.children.length > 0" :index="route.path">
            <template #title>
              <div class="submenu-title" @click.stop="navigateTo(route.path)">
                <el-icon v-if="route.meta.icon && iconComponents[route.meta.icon]">
                  <component :is="iconComponents[route.meta.icon]" />
                </el-icon>
                <span v-show="!isCollapse">{{ route.meta.title }}</span>
              </div>
            </template>
            <el-menu-item
              v-for="child in route.children"
              :key="child.path"
              :index="child.path"
            >
              <el-icon v-if="child.meta.icon && iconComponents[child.meta.icon]">
                <component :is="iconComponents[child.meta.icon]" />
              </el-icon>
              <span>{{ child.meta.title }}</span>
            </el-menu-item>
          </el-sub-menu>

          <!-- 没有子菜单的项 -->
          <el-menu-item v-else :index="route.path">
            <el-icon v-if="route.meta.icon && iconComponents[route.meta.icon]">
              <component :is="iconComponents[route.meta.icon]" />
            </el-icon>
            <template #title>
              <span>{{ route.meta.title }}</span>
            </template>
          </el-menu-item>
        </template>
      </el-menu>

      <!-- 折叠/展开按钮 -->
      <div class="collapse-toggle">
        <el-button
          type="text"
          size="small"
          @click="toggleCollapse"
        >
          <el-icon>
            <component :is="isCollapse ? iconComponents.Expand : iconComponents.Fold" />
          </el-icon>
          {{ isCollapse ? '展开' : '收起' }}
        </el-button>
      </div>
    </el-aside>

    <el-container>
      <el-header class="header">
        <div class="header-left">
          <PageBreadcrumb />
        </div>
        <div class="header-right">
          <el-dropdown @command="handleCommand">
            <span class="user-info">
              <el-avatar :size="32" :icon="iconComponents.UserFilled" />
              <span class="username">{{ userStore.username }}</span>
              <el-icon class="el-icon--right"><component :is="iconComponents.ArrowDown" /></el-icon>
            </span>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item command="settings">系统设置</el-dropdown-item>
                <el-dropdown-item divided command="logout">退出登录</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </el-header>

      <el-main class="main-content">
        <router-view />
      </el-main>
    </el-container>
  </el-container>
</template>

<script setup>
import { computed, ref, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ElMessage, ElMessageBox } from 'element-plus'
import * as ElementPlusIconsVue from '@element-plus/icons-vue'
import { useUserStore } from '@/stores/user'
import PageBreadcrumb from '@/components/PageBreadcrumb.vue'

const route = useRoute()
const router = useRouter()
const userStore = useUserStore()

// 系统名称（从 localStorage 读取）
const systemName = ref('运费计算系统')

// 加载系统名称
const loadSystemName = () => {
  const saved = localStorage.getItem('system_params')
  if (saved) {
    const data = JSON.parse(saved)
    if (data.system_name) {
      systemName.value = data.system_name
    }
  }
}

// 监听 localStorage 变化（不同页面间）
window.addEventListener('storage', (e) => {
  if (e.key === 'system_params') {
    loadSystemName()
  }
})

// 监听同一页面内的系统参数更新事件
window.addEventListener('system-params-updated', (e) => {
  if (e.detail && e.detail.system_name) {
    systemName.value = e.detail.system_name
  }
})

// 初始化时加载
onMounted(() => {
  loadSystemName()
})

// 侧边栏折叠状态
const isCollapse = ref(false)

// 计算侧边栏宽度
const sidebarWidth = computed(() => {
  return isCollapse.value ? 64 : 200
})

// 切换折叠状态
const toggleCollapse = () => {
  isCollapse.value = !isCollapse.value
  // 保存用户偏好
  localStorage.setItem('sidebarCollapse', isCollapse.value)
}

// 初始化折叠状态
onMounted(() => {
  const saved = localStorage.getItem('sidebarCollapse')
  if (saved !== null) {
    isCollapse.value = saved === 'true'
  }
})

// 图标组件映射
const iconComponents = {
  Box: ElementPlusIconsVue.Box,
  UserFilled: ElementPlusIconsVue.UserFilled,
  ArrowDown: ElementPlusIconsVue.ArrowDown,
  Van: ElementPlusIconsVue.Van,
  MapLocation: ElementPlusIconsVue.MapLocation,
  PriceTag: ElementPlusIconsVue.PriceTag,
  User: ElementPlusIconsVue.User,
  Lock: ElementPlusIconsVue.Lock,
  ScaleToOriginal: ElementPlusIconsVue.ScaleToOriginal,
  Setting: ElementPlusIconsVue.Setting,
  Document: ElementPlusIconsVue.Document,
  DocumentChecked: ElementPlusIconsVue.DocumentChecked,
  Download: ElementPlusIconsVue.Download,
  Refresh: ElementPlusIconsVue.Refresh,
  Money: ElementPlusIconsVue.Money,
  List: ElementPlusIconsVue.List,
  Goods: ElementPlusIconsVue.Goods,
  Odometer: ElementPlusIconsVue.Odometer,
  TakeawayBox: ElementPlusIconsVue.TakeawayBox,
  Fold: ElementPlusIconsVue.Fold,
  Expand: ElementPlusIconsVue.Expand,
  Key: ElementPlusIconsVue.Key,
  Timer: ElementPlusIconsVue.Timer,
  Connection: ElementPlusIconsVue.Connection,
  DocumentCopy: ElementPlusIconsVue.DocumentCopy
}

// 导航到指定路径
const navigateTo = (path) => {
  if (path && path !== route.path) {
    router.push(path)
  }
}

// 本地存储键
const MENU_ORDER_KEY = 'menuOrder'

// 获取原始菜单路由
const originalMenuRoutes = computed(() => {
  const layoutRoute = router.getRoutes().find(r => r.name === 'Layout')
  if (!layoutRoute?.children) return []

  // 找出所有父级路由
  const parentRoutes = layoutRoute.children.filter(r => !r.meta?.parent)

  // 为每个父级路由查找其子路由（过滤隐藏路由）
  return parentRoutes.map(parent => {
    const children = layoutRoute.children.filter(r => r.meta?.parent === parent.name && !r.meta?.hidden)
    return {
      ...parent,
      children: children.length > 0 ? children : undefined
    }
  })
})

// 从本地存储加载排序
const loadOrderFromStorage = () => {
  try {
    const savedOrder = localStorage.getItem(MENU_ORDER_KEY)
    if (savedOrder) {
      return JSON.parse(savedOrder)
    }
  } catch (error) {
    console.error('加载菜单排序失败:', error)
  }
  return null
}

// 根据保存的排序重新排列路由
const applySavedOrder = (routes) => {
  const orderMap = loadOrderFromStorage()
  if (!orderMap) return routes

  // 创建路由映射
  const routeMap = new Map(routes.map(r => [r.name, r]))

  // 按保存的顺序排序
  const sorted = []
  const sortedNames = Object.entries(orderMap)
    .sort((a, b) => a[1] - b[1])
    .map(([name]) => name)

  sortedNames.forEach(name => {
    if (routeMap.has(name)) {
      sorted.push(routeMap.get(name))
      routeMap.delete(name)
    }
  })

  // 添加未排序的路由（新添加的）
  routeMap.forEach(route => sorted.push(route))

  return sorted
}

// 排序后的菜单路由
const sortedMenuRoutes = computed(() => {
  return applySavedOrder(originalMenuRoutes.value)
})

const handleCommand = (command) => {
  switch (command) {
    case 'settings':
      router.push('/system-settings')
      break
    case 'logout':
      ElMessageBox.confirm('确定要退出登录吗？', '提示', {
        confirmButtonText: '确定',
        cancelButtonText: '取消',
        type: 'warning'
      }).then(() => {
        userStore.logout()
        router.push('/login')
        ElMessage.success('已退出登录')
      }).catch(() => {})
      break
  }
}
</script>

<style scoped lang="scss">
.layout-container {
  height: 100vh;

  .sidebar {
    background-color: #304156;
    display: flex;
    flex-direction: column;
    transition: width 0.3s;

    .logo {
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 0 16px;
      border-bottom: 1px solid #1f2d3d;
      white-space: nowrap;
      overflow: hidden;

      .logo-text {
        color: #fff;
        font-size: 16px;
        font-weight: 600;
        margin-left: 12px;
        transition: opacity 0.3s;
      }
    }

    .sidebar-menu {
      flex: 1;
      border-right: none;
      overflow-y: auto;
      overflow-x: hidden;

      &:not(.el-menu--collapse) {
        width: 200px;
      }

      :deep(.el-menu-item),
      :deep(.el-sub-menu__title) {
        height: 50px;
        line-height: 50px;
        font-size: 14px;

        .el-icon {
          font-size: 18px;
          margin-right: 12px;
        }

        span {
          font-size: 14px;
        }
      }

      :deep(.el-sub-menu) {
        .el-menu-item {
          height: 40px;
          line-height: 40px;
          padding-left: 50px !important;
          font-size: 13px;
        }
      }

      .submenu-title {
        display: flex;
        align-items: center;
        width: 100%;
      }
    }

    .collapse-toggle {
      padding: 12px 16px;
      border-top: 1px solid #1f2d3d;
      display: flex;
      justify-content: center;

      .el-button {
        color: #bfcbd9;

        &:hover {
          color: #409EFF;
        }

        .el-icon {
          margin-right: 4px;
        }
      }
    }
  }

  .header {
    background-color: #fff;
    box-shadow: 0 1px 4px rgba(0, 21, 41, 0.08);
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 24px;

    .header-left {
      display: flex;
      align-items: center;
    }

    .header-right {
      .user-info {
        display: flex;
        align-items: center;
        cursor: pointer;
        padding: 8px;
        border-radius: 4px;
        transition: background-color 0.3s;

        &:hover {
          background-color: #f5f7fa;
        }

        .username {
          margin: 0 8px;
          font-size: 14px;
          color: #606266;
        }

        .el-icon--right {
          color: #909399;
        }
      }
    }
  }

  .main-content {
    background-color: #f0f2f5;
    padding: 20px;
    overflow-y: auto;
  }
}
</style>
