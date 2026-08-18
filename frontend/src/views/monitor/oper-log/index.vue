<template>
  <div class="page-card">
    <div class="toolbar">
      <el-input v-model="query.operName" placeholder="操作人" clearable style="width: 140px" />
      <el-input v-model="query.title" placeholder="模块" clearable style="width: 140px" />
      <el-select v-model="query.status" placeholder="状态" clearable style="width: 120px">
        <el-option label="成功" :value="1" />
        <el-option label="失败" :value="0" />
      </el-select>
      <el-button type="primary" @click="load">搜索</el-button>
    </div>
    <el-table :data="list" v-loading="loading" border>
      <el-table-column prop="id" label="ID" width="70" />
      <el-table-column prop="title" label="模块" />
      <el-table-column prop="method" label="方法" width="90" />
      <el-table-column prop="oper_name" label="操作人" width="120" />
      <el-table-column prop="oper_ip" label="IP" width="130" />
      <el-table-column prop="status" label="状态" width="90">
        <template #default="{ row }">
          <el-tag :type="row.status === 1 ? 'success' : 'danger'">{{ row.status === 1 ? '成功' : '失败' }}</el-tag>
        </template>
      </el-table-column>
      <el-table-column prop="cost_time" label="耗时(ms)" width="100" />
      <el-table-column prop="create_time" label="时间" width="170" />
      <el-table-column label="详情" width="90">
        <template #default="{ row }">
          <el-button link type="primary" @click="showDetail(row)">查看</el-button>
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

    <el-dialog v-model="visible" title="操作详情" width="640px">
      <el-descriptions :column="1" border>
        <el-descriptions-item label="URL">{{ detail.request_url }}</el-descriptions-item>
        <el-descriptions-item label="请求参数">
          <pre class="pre">{{ detail.oper_param }}</pre>
        </el-descriptions-item>
        <el-descriptions-item label="返回结果">
          <pre class="pre">{{ detail.json_result }}</pre>
        </el-descriptions-item>
        <el-descriptions-item v-if="detail.error_msg" label="错误">{{ detail.error_msg }}</el-descriptions-item>
      </el-descriptions>
    </el-dialog>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { fetchOperLogs } from '@/api/log'

const loading = ref(false)
const visible = ref(false)
const list = ref<any[]>([])
const total = ref(0)
const detail = ref<any>({})
const query = reactive({ page: 1, pageSize: 10, operName: '', title: '', status: undefined as number | undefined })

async function load() {
  loading.value = true
  try {
    const res = await fetchOperLogs({ ...query })
    list.value = res.data.list
    total.value = res.data.total
  } finally {
    loading.value = false
  }
}

function showDetail(row: any) {
  detail.value = row
  visible.value = true
}

onMounted(load)
</script>

<style scoped>
.pager {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}
.pre {
  white-space: pre-wrap;
  word-break: break-all;
  margin: 0;
  font-size: 12px;
}
</style>
