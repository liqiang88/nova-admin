<template>
  <div class="page-card">
    <div class="toolbar">
      <el-input v-model="query.username" placeholder="账号" clearable style="width: 160px" />
      <el-input v-model="query.nickname" placeholder="昵称" clearable style="width: 160px" />
      <el-select v-model="query.status" placeholder="状态" clearable style="width: 120px">
        <el-option label="启用" :value="1" />
        <el-option label="禁用" :value="0" />
      </el-select>
      <el-button type="primary" @click="load">搜索</el-button>
      <div class="spacer" />
      <el-button v-permission="'system:user:add'" type="primary" @click="openEdit()">新增</el-button>
    </div>

    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="username" label="账号" />
      <el-table-column prop="nickname" label="昵称" />
      <el-table-column prop="mobile" label="手机" />
      <el-table-column prop="status" label="状态" width="100">
        <template #default="{ row }">
          <el-switch
            :model-value="row.status === 1"
            :disabled="row.id === 1 || !userStore.hasPermission('system:user:edit')"
            @change="(v: string | number | boolean) => onStatus(row, Boolean(v))"
          />
        </template>
      </el-table-column>
      <el-table-column prop="login_time" label="最后登录" width="170" />
      <el-table-column label="操作" width="240" fixed="right">
        <template #default="{ row }">
          <el-button v-permission="'system:user:edit'" link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button v-permission="'system:user:resetPwd'" link type="warning" @click="onReset(row)">重置密码</el-button>
          <el-button v-permission="'system:user:remove'" link type="danger" :disabled="row.id === 1" @click="onDelete(row)">删除</el-button>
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

    <el-dialog v-model="visible" :title="form.id ? '编辑用户' : '新增用户'" width="520px" destroy-on-close>
      <el-form :model="form" label-width="80px">
        <el-form-item label="账号" required>
          <el-input v-model="form.username" :disabled="!!form.id" />
        </el-form-item>
        <el-form-item label="昵称">
          <el-input v-model="form.nickname" />
        </el-form-item>
        <el-form-item label="手机">
          <el-input v-model="form.mobile" />
        </el-form-item>
        <el-form-item label="邮箱">
          <el-input v-model="form.email" />
        </el-form-item>
        <el-form-item label="角色">
          <el-select v-model="form.roleIds" multiple style="width: 100%">
            <el-option v-for="r in roles" :key="r.id" :label="r.name" :value="r.id" />
          </el-select>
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
      </el-form>
      <template #footer>
        <el-button @click="visible = false">取消</el-button>
        <el-button type="primary" :loading="saving" @click="onSave">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  createUser,
  deleteUser,
  fetchAllRoles,
  fetchUsers,
  resetUserPwd,
  updateUser,
  updateUserStatus,
} from '@/api/user'
import { useUserStore } from '@/stores/user'

const userStore = useUserStore()
const loading = ref(false)
const saving = ref(false)
const visible = ref(false)
const list = ref<any[]>([])
const roles = ref<any[]>([])
const total = ref(0)
const query = reactive({ page: 1, pageSize: 10, username: '', nickname: '', status: undefined as number | undefined })
const form = reactive<any>({
  id: 0,
  username: '',
  nickname: '',
  mobile: '',
  email: '',
  status: 1,
  remark: '',
  roleIds: [] as number[],
})

async function load() {
  loading.value = true
  try {
    const res = await fetchUsers({ ...query })
    list.value = res.data.list
    total.value = res.data.total
  } finally {
    loading.value = false
  }
}

function openEdit(row?: any) {
  Object.assign(form, {
    id: row?.id || 0,
    username: row?.username || '',
    nickname: row?.nickname || '',
    mobile: row?.mobile || '',
    email: row?.email || '',
    status: row ? Number(row.status) : 1,
    remark: row?.remark || '',
    roleIds: row?.roleIds ? row.roleIds.map((n: any) => Number(n)) : [],
  })
  visible.value = true
}

async function onSave() {
  if (!form.username) {
    ElMessage.warning('请输入账号')
    return
  }
  saving.value = true
  try {
    if (form.id) {
      await updateUser(form.id, { ...form })
    } else {
      await createUser({ ...form })
    }
    ElMessage.success('保存成功')
    visible.value = false
    load()
  } finally {
    saving.value = false
  }
}

async function onStatus(row: any, enabled: boolean) {
  await updateUserStatus(row.id, enabled ? 1 : 0)
  ElMessage.success('状态已更新')
  load()
}

async function onReset(row: any) {
  await ElMessageBox.confirm(`确认重置用户 ${row.username} 的密码？`, '提示')
  await resetUserPwd(row.id)
  ElMessage.success('已重置为初始密码')
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除用户 ${row.username}？`, '提示', { type: 'warning' })
  await deleteUser(row.id)
  ElMessage.success('删除成功')
  load()
}

onMounted(async () => {
  const res = await fetchAllRoles()
  roles.value = res.data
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
