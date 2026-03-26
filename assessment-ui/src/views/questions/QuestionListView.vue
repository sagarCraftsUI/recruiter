<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <h2 class="text-2xl font-bold text-gray-900">Question Bank</h2>
      <div class="flex gap-3">
        <label class="btn-secondary cursor-pointer">
          Import CSV
          <input type="file" accept=".csv" class="hidden" @change="handleImport" :disabled="importing" />
        </label>
        <RouterLink v-if="auth.isAdmin || auth.isAuthor" to="/questions/create" class="btn-primary">
          + New Question
        </RouterLink>
      </div>
    </div>

    <!-- Filters -->
    <div class="card flex flex-wrap gap-4">
      <div>
        <label class="label">Type</label>
        <select v-model="filters.type" class="input w-40" @change="load">
          <option value="">All types</option>
          <option value="mcq">MCQ</option>
          <option value="free_text">Free Text</option>
        </select>
      </div>
      <div>
        <label class="label">Difficulty</label>
        <select v-model="filters.difficulty" class="input w-40" @change="load">
          <option value="">All</option>
          <option value="easy">Easy</option>
          <option value="medium">Medium</option>
          <option value="hard">Hard</option>
        </select>
      </div>
      <div class="w-40">
        <label class="label">Tag</label>
        <input v-model="filters.tag" class="input" placeholder="e.g. javascript" @input="debouncedLoad" />
      </div>
      <div class="flex-1 min-w-48">
        <label class="label">Search</label>
        <input v-model="filters.search" class="input" placeholder="Search questions…" @input="debouncedLoad" />
      </div>
    </div>

    <!-- Import feedback -->
    <div v-if="importSuccess" class="card border-green-200 bg-green-50">
      <p class="text-sm text-green-700 font-medium">✓ Imported {{ importSuccess }} question(s) successfully.</p>
    </div>
    <div v-if="importErrors.length" class="card border-red-200 bg-red-50">
      <h4 class="text-sm font-semibold text-red-700 mb-2">Import errors ({{ importErrors.length }} row{{ importErrors.length > 1 ? 's' : '' }})</h4>
      <ul class="text-sm text-red-600 space-y-1">
        <li v-for="err in importErrors" :key="err.line">Row {{ err.line }}: {{ err.message }}</li>
      </ul>
    </div>

    <!-- Table -->
    <div class="card p-0 overflow-hidden">
      <div v-if="store.loading" class="p-8 text-center text-gray-400">Loading…</div>
      <table v-else class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Question</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600 w-24">Type</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600 w-24">Difficulty</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600 w-36">Tags</th>
            <th class="px-4 py-3 text-right font-medium text-gray-600 w-36">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-if="!store.questions.length">
            <td colspan="5" class="px-4 py-8 text-center text-gray-400">No questions found.</td>
          </tr>
          <tr v-for="q in store.questions" :key="q.id" class="hover:bg-gray-50">
            <td class="px-4 py-3">
              <p class="line-clamp-2 text-gray-900">{{ q.body }}</p>
            </td>
            <td class="px-4 py-3">
              <span :class="q.type === 'mcq' ? 'badge-blue' : 'badge-gray'">{{ q.type === 'mcq' ? 'MCQ' : 'Free Text' }}</span>
            </td>
            <td class="px-4 py-3">
              <span :class="diffBadge(q.difficulty)">{{ q.difficulty }}</span>
            </td>
            <td class="px-4 py-3">
              <span v-for="tag in (q.tags || [])" :key="tag.id" class="badge-gray mr-1">{{ tag.name }}</span>
            </td>
            <td class="px-4 py-3 text-right space-x-2">
              <button @click="openPreview(q)" class="text-indigo-500 hover:underline text-xs">Preview</button>
              <RouterLink v-if="auth.isAdmin || auth.isAuthor" :to="`/questions/${q.id}/edit`" class="text-primary-600 hover:underline text-xs">Edit</RouterLink>
              <button v-if="auth.isAdmin || auth.isAuthor" @click="remove(q.id)" class="text-red-500 hover:underline text-xs">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div v-if="store.meta.last_page > 1" class="flex items-center justify-between text-sm text-gray-600">
      <span>Page {{ store.meta.current_page }} of {{ store.meta.last_page }} ({{ store.meta.total }} questions)</span>
      <div class="flex gap-2">
        <button
          class="btn-secondary"
          :disabled="store.meta.current_page <= 1"
          @click="goToPage(store.meta.current_page - 1)"
        >← Prev</button>
        <button
          class="btn-secondary"
          :disabled="store.meta.current_page >= store.meta.last_page"
          @click="goToPage(store.meta.current_page + 1)"
        >Next →</button>
      </div>
    </div>

    <!-- Preview Modal -->
    <QuestionPreviewModal :open="previewOpen" :question="selectedQuestion" @close="previewOpen = false" />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useQuestionStore } from '@/stores/questionStore'
import { useAuthStore } from '@/stores/authStore'
import { useDebounceFn } from '@vueuse/core'
import QuestionPreviewModal from '@/views/questions/QuestionPreviewModal.vue'

const store = useQuestionStore()
const auth  = useAuthStore()
const filters      = ref({ type: '', difficulty: '', tag: '', search: '' })
const importErrors  = ref([])
const importSuccess = ref(0)
const importing     = ref(false)
const previewOpen      = ref(false)
const selectedQuestion = ref(null)
const currentPage   = ref(1)

function diffBadge(d) {
  return d === 'easy' ? 'badge-green' : d === 'hard' ? 'badge-red' : 'badge-yellow'
}

function openPreview(q) {
  selectedQuestion.value = q
  previewOpen.value = true
}

async function load(page = 1) {
  currentPage.value = page
  const p = { page }
  if (filters.value.type)       p.type       = filters.value.type
  if (filters.value.difficulty) p.difficulty  = filters.value.difficulty
  if (filters.value.tag)        p.tag         = filters.value.tag
  if (filters.value.search)     p.search      = filters.value.search
  await store.fetchQuestions(p)
}

function goToPage(page) { load(page) }

const debouncedLoad = useDebounceFn(() => load(1), 400)

async function remove(id) {
  if (!confirm('Delete this question?')) return
  await store.deleteQuestion(id)
}

async function handleImport(e) {
  importErrors.value  = []
  importSuccess.value = 0
  const file = e.target.files[0]
  if (!file) return
  importing.value = true
  try {
    const res = await store.importQuestions(file)
    importSuccess.value = res.data.created || 0
    if (res.data.errors?.length) {
      importErrors.value = res.data.errors
    }
    await load(1)
  } catch (err) {
    importErrors.value = err.response?.data?.errors || [{ line: '?', message: 'Import failed.' }]
  } finally {
    importing.value = false
    e.target.value = ''
  }
}

onMounted(() => load(1))
</script>
