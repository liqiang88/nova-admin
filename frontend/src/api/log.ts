import request from './request'

export function fetchLoginLogs(params: Record<string, any>) {
  return request.get('/logs/login', { params }) as Promise<any>
}

export function fetchOperLogs(params: Record<string, any>) {
  return request.get('/logs/oper', { params }) as Promise<any>
}

export function getOperLog(id: number) {
  return request.get(`/logs/oper/${id}`) as Promise<any>
}
