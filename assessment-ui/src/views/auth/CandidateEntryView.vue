<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4">
    <div class="max-w-lg w-full text-center">
      <template v-if="loading">
        <div class="animate-spin rounded-full h-12 w-12 border-4 border-primary-600 border-t-transparent mx-auto"></div>
        <p class="mt-4 text-gray-600">Validating your link…</p>
      </template>
      <template v-else-if="error">
        <div class="card">
          <p class="text-red-600 font-medium">{{ error }}</p>
          <p class="mt-2 text-sm text-gray-500">This link may have expired or already been used.</p>
        </div>
      </template>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import api from '@/plugins/axios'

const route  = useRoute()
const router = useRouter()
const auth   = useAuthStore()
const loading= ref(true)
const error  = ref('')

onMounted(async () => {
  try {
    const res = await api.get(`/auth/magic-link/${route.params.token}`)
    auth.setAuth(res.data)
    router.push({ name: 'Assessment', params: { token: route.params.token } })
  } catch (e) {
    error.value = e.response?.data?.message || 'Invalid magic link.'
  } finally {
    loading.value = false
  }
})
</script>
