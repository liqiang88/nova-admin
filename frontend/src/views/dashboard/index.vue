<template>
  <div class="dash">
    <div class="cards">
      <div v-for="c in cards" :key="c.key" class="stat-card">
        <div class="label">{{ c.label }}</div>
        <div class="value">{{ c.value }}</div>
        <div v-if="c.extra" class="extra">{{ c.extra }}</div>
      </div>
    </div>

    <div class="charts">
      <div class="page-card chart-box">
        <h3>近 7 日登录 / 操作趋势</h3>
        <div ref="trendRef" class="chart" />
      </div>
      <div class="page-card chart-box">
        <h3>文章状态占比</h3>
        <div ref="pieRef" class="chart" />
      </div>
      <div class="page-card chart-box">
        <h3>文章分类分布</h3>
        <div ref="barRef" class="chart" />
      </div>
    </div>

    <div class="page-card welcome">
      <el-descriptions :column="2" border>
        <el-descriptions-item label="当前用户">{{ userStore.user.username }}</el-descriptions-item>
        <el-descriptions-item label="昵称">{{ userStore.nickname }}</el-descriptions-item>
        <el-descriptions-item label="角色">{{ userStore.roles.join(', ') }}</el-descriptions-item>
        <el-descriptions-item label="权限数">{{ userStore.permissions.length }}</el-descriptions-item>
      </el-descriptions>
    </div>
  </div>
</template>

<script setup lang="ts">
import { nextTick, onMounted, onBeforeUnmount, ref } from 'vue'
import * as echarts from 'echarts'
import { fetchDashboardCharts, fetchDashboardStats } from '@/api/cms'
import { useUserStore } from '@/stores/user'

const userStore = useUserStore()
const cards = ref<any[]>([])
const trendRef = ref<HTMLDivElement>()
const pieRef = ref<HTMLDivElement>()
const barRef = ref<HTMLDivElement>()
const charts: echarts.ECharts[] = []

async function load() {
  const [statsRes, chartRes] = await Promise.all([fetchDashboardStats(), fetchDashboardCharts()])
  cards.value = statsRes.data.cards || []
  await nextTick()
  renderCharts(chartRes.data)
}

function renderCharts(data: any) {
  charts.forEach((c) => c.dispose())
  charts.length = 0

  if (trendRef.value) {
    const chart = echarts.init(trendRef.value)
    chart.setOption({
      tooltip: { trigger: 'axis' },
      legend: { data: ['登录成功', '操作次数'] },
      grid: { left: 40, right: 20, top: 40, bottom: 30 },
      xAxis: { type: 'category', data: data.trend?.days || [] },
      yAxis: { type: 'value', minInterval: 1 },
      series: [
        { name: '登录成功', type: 'line', smooth: true, data: data.trend?.logins || [] },
        { name: '操作次数', type: 'line', smooth: true, data: data.trend?.opers || [] },
      ],
    })
    charts.push(chart)
  }

  if (pieRef.value) {
    const chart = echarts.init(pieRef.value)
    chart.setOption({
      tooltip: { trigger: 'item' },
      series: [
        {
          type: 'pie',
          radius: ['40%', '68%'],
          data: data.articleStatus || [],
          label: { formatter: '{b}: {c}' },
        },
      ],
    })
    charts.push(chart)
  }

  if (barRef.value) {
    const chart = echarts.init(barRef.value)
    const list = data.articleByCate || []
    chart.setOption({
      tooltip: { trigger: 'axis' },
      grid: { left: 40, right: 20, top: 20, bottom: 30 },
      xAxis: { type: 'category', data: list.map((i: any) => i.name) },
      yAxis: { type: 'value', minInterval: 1 },
      series: [{ type: 'bar', data: list.map((i: any) => i.value), barMaxWidth: 36, itemStyle: { color: '#1f6feb' } }],
    })
    charts.push(chart)
  }
}

function onResize() {
  charts.forEach((c) => c.resize())
}

onMounted(() => {
  load()
  window.addEventListener('resize', onResize)
})
onBeforeUnmount(() => {
  window.removeEventListener('resize', onResize)
  charts.forEach((c) => c.dispose())
})
</script>

<style scoped lang="scss">
.cards {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 12px;
  margin-bottom: 16px;
}
.stat-card {
  background: #fff;
  border-radius: 10px;
  padding: 16px;
  box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
}
.stat-card .label {
  color: #6b7280;
  font-size: 13px;
}
.stat-card .value {
  font-size: 28px;
  font-weight: 700;
  margin-top: 8px;
  color: #111827;
}
.stat-card .extra {
  margin-top: 6px;
  color: #9ca3af;
  font-size: 12px;
}
.charts {
  display: grid;
  grid-template-columns: 1.4fr 1fr 1fr;
  gap: 16px;
  margin-bottom: 16px;
}
.chart-box h3 {
  margin: 0 0 8px;
  font-size: 15px;
}
.chart {
  height: 280px;
}
.welcome {
  margin-top: 0;
}
@media (max-width: 1200px) {
  .cards {
    grid-template-columns: repeat(3, 1fr);
  }
  .charts {
    grid-template-columns: 1fr;
  }
}
</style>
