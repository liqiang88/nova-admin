import request from './request'

export function fetchMenus() {
  return request.get('/menus') as Promise<any>
}

export function createMenu(data: Record<string, any>) {
  return request.post('/menus', data) as Promise<any>
}

export function updateMenu(id: number, data: Record<string, any>) {
  return request.put(`/menus/${id}`, data) as Promise<any>
}

export function deleteMenu(id: number) {
  return request.delete(`/menus/${id}`) as Promise<any>
}
