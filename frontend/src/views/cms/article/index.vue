<template>
  <div class="page-card">
    <ProTable
      v-model:page="query.page"
      v-model:page-size="query.pageSize"
      :data="list"
      :total="total"
      :loading="loading"
      selectable
      @search="load"
      @reset="reset"
      @page-change="load"
      @selection-change="(rows) => (selected = rows)"
    >
      <template #search>
        <el-input v-model="query.title" placeholder="标题" clearable style="width: 160px" />
        <el-select v-model="query.categoryId" placeholder="分类" clearable style="width: 140px">
          <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
        </el-select>
        <el-select v-model="query.status" placeholder="状态" clearable style="width: 120px">
          <el-option label="上架" :value="1" />
          <el-option label="下架" :value="0" />
        </el-select>
      </template>
      <template #toolbar>
        <el-button v-permission="'cms:article:add'" type="primary" @click="openEdit()">新增</el-button>
        <el-button v-permission="'cms:article:edit'" :disabled="!selected.length" @click="batchStatus(1)">批量上架</el-button>
        <el-button v-permission="'cms:article:edit'" :disabled="!selected.length" @click="batchStatus(0)">批量下架</el-button>
        <el-button v-permission="'cms:article:list'" @click="onExport">导出</el-button>
        <el-button v-permission="'cms:article:remove'" type="danger" plain :disabled="!selected.length" @click="batchRemove">批量删除</el-button>
      </template>

      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="title" label="标题" min-width="180" show-overflow-tooltip />
      <el-table-column prop="category_name" label="分类" width="120" />
      <el-table-column prop="author" label="作者" width="100" />
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status == 1 ? 'success' : 'info'">{{ row.status == 1 ? '上架' : '下架' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="view_count" label="浏览" width="80" />
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="160" fixed="right">
        <template #default="{ row }">
          <el-button v-permission="'cms:article:edit'" link type="primary" @click.stop="openEdit(row)">编辑</el-button>
          <el-button v-permission="'cms:article:remove'" link type="danger" @click.stop="onDelete(row)">删除</el-button>
        </template>
      </el-table-column>
    </ProTable>

    <el-dialog
      v-model="visible"
      :title="editingId > 0 ? '编辑文章' : '新增文章'"
      width="860px"
      destroy-on-close
      top="5vh"
      append-to-body
      @closed="onDialogClosed"
    >
      <el-form v-loading="detailLoading" :model="form" label-width="90px">
        <el-form-item label="标题" required><el-input v-model="form.title" /></el-form-item>
        <el-form-item label="分类">
          <el-select v-model="form.category_id" clearable placeholder="请选择分类" style="width: 100%">
            <el-option v-for="c in categories" :key="c.id" :label="c.name" :value="c.id" />
          </el-select>
        </el-form-item>
        <el-form-item label="封面">
          <el-input v-model="form.cover" placeholder="图片 URL，可在素材库上传后粘贴" />
        </el-form-item>
        <el-form-item label="摘要"><el-input v-model="form.summary" type="textarea" /></el-form-item>
        <el-form-item label="作者"><el-input v-model="form.author" /></el-form-item>
        <el-form-item label="排序"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">上架</el-radio>
            <el-radio :value="0">下架</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="内容">
          <RichEditor
            v-if="editorReady"
            :key="`article-editor-${editingId}-${editorKey}`"
            v-model="form.content"
          />
          <div v-else class="editor-placeholder">内容加载中...</div>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="visible = false">取消</el-button>
        <el-button type="primary" :loading="saving" :disabled="detailLoading" @click="onSave">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { nextTick, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import ProTable from '@/components/ProTable.vue'
import RichEditor from '@/components/RichEditor.vue'
import {
  batchArticleStatus,
  batchDeleteArticles,
  createArticle,
  deleteArticle,
  exportArticles,
  fetchArticles,
  fetchCategoryAll,
  getArticle,
  updateArticle,
} from '@/api/cms'

const loading = ref(false)
const saving = ref(false)
const detailLoading = ref(false)
const visible = ref(false)
const editorReady = ref(false)
const editorKey = ref(0)
const editingId = ref(0)
const list = ref<any[]>([])
const selected = ref<any[]>([])
const categories = ref<any[]>([])
const total = ref(0)
const query = reactive({
  page: 1, pageSize: 10, title: '', status: undefined as number | undefined, categoryId: undefined as number | undefined,
})
const form = reactive<any>({
  id: 0, category_id: undefined, title: '', summary: '', cover: '', content: '', author: '', sort: 0, status: 1,
})

function toCategoryId(value: unknown): number | undefined {
  const id = Number(value)
  return Number.isFinite(id) && id > 0 ? id : undefined
}

function normalizeCategories(list: any[]) {
  return (list || []).map((item) => ({
    ...item,
    id: Number(item.id),
  }))
}

function resetForm() {
  Object.assign(form, {
    id: 0,
    category_id: undefined,
    title: '',
    summary: '',
    cover: '',
    content: '',
    author: '',
    sort: 0,
    status: 1,
  })
}

function onDialogClosed() {
  editorReady.value = false
  detailLoading.value = false
  editingId.value = 0
  form.content = ''
}

async function mountEditor() {
  editorReady.value = false
  await nextTick()
  editorKey.value += 1
  editorReady.value = true
}

async function load() {
  loading.value = true
  try {
    const res = await fetchArticles({ ...query })
    list.value = res.data.list
    total.value = res.data.total
  } finally {
    loading.value = false
  }
}

function reset() {
  query.title = ''
  query.status = undefined
  query.categoryId = undefined
  query.page = 1
  load()
}

async function openEdit(row?: any) {
  editorReady.value = false
  const id = Number(row?.id || 0)
  editingId.value = id > 0 ? id : 0

  if (id > 0) {
    Object.assign(form, {
      id,
      category_id: toCategoryId(row.category_id),
      title: row.title || '',
      summary: row.summary || '',
      cover: row.cover || '',
      content: '',
      author: row.author || '',
      sort: Number(row.sort || 0),
      status: Number(row.status) === 1 ? 1 : 0,
    })
    visible.value = true
    detailLoading.value = true
    try {
      const detail = await getArticle(id)
      const data = detail?.data || {}
      Object.assign(form, {
        id: Number(data.id || id),
        category_id: toCategoryId(data.category_id),
        title: data.title || '',
        summary: data.summary || '',
        cover: data.cover || '',
        content: data.content ?? '',
        author: data.author || '',
        sort: Number(data.sort || 0),
        status: Number(data.status) === 1 ? 1 : 0,
      })
      editingId.value = Number(form.id)
      await mountEditor()
    } catch {
      ElMessage.error('获取文章详情失败')
      visible.value = false
      editingId.value = 0
    } finally {
      detailLoading.value = false
    }
    return
  }

  resetForm()
  editingId.value = 0
  visible.value = true
  await mountEditor()
}

async function onSave() {
  if (!form.title) return ElMessage.warning('请填写标题')
  saving.value = true
  try {
    const payload = {
      category_id: Number(form.category_id || 0),
      title: form.title,
      summary: form.summary || '',
      cover: form.cover || '',
      content: form.content || '',
      author: form.author || '',
      sort: Number(form.sort || 0),
      status: Number(form.status) === 1 ? 1 : 0,
    }
    if (editingId.value > 0) await updateArticle(editingId.value, payload)
    else await createArticle(payload)
    ElMessage.success('保存成功')
    visible.value = false
    load()
  } finally {
    saving.value = false
  }
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除文章「${row.title}」？`, '提示', { type: 'warning' })
  await deleteArticle(row.id)
  ElMessage.success('删除成功')
  load()
}

async function batchStatus(status: number) {
  await batchArticleStatus(selected.value.map((r) => r.id), status)
  ElMessage.success('状态已更新')
  load()
}

async function batchRemove() {
  await ElMessageBox.confirm(`确认删除选中的 ${selected.value.length} 条？`, '提示', { type: 'warning' })
  await batchDeleteArticles(selected.value.map((r) => r.id))
  ElMessage.success('删除成功')
  load()
}

async function onExport() {
  await exportArticles({ title: query.title, status: query.status ?? '', categoryId: query.categoryId ?? '' })
  ElMessage.success('已导出')
}

onMounted(async () => {
  const res = await fetchCategoryAll()
  categories.value = normalizeCategories(res.data || [])
  load()
})
</script>

<style scoped>
.editor-placeholder {
  min-height: 280px;
  display: flex;
  align-items: center;
  justify-content: center;
  color: #9ca3af;
  border: 1px dashed #e5e7eb;
  border-radius: 6px;
}
</style>
