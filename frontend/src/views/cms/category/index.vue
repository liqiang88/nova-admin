<template>
  <div class="page-card">
    <div class="toolbar">
      <el-button v-permission="'cms:category:add'" type="primary" @click="openEdit()">新增</el-button>
      <el-button @click="load">刷新</el-button>
    </div>
    <el-table :data="list" v-loading="loading" row-key="id" border default-expand-all :tree-props="{ children: 'children' }">
      <el-table-column prop="name" label="名称" />
      <el-table-column prop="sort" label="排序" width="90" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status == 1 ? 'success' : 'info'">{{ row.status == 1 ? '启用' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="remark" label="备注" />
      <el-table-column label="操作" width="200">
        <template #default="{ row }">
          <el-button v-permission="'cms:category:add'" link type="primary" @click="openEdit(undefined, row.id)">新增</el-button>
          <el-button v-permission="'cms:category:edit'" link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button v-permission="'cms:category:remove'" link type="danger" @click="onDelete(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <el-dialog v-model="visible" :title="form.id ? '编辑分类' : '新增分类'" width="480px">
      <el-form :model="form" label-width="80px">
        <el-form-item label="上级">
          <el-tree-select
            v-model="form.parent_id"
            :data="parentOptions"
            check-strictly
            :props="{ label: 'name', value: 'id', children: 'children' } as any"
            style="width: 100%"
          />
        </el-form-item>
        <el-form-item label="名称"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="排序"><el-input-number v-model="form.sort" :min="0" /></el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="备注"><el-input v-model="form.remark" type="textarea" /></el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="visible = false">取消</el-button>
        <el-button type="primary" @click="onSave">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { createCategory, deleteCategory, fetchCategories, updateCategory } from '@/api/cms'

const loading = ref(false)
const visible = ref(false)
const list = ref<any[]>([])
const form = reactive<any>({ id: 0, parent_id: 0, name: '', sort: 0, status: 1, remark: '' })
const parentOptions = computed(() => [{ id: 0, name: '根分类', children: list.value }])

async function load() {
  loading.value = true
  try {
    const res = await fetchCategories()
    list.value = res.data
  } finally {
    loading.value = false
  }
}

function openEdit(row?: any, parentId?: number) {
  Object.assign(form, {
    id: row?.id || 0,
    parent_id: row ? Number(row.parent_id) : Number(parentId || 0),
    name: row?.name || '',
    sort: row?.sort ?? 0,
    status: row ? Number(row.status) : 1,
    remark: row?.remark || '',
  })
  visible.value = true
}

async function onSave() {
  if (!form.name) return ElMessage.warning('请填写名称')
  if (form.id) await updateCategory(form.id, { ...form })
  else await createCategory({ ...form })
  ElMessage.success('保存成功')
  visible.value = false
  load()
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除分类「${row.name}」？`, '提示', { type: 'warning' })
  await deleteCategory(row.id)
  ElMessage.success('删除成功')
  load()
}

onMounted(load)
</script>
