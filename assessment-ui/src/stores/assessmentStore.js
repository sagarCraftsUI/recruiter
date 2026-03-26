import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '@/plugins/axios'

export const useAssessmentStore = defineStore('assessment', () => {
  const invitation  = ref(null)
  const test        = ref(null)
  const questions   = ref([])
  const responses   = ref({})       // { question_id: answer }
  const currentIdx  = ref(0)
  const startedAt   = ref(null)
  const submitted   = ref(false)
  const timerLeft   = ref(0)        // seconds
  const timerDeadline = ref(null)   // epoch ms
  const saving = ref(false)

  const currentQuestion = computed(() => questions.value[currentIdx.value] || null)
  const progress = computed(() => {
    const total     = questions.value.length
    const answered  = Object.keys(responses.value).length
    return total ? Math.round((answered / total) * 100) : 0
  })

  async function start(token) {
    const res = await api.post('/assessment/start', { token })
    invitation.value = res.data.invitation
    test.value       = res.data.test
    questions.value  = res.data.questions
    responses.value  = res.data.responses || {}
    startedAt.value  = Date.now()
    submitted.value  = invitation.value?.status === 'completed'
    currentIdx.value = 0

    initializeTimer(token, (test.value.duration_minutes || 60) * 60)

    return res.data
  }

  function initializeTimer(token, durationSeconds) {
    const deadlineKey = `assessment_deadline_${token}`
    const now = Date.now()

    const savedDeadline = Number(localStorage.getItem(deadlineKey) || 0)
    if (savedDeadline > now) {
      timerDeadline.value = savedDeadline
    } else {
      timerDeadline.value = now + (durationSeconds * 1000)
      localStorage.setItem(deadlineKey, String(timerDeadline.value))
    }

    tickTimer(token)
  }

  function tickTimer(token) {
    if (!timerDeadline.value) {
      timerLeft.value = 0
      return
    }

    const seconds = Math.max(0, Math.ceil((timerDeadline.value - Date.now()) / 1000))
    timerLeft.value = seconds
    localStorage.setItem(`timer_${token}`, String(seconds))
  }

  async function autoSave(token) {
    if (!Object.keys(responses.value).length || submitted.value) return

    saving.value = true
    try {
      await api.post('/assessment/autosave', { token, responses: responses.value })
    } finally {
      saving.value = false
    }
  }

  async function submit(token) {
    await api.post('/assessment/submit', { token, responses: responses.value })
    submitted.value = true
    clearSession(token)
  }

  function setResponse(questionId, answer) {
    responses.value = { ...responses.value, [questionId]: answer }
  }

  function persistTimer(token) {
    localStorage.setItem(`timer_${token}`, timerLeft.value)
  }

  function clearSession(token) {
    localStorage.removeItem(`timer_${token}`)
    localStorage.removeItem(`assessment_deadline_${token}`)
  }

  return {
    invitation, test, questions, responses, currentIdx, startedAt, submitted, timerLeft, timerDeadline, saving,
    currentQuestion, progress,
    start, initializeTimer, tickTimer, autoSave, submit, setResponse, persistTimer, clearSession,
  }
})
