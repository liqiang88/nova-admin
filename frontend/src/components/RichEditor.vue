<template>
  <div v-if="ready" class="rich-editor">
    <Toolbar :editor="editorRef" :default-config="toolbarConfig" mode="default" class="toolbar" />
    <Editor
      :default-config="editorConfig"
      :model-value="html"
      mode="default"
      class="editor"
      @onCreated="onCreated"
      @onChange="onChange"
      @update:modelValue="onUpdate"
    />
  </div>
  <div v-else class="rich-editor loading">编辑器加载中...</div>
</template>

<script setup lang="ts">
import { onBeforeUnmount, onMounted, shallowRef, ref, watch, nextTick } from 'vue'
import { Editor, Toolbar } from '@wangeditor/editor-for-vue'
import '@wangeditor/editor/dist/css/style.css'
import type { IDomEditor } from '@wangeditor/editor'
import { ElMessage } from 'element-plus'
import { getToken } from '@/utils/auth'
import { fetchMediaLimits } from '@/api/cms'

const props = withDefaults(defineProps<{ modelValue?: string }>(), {
  modelValue: '',
})
const emit = defineEmits<{ (e: 'update:modelValue', v: string): void }>()

const editorRef = shallowRef<IDomEditor>()
const ready = ref(false)
const maxFileSize = ref(10 * 1024 * 1024)
const sizeLabel = ref('10MB')
const html = ref('')
const syncing = ref(false)

const toolbarConfig = {}
const editorConfig = ref<Record<string, any>>({
  placeholder: '请输入内容...',
  MENU_CONF: {},
})

function normalizeHtml(value?: string) {
  return value || ''
}

function setEditorHtml(value: string) {
  const next = normalizeHtml(value)
  html.value = next
  const editor = editorRef.value
  if (!editor) return
  syncing.value = true
  try {
    editor.setHtml(next || '<p><br></p>')
  } finally {
    nextTick(() => {
      syncing.value = false
    })
  }
}

function buildUploadConfig() {
  return {
    server: `${import.meta.env.VITE_API_BASE_URL || '/api'}/medias/upload`,
    fieldName: 'file',
    maxFileSize: maxFileSize.value,
    maxNumberOfFiles: 10,
    allowedFileTypes: ['image/*'],
    headers: {
      Authorization: `Bearer ${getToken()}`,
    },
    customAlert(info: string, type: string) {
      if (type === 'success') ElMessage.success(info)
      else if (type === 'warning') ElMessage.warning(info)
      else ElMessage.error(info || '上传失败')
    },
    onBeforeUpload(file: File) {
      if (file.size > maxFileSize.value) {
        ElMessage.error(`图片「${file.name}」超过 ${sizeLabel.value}，请压缩后再上传`)
        return false
      }
      return file
    },
    onFailed(file: File, res: any) {
      ElMessage.error(res?.msg || res?.message || `图片「${file.name}」上传失败`)
    },
    onError(file: File, err: any, res: any) {
      const msg =
        res?.msg ||
        err?.message ||
        (typeof err === 'string' ? err : '') ||
        `图片「${file.name}」上传出错`
      ElMessage.error(String(msg))
    },
    customInsert(res: any, insertFn: (url: string, alt?: string, href?: string) => void) {
      if (!res || Number(res.code) !== 0) {
        ElMessage.error(res?.msg || '图片上传失败')
        return
      }
      const url = res?.data?.url
      if (!url) {
        ElMessage.error('上传成功但未返回图片地址')
        return
      }
      insertFn(url, res?.data?.name || '', url)
    },
  }
}

watch(
  () => props.modelValue,
  (value) => {
    const next = normalizeHtml(value)
    if (next === html.value) return
    setEditorHtml(next)
  },
)

onMounted(async () => {
  html.value = normalizeHtml(props.modelValue)
  try {
    const res = await fetchMediaLimits()
    maxFileSize.value = Number(res.data?.maxSize) || maxFileSize.value
    sizeLabel.value = res.data?.label || sizeLabel.value
  } catch {
    // 使用默认上限
  }
  editorConfig.value = {
    placeholder: '请输入内容...',
    MENU_CONF: {
      uploadImage: buildUploadConfig(),
    },
  }
  ready.value = true
})

function onCreated(editor: IDomEditor) {
  editorRef.value = Object.seal(editor)
  nextTick(() => {
    setEditorHtml(normalizeHtml(props.modelValue))
  })
}

function onUpdate(value: string) {
  if (syncing.value) return
  html.value = value
  emit('update:modelValue', value)
}

function onChange(editor: IDomEditor) {
  if (syncing.value) return
  const current = editor.getHtml()
  html.value = current
  emit('update:modelValue', current)
}

onBeforeUnmount(() => {
  const editor = editorRef.value
  if (editor) {
    try {
      editor.destroy()
    } catch {
      // ignore
    }
    editorRef.value = undefined
  }
})
</script>

<style scoped>
.rich-editor {
  border: 1px solid #dcdfe6;
  border-radius: 6px;
  overflow: hidden;
  width: 100%;
}
.rich-editor.loading {
  padding: 24px;
  color: #9ca3af;
  text-align: center;
}
.toolbar {
  border-bottom: 1px solid #e5e7eb;
}
.editor {
  min-height: 280px;
  overflow-y: auto;
}
</style>
