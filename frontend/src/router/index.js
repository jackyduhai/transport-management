import { createRouter, createWebHistory } from 'vue-router'
import { useUserStore } from '@/stores/user'

// 预加载关键页面
const Layout = () => import('@/views/Layout.vue')
const Dashboard = () => import('@/views/Dashboard.vue')
const Login = () => import('@/views/Login.vue')

// 懒加载非关键页面
const Orders = () => import(/* webpackChunkName: "orders" */ '@/views/Orders.vue')
const Quotations = () => import(/* webpackChunkName: "quotations" */ '@/views/Quotations.vue')
const QuotationIndex = () => import(/* webpackChunkName: "quotations" */ '@/views/QuotationIndex.vue')
const ReceiptComparison = () => import(/* webpackChunkName: "quotations" */ '@/views/ReceiptComparison.vue')
const Rules = () => import(/* webpackChunkName: "rules" */ '@/views/Rules.vue')
const VehicleTypes = () => import(/* webpackChunkName: "settings" */ '@/views/VehicleTypes.vue')
// 注意：旧版运费规则和其他费用规则已移除，使用V4和V2版本

// 客户管理模块
const Customers = () => import(/* webpackChunkName: "customers" */ '@/views/Customers.vue')

// 系统设置模块
const SystemSettings = () => import(/* webpackChunkName: "settings" */ '@/views/SystemSettings.vue')
const EmployeeManagement = () => import(/* webpackChunkName: "settings" */ '@/views/EmployeeManagement.vue')
const RoleManagement = () => import(/* webpackChunkName: "settings" */ '@/views/RoleManagement.vue')
const PermissionManagement = () => import(/* webpackChunkName: "settings" */ '@/views/PermissionManagement.vue')
const UnitManagement = () => import(/* webpackChunkName: "settings" */ '@/views/UnitManagement.vue')
const SystemParams = () => import(/* webpackChunkName: "settings" */ '@/views/SystemParams.vue')
const LogManagement = () => import(/* webpackChunkName: "settings" */ '@/views/LogManagement.vue')
const DataBackup = () => import(/* webpackChunkName: "settings" */ '@/views/DataBackup.vue')

// 数据导出模块
const DataExport = () => import(/* webpackChunkName: "export" */ '@/views/DataExport.vue')

// 数据同步日志
const SyncLogs = () => import(/* webpackChunkName: "settings" */ '@/views/SyncLogs.vue')

// OCR配置
const OcrConfig = () => import(/* webpackChunkName: "settings" */ '@/views/OcrConfig.vue')
const UserManagement = () => import(/* webpackChunkName: "settings" */ '@/views/UserManagement.vue')



// V4运费规则页面
const FreightRulesV4 = () => import(/* webpackChunkName: "rules" */ '@/views/FreightRulesV4.vue')

// 运输周期管理页面
const TransportCycles = () => import(/* webpackChunkName: "rules" */ '@/views/TransportCycles.vue')

// 合并计费模块
const OrderMerge = () => import(/* webpackChunkName: "merge" */ '@/views/OrderMerge.vue')
const OrderMergeRecords = () => import(/* webpackChunkName: "merge" */ '@/views/OrderMergeRecords.vue')

// V2其他费用规则页面
const OtherFeeRulesV2 = () => import(/* webpackChunkName: "rules" */ '@/views/OtherFeeRulesV2.vue')



const routes = [
  {
    path: '/login',
    name: 'Login',
    component: Login,
    meta: { 
      public: true,
      title: '登录'
    }
  },
  {
    path: '/',
    name: 'Layout',
    component: Layout,
    redirect: '/dashboard',
    children: [
      {
        path: '/dashboard',
        name: 'Dashboard',
        component: Dashboard,
        meta: { 
          title: '数据看板', 
          icon: 'Odometer',
          keepAlive: true,
          preload: true
        }
      },
      {
        path: '/orders',
        name: 'Orders',
        component: Orders,
        meta: { 
          title: '发货单管理', 
          icon: 'Document',
          keepAlive: true
        }
      },
      // 报价管理模块 - 包含二级导航
      {
        path: '/quotations',
        name: 'Quotations',
        component: QuotationIndex,
        meta: {
          title: '报价管理',
          icon: 'Money',
          keepAlive: true
        }
      },
      {
        path: '/quotation-list',
        name: 'QuotationList',
        component: Quotations,
        meta: {
          title: '报价单管理',
          icon: 'Money',
          keepAlive: true,
          parent: 'Quotations'
        }
      },
      {
        path: '/quotations/:id',
        name: 'QuotationDetail',
        beforeEnter: (to) => {
          return { path: '/quotation-list', query: { id: to.params.id } }
        },
        meta: {
          title: '报价单详情',
          icon: 'Money',
          keepAlive: true,
          parent: 'Quotations',
          hidden: true
        }
      },
      {
        path: '/order-merge',
        name: 'OrderMerge',
        component: OrderMerge,
        meta: {
          title: '合并计费',
          icon: 'Connection',
          keepAlive: true,
          parent: 'Quotations'
        }
      },
      {
        path: '/order-merge-records',
        name: 'OrderMergeRecords',
        component: OrderMergeRecords,
        meta: {
          title: '合并记录',
          icon: 'DocumentCopy',
          keepAlive: true,
          parent: 'Quotations'
        }
      },
      {
        path: '/receipt-comparison',
        name: 'ReceiptComparison',
        component: ReceiptComparison,
        meta: {
          title: '回执单对比',
          icon: 'DocumentChecked',
          keepAlive: true,
          parent: 'Quotations'
        }
      },
      {
        path: '/customers',
        name: 'Customers',
        component: Customers,
        meta: {
          title: '客户管理',
          icon: 'User',
          keepAlive: true
        }
      },
      // 数据导出模块
      {
        path: '/data-export',
        name: 'DataExport',
        component: DataExport,
        meta: {
          title: '数据导出',
          icon: 'DocumentChecked',
          keepAlive: true
        }
      },
      // 报价规则模块 - 包含二级导航
      {
        path: '/rules',
        name: 'Rules',
        component: Rules,
        meta: { 
          title: '报价规则', 
          icon: 'Money',
          keepAlive: true
        }
      },
      {
        path: '/vehicle-types',
        name: 'VehicleTypes',
        component: VehicleTypes,
        meta: { 
          title: '车型管理', 
          icon: 'Van',
          keepAlive: true,
          parent: 'Rules'
        }
      },
      {
        path: '/freight-rules',
        name: 'FreightRules',
        component: FreightRulesV4,
        meta: {
          title: '运费规则',
          icon: 'MapLocation',
          keepAlive: true,
          parent: 'Rules'
        }
      },
      {
        path: '/other-fee-rules',
        name: 'OtherFeeRules',
        component: OtherFeeRulesV2,
        meta: {
          title: '其他费用',
          icon: 'PriceTag',
          keepAlive: true,
          parent: 'Rules'
        }
      },
      {
        path: '/transport-cycles',
        name: 'TransportCycles',
        component: TransportCycles,
        meta: {
          title: '运输周期',
          icon: 'Timer',
          keepAlive: true,
          parent: 'Rules'
        }
      },
      // 系统设置模块
      {
        path: '/system-settings',
        name: 'SystemSettings',
        component: SystemSettings,
        meta: { 
          title: '系统设置', 
          icon: 'Setting',
          keepAlive: true,
          roles: ['admin']
        }
      },
      {
        path: '/employees',
        name: 'EmployeeManagement',
        component: EmployeeManagement,
        meta: { 
          title: '员工管理', 
          icon: 'UserFilled',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/roles',
        name: 'RoleManagement',
        component: RoleManagement,
        meta: { 
          title: '角色管理', 
          icon: 'User',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/permissions',
        name: 'PermissionManagement',
        component: PermissionManagement,
        meta: {
          title: '权限管理',
          icon: 'Lock',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/units',
        name: 'UnitManagement',
        component: UnitManagement,
        meta: {
          title: '单位管理',
          icon: 'ScaleToOriginal',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/system-params',
        name: 'SystemParams',
        component: SystemParams,
        meta: {
          title: '系统参数',
          icon: 'Setting',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/log-management',
        name: 'LogManagement',
        component: LogManagement,
        meta: {
          title: '日志管理',
          icon: 'Document',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/data-backup',
        name: 'DataBackup',
        component: DataBackup,
        meta: {
          title: '数据备份',
          icon: 'Download',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/sync-logs',
        name: 'SyncLogs',
        component: SyncLogs,
        meta: {
          title: '同步日志',
          icon: 'Refresh',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/ocr-config',
        name: 'OcrConfig',
        component: OcrConfig,
        meta: {
          title: 'OCR密钥管理',
          icon: 'Key',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
      {
        path: '/users',
        name: 'UserManagement',
        component: UserManagement,
        meta: {
          title: '系统用户管理',
          icon: 'UserFilled',
          keepAlive: true,
          parent: 'SystemSettings',
          roles: ['admin']
        }
      },
    ]
  },
  // 404 页面
  {
    path: '/:pathMatch(.*)*',
    name: 'NotFound',
    component: () => import(/* webpackChunkName: "error" */ '@/views/NotFound.vue'),
    meta: { 
      title: '页面未找到',
      public: true 
    }
  }
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) {
      return savedPosition
    } else {
      return { top: 0 }
    }
  }
})

// 路由守卫
router.beforeEach((to, from, next) => {
  if (to.meta.title) {
    document.title = `${to.meta.title} - 运费计算系统`
  }
  
  // 延迟获取 userStore，确保 Pinia 已初始化
  try {
    const userStore = useUserStore()
    
    // 公共页面直接放行
    if (to.meta.public) {
      next()
      return
    }
    
    // 未登录跳转登录
    if (!userStore.token) {
      next('/login')
      return
    }
    
    // 如果用户信息不完整，尝试获取当前用户信息
    if (!userStore.userInfo?.id && !userStore.userInfo?.username) {
      userStore.fetchCurrentUser().then(user => {
        if (user) {
          checkRoleAndNavigate(to, next, userStore)
        } else {
          next('/login')
        }
      }).catch(() => {
        next('/login')
      })
      return
    }
    
    checkRoleAndNavigate(to, next, userStore)
  } catch (error) {
    // 如果 Pinia 未初始化，允许访问公共页面
    if (to.meta.public) {
      next()
    } else {
      next('/login')
    }
  }
})

// 角色检查与路由导航
const checkRoleAndNavigate = (to, next, userStore) => {
  // 检查路由所需的角色权限
  if (to.meta.roles && to.meta.roles.length > 0) {
    const userRole = userStore.role || userStore.userInfo?.role || ''
    if (!to.meta.roles.includes(userRole)) {
      // 无权限，跳转到仪表盘
      next('/dashboard')
      return
    }
  }
  
  next()
}

export default router
