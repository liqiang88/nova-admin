import { defineStore } from 'pinia'
import { getInfo, login as loginApi, logout as logoutApi } from '@/api/auth'
import type { MenuItem } from '@/api/auth'
import { clearToken, getToken, setToken } from '@/utils/auth'
import router, { resetRouter } from '@/router'

interface UserState {
  token: string
  user: Record<string, any>
  roles: string[]
  permissions: string[]
  menus: MenuItem[]
  routesLoaded: boolean
}

export const useUserStore = defineStore('user', {
  state: (): UserState => ({
    token: getToken(),
    user: {},
    roles: [],
    permissions: [],
    menus: [],
    routesLoaded: false,
  }),
  getters: {
    nickname: (s) => s.user.nickname || s.user.username || '',
  },
  actions: {
    async login(form: Record<string, string>) {
      const res = await loginApi(form)
      this.token = res.data.token
      setToken(this.token)
    },
    async fetchInfo() {
      const res = await getInfo()
      this.user = res.data.user
      this.roles = res.data.roles || []
      this.permissions = res.data.permissions || []
      this.menus = res.data.menus || []
      return res.data
    },
    hasPermission(code?: string) {
      if (!code) return true
      if (this.permissions.includes('*')) return true
      return this.permissions.includes(code)
    },
    async logout() {
      try {
        if (this.token) await logoutApi()
      } catch {
        // ignore
      }
      this.reset()
      resetRouter()
      if (router.hasRoute('NotFound')) {
        router.removeRoute('NotFound')
      }
      router.replace('/login')
    },
    reset() {
      this.token = ''
      this.user = {}
      this.roles = []
      this.permissions = []
      this.menus = []
      this.routesLoaded = false
      clearToken()
    },
  },
})
