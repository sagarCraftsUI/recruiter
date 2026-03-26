<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4">
    <div class="max-w-md w-full space-y-8">
      <div class="text-center">
        <h1 class="text-3xl font-bold text-primary-700">AssessHub</h1>
        <p class="mt-2 text-gray-600">Sign in to your account</p>
      </div>

      <div class="card">
        <form @submit.prevent="handleSubmit" class="space-y-5">
          <div>
            <label class="label" for="email">Email address</label>
            <input
              id="email"
              v-model="email"
              type="email"
              required
              autocomplete="email"
              class="input"
              placeholder="you@company.com"
            />
          </div>

          <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

          <button type="submit" class="btn-primary w-full" :disabled="loading">
            <span v-if="loading">Sending OTP…</span>
            <span v-else>Send OTP</span>
          </button>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'

const auth   = useAuthStore()
const router = useRouter()
const email  = ref('')
const error  = ref('')
const loading= ref(false)

async function handleSubmit() {
  error.value   = ''
  loading.value = true
  try {
    await auth.sendOtp(email.value)
    router.push({ name: 'VerifyOtp', state: { email: email.value } })
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to send OTP. Please try again.'
  } finally {
    loading.value = false
  }
}
</script>
