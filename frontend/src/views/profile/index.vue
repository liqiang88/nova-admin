<template>
  <div class="page-card">
    <el-tabs v-model="tab">
      <el-tab-pane label="基本资料" name="profile">
        <el-form :model="form" label-width="90px" style="max-width: 480px">
          <el-form-item label="账号">
            <el-input :model-value="userStore.user.username" disabled />
          </el-form-item>
          <el-form-item label="昵称">
            <el-input v-model="form.nickname" />
          </el-form-item>
          <el-form-item label="邮箱">
            <el-input v-model="form.email" />
          </el-form-item>
          <el-form-item label="手机">
            <el-input v-model="form.mobile" />
          </el-form-item>
          <el-form-item label="性别">
            <el-radio-group v-model="form.sex">
              <el-radio :value="0">未知</el-radio>
              <el-radio :value="1">男</el-radio>
              <el-radio :value="2">女</el-radio>
            </el-radio-group>
          </el-form-item>
          <el-form-item label="备注">
            <el-input v-model="form.remark" type="textarea" />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :loading="saving" @click="saveProfile">保存</el-button>
          </el-form-item>
        </el-form>
      </el-tab-pane>
      <el-tab-pane label="修改密码" name="password">
        <el-form :model="pwd" label-width="90px" style="max-width: 480px">
          <el-form-item label="原密码">
            <el-input v-model="pwd.oldPassword" type="password" show-password />
          </el-form-item>
          <el-form-item label="新密码">
            <el-input v-model="pwd.newPassword" type="password" show-password />
          </el-form-item>
          <el-form-item>
            <el-button type="primary" :loading="pwdSaving" @click="savePwd">修改密码</el-button>
          </el-form-item>
        </el-form>
      </el-tab-pane>
    </el-tabs>
  </div>
</template>

<script setup lang="ts">
import { onMounted, reactive, ref } from 'vue'
import { ElMessage } from 'element-plus'
import { updatePassword, updateProfile } from '@/api/auth'
import { useUserStore } from '@/stores/user'

const userStore = useUserStore()
const tab = ref('profile')
const saving = ref(false)
const pwdSaving = ref(false)
const form = reactive({
  nickname: '',
  email: '',
  mobile: '',
  sex: 0,
  remark: '',
})
const pwd = reactive({ oldPassword: '', newPassword: '' })

onMounted(() => {
  Object.assign(form, {
    nickname: userStore.user.nickname || '',
    email: userStore.user.email || '',
    mobile: userStore.user.mobile || '',
    sex: Number(userStore.user.sex || 0),
    remark: userStore.user.remark || '',
  })
})

async function saveProfile() {
  saving.value = true
  try {
    const res = await updateProfile({ ...form })
    userStore.user = res.data
    ElMessage.success('保存成功')
  } finally {
    saving.value = false
  }
}

async function savePwd() {
  if (!pwd.oldPassword || !pwd.newPassword) {
    ElMessage.warning('请填写完整密码')
    return
  }
  pwdSaving.value = true
  try {
    await updatePassword({ ...pwd })
    ElMessage.success('密码已修改，请重新登录')
    await userStore.logout()
  } finally {
    pwdSaving.value = false
  }
}
</script>
