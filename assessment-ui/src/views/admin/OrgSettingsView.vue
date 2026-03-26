<template>
  <div class="max-w-2xl space-y-6">
    <h2 class="text-2xl font-bold text-gray-900">Organization Settings</h2>

    <form @submit.prevent="save" class="space-y-6">
      <div class="card space-y-4">
        <h3 class="font-semibold text-gray-800">Branding</h3>
        <div>
          <label class="label">Organization Name</label>
          <input v-model="form.name" class="input" required />
        </div>
        <div>
          <label class="label">Logo</label>
          <div class="flex items-center gap-4">
            <img v-if="form.logo_url" :src="form.logo_url" alt="Logo" class="h-16 w-16 rounded-xl object-contain border border-gray-200" />
            <label class="btn-secondary cursor-pointer text-sm">
              Upload Logo
              <input type="file" accept="image/*" class="hidden" @change="handleLogoUpload" />
            </label>
          </div>
        </div>
      </div>

      <div class="card space-y-4">
        <h3 class="font-semibold text-gray-800">Notifications</h3>
        <div class="space-y-2">
          <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" v-model="form.notify_on_completion" class="w-4 h-4 text-primary-600 rounded" />
            <span class="text-sm text-gray-700">Email me when a candidate completes an assessment</span>
          </label>
          <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" v-model="form.notify_on_start" class="w-4 h-4 text-primary-600 rounded" />
            <span class="text-sm text-gray-700">Email me when a candidate starts an assessment</span>
          </label>
        </div>
      </div>

      <p v-if="error"    class="text-sm text-red-600">{{ error }}</p>
      <p v-if="success"  class="text-sm text-green-600">{{ success }}</p>

      <div class="flex justify-end">
        <button type="submit" class="btn-primary" :disabled="saving">
          {{ saving ? 'Saving…' : 'Save Settings' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/plugins/axios'
import { useBranding } from '@/composables/useBranding'

const saving  = ref(false)
const error   = ref('')
const success = ref('')
const { setBranding } = useBranding()
const form    = ref({
  name: '',
  logo_url: '',
  notify_on_completion: true,
  notify_on_start: false,
})

async function handleLogoUpload(e) {
  const file = e.target.files[0]
  if (!file) return
  const fd = new FormData()
  fd.append('logo', file)
  const res = await api.post('/admin/organization/logo', fd, {
    headers: { 'Content-Type': 'multipart/form-data' },
  })
  form.value.logo_url = res.data.url
  setBranding({ logo_url: res.data.url })
}

async function save() {
  error.value   = ''
  success.value = ''
  saving.value  = true
  try {
    await api.put('/admin/organization', form.value)
    success.value = 'Settings saved.'
    setBranding({ name: form.value.name })
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to save.'
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  const res = await api.get('/admin/organization')
  form.value = { ...form.value, ...res.data }
})
</script>
