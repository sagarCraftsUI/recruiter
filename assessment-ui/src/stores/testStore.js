import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/plugins/axios'

export const useTestStore = defineStore('test', () => {
  const tests   = ref([])
  const current = ref(null)
  const loading = ref(false)

  async function fetchTests() {
    loading.value = true
    try {
      const res = await api.get('/tests')
      tests.value = res.data.data
    } finally {
      loading.value = false
    }
  }

  async function fetchTest(id) {
    const res = await api.get(`/tests/${id}`)
    current.value = res.data
    return res.data
  }

  async function createTest(payload) {
    const res = await api.post('/tests', payload)
    return res.data
  }

  async function updateTest(id, payload) {
    const res = await api.put(`/tests/${id}`, payload)
    return res.data
  }

  async function deleteTest(id) {
    await api.delete(`/tests/${id}`)
    tests.value = tests.value.filter(t => t.id !== id)
  }

  async function sendInvitations(testId, emails) {
    return api.post(`/tests/${testId}/invitations`, { emails })
  }

  return { tests, current, loading, fetchTests, fetchTest, createTest, updateTest, deleteTest, sendInvitations }
})
