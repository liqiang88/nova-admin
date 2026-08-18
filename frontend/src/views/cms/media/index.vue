<template>
  <div class="page-card">
    <div class="toolbar">
      <el-select v-model="query.cate" placeholder="类型" clearable style="width: 120px" @change="load">
        <el-option label="图片" value="image" />
        <el-option label="视频" value="video" />
        <el-option label="文件" value="file" />
      </el-select>
      <el-input v-model="query.name" placeholder="文件名" clearable style="width: 180px" @keyup.enter="load" />
      <el-button type="primary" @click="load">搜索</el-button>
      <span class="hint">单文件上限 {{ sizeLabel }}</span>
      <div class="spacer" />
      <el-upload
        v-permission="'cms:media:upload'"
        :show-file-list="false"
        :http-request="onUpload"
        multiple
      >
        <el-button type="primary">上传</el-button>
      </el-upload>
      <el-button v-permission="'cms:media:remove'" type="danger" plain :disabled="!selected.length" @click="batchRemove">批量删除</el-button>
    </div>

    <el-table :data="list" v-loading="loading" border @selection-change="(rows: any[]) => (selected = rows)">
      <el-table-column type="selection" width="48" />
      <el-table-column label="预览" width="100">
        <template #default="{ row }">
          <el-image
            v-if="row.cate === 'image'"
            :src="row.url"
            style="width: 56px; height: 56px"
            fit="cover"
            :preview-src-list="[row.url]"
            preview-teleported
            :z-index="4000"
          />
          <el-tag v-else>{{ row.ext || row.cate }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="name" label="文件名" min-width="180" show-overflow-tooltip />
      <el-table-column prop="cate" label="类型" width="90" />
      <el-table-column prop="size" label="大小" width="110">
        <template #default="{ row }">{{ formatSize(row.size) }}</template>
      </el-table-column>
      <el-table-column prop="create_by" label="上传人" width="100" />
      <el-table-column prop="create_time" label="时间" width="170" />
      <el-table-column label="操作" width="180" fixed="right">
        <template #default="{ row }">
          <el-button link type="primary" @click="copyUrl(row.url)">复制链接</el-button>
          <el-button link type="primary" tag="a" :href="row.url" target="_blank">下载</el-button>
          <el-button v-permission="'cms:media:remove'" link type="danger" @click="onDelete(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <div class="pager">
      <el-pagination
        v-model:current-page="query.page"
        v-model:page-size="query.pageSize"
        :total="total"
        layout="total, prev, pager, next"
        @current-change="load"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox, type UploadRequestOptions } from 'element-plus'
import axios from 'axios'
import { getToken } from '@/utils/auth'
import { batchDeleteMedias, deleteMedia, fetchMediaLimits, fetchMedias } from '@/api/cms'

const loading = ref(false)
const list = ref<any[]>([])
const selected = ref<any[]>([])
const total = ref(0)
const maxFileSize = ref(10 * 1024 * 1024)
const sizeLabel = ref('10MB')
const query = reactive({ page: 1, pageSize: 12, name: '', cate: '' })

function formatSize(size: number) {
  if (!size) return '0 B'
  if (size < 1024) return size + ' B'
  if (size < 1024 * 1024) return (size / 1024).toFixed(1) + ' KB'
  return (size / 1024 / 1024).toFixed(1) + ' MB'
}

async function load() {
  loading.value = true
  try {
    const res = await fetchMedias({ ...query })
    list.value = res.data.list
    total.value = res.data.total
  } finally {
    loading.value = false
  }
}

async function onUpload(opt: UploadRequestOptions) {
  const file = opt.file as File
  if (file.size > maxFileSize.value) {
    ElMessage.error(`文件「${file.name}」超过 ${sizeLabel.value}，请压缩后再上传`)
    return
  }
  try {
    const fd = new FormData()
    fd.append('file', file)
    const res = await axios.post(`${import.meta.env.VITE_API_BASE_URL || '/api'}/medias/upload`, fd, {
      headers: { Authorization: `Bearer ${getToken()}` },
    })
    if (res.data?.code !== 0) {
      ElMessage.error(res.data?.msg || '上传失败')
      return
    }
    ElMessage.success('上传成功')
    load()
  } catch (e: any) {
    ElMessage.error(e?.response?.data?.msg || e?.message || '上传失败')
  }
}

function copyUrl(url: string) {
  navigator.clipboard.writeText(url)
  ElMessage.success('已复制')
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除「${row.name}」？`, '提示', { type: 'warning' })
  await deleteMedia(row.id)
  ElMessage.success('删除成功')
  load()
}

async function batchRemove() {
  await ElMessageBox.confirm(`确认删除选中的 ${selected.value.length} 个资源？`, '提示', { type: 'warning' })
  await batchDeleteMedias(selected.value.map((r) => r.id))
  ElMessage.success('删除成功')
  load()
}

onMounted(async () => {
  try {
    const res = await fetchMediaLimits()
    maxFileSize.value = Number(res.data?.maxSize) || maxFileSize.value
    sizeLabel.value = res.data?.label || sizeLabel.value
  } catch {
    // ignore
  }
  load()
})
</script>

<style scoped>
.pager {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}
.hint {
  color: #9ca3af;
  font-size: 12px;
}
</style>
