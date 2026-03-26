<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 py-12 px-4">
    <div class="max-w-md w-full space-y-8">
      <div class="text-center">
        <h1 class="text-3xl font-bold text-primary-700">AssessHub</h1>
        <p class="mt-2 text-gray-600">Enter the 6-digit code sent to <strong>{{ email }}</strong></p>
      </div>

      <div class="card">
        <form @submit.prevent="handleSubmit" class="space-y-5">
          <div>
            <label class="label" for="otp">One-time passcode</label>
            <input
              id="otp"
              v-model="otp"
              type="text"
              inputmode="numeric"
              maxlength="6"
              pattern="[0-9]{6}"
              required
              class="input text-center text-2xl tracking-widest"
              placeholder="000000"
            />
          </div>

          <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

          <button type="submit" class="btn-primary w-full" :disabled="loading">
            <span v-if="loading">Verifying…</span>
            <span v-else>Verify & Sign in</span>
          </button>

          <button type="button" @click="resend" class="w-full text-sm text-primary-600 hover:underline" :disabled="resending">
            {{ resending ? 'Resending…' : 'Resend code' }}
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

const auth    = useAuthStore()
const router  = useRouter()
const email   = history.state?.email || ''
const otp     = ref('')
const error   = ref('')
const loading = ref(false)
const resending = ref(false)

async function handleSubmit() {
  error.value   = ''
  loading.value = true
  try {
    await auth.verifyOtp(email, otp.value)
    router.push({ name: 'Dashboard' })
  } catch (e) {
    error.value = e.response?.data?.message || 'Invalid or expired code.'
  } finally {
    loading.value = false
  }
}

async function resend() {
  resending.value = true
  try { await auth.sendOtp(email) } finally { resending.value = false }
}
</script>
