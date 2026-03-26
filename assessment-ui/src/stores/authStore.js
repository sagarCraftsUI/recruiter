import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/plugins/axios'

const ROLE_PERMISSION_FALLBACK = {
  Admin: [
    'questions.view', 'questions.create', 'questions.edit', 'questions.delete',
    'tests.view', 'tests.create', 'tests.edit', 'tests.delete',
    'invitations.send',
    'reports.view',
    'admin.users', 'admin.settings', 'admin.permissions',
  ],
  Recruiter: [
    'questions.view',
    'tests.view', 'tests.create', 'tests.edit', 'tests.delete',
    'invitations.send',
    'reports.view',
  ],
  Author: [
    'questions.view', 'questions.create', 'questions.edit', 'questions.delete',
    'tests.view',
  ],
  Candidate: [],
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref(localStorage.getItem('auth_token') || null)
  const user  = ref(JSON.parse(localStorage.getItem('auth_user') || 'null'))

  const isLoggedIn = computed(() => !!token.value)
  const role       = computed(() => user.value?.role || null)
  const isAdmin    = computed(() => role.value === 'Admin')
  const isAuthor   = computed(() => role.value === 'Author')
  const isRecruiter= computed(() => role.value === 'Recruiter')
  const permissions= computed(() => user.value?.permissions || [])

  function can(permission) {
    if (permissions.value.length) {
      return permissions.value.includes(permission)
    }

    const rolePerms = ROLE_PERMISSION_FALLBACK[role.value] || []
    return rolePerms.includes(permission)
  }

  function setAuth(data) {
    token.value = data.token
    user.value  = data.user
    localStorage.setItem('auth_token', data.token)
    localStorage.setItem('auth_user',  JSON.stringify(data.user))
  }

  async function sendOtp(email) {
    return api.post('/auth/send-otp', { email })
  }

  async function verifyOtp(email, otp) {
    const res = await api.post('/auth/verify-otp', { email, otp })
    setAuth(res.data)
    return res
  }

  async function fetchUser() {
    const res = await api.get('/auth/me')
    user.value = res.data
    localStorage.setItem('auth_user', JSON.stringify(res.data))
  }

  function logout() {
    api.post('/auth/logout').catch(() => {})
    token.value = null
    user.value  = null
    localStorage.removeItem('auth_token')
    localStorage.removeItem('auth_user')
  }

  return {
    token, user, isLoggedIn, role,
    isAdmin, isAuthor, isRecruiter, permissions,
    can,
    sendOtp, verifyOtp, fetchUser, logout, setAuth,
  }
})
