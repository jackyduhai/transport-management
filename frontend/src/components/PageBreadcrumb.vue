<template>
  <div class="page-breadcrumb">
    <!-- 面包屑导航 -->
    <el-breadcrumb separator="/">
      <el-breadcrumb-item v-for="(item, index) in breadcrumbItems" :key="index">
        <span
          :class="{ 'breadcrumb-link': index < breadcrumbItems.length - 1 }"
          @click="index < breadcrumbItems.length - 1 && handleBreadcrumbClick(item)"
        >
          {{ item.title }}
        </span>
      </el-breadcrumb-item>
    </el-breadcrumb>
  </div>
</template>

<script setup>
import { useRouter, useRoute } from 'vue-router'
import { computed } from 'vue'

const router = useRouter()
const route = useRoute()

// 构建路由映射表（按 name）
const routeMapByName = computed(() => {
  const map = {}
  const allRoutes = router.getRoutes()

  const processRoute = (route) => {
    if (route.name && route.meta?.title) {
      map[route.name] = {
        title: route.meta.title,
        path: route.path,
        parent: route.meta.parent
      }
    }
    if (route.children) {
      route.children.forEach(processRoute)
    }
  }

  allRoutes.forEach(processRoute)
  return map
})

// 根据当前路由生成面包屑
const breadcrumbItems = computed(() => {
  const items = []
  const currentRouteName = route.name
  const routeMap = routeMapByName.value

  // 收集当前路由及其所有父级路由
  const routeChain = []
  let currentName = currentRouteName

  while (currentName) {
    const routeInfo = routeMap[currentName]
    if (routeInfo) {
      routeChain.unshift({
        title: routeInfo.title,
        path: routeInfo.path
      })
      currentName = routeInfo.parent
    } else {
      break
    }
  }

  // 如果路由链为空，使用 matched 记录
  if (routeChain.length === 0) {
    route.matched.forEach((record) => {
      if (record.meta?.title) {
        routeChain.push({
          title: record.meta.title,
          path: record.path
        })
      }
    })
  }

  // 如果只有一个页面，添加首页作为根节点
  if (routeChain.length === 1) {
    items.push({
      title: '首页',
      path: '/'
    })
  }

  // 添加收集到的路由链
  items.push(...routeChain)

  return items
})

// 处理面包屑点击
const handleBreadcrumbClick = (item) => {
  if (item.path && item.path !== route.path) {
    router.push(item.path)
  }
}
</script>

<style scoped lang="scss">
.page-breadcrumb {
  display: flex;
  align-items: center;

  .el-breadcrumb {
    font-size: 14px;

    :deep(.el-breadcrumb__item) {
      .el-breadcrumb__inner {
        color: #909399;

        &.breadcrumb-link {
          color: #606266;
          cursor: pointer;

          &:hover {
            color: #409eff;
          }
        }
      }

      &:last-child {
        .el-breadcrumb__inner {
          color: #303133;
          font-weight: 600;
        }
      }
    }
  }
}
</style>
