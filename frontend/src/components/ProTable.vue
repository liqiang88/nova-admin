<template>
  <div class="pro-table">
    <div v-if="$slots.search || showSearch" class="toolbar search-bar">
      <slot name="search" />
      <el-button type="primary" @click="emit('search')">搜索</el-button>
      <el-button @click="emit('reset')">重置</el-button>
      <div class="spacer" />
      <slot name="toolbar" />
    </div>
    <el-table
      v-loading="loading"
      :data="data"
      border
      @selection-change="onSelect"
    >
      <el-table-column v-if="selectable" type="selection" width="48" />
      <slot />
    </el-table>
    <div class="pager">
      <el-pagination
        v-model:current-page="innerPage"
        v-model:page-size="innerPageSize"
        :total="total"
        layout="total, sizes, prev, pager, next"
        :page-sizes="[10, 20, 50, 100]"
        @current-change="emit('page-change')"
        @size-change="emit('page-change')"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    data: any[]
    total?: number
    loading?: boolean
    page?: number
    pageSize?: number
    selectable?: boolean
    showSearch?: boolean
  }>(),
  {
    total: 0,
    loading: false,
    page: 1,
    pageSize: 10,
    selectable: false,
    showSearch: true,
  },
)

const emit = defineEmits<{
  (e: 'search'): void
  (e: 'reset'): void
  (e: 'page-change'): void
  (e: 'update:page', v: number): void
  (e: 'update:pageSize', v: number): void
  (e: 'selection-change', rows: any[]): void
}>()

const innerPage = computed({
  get: () => props.page,
  set: (v) => emit('update:page', v),
})
const innerPageSize = computed({
  get: () => props.pageSize,
  set: (v) => emit('update:pageSize', v),
})

function onSelect(rows: any[]) {
  emit('selection-change', rows)
}
</script>

<style scoped>
.search-bar {
  margin-bottom: 16px;
}
.pager {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}
</style>
