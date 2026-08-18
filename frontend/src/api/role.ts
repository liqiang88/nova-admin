import request from './request'

export function fetchRoles(params: Record<string, any>) {
  return request.get('/roles', { params }) as Promise<any>
}

export function getRole(id: number) {
  return request.get(`/roles/${id}`) as Promise<any>
}

export function createRole(data: Record<string, any>) {
  return request.post('/roles', data) as Promise<any>
}

export function updateRole(id: number, data: Record<string, any>) {
  return request.put(`/roles/${id}`, data) as Promise<any>
}

export function deleteRole(id: number) {
  return request.delete(`/roles/${id}`) as Promise<any>
}

export function fetchMenuTree() {
  return request.get('/menus/tree') as Promise<any>
}
