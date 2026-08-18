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
        <el-select v-model="query.status" placeholder="状态" clearable style="width: 120px">
          <el-option label="发布" :value="1" />
          <el-option label="下架" :value="0" />
        </el-select>
        <el-date-picker
          v-model="dateRange"
          type="daterange"
          value-format="YYYY-MM-DD"
          start-placeholder="开始"
          end-placeholder="结束"
          style="width: 260px"
        />
      </template>
      <template #toolbar>
        <el-button v-permission="'cms:notice:add'" type="primary" @click="openEdit()">新增</el-button>
        <el-button v-permission="'cms:notice:edit'" :disabled="!selected.length" @click="batchStatus(1)">批量发布</el-button>
        <el-button v-permission="'cms:notice:edit'" :disabled="!selected.length" @click="batchStatus(0)">批量下架</el-button>
        <el-button v-permission="'cms:notice:remove'" type="danger" plain :disabled="!selected.length" @click="batchRemove">批量删除</el-button>
      </template>

      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="title" label="标题" min-width="180" show-overflow-tooltip />
      <el-table-column prop="type" label="类型" width="100" />
      <el-table-column prop="is_top" label="置顶" width="80">
        <template #default="{ row }">
          <el-tag v-if="row.is_top == 1" type="warning">置顶</el-tag>
          <span v-else>-</span>
        </template>
      </el-table-column>
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status == 1 ? 'success' : 'info'">{{ row.status == 1 ? '发布' : '下架' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="start_time" label="生效时间" width="170" />
      <el-table-column prop="create_time" label="创建时间" width="170" />
      <el-table-column label="操作" width="160" fixed="right">
        <template #default="{ row }">
          <el-button v-permission="'cms:notice:edit'" link type="primary" @click.stop="openEdit(row)">编辑</el-button>
          <el-button v-permission="'cms:notice:remove'" link type="danger" @click.stop="onDelete(row)">删除</el-button>
        </template>
      </el-table-column>
    </ProTable>

    <el-dialog
      v-model="visible"
      :title="editingId > 0 ? '编辑公告' : '新增公告'"
      width="720px"
      destroy-on-close
      append-to-body
      @closed="onDialogClosed"
    >
      <el-form :model="form" label-width="90px">
        <el-form-item label="标题" required><el-input v-model="form.title" /></el-form-item>
        <el-form-item label="类型">
          <el-select v-model="form.type" style="width: 100%">
            <el-option label="系统" value="system" />
            <el-option label="活动" value="activity" />
          </el-select>
        </el-form-item>
        <el-form-item label="置顶">
          <el-switch v-model="form.is_top" :active-value="1" :inactive-value="0" />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">发布</el-radio>
            <el-radio :value="0">下架</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="生效时间"><el-date-picker v-model="form.start_time" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" style="width: 100%" /></el-form-item>
        <el-form-item label="失效时间"><el-date-picker v-model="form.end_time" type="datetime" value-format="YYYY-MM-DD HH:mm:ss" style="width: 100%" /></el-form-item>
        <el-form-item label="内容">
          <RichEditor
            v-if="editorReady"
            :key="`notice-editor-${editingId}-${editorKey}`"
            v-model="form.content"
          />
          <div v-else class="editor-placeholder">内容加载中...</div>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="visible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="onSave">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { nextTick, onMounted, reactive, ref, watch } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import ProTable from '@/components/ProTable.vue'
import RichEditor from '@/components/RichEditor.vue'
import {
  batchDeleteNotices,
  batchNoticeStatus,
  createNotice,
  deleteNotice,
  fetchNotices,
  getNotice,
  updateNotice,
} from '@/api/cms'

const loading = ref(false)
const saving = ref(false)
const visible = ref(false)
const editorReady = ref(false)
const editorKey = ref(0)
const editingId = ref(0)
const list = ref<any[]>([])
const selected = ref<any[]>([])
const total = ref(0)
const dateRange = ref<string[]>([])
const query = reactive({ page: 1, pageSize: 10, title: '', status: undefined as number | undefined, beginTime: '', endTime: '' })
const form = reactive<any>({
  id: 0, title: '', content: '', type: 'system', is_top: 0, status: 1, publish_scope: 'all', start_time: '', end_time: '',
})

watch(dateRange, (v) => {
  query.beginTime = v?.[0] || ''
  query.endTime = v?.[1] || ''
})

function onDialogClosed() {
  editorReady.value = false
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
    const res = await fetchNotices({ ...query })
    list.value = res.data.list
    total.value = res.data.total
  } finally {
    loading.value = false
  }
}

function reset() {
  query.title = ''
  query.status = undefined
  dateRange.value = []
  query.beginTime = ''
  query.endTime = ''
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
      title: row?.title || '',
      content: '',
      type: row?.type || 'system',
      is_top: row ? Number(row.is_top) : 0,
      status: row ? Number(row.status) : 1,
      publish_scope: row?.publish_scope || 'all',
      start_time: row?.start_time || '',
      end_time: row?.end_time || '',
    })
    visible.value = true
    try {
      const detail = await getNotice(id)
      const data = detail?.data || {}
      Object.assign(form, {
        id: Number(data.id || id),
        title: data.title || '',
        content: data.content ?? '',
        type: data.type || 'system',
        is_top: Number(data.is_top || 0),
        status: Number(data.status) === 1 ? 1 : 0,
        publish_scope: data.publish_scope || 'all',
        start_time: data.start_time || '',
        end_time: data.end_time || '',
      })
      editingId.value = Number(form.id)
      await mountEditor()
    } catch {
      ElMessage.error('获取公告详情失败')
      visible.value = false
      editingId.value = 0
    }
    return
  }

  Object.assign(form, {
    id: 0, title: '', content: '', type: 'system', is_top: 0, status: 1, publish_scope: 'all', start_time: '', end_time: '',
  })
  editingId.value = 0
  visible.value = true
  await mountEditor()
}

async function onSave() {
  if (!form.title) return ElMessage.warning('请填写标题')
  saving.value = true
  try {
    if (editingId.value > 0) await updateNotice(editingId.value, { ...form })
    else await createNotice({ ...form })
    ElMessage.success('保存成功')
    visible.value = false
    load()
  } finally {
    saving.value = false
  }
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除公告「${row.title}」？`, '提示', { type: 'warning' })
  await deleteNotice(row.id)
  ElMessage.success('删除成功')
  load()
}

async function batchStatus(status: number) {
  await batchNoticeStatus(selected.value.map((r) => r.id), status)
  ElMessage.success('状态已更新')
  load()
}

async function batchRemove() {
  await ElMessageBox.confirm(`确认删除选中的 ${selected.value.length} 条？`, '提示', { type: 'warning' })
  await batchDeleteNotices(selected.value.map((r) => r.id))
  ElMessage.success('删除成功')
  load()
}

onMounted(load)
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
