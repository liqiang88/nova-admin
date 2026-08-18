import request from './request'

export function fetchDictTypes(params: Record<string, any>) {
  return request.get('/dict/types', { params }) as Promise<any>
}

export function createDictType(data: Record<string, any>) {
  return request.post('/dict/types', data) as Promise<any>
}

export function updateDictType(id: number, data: Record<string, any>) {
  return request.put(`/dict/types/${id}`, data) as Promise<any>
}

export function deleteDictType(id: number) {
  return request.delete(`/dict/types/${id}`) as Promise<any>
}

export function fetchDictData(dictType: string) {
  return request.get('/dict/data', { params: { dictType } }) as Promise<any>
}

export function fetchDictDataByType(type: string) {
  return request.get(`/dict/data/${type}`) as Promise<any>
}

export function createDictData(data: Record<string, any>) {
  return request.post('/dict/data', data) as Promise<any>
}

export function updateDictData(id: number, data: Record<string, any>) {
  return request.put(`/dict/data/${id}`, data) as Promise<any>
}

export function deleteDictData(id: number) {
  return request.delete(`/dict/data/${id}`) as Promise<any>
}
