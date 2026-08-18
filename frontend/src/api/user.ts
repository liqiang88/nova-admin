import request from './request'

export function fetchUsers(params: Record<string, any>) {
  return request.get('/users', { params }) as Promise<any>
}

export function createUser(data: Record<string, any>) {
  return request.post('/users', data) as Promise<any>
}

export function updateUser(id: number, data: Record<string, any>) {
  return request.put(`/users/${id}`, data) as Promise<any>
}

export function deleteUser(id: number) {
  return request.delete(`/users/${id}`) as Promise<any>
}

export function updateUserStatus(id: number, status: number) {
  return request.put(`/users/${id}/status`, { status }) as Promise<any>
}

export function resetUserPwd(id: number) {
  return request.put(`/users/${id}/reset-pwd`) as Promise<any>
}

export function fetchAllRoles() {
  return request.get('/roles/all') as Promise<any>
}
