<template>
  <div class="login-page">
    <div class="panel">
      <div class="brand">
        <div class="mark">N</div>
        <h1>Nova Admin</h1>
        <p>通用后台管理系统 · MVP</p>
      </div>
      <el-form ref="formRef" :model="form" :rules="rules" size="large" @keyup.enter="onSubmit">
        <el-form-item prop="username">
          <el-input v-model="form.username" placeholder="账号" prefix-icon="User" />
        </el-form-item>
        <el-form-item prop="password">
          <el-input v-model="form.password" type="password" placeholder="密码" show-password prefix-icon="Lock" />
        </el-form-item>
        <el-form-item prop="captcha">
          <div class="captcha-row">
            <el-input v-model="form.captcha" placeholder="验证码" />
            <img v-if="captchaImage" :src="captchaImage" class="captcha-img" @click="loadCaptcha" />
          </div>
        </el-form-item>
        <el-button type="primary" class="submit" :loading="loading" @click="onSubmit">登录</el-button>
      </el-form>
      <div class="hint">默认账号 admin / admin123</div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { FormInstance, FormRules } from 'element-plus'
import { getCaptcha } from '@/api/auth'
import { useUserStore } from '@/stores/user'

const router = useRouter()
const route = useRoute()
const userStore = useUserStore()
const formRef = ref<FormInstance>()
const loading = ref(false)
const captchaImage = ref('')
const form = reactive({
  username: 'admin',
  password: 'admin123',
  captcha: '',
  captchaKey: '',
})

const rules: FormRules = {
  username: [{ required: true, message: '请输入账号', trigger: 'blur' }],
  password: [{ required: true, message: '请输入密码', trigger: 'blur' }],
  captcha: [{ required: true, message: '请输入验证码', trigger: 'blur' }],
}

async function loadCaptcha() {
  const res = await getCaptcha()
  form.captchaKey = res.data.captchaKey
  captchaImage.value = res.data.captchaImage
  form.captcha = ''
}

async function onSubmit() {
  await formRef.value?.validate()
  loading.value = true
  try {
    await userStore.login({ ...form })
    userStore.routesLoaded = false
    const redirect = (route.query.redirect as string) || '/'
    await router.replace(redirect)
  } catch {
    await loadCaptcha()
  } finally {
    loading.value = false
  }
}

onMounted(loadCaptcha)
</script>

<style scoped lang="scss">
.login-page {
  min-height: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
  background:
    radial-gradient(circle at 20% 20%, rgba(31, 111, 235, 0.18), transparent 40%),
    radial-gradient(circle at 80% 0%, rgba(14, 165, 233, 0.16), transparent 35%),
    linear-gradient(160deg, #0b1220 0%, #111827 50%, #0f172a 100%);
  padding: 24px;
}
.panel {
  width: 420px;
  background: rgba(255, 255, 255, 0.96);
  border-radius: 16px;
  padding: 36px 32px 28px;
  box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
}
.brand {
  text-align: center;
  margin-bottom: 28px;
}
.mark {
  width: 48px;
  height: 48px;
  margin: 0 auto 12px;
  border-radius: 12px;
  background: #1f6feb;
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 22px;
  font-weight: 700;
}
h1 {
  margin: 0;
  font-size: 24px;
}
p {
  margin: 8px 0 0;
  color: #6b7280;
  font-size: 13px;
}
.captcha-row {
  display: flex;
  gap: 10px;
  width: 100%;
}
.captcha-img {
  height: 40px;
  border-radius: 6px;
  cursor: pointer;
  border: 1px solid #e5e7eb;
}
.submit {
  width: 100%;
  margin-top: 4px;
}
.hint {
  margin-top: 16px;
  text-align: center;
  color: #9ca3af;
  font-size: 12px;
}
</style>
