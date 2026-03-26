<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <RouterLink to="/tests" class="text-sm text-gray-500 hover:text-gray-700">← Tests</RouterLink>
        <h2 class="text-2xl font-bold text-gray-900 mt-1">Assessment Report</h2>
      </div>
      <div class="flex gap-3">
        <button @click="exportFile('csv')" class="btn-secondary text-sm">Export CSV</button>
        <button @click="exportFile('pdf')" class="btn-primary text-sm">Export PDF</button>
      </div>
    </div>

    <div v-if="loading" class="text-center py-12 text-gray-400">Loading report…</div>

    <template v-else-if="report">
      <!-- Score card -->
      <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="card text-center">
          <p class="text-sm text-gray-500 mb-1">Overall Score</p>
          <p class="text-4xl font-bold" :class="report.percentage >= 60 ? 'text-green-600' : 'text-red-500'">
            {{ report.percentage }}%
          </p>
        </div>
        <div class="card text-center">
          <p class="text-sm text-gray-500 mb-1">Marks</p>
          <p class="text-3xl font-bold text-gray-800">{{ report.obtained_marks }} / {{ report.total_marks }}</p>
        </div>
        <div class="card text-center">
          <p class="text-sm text-gray-500 mb-1">Status</p>
          <span :class="report.status === 'completed' ? 'badge-green' : 'badge-yellow'" class="text-sm">{{ report.status }}</span>
        </div>
      </div>

      <!-- Section breakdown -->
      <div class="card space-y-3">
        <h3 class="font-semibold text-gray-800">Section Breakdown</h3>
        <div v-for="section in report.sections" :key="section.title" class="flex items-center gap-4">
          <span class="w-40 text-sm text-gray-700 truncate">{{ section.title }}</span>
          <div class="flex-1 bg-gray-200 rounded-full h-3">
            <div class="bg-primary-500 h-3 rounded-full" :style="{ width: section.percentage + '%' }"></div>
          </div>
          <span class="text-sm font-medium text-gray-600 w-24 text-right">
            {{ section.obtained }} / {{ section.total }} ({{ section.percentage }}%)
          </span>
        </div>
      </div>

      <!-- Per-question table -->
      <div class="card p-0 overflow-hidden">
        <h3 class="px-4 py-3 font-semibold text-gray-800 border-b border-gray-200">Question Details</h3>
        <table class="w-full text-sm">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-4 py-2 text-left font-medium text-gray-600">#</th>
              <th class="px-4 py-2 text-left font-medium text-gray-600">Question</th>
              <th class="px-4 py-2 text-left font-medium text-gray-600 w-28">Answer</th>
              <th class="px-4 py-2 text-left font-medium text-gray-600 w-24">Result</th>
              <th class="px-4 py-2 text-left font-medium text-gray-600 w-20">Score</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-100">
            <tr v-for="(q, i) in report.questions" :key="q.id">
              <td class="px-4 py-2 text-gray-400">{{ i + 1 }}</td>
              <td class="px-4 py-2 text-gray-900 max-w-xs truncate">{{ q.body }}</td>
              <td class="px-4 py-2 text-gray-600 max-w-xs truncate">{{ q.answer ?? '—' }}</td>
              <td class="px-4 py-2">
                <span v-if="q.type === 'mcq'" :class="q.correct ? 'badge-green' : 'badge-red'">
                  {{ q.correct ? 'Correct' : 'Wrong' }}
                </span>
                <span v-else class="badge-yellow">Manual</span>
              </td>
              <td class="px-4 py-2 font-medium">{{ q.awarded_marks }}/{{ q.total_marks }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/plugins/axios'

const route   = useRoute()
const report  = ref(null)
const loading = ref(true)

onMounted(async () => {
  const res = await api.get(`/reports/${route.params.id}`)
  report.value  = res.data
  loading.value = false
})

async function exportFile(format) {
  const res = await api.get(`/reports/${route.params.id}/export`, {
    params: { format },
    responseType: 'blob',
  })
  const url  = URL.createObjectURL(new Blob([res.data]))
  const link = document.createElement('a')
  link.href  = url
  link.download = `report-${route.params.id}.${format}`
  link.click()
  URL.revokeObjectURL(url)
}
</script>
