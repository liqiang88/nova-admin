import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import NProgress from 'nprogress'
import 'nprogress/nprogress.css'
import { getToken } from '@/utils/auth'
import { useUserStore } from '@/stores/user'
import type { MenuItem } from '@/api/auth'
import MainLayout from '@/layouts/MainLayout.vue'

NProgress.configure({ showSpinner: false })

const viewModules = import.meta.glob('../views/**/*.vue')

export const constantRoutes: RouteRecordRaw[] = [
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/login/index.vue'),
    meta: { public: true, title: '登录' },
  },
  {
    path: '/',
    name: 'Root',
    component: MainLayout,
    redirect: '/dashboard/index',
    children: [
      {
        path: 'profile',
        name: 'Profile',
        component: () => import('@/views/profile/index.vue'),
        meta: { title: '个人中心', hidden: true },
      },
    ],
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes: constantRoutes,
})

function resolveView(component: string) {
  const key = `../views/${component}.vue`
  const loader = viewModules[key]
  if (!loader) {
    console.warn(`[nova-admin] view not found: ${component}`, Object.keys(viewModules))
    return () => import('@/views/error/404.vue')
  }
  return loader
}

function joinPath(parentPath: string, path: string) {
  if (!path) return parentPath || '/'
  if (path.startsWith('/')) return path
  const base = parentPath.replace(/\/$/, '')
  return `${base}/${path}`.replace(/\/+/g, '/')
}

function menuToRoutes(menus: MenuItem[], parentPath = ''): RouteRecordRaw[] {
  const routes: RouteRecordRaw[] = []
  for (const menu of menus) {
    const type = Number(menu.type)
    if (type === 3) continue

    const fullPath = joinPath(parentPath, menu.path || '')

    if (type === 1 && menu.children?.length) {
      routes.push(...menuToRoutes(menu.children, fullPath))
      continue
    }

    if (type === 2 && menu.component) {
      // 作为 Root 子路由时使用相对路径，保证挂在 MainLayout 下
      const childPath = fullPath.replace(/^\//, '')
      routes.push({
        path: childPath,
        name: menu.name || `Menu${menu.id}`,
        component: resolveView(menu.component),
        meta: {
          title: menu.title,
          icon: menu.icon,
          perms: menu.perms,
        },
      })
    }
  }
  return routes
}

export function buildRoutesFromMenus(menus: MenuItem[]) {
  return menuToRoutes(menus)
}

const whiteRouteNames = new Set(['Login', 'Root', 'Profile', 'NotFound'])

export function resetRouter() {
  router.getRoutes().forEach((r) => {
    const name = r.name
    if (name && !whiteRouteNames.has(String(name)) && router.hasRoute(name)) {
      router.removeRoute(name)
    }
  })
}

function ensureNotFoundRoute() {
  if (!router.hasRoute('NotFound')) {
    router.addRoute({
      path: '/:pathMatch(.*)*',
      name: 'NotFound',
      component: () => import('@/views/error/404.vue'),
      meta: { title: '404' },
    })
  }
}

router.beforeEach(async (to, _from, next) => {
  NProgress.start()
  const token = getToken()

  if (to.path === '/login') {
    if (token) {
      next('/')
      return
    }
    next()
    return
  }

  if (!token) {
    next(`/login?redirect=${encodeURIComponent(to.fullPath)}`)
    return
  }

  const userStore = useUserStore()
  if (!userStore.routesLoaded) {
    try {
      await userStore.fetchInfo()
      resetRouter()
      if (router.hasRoute('NotFound')) {
        router.removeRoute('NotFound')
      }
      const dyn = buildRoutesFromMenus(userStore.menus)
      dyn.forEach((r) => router.addRoute('Root', r))
      ensureNotFoundRoute()
      userStore.routesLoaded = true
      next({ ...to, replace: true })
      return
    } catch (e) {
      console.error(e)
      userStore.reset()
      next('/login')
      return
    }
  }

  next()
})

router.afterEach(() => {
  NProgress.done()
})

export default router
