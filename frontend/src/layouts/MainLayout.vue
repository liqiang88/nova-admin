<template>
  <el-container class="layout">
    <el-aside :width="collapsed ? '64px' : '220px'" class="aside">
      <div class="brand" @click="$router.push('/')">
        <span class="logo">N</span>
        <span v-show="!collapsed" class="title">Nova Admin</span>
      </div>
      <el-scrollbar>
        <el-menu
          :default-active="activeMenu"
          :collapse="collapsed"
          :collapse-transition="false"
          router
          background-color="#0f172a"
          text-color="#cbd5e1"
          active-text-color="#ffffff"
        >
          <template v-for="menu in sideMenus" :key="menu.id">
            <el-sub-menu v-if="menu.children?.length" :index="menu.path">
              <template #title>
                <el-icon v-if="menu.icon"><component :is="menu.icon" /></el-icon>
                <span>{{ menu.title }}</span>
              </template>
              <el-menu-item
                v-for="child in menu.children"
                :key="child.id"
                :index="resolvePath(menu.path, child.path)"
              >
                <el-icon v-if="child.icon"><component :is="child.icon" /></el-icon>
                <span>{{ child.title }}</span>
              </el-menu-item>
            </el-sub-menu>
            <el-menu-item v-else :index="menuLeafPath(menu)">
              <el-icon v-if="menu.icon"><component :is="iconOf(menu)" /></el-icon>
              <span>{{ leafTitle(menu) }}</span>
            </el-menu-item>
          </template>
        </el-menu>
      </el-scrollbar>
    </el-aside>

    <el-container>
      <el-header class="header">
        <div class="left">
          <el-icon class="collapse-btn" @click="collapsed = !collapsed">
            <Fold v-if="!collapsed" />
            <Expand v-else />
          </el-icon>
          <span class="page-title">{{ currentTitle }}</span>
        </div>
        <div class="right">
          <el-dropdown>
            <span class="user">
              <el-avatar :size="28">{{ avatarText }}</el-avatar>
              <span>{{ userStore.nickname }}</span>
            </span>
            <template #dropdown>
              <el-dropdown-menu>
                <el-dropdown-item @click="$router.push('/profile')">个人中心</el-dropdown-item>
                <el-dropdown-item divided @click="onLogout">退出登录</el-dropdown-item>
              </el-dropdown-menu>
            </template>
          </el-dropdown>
        </div>
      </el-header>
      <el-main class="main">
        <router-view />
      </el-main>
    </el-container>
  </el-container>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useRoute } from 'vue-router'
import { useUserStore } from '@/stores/user'
import type { MenuItem } from '@/api/auth'

const collapsed = ref(false)
const route = useRoute()
const userStore = useUserStore()

const sideMenus = computed(() => userStore.menus || [])
const activeMenu = computed(() => route.path)
const currentTitle = computed(() => (route.meta.title as string) || 'Nova Admin')
const avatarText = computed(() => (userStore.nickname || 'N').slice(0, 1))

function resolvePath(parent: string, child: string) {
  if (child.startsWith('/')) return child
  return `${parent.replace(/\/$/, '')}/${child}`.replace(/\/+/g, '/')
}

function menuLeafPath(menu: MenuItem) {
  if (menu.children?.length === 1) {
    return resolvePath(menu.path, menu.children[0].path)
  }
  return menu.path.startsWith('/') ? menu.path : `/${menu.path}`
}

function leafTitle(menu: MenuItem) {
  if (menu.children?.length === 1) return menu.children[0].title
  return menu.title
}

function iconOf(menu: MenuItem) {
  if (menu.children?.length === 1) return menu.children[0].icon || menu.icon
  return menu.icon
}

async function onLogout() {
  await userStore.logout()
}
</script>

<style scoped lang="scss">
.layout {
  height: 100%;
}
.aside {
  background: #0f172a;
  transition: width 0.2s ease;
  overflow: hidden;
}
.brand {
  height: 56px;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 0 16px;
  color: #fff;
  cursor: pointer;
  border-bottom: 1px solid rgba(255, 255, 255, 0.06);
}
.logo {
  width: 28px;
  height: 28px;
  border-radius: 8px;
  background: #1f6feb;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
}
.title {
  font-weight: 650;
  letter-spacing: 0.2px;
}
.header {
  height: 56px;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: space-between;
  border-bottom: 1px solid #e5e7eb;
  padding: 0 16px;
}
.left {
  display: flex;
  align-items: center;
  gap: 12px;
}
.collapse-btn {
  cursor: pointer;
  font-size: 18px;
}
.page-title {
  font-weight: 600;
}
.user {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}
.main {
  padding: 16px;
}
:deep(.el-menu) {
  border-right: none;
}
</style>
