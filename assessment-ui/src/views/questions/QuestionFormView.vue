<template>
  <div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
      <RouterLink to="/questions" class="text-gray-500 hover:text-gray-700">← Back</RouterLink>
      <h2 class="text-2xl font-bold text-gray-900">{{ isEdit ? 'Edit Question' : 'New Question' }}</h2>
    </div>

    <form @submit.prevent="save" class="space-y-6">
      <!-- Type + Difficulty -->
      <div class="card grid grid-cols-2 gap-4">
        <div>
          <label class="label">Question Type</label>
          <select v-model="form.type" class="input" required>
            <option value="mcq">Multiple Choice (MCQ)</option>
            <option value="free_text">Free Text</option>
          </select>
        </div>
        <div>
          <label class="label">Difficulty</label>
          <select v-model="form.difficulty" class="input" required>
            <option value="easy">Easy</option>
            <option value="medium">Medium</option>
            <option value="hard">Hard</option>
          </select>
        </div>
      </div>

      <!-- Body -->
      <div class="card">
        <label class="label">Question Body</label>
        <textarea v-model="form.body" rows="4" class="input" required placeholder="Enter the question text…"></textarea>
      </div>

      <!-- Tags -->
      <div class="card">
        <label class="label">Tags (comma-separated)</label>
        <input v-model="tagsInput" class="input" placeholder="e.g. javascript, loops, arrays" />
      </div>

      <!-- MCQ Options -->
      <div v-if="form.type === 'mcq'" class="card space-y-4">
        <div class="flex items-center justify-between">
          <h3 class="font-semibold text-gray-800">Answer Options</h3>
          <button type="button" @click="addOption" class="btn-secondary text-sm">+ Add Option</button>
        </div>
        <p class="text-xs text-gray-500">Click the radio button to mark the correct answer.</p>

        <div v-for="(opt, i) in form.options" :key="i" class="flex items-center gap-3">
          <input type="radio" :name="'correct'" :value="i" v-model="correctIdx" class="w-4 h-4 text-primary-600" />
          <input v-model="opt.body" class="input flex-1" :placeholder="`Option ${i + 1}`" required />
          <button type="button" @click="removeOption(i)" class="text-red-400 hover:text-red-600 text-sm">✕</button>
        </div>
        <p v-if="form.options.length < 2" class="text-sm text-red-500">Add at least 2 options.</p>
      </div>

      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

      <div class="flex gap-3 justify-end">
        <RouterLink to="/questions" class="btn-secondary">Cancel</RouterLink>
        <button type="submit" class="btn-primary" :disabled="saving">
          {{ saving ? 'Saving…' : 'Save Question' }}
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useQuestionStore } from '@/stores/questionStore'
import api from '@/plugins/axios'

const route  = useRoute()
const router = useRouter()
const store  = useQuestionStore()

const isEdit = computed(() => !!route.params.id)
const saving = ref(false)
const error  = ref('')

const form = ref({
  type: 'mcq',
  difficulty: 'medium',
  body: '',
  options: [{ body: '' }, { body: '' }],
})
const tagsInput  = ref('')
const correctIdx = ref(0)

onMounted(async () => {
  if (!isEdit.value) return
  const res = await api.get(`/questions/${route.params.id}`)
  const q = res.data
  form.value = {
    type: q.type,
    difficulty: q.difficulty,
    body: q.body,
    options: q.options || [{ body: '' }, { body: '' }],
  }
  tagsInput.value = (q.tags || []).map(t => t.name).join(', ')
  correctIdx.value = q.options?.findIndex(o => o.is_correct) ?? 0
})

function addOption()        { form.value.options.push({ body: '' }) }
function removeOption(i)    { form.value.options.splice(i, 1) }

async function save() {
  error.value = ''
  if (form.value.type === 'mcq' && form.value.options.length < 2) {
    error.value = 'Add at least 2 options.'
    return
  }

  saving.value = true
  try {
    const payload = {
      ...form.value,
      tags: tagsInput.value.split(',').map(t => t.trim()).filter(Boolean),
      options: form.value.type === 'mcq'
        ? form.value.options.map((o, i) => ({ ...o, is_correct: i === correctIdx.value }))
        : [],
    }

    if (isEdit.value) {
      await store.updateQuestion(route.params.id, payload)
    } else {
      await store.createQuestion(payload)
    }
    router.push({ name: 'Questions' })
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to save question.'
  } finally {
    saving.value = false
  }
}
</script>
