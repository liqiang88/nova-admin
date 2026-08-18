import request from './request'

export interface MenuItem {
  id: number
  parent_id: number
  type: number
  name: string
  title: string
  path: string
  component: string
  perms: string
  icon: string
  sort: number
  visible: number
  status: number
  children?: MenuItem[]
}

export interface UserInfo {
  user: Record<string, any>
  roles: string[]
  permissions: string[]
  menus: MenuItem[]
}

export function getCaptcha() {
  return request.get('/auth/captcha') as Promise<any>
}

export function login(data: Record<string, string>) {
  return request.post('/auth/login', data) as Promise<any>
}

export function getInfo() {
  return request.get('/auth/info') as Promise<any>
}

export function logout() {
  return request.post('/auth/logout') as Promise<any>
}

export function updateProfile(data: Record<string, any>) {
  return request.put('/auth/profile', data) as Promise<any>
}

export function updatePassword(data: Record<string, string>) {
  return request.put('/auth/password', data) as Promise<any>
}
