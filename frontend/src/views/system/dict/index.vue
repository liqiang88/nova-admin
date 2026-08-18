<template>
  <div class="dict-page">
    <div class="page-card left">
      <div class="toolbar">
        <el-input v-model="typeQuery.name" placeholder="字典名称" clearable style="width: 140px" />
        <el-button type="primary" @click="loadTypes">搜索</el-button>
        <div class="spacer" />
        <el-button v-permission="'system:dict:add'" type="primary" @click="openType()">新增</el-button>
      </div>
      <el-table :data="types" v-loading="typeLoading" highlight-current-row border @current-change="onSelectType">
        <el-table-column prop="name" label="名称" />
        <el-table-column prop="type" label="类型" />
        <el-table-column label="操作" width="140">
          <template #default="{ row }">
            <el-button v-permission="'system:dict:edit'" link type="primary" @click.stop="openType(row)">编辑</el-button>
            <el-button v-permission="'system:dict:remove'" link type="danger" @click.stop="removeType(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <div class="page-card right">
      <div class="toolbar">
        <strong>{{ currentType || '请选择字典类型' }}</strong>
        <div class="spacer" />
        <el-button v-permission="'system:dict:add'" type="primary" :disabled="!currentType" @click="openData()">新增字典项</el-button>
      </div>
      <el-table :data="datas" v-loading="dataLoading" border>
        <el-table-column prop="label" label="标签" />
        <el-table-column prop="value" label="键值" />
        <el-table-column prop="sort" label="排序" width="80" />
        <el-table-column prop="status" label="状态" width="90">
          <template #default="{ row }">
            <el-tag :type="row.status === 1 ? 'success' : 'danger'">{{ row.status === 1 ? '启用' : '禁用' }}</el-tag>
          </template>
        </el-table-column>
        <el-table-column label="操作" width="140">
          <template #default="{ row }">
            <el-button v-permission="'system:dict:edit'" link type="primary" @click="openData(row)">编辑</el-button>
            <el-button v-permission="'system:dict:remove'" link type="danger" @click="removeData(row)">删除</el-button>
          </template>
        </el-table-column>
      </el-table>
    </div>

    <el-dialog v-model="typeVisible" :title="typeForm.id ? '编辑字典类型' : '新增字典类型'" width="480px">
      <el-form :model="typeForm" label-width="80px">
        <el-form-item label="名称"><el-input v-model="typeForm.name" /></el-form-item>
        <el-form-item label="类型"><el-input v-model="typeForm.type" /></el-form-item>
        <el-form-item label="备注"><el-input v-model="typeForm.remark" type="textarea" /></el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="typeVisible = false">取消</el-button>
        <el-button type="primary" @click="saveType">确定</el-button>
      </template>
    </el-dialog>

    <el-dialog v-model="dataVisible" :title="dataForm.id ? '编辑字典项' : '新增字典项'" width="480px">
      <el-form :model="dataForm" label-width="80px">
        <el-form-item label="标签"><el-input v-model="dataForm.label" /></el-form-item>
        <el-form-item label="键值"><el-input v-model="dataForm.value" /></el-form-item>
        <el-form-item label="排序"><el-input-number v-model="dataForm.sort" :min="0" /></el-form-item>
        <el-form-item label="状态">
          <el-radio-group v-model="dataForm.status">
            <el-radio :value="1">启用</el-radio>
            <el-radio :value="0">禁用</el-radio>
          </el-radio-group>
        </el-form-item>
      </el-form>
      <template #footer>
        <el-button @click="dataVisible = false">取消</el-button>
        <el-button type="primary" @click="saveData">确定</el-button>
      </template>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { ElMessage, ElMessageBox } from 'element-plus'
import {
  createDictData,
  createDictType,
  deleteDictData,
  deleteDictType,
  fetchDictData,
  fetchDictTypes,
  updateDictData,
  updateDictType,
} from '@/api/dict'

const typeLoading = ref(false)
const dataLoading = ref(false)
const types = ref<any[]>([])
const datas = ref<any[]>([])
const currentType = ref('')
const typeVisible = ref(false)
const dataVisible = ref(false)
const typeQuery = reactive({ page: 1, pageSize: 50, name: '' })
const typeForm = reactive<any>({ id: 0, name: '', type: '', status: 1, remark: '' })
const dataForm = reactive<any>({ id: 0, dict_type: '', label: '', value: '', sort: 0, status: 1 })

async function loadTypes() {
  typeLoading.value = true
  try {
    const res = await fetchDictTypes({ ...typeQuery })
    types.value = res.data.list
  } finally {
    typeLoading.value = false
  }
}

async function onSelectType(row: any) {
  if (!row) return
  currentType.value = row.type
  dataLoading.value = true
  try {
    const res = await fetchDictData(row.type)
    datas.value = res.data
  } finally {
    dataLoading.value = false
  }
}

function openType(row?: any) {
  Object.assign(typeForm, {
    id: row?.id || 0,
    name: row?.name || '',
    type: row?.type || '',
    status: 1,
    remark: row?.remark || '',
  })
  typeVisible.value = true
}

async function saveType() {
  if (typeForm.id) await updateDictType(typeForm.id, { ...typeForm })
  else await createDictType({ ...typeForm })
  ElMessage.success('保存成功')
  typeVisible.value = false
  loadTypes()
}

async function removeType(row: any) {
  await ElMessageBox.confirm(`确认删除字典类型 ${row.name}？`, '提示', { type: 'warning' })
  await deleteDictType(row.id)
  if (currentType.value === row.type) {
    currentType.value = ''
    datas.value = []
  }
  ElMessage.success('删除成功')
  loadTypes()
}

function openData(row?: any) {
  Object.assign(dataForm, {
    id: row?.id || 0,
    dict_type: currentType.value,
    label: row?.label || '',
    value: row?.value || '',
    sort: row?.sort ?? 0,
    status: row ? Number(row.status) : 1,
  })
  dataVisible.value = true
}

async function saveData() {
  if (dataForm.id) await updateDictData(dataForm.id, { ...dataForm })
  else await createDictData({ ...dataForm })
  ElMessage.success('保存成功')
  dataVisible.value = false
  onSelectType({ type: currentType.value })
}

async function removeData(row: any) {
  await ElMessageBox.confirm('确认删除该字典项？', '提示', { type: 'warning' })
  await deleteDictData(row.id)
  ElMessage.success('删除成功')
  onSelectType({ type: currentType.value })
}

onMounted(loadTypes)
</script>

<style scoped>
.dict-page {
  display: grid;
  grid-template-columns: 1.1fr 1.4fr;
  gap: 16px;
}
@media (max-width: 960px) {
  .dict-page {
    grid-template-columns: 1fr;
  }
}
</style>
