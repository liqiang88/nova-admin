import request from './request'

export function fetchConfigs(params: Record<string, any>) {
  return request.get('/configs', { params }) as Promise<any>
}

export function createConfig(data: Record<string, any>) {
  return request.post('/configs', data) as Promise<any>
}

export function updateConfig(id: number, data: Record<string, any>) {
  return request.put(`/configs/${id}`, data) as Promise<any>
}

export function deleteConfig(id: number) {
  return request.delete(`/configs/${id}`) as Promise<any>
}
