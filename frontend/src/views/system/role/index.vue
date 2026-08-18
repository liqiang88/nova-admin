<template>
  <div class="page-card">
    <div class="toolbar">
      <el-input v-model="query.name" placeholder="角色名称" clearable style="width: 160px" />
      <el-input v-model="query.code" placeholder="角色标识" clearable style="width: 160px" />
      <el-button type="primary" @click="load">搜索</el-button>
      <div class="spacer" />
      <el-button v-permission="'system:role:add'" type="primary" @click="openEdit()">新增</el-button>
    </div>

    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="name" label="名称" />
      <el-table-column prop="code" label="标识" />
      <el-table-column prop="sort" label="排序" width="80" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'danger'">{{ row.status === 1 ? '启用' : '禁用' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="remark" label="备注" />
      <el-table-column label="操作" width="180" fixed="right">
        <template #default="{ row }">
          <el-button v-permission="'system:role:edit'" link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button v-permission="'system:role:remove'" link type="danger" :disabled="row.id === 1" @click="onDelete(row)">删除</el-button>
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

    <el-dialog v-model="visible" :title="form.id ? '编辑角色' : '新增角色'" width="560px" destroy-on-close>
      <el-form :model="form" label-width="90px">
        <el-form-item label="名称" required>
          <el-input v-model="form.name" />
        </el-form-item>
        <el-form-item label="标识" required>
          <el-input v-model="form.code" :disabled="form.id === 1" />
        </el-form-item>
        <el-form-item label="排序">
          <el-input-number v-model="form.sort" :min="0" />
        </el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="form.status">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
        <el-form-item label="备注">
          <el-input v-model="form.remark" type="textarea" />
        </el-form-item>
        <el-form-item label="菜单权限">
          <el-tree
            ref="treeRef"
            :data="menuTree"
            show-checkbox
            node-key="id"
            default-expand-all
            :props="{ label: 'title', children: 'children' }"
            style="width: 100%; max-height: 320px; overflow: auto; border: 1px solid #e5e7eb; border-radius: 6px; padding: 8px"
          />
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
import { nextTick, onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox, type ElTree } from 'element-plus'
import { createRole, deleteRole, fetchMenuTree, fetchRoles, getRole, updateRole } from '@/api/role'

const loading = ref(false)
const saving = ref(false)
const visible = ref(false)
const list = ref<any[]>([])
const menuTree = ref<any[]>([])
const total = ref(0)
const treeRef = ref<InstanceType<typeof ElTree>>()
const query = reactive({ page: 1, pageSize: 10, name: '', code: '' })
const form = reactive<any>({ id: 0, name: '', code: '', sort: 0, status: 1, remark: '', menuIds: [] as number[] })

async function load() {
  loading.value = true
  try {
    const res = await fetchRoles({ ...query })
    list.value = res.data.list
    total.value = res.data.total
  } finally {
    loading.value = false
  }
}

async function openEdit(row?: any) {
  Object.assign(form, {
    id: row?.id || 0,
    name: row?.name || '',
    code: row?.code || '',
    sort: row?.sort ?? 0,
    status: row ? Number(row.status) : 1,
    remark: row?.remark || '',
    menuIds: [],
  })
  visible.value = true
  await nextTick()
  treeRef.value?.setCheckedKeys([])
  if (row?.id) {
    const detail = await getRole(row.id)
    const ids = (detail.data.menuIds || []).map((n: any) => Number(n))
    treeRef.value?.setCheckedKeys(ids)
  }
}

async function onSave() {
  if (!form.name || !form.code) {
    ElMessage.warning('请填写名称和标识')
    return
  }
  const checked = (treeRef.value?.getCheckedKeys(false) || []) as number[]
  const half = (treeRef.value?.getHalfCheckedKeys() || []) as number[]
  const menuIds = [...checked, ...half]
  saving.value = true
  try {
    const payload = { ...form, menuIds }
    if (form.id) await updateRole(form.id, payload)
    else await createRole(payload)
    ElMessage.success('保存成功')
    visible.value = false
    load()
  } finally {
    saving.value = false
  }
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除角色 ${row.name}？`, '提示', { type: 'warning' })
  await deleteRole(row.id)
  ElMessage.success('删除成功')
  load()
}

onMounted(async () => {
  const res = await fetchMenuTree()
  menuTree.value = res.data
  load()
})
</script>

<style scoped>
.pager {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}
</style>
