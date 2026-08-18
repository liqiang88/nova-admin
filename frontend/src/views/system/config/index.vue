<template>
  <div class="page-card">
    <div class="toolbar">
      <el-input v-model="query.name" placeholder="参数名称" clearable style="width: 160px" />
      <el-input v-model="query.configKey" placeholder="参数键名" clearable style="width: 180px" />
      <el-button type="primary" @click="load">搜索</el-button>
      <div class="spacer" />
      <el-button v-permission="'system:config:add'" type="primary" @click="openEdit()">新增</el-button>
    </div>

    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="name" label="名称" />
      <el-table-column prop="config_key" label="键名" min-width="160" />
      <el-table-column prop="config_value" label="键值" min-width="160" show-overflow-tooltip />
      <el-table-column prop="type" label="类型" width="100" />
      <el-table-column prop="remark" label="备注" />
      <el-table-column label="操作" width="160" fixed="right">
        <template #default="{ row }">
          <el-button v-permission="'system:config:edit'" link type="primary" @click="openEdit(row)">编辑</el-button>
          <el-button v-permission="'system:config:remove'" link type="danger" @click="onDelete(row)">删除</el-button>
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

    <el-dialog v-model="visible" :title="form.id ? '编辑参数' : '新增参数'" width="520px">
      <el-form :model="form" label-width="90px">
        <el-form-item label="名称"><el-input v-model="form.name" /></el-form-item>
        <el-form-item label="键名"><el-input v-model="form.config_key" /></el-form-item>
        <el-form-item label="键值"><el-input v-model="form.config_value" type="textarea" /></el-form-item>
        <el-form-item label="类型">
          <el-select v-model="form.type" style="width: 100%">
            <el-option label="string" value="string" />
            <el-option label="number" value="number" />
            <el-option label="boolean" value="boolean" />
            <el-option label="json" value="json" />
          </el-select>
        </el-form-item>
        <el-form-item label="备注"><el-input v-model="form.remark" type="textarea" /></el-form-item>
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
import { createConfig, deleteConfig, fetchConfigs, updateConfig } from '@/api/config'

const loading = ref(false)
const saving = ref(false)
const visible = ref(false)
const list = ref<any[]>([])
const total = ref(0)
const query = reactive({ page: 1, pageSize: 10, name: '', configKey: '' })
const form = reactive<any>({ id: 0, name: '', config_key: '', config_value: '', type: 'string', remark: '' })

async function load() {
  loading.value = true
  try {
    const res = await fetchConfigs({ ...query })
    list.value = res.data.list
    total.value = res.data.total
  } finally {
    loading.value = false
  }
}

function openEdit(row?: any) {
  Object.assign(form, {
    id: row?.id || 0,
    name: row?.name || '',
    config_key: row?.config_key || '',
    config_value: row?.config_value || '',
    type: row?.type || 'string',
    remark: row?.remark || '',
  })
  visible.value = true
}

async function onSave() {
  saving.value = true
  try {
    if (form.id) await updateConfig(form.id, { ...form })
    else await createConfig({ ...form })
    ElMessage.success('保存成功')
    visible.value = false
    load()
  } finally {
    saving.value = false
  }
}

async function onDelete(row: any) {
  await ElMessageBox.confirm(`确认删除参数 ${row.config_key}？`, '提示', { type: 'warning' })
  await deleteConfig(row.id)
  ElMessage.success('删除成功')
  load()
}

onMounted(load)
</script>

<style scoped>
.pager {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}
</style>
