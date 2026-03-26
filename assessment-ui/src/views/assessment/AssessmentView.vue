<template>
  <div class="min-h-screen bg-gray-50">
    <div
      v-if="phase !== 'loading' && phase !== 'submitted'"
      class="fixed top-4 right-4 z-20 rounded-xl border border-gray-200 bg-white px-4 py-2 shadow-sm"
    >
      <p class="text-xs text-gray-500">Time Left</p>
      <p class="font-mono text-sm" :class="timerClass">{{ timerDisplay }}</p>
    </div>

    <!-- Instructions screen -->
    <template v-if="phase === 'instructions'">
      <div class="max-w-2xl mx-auto py-16 px-4">
        <div class="card text-center space-y-6">
          <h1 class="text-2xl font-bold text-gray-900">{{ store.test?.title }}</h1>
          <div class="text-gray-600 text-sm space-y-2">
            <p>⏱ Duration: <strong>{{ store.test?.duration_minutes }} minutes</strong></p>
            <p>❓ Questions: <strong>{{ store.questions.length }}</strong></p>
          </div>
          <div v-if="store.test?.instructions" class="text-left bg-gray-50 rounded-lg p-4 text-sm text-gray-700">
            {{ store.test.instructions }}
          </div>
          <button @click="beginTest" class="btn-primary px-8">Start Assessment</button>
        </div>
      </div>
    </template>

    <!-- Active exam -->
    <template v-else-if="phase === 'active'">
      <!-- Top bar -->
      <div class="bg-white border-b border-gray-200 px-6 py-3 flex items-center justify-between sticky top-0 z-10">
        <span class="font-semibold text-gray-900 text-sm">{{ store.test?.title }}</span>
        <div class="flex items-center gap-6">
          <span class="text-sm font-mono" :class="timerClass">{{ timerDisplay }}</span>
          <span class="text-sm text-gray-500">{{ store.progress }}% answered</span>
          <span v-if="store.saving" class="text-xs text-gray-400 animate-pulse">Saving…</span>
          <button @click="confirmSubmit" class="btn-primary text-sm py-1.5">Submit</button>
        </div>
      </div>

      <div class="max-w-5xl mx-auto p-6 flex gap-6">
        <!-- Navigator sidebar -->
        <div class="w-48 shrink-0">
          <div class="card p-3">
            <p class="text-xs font-medium text-gray-500 mb-2">Questions</p>
            <div class="grid grid-cols-5 gap-1">
              <button
                v-for="(q, i) in store.questions"
                :key="q.id"
                @click="store.currentIdx = i"
                class="w-8 h-8 text-xs rounded-lg border font-medium transition-colors"
                :class="navBtnClass(i)"
              >{{ i + 1 }}</button>
            </div>
          </div>
        </div>

        <!-- Question -->
        <div class="flex-1">
          <div v-if="store.currentQuestion" class="card space-y-5">
            <div class="flex items-center justify-between">
              <span class="text-xs text-gray-400">Question {{ store.currentIdx + 1 }} of {{ store.questions.length }}</span>
              <span :class="store.currentQuestion.type === 'mcq' ? 'badge-blue' : 'badge-gray'">
                {{ store.currentQuestion.type === 'mcq' ? 'MCQ' : 'Free Text' }}
              </span>
            </div>

            <div class="space-y-3">
              <template v-for="(segment, index) in bodySegments" :key="index">
                <p v-if="segment.type === 'text'" class="text-gray-900 font-medium leading-relaxed whitespace-pre-wrap">{{ segment.content }}</p>
                <pre v-else class="rounded-lg bg-gray-900 text-gray-100 p-4 text-sm overflow-x-auto"><code>{{ segment.content }}</code></pre>
              </template>
            </div>

            <!-- MCQ -->
            <div v-if="store.currentQuestion.type === 'mcq'" class="space-y-3">
              <label
                v-for="opt in store.currentQuestion.options"
                :key="opt.id"
                class="flex items-start gap-3 border border-gray-200 rounded-xl px-4 py-3 cursor-pointer hover:border-primary-400 transition-colors"
                :class="{ 'border-primary-500 bg-primary-50': currentAnswer === opt.id }"
              >
                <input type="radio" :value="String(opt.id)" v-model="currentAnswerProxy" class="mt-0.5" />
                <span class="text-sm">{{ opt.body }}</span>
              </label>
            </div>

            <!-- Code answer -->
            <div v-else-if="isCodeQuestion">
              <textarea
                v-model="currentAnswerProxy"
                rows="10"
                class="input font-mono text-sm"
                placeholder="Write your code/SQL answer here…"
              ></textarea>
            </div>

            <!-- Free text -->
            <div v-else>
              <textarea
                v-model="currentAnswerProxy"
                rows="6"
                class="input"
                placeholder="Type your answer here…"
              ></textarea>
            </div>

            <div class="flex justify-between pt-2">
              <button @click="store.currentIdx--" :disabled="store.currentIdx === 0" class="btn-secondary">← Prev</button>
              <button
                v-if="store.currentIdx < store.questions.length - 1"
                @click="store.currentIdx++"
                class="btn-primary"
              >Next →</button>
              <button
                v-else
                @click="confirmSubmit"
                class="bg-green-600 hover:bg-green-700 text-white font-semibold px-6 py-2 rounded-xl transition-colors"
              >Submit Assessment ✓</button>
            </div>
          </div>
        </div>
      </div>
    </template>

    <!-- Submitted -->
    <template v-else-if="phase === 'submitted'">
      <div class="max-w-lg mx-auto py-24 px-4 text-center space-y-6">
        <div class="text-6xl">🎉</div>
        <h1 class="text-2xl font-bold text-gray-900">Assessment Submitted!</h1>
        <p class="text-gray-600">Thank you for completing the assessment. Your recruiter will review your responses and be in touch.</p>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import { useDebounceFn } from '@vueuse/core'
import { useAssessmentStore } from '@/stores/assessmentStore'

const route = useRoute()
const store = useAssessmentStore()
const token = route.params.token
const phase = ref('loading')

// Current answer two-way proxy
const currentAnswer = computed(() => store.responses[store.currentQuestion?.id] ?? '')
const currentAnswerProxy = computed({
  get: () => currentAnswer.value,
  set: (val) => {
    if (!store.currentQuestion?.id) return
    store.setResponse(store.currentQuestion.id, val)
  },
})

const isCodeQuestion = computed(() => {
  const q = store.currentQuestion
  if (!q || q.type === 'mcq') return false

  const body = String(q.body || '').toLowerCase()
  if (body.includes('```')) return true

  const tags = q.tags || []
  return tags.some(t => ['sql', 'code', 'coding'].includes(String(t.name || '').toLowerCase()))
})

const bodySegments = computed(() => {
  const body = String(store.currentQuestion?.body || '')
  const regex = /```(?:\w+)?\n([\s\S]*?)```/g
  const segments = []

  let lastIndex = 0
  let match
  while ((match = regex.exec(body)) !== null) {
    const textPart = body.slice(lastIndex, match.index)
    if (textPart.trim()) {
      segments.push({ type: 'text', content: textPart.trim() })
    }
    segments.push({ type: 'code', content: String(match[1] || '').trim() })
    lastIndex = regex.lastIndex
  }

  const tail = body.slice(lastIndex)
  if (tail.trim()) {
    segments.push({ type: 'text', content: tail.trim() })
  }

  if (!segments.length) {
    segments.push({ type: 'text', content: body })
  }

  return segments
})

// Timer
const timerDisplay = computed(() => {
  const s = store.timerLeft
  const m = Math.floor(s / 60), sec = s % 60
  return `${String(m).padStart(2, '0')}:${String(sec).padStart(2, '0')}`
})
const timerClass = computed(() =>
  store.timerLeft < 120 ? 'text-red-600 font-bold animate-pulse' : 'text-gray-700 font-mono'
)

let timerInterval, saveInterval
const debouncedSave = useDebounceFn(() => store.autoSave(token), 600)

function navBtnClass(i) {
  if (i === store.currentIdx) return 'bg-primary-600 text-white border-primary-600'
  if (store.responses[store.questions[i]?.id]) return 'bg-green-100 border-green-400 text-green-700'
  return 'bg-white border-gray-300 text-gray-600 hover:bg-gray-50'
}

function beginTest() { phase.value = 'active'; startTimers() }

function startTimers() {
  if (timerInterval || saveInterval) return

  timerInterval = setInterval(() => {
    store.tickTimer(token)
    if (store.timerLeft <= 0) { submitExam(); return }
  }, 1000)

  saveInterval = setInterval(() => store.autoSave(token), 10000)
}

async function confirmSubmit() {
  if (!confirm('Submit your assessment? You cannot change answers after submitting.')) return
  await submitExam()
}

async function submitExam() {
  clearInterval(timerInterval)
  clearInterval(saveInterval)
  timerInterval = null
  saveInterval = null
  await store.submit(token)
  phase.value = 'submitted'
}

onMounted(async () => {
  await store.start(token)
  if (store.submitted) {
    phase.value = 'submitted'
    return
  }

  // If assessment was already started (e.g. page refresh), resume active state
  const invStatus = store.invitation?.status
  if (invStatus === 'started' || invStatus === 'completed') {
    phase.value = 'active'
    startTimers()
    return
  }

  phase.value = 'instructions'
})

watch(() => store.currentIdx, () => {
  if (phase.value === 'active') debouncedSave()
})

watch(currentAnswer, () => {
  if (phase.value === 'active') debouncedSave()
})

onUnmounted(() => {
  clearInterval(timerInterval)
  clearInterval(saveInterval)
  timerInterval = null
  saveInterval = null

  if (phase.value === 'active' && !store.submitted) {
    store.autoSave(token)
  }
})
</script>
