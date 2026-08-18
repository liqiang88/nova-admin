<template>
  <div class="page-card">
    <div class="toolbar">
      <el-button v-permission="'system:menu:add'" type="primary" @click="openEdit()">新增</el-button>
      <el-button @click="load">刷新</el-button>
    </div>

    <el-table :data="list" v-loading="loading" row-key="id" border default-expand-all :tree-props="{ children: 'children' }">
      <el-table-column prop="title" label="标题" min-width="180" />
      <el-table-column prop="icon" label="图标" width="100" />
      <el-table-column prop="type" label="类型" width="90">
        <template #default="{ row }">
          <el-tag v-if="row.type === 1">目录</el-tag>
          <el-tag v-else-if="row.type === 2" type="success">菜单</el-tag>
          <el-tag v-else type="info">按钮</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="path" label="路径" min-width="140" />
      <el-table-column prop="component" label="组件" min-width="160" />
      <el-table-column prop="perms" label="权限标识" min-width="160" />
      <el-table-column prop="sort" label="排序" width="70" />
      <el-table-column label="操作" width="180" fixed="right">
        <template #default="{ row }">
          <el-button v-permission="'system:menu:add'" link type="primary" @click="openEdit(undefined, row.id)">新增</el-button>
          <el-button v-permission="'system:menu:edit'" link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button v-permission="'system:menu:remove'" link type="danger" @click="onDelete(row)">删除</el-button>
        </template>
      </el-table-column>
    </el-table>

    <el-dialog v-model="visible" :title="form.id ? '编辑菜单' : '新增菜单'" width="560px" destroy-on-close>
      <el-form :model="form" label-width="90px">
        <el-form-item label="上级">
          <el-tree-select
            v-model="form.parent_id"
            :data="parentOptions"
            check-strictly
            :render-after-expand="false"
            style="width: 100%"
            :props="{ label: 'title', value: 'id', children: 'children' } as any"
          />
        </el-form-item>
        <el-form-item label="类型">
          <el-radio-group v-model="form.type">
            <el-radio :value="1">目录</el-radio>
            <el-radio :value="2">菜单</el-radio>
            <el-radio :value="3">按钮</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="标题" required>
          <el-input v-model="form.title" />
        </el-form-item>
        <el-form-item v-if="form.type !== 3" label="路由名">
          <el-input v-model="form.name" />
        </el-form-item>
        <el-form-item v-if="form.type !== 3" label="路径">
          <el-input v-model="form.path" />
        </el-form-item>
        <el-form-item v-if="form.type === 2" label="组件">
          <el-input v-model="form.component" placeholder="如 system/user/index" />
        </el-form-item>
        <el-form-item label="权限标识">
          <el-input v-model="form.perms" placeholder="如 system:user:add" />
        </el-form-item>
        <el-form-item v-if="form.type !== 3" label="图标">
          <el-input v-model="form.icon" placeholder="Element Plus 图标名" />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="form.sort" :min="0" />
        </el-form-item>
        <el-form-item v-if="form.type !== 3" label="显示">
          <el-radio-group v-model="form.visible">
            <el-radio :value="1">显示</el-radio>
            <el-radio :value="0">隐藏</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">禁用</el-radio>
          </el-radio-group>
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
import { computed, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import { createMenu, deleteMenu, fetchMenus, updateMenu } from '@/api/menu'

const loading = ref(false)
const saving = ref(false)
const visible = ref(false)
const list = ref<any[]>([])
const form = reactive<any>({
  id: 0,
  parent_id: 0,
  type: 2,
  name: '',
  title: '',
  path: '',
  component: '',
  perms: '',
  icon: '',
  sort: 0,
  visible: 1,
  status: 1,
})

const parentOptions = computed(() => [{ id: 0, title: '根目录', children: list.value }])

async function load() {
  loading.value = true
  try {
    const res = await fetchMenus()
    list.value = res.data
  } finally {
    loading.value = false
  }
}

function openEdit(row?: any, parentId?: number) {
  Object.assign(form, {
    id: row?.id || 0,
    parent_id: row ? Number(row.parent_id) : Number(parentId || 0),
    type: row ? Number(row.type) : 2,
    name: row?.name || '',
    title: row?.title || '',
    path: row?.path || '',
    component: row?.component || '',
    perms: row?.perms || '',
    icon: row?.icon || '',
    sort: row?.sort ?? 0,
    visible: row ? Number(row.visible) : 1,
    status: row ? Number(row.status) : 1,
  })
  visible.value = true
}

async function onSave() {
  if (!form.title) {
    ElMessage.warning('请填写标题')
    return
  }
  saving.value = true
  try {
    if (form.id) await updateMenu(form.id, { ...form })
    else await createMenu({ ...form })
    ElMessage.success('保存成功')
    visible.value = false
    load()
  } finally {
    saving.value = false
  }
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除菜单 ${row.title}？`, '提示', { type: 'warning' })
  await deleteMenu(row.id)
  ElMessage.success('删除成功')
  load()
}

onMounted(load)
</script>
