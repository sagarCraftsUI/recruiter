<template>
  <div class="max-w-4xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
      <RouterLink to="/tests" class="text-gray-500 hover:text-gray-700">← Back</RouterLink>
      <h2 class="text-2xl font-bold text-gray-900">{{ isEdit ? 'Edit Test' : 'Build New Test' }}</h2>
    </div>

    <form @submit.prevent="save" class="space-y-6">
      <!-- Meta -->
      <div class="card grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="sm:col-span-2">
          <label class="label">Test Title</label>
          <input v-model="form.title" class="input" required placeholder="e.g. Frontend Developer Assessment" />
        </div>
        <div>
          <label class="label">Duration (minutes)</label>
          <input v-model.number="form.duration_minutes" type="number" min="5" class="input" required />
        </div>
        <div class="sm:col-span-2">
          <label class="label">Instructions for candidates</label>
          <textarea v-model="form.instructions" rows="3" class="input" placeholder="Optional instructions…"></textarea>
        </div>
      </div>

      <!-- Sections — draggable -->
      <div class="card space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-semibold text-gray-800">Sections <span class="text-xs text-gray-400 font-normal ml-1">drag ☰ to reorder</span></h3>
          <button type="button" @click="addSection" class="btn-secondary text-sm">+ Section</button>
        </div>

        <draggable
          v-model="form.sections"
          item-key="_key"
          handle=".section-handle"
          ghost-class="opacity-40"
        >
          <template #item="{ element: section, index: si }">
            <div class="border border-gray-200 rounded-xl p-4 space-y-3 mb-3 bg-white">
              <div class="flex items-center gap-3">
                <span class="section-handle cursor-grab text-gray-300 hover:text-gray-500 select-none text-lg">☰</span>
                <input v-model="section.title" class="input flex-1" placeholder="Section title" required />
                <button type="button" @click="removeSection(si)" class="text-red-400 hover:text-red-600">✕</button>
              </div>

              <!-- Questions — draggable within section -->
              <draggable
                v-model="section.questions"
                item-key="id"
                handle=".q-handle"
                ghost-class="opacity-40"
              >
                <template #item="{ element: sq, index: qi }">
                  <div class="flex items-center gap-3 bg-gray-50 px-3 py-2 rounded-lg mb-1">
                    <span class="q-handle cursor-grab text-gray-300 hover:text-gray-400 select-none">⠿</span>
                    <span class="text-xs text-gray-400 w-5">{{ qi + 1 }}</span>
                    <span class="flex-1 text-sm truncate text-gray-700">{{ sq.body }}</span>
                    <span class="text-xs text-gray-400 mr-1">{{ sq.type === 'mcq' ? 'MCQ' : 'Text' }}</span>
                    <input
                      v-model.number="sq.marks"
                      type="number" min="1"
                      class="input w-20 text-sm"
                      placeholder="Marks"
                    />
                    <button type="button" @click="section.questions.splice(qi, 1)" class="text-red-400 text-xs hover:text-red-600">✕</button>
                  </div>
                </template>
              </draggable>

              <!-- Add question picker -->
              <div class="flex gap-2 pt-1">
                <select v-model="section.pickedQuestion" class="input flex-1 text-sm">
                  <option value="">— Pick a question to add —</option>
                  <option v-for="q in availableQuestions" :key="q.id" :value="q">
                    [{{ q.type === 'mcq' ? 'MCQ' : 'Text' }}] {{ q.body?.slice(0, 70) }}
                  </option>
                </select>
                <button type="button" @click="addQuestionToSection(section)" class="btn-secondary text-sm">Add</button>
              </div>
            </div>
          </template>
        </draggable>

        <p v-if="!form.sections.length" class="text-sm text-gray-400">Add at least one section.</p>
      </div>

      <!-- Total marks summary -->
      <div v-if="totalMarks > 0" class="text-right text-sm text-gray-500">
        Total marks: <strong class="text-gray-800">{{ totalMarks }}</strong>
        · Questions: <strong class="text-gray-800">{{ totalQuestions }}</strong>
      </div>

      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

      <div class="flex gap-3 justify-end">
        <RouterLink to="/tests" class="btn-secondary">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="saving">
          {{ saving ? 'Saving…' : 'Save Test' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import draggable from 'vuedraggable'
import { useTestStore } from '@/stores/testStore'
import { useQuestionStore } from '@/stores/questionStore'

const route  = useRoute()
const router = useRouter()
const testStore = useTestStore()
const qStore    = useQuestionStore()

const isEdit = computed(() => !!route.params.id)
const saving = ref(false)
const error  = ref('')

const form = ref({
  title: '',
  duration_minutes: 60,
  instructions: '',
  sections: [],
})

let _keyCounter = 0
function newKey() { return ++_keyCounter }

const availableQuestions = computed(() => qStore.questions)

const totalMarks = computed(() =>
  form.value.sections.flatMap(s => s.questions).reduce((sum, q) => sum + (q.marks || 1), 0)
)
const totalQuestions = computed(() =>
  form.value.sections.reduce((sum, s) => sum + s.questions.length, 0)
)

function addSection() {
  form.value.sections.push({ _key: newKey(), title: '', questions: [], pickedQuestion: '' })
}
function removeSection(i) { form.value.sections.splice(i, 1) }

function addQuestionToSection(section) {
  if (!section.pickedQuestion) return
  // avoid duplicate
  if (section.questions.find(q => q.id === section.pickedQuestion.id)) {
    section.pickedQuestion = ''
    return
  }
  section.questions.push({ ...section.pickedQuestion, marks: 1 })
  section.pickedQuestion = ''
}

onMounted(async () => {
  // Load all questions for the picker (fetch all pages simply)
  await qStore.fetchQuestions({ per_page: 200 })

  if (!isEdit.value) return

  const t = await testStore.fetchTest(route.params.id)
  form.value = {
    title: t.title,
    duration_minutes: t.duration_minutes,
    instructions: t.instructions || '',
    sections: (t.sections || []).map(s => ({
      _key: newKey(),
      title: s.title,
      // API returns test_questions[], each has .question + .marks
      questions: (s.test_questions || []).map(tq => ({
        ...tq.question,
        marks: tq.marks || 1,
      })),
      pickedQuestion: '',
    })),
  }
})

async function save() {
  error.value = ''
  if (!form.value.sections.length) { error.value = 'Add at least one section.'; return }

  saving.value = true
  try {
    const payload = {
      title: form.value.title,
      duration_minutes: form.value.duration_minutes,
      instructions: form.value.instructions,
      sections: form.value.sections.map((s, i) => ({
        title: s.title,
        order: i,
        questions: s.questions.map((q, j) => ({
          question_id: q.id,
          order: j,
          marks: q.marks || 1,
        })),
      })),
    }
    if (isEdit.value) {
      await testStore.updateTest(route.params.id, payload)
    } else {
      await testStore.createTest(payload)
    }
    router.push({ name: 'Tests' })
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to save test.'
  } finally {
    saving.value = false
  }
}
</script>
