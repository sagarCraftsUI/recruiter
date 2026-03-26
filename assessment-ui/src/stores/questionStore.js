import { defineStore } from 'pinia'
import { ref } from 'vue'
import api from '@/plugins/axios'

export const useQuestionStore = defineStore('question', () => {
  const questions = ref([])
  const meta      = ref({})
  const loading   = ref(false)

  async function fetchQuestions(params = {}) {
    loading.value = true
    try {
      const res = await api.get('/questions', { params })
      questions.value = res.data.data
      meta.value      = res.data.meta ?? {}
    } finally {
      loading.value = false
    }
  }

  async function createQuestion(payload) {
    const res = await api.post('/questions', payload)
    return res.data
  }

  async function updateQuestion(id, payload) {
    const res = await api.put(`/questions/${id}`, payload)
    return res.data
  }

  async function deleteQuestion(id) {
    await api.delete(`/questions/${id}`)
    questions.value = questions.value.filter(q => q.id !== id)
  }

  async function importQuestions(file) {
    const fd = new FormData()
    fd.append('file', file)
    return api.post('/questions/import', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
  }

  return { questions, meta, loading, fetchQuestions, createQuestion, updateQuestion, deleteQuestion, importQuestions }
})
