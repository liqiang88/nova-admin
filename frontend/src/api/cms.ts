import request from './request'
import { getToken } from '@/utils/auth'

export function fetchNotices(params: Record<string, any>) {
  return request.get('/notices', { params }) as Promise<any>
}
export function getNotice(id: number) {
  return request.get(`/notices/${id}`) as Promise<any>
}
export function createNotice(data: Record<string, any>) {
  return request.post('/notices', data) as Promise<any>
}
export function updateNotice(id: number, data: Record<string, any>) {
  return request.put(`/notices/${id}`, data) as Promise<any>
}
export function deleteNotice(id: number) {
  return request.delete(`/notices/${id}`) as Promise<any>
}
export function batchNoticeStatus(ids: number[], status: number) {
  return request.put('/notices/batch/status', { ids, status }) as Promise<any>
}
export function batchDeleteNotices(ids: number[]) {
  return request.post('/notices/batch/delete', { ids }) as Promise<any>
}

export function fetchCategories() {
  return request.get('/article-categories') as Promise<any>
}
export function fetchCategoryAll() {
  return request.get('/article-categories/all') as Promise<any>
}
export function createCategory(data: Record<string, any>) {
  return request.post('/article-categories', data) as Promise<any>
}
export function updateCategory(id: number, data: Record<string, any>) {
  return request.put(`/article-categories/${id}`, data) as Promise<any>
}
export function deleteCategory(id: number) {
  return request.delete(`/article-categories/${id}`) as Promise<any>
}

export function fetchArticles(params: Record<string, any>) {
  return request.get('/articles', { params }) as Promise<any>
}
export function getArticle(id: number) {
  return request.get(`/articles/${id}`) as Promise<any>
}
export function createArticle(data: Record<string, any>) {
  return request.post('/articles', data) as Promise<any>
}
export function updateArticle(id: number, data: Record<string, any>) {
  return request.put(`/articles/${id}`, data) as Promise<any>
}
export function deleteArticle(id: number) {
  return request.delete(`/articles/${id}`) as Promise<any>
}
export function batchArticleStatus(ids: number[], status: number) {
  return request.put('/articles/batch/status', { ids, status }) as Promise<any>
}
export function batchDeleteArticles(ids: number[]) {
  return request.post('/articles/batch/delete', { ids }) as Promise<any>
}
export function exportArticles(params: Record<string, any>) {
  const q = new URLSearchParams(params as any).toString()
  window.open(`${import.meta.env.VITE_API_BASE_URL || '/api'}/articles/export?${q}&token=`, '_blank')
  // 带鉴权下载
  return fetch(`${import.meta.env.VITE_API_BASE_URL || '/api'}/articles/export?${q}`, {
    headers: { Authorization: `Bearer ${getToken()}` },
  }).then(async (res) => {
    const blob = await res.blob()
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = 'articles.csv'
    a.click()
    URL.revokeObjectURL(url)
  })
}

export function fetchMediaLimits() {
  return request.get('/medias/limits') as Promise<any>
}

export function fetchMedias(params: Record<string, any>) {
  return request.get('/medias', { params }) as Promise<any>
}
export function deleteMedia(id: number) {
  return request.delete(`/medias/${id}`) as Promise<any>
}
export function batchDeleteMedias(ids: number[]) {
  return request.post('/medias/batch/delete', { ids }) as Promise<any>
}

export function fetchDashboardStats() {
  return request.get('/dashboard/stats') as Promise<any>
}
export function fetchDashboardCharts() {
  return request.get('/dashboard/charts') as Promise<any>
}
export function fetchReport(params: Record<string, any>) {
  return request.get('/dashboard/report', { params }) as Promise<any>
}
export function exportReport(params: Record<string, any>) {
  const q = new URLSearchParams(params as any).toString()
  return fetch(`${import.meta.env.VITE_API_BASE_URL || '/api'}/dashboard/report/export?${q}`, {
    headers: { Authorization: `Bearer ${getToken()}` },
  }).then(async (res) => {
    const blob = await res.blob()
    const url = URL.createObjectURL(blob)
    const a = document.createElement('a')
    a.href = url
    a.download = `report_${params.type || 'login'}.csv`
    a.click()
    URL.revokeObjectURL(url)
  })
}
