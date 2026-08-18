<template>
  <div class="page-card">
    <div class="toolbar">
      <el-select v-model="query.type" style="width: 140px">
        <el-option label="登录统计" value="login" />
        <el-option label="操作统计" value="oper" />
        <el-option label="文章统计" value="article" />
      </el-select>
      <el-date-picker
        v-model="dateRange"
        type="daterange"
        value-format="YYYY-MM-DD"
        start-placeholder="开始日期"
        end-placeholder="结束日期"
        style="width: 260px"
      />
      <el-button type="primary" @click="load">查询</el-button>
      <div class="spacer" />
      <el-button v-permission="'dashboard:report:export'" @click="onExport">导出 CSV</el-button>
    </div>

    <div ref="chartRef" class="chart" />

    <el-table :data="list" v-loading="loading" border class="mt">
      <el-table-column prop="day" label="日期" />
      <el-table-column prop="total" label="总量" />
      <el-table-column v-if="query.type === 'article'" prop="published" label="上架数" />
      <el-table-column v-else prop="success_count" label="成功数" />
    </el-table>
  </div>
</template>

<script setup lang="ts">
import { nextTick, onMounted, onBeforeUnmount, reactive, ref, watch } from 'vue'
import * as echarts from 'echarts'
import { ElMessage } from 'element-plus'
import { exportReport, fetchReport } from '@/api/cms'

const loading = ref(false)
const list = ref<any[]>([])
const chartRef = ref<HTMLDivElement>()
let chart: echarts.ECharts | null = null
const dateRange = ref<string[]>([
  new Date(Date.now() - 6 * 86400000).toISOString().slice(0, 10),
  new Date().toISOString().slice(0, 10),
])
const query = reactive({
  type: 'login',
  beginTime: dateRange.value[0],
  endTime: dateRange.value[1],
})

watch(dateRange, (v) => {
  query.beginTime = v?.[0] || ''
  query.endTime = v?.[1] || ''
})

async function load() {
  loading.value = true
  try {
    const res = await fetchReport({ ...query })
    list.value = res.data.list || []
    await nextTick()
    render()
  } finally {
    loading.value = false
  }
}

function render() {
  if (!chartRef.value) return
  if (!chart) chart = echarts.init(chartRef.value)
  const yKey = query.type === 'article' ? 'published' : 'success_count'
  chart.setOption({
    tooltip: { trigger: 'axis' },
    legend: { data: ['总量', query.type === 'article' ? '上架数' : '成功数'] },
    grid: { left: 40, right: 20, top: 40, bottom: 30 },
    xAxis: { type: 'category', data: list.value.map((i) => i.day) },
    yAxis: { type: 'value', minInterval: 1 },
    series: [
      { name: '总量', type: 'bar', data: list.value.map((i) => i.total), barMaxWidth: 28 },
      {
        name: query.type === 'article' ? '上架数' : '成功数',
        type: 'line',
        smooth: true,
        data: list.value.map((i) => i[yKey]),
      },
    ],
  }, true)
}

async function onExport() {
  await exportReport({ ...query })
  ElMessage.success('已导出')
}

onMounted(() => {
  load()
  window.addEventListener('resize', () => chart?.resize())
})
onBeforeUnmount(() => chart?.dispose())
</script>

<style scoped>
.chart {
  height: 320px;
  margin-bottom: 16px;
}
.mt {
  margin-top: 8px;
}
</style>
