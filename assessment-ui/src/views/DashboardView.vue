<template>
  <div class="space-y-6">
    <h2 class="text-2xl font-bold text-gray-900">Dashboard</h2>

    <div v-if="loading" class="text-center py-12 text-gray-400">Loading…</div>

    <template v-else-if="data">

      <!-- ── CANDIDATE VIEW ─────────────────────────────────────── -->
      <template v-if="data.role === 'Candidate'">
        <div class="card">
          <h3 class="text-base font-semibold text-gray-900 mb-4">Your Assessments</h3>
          <div v-if="!data.invitations.length" class="text-sm text-gray-500">No assessments assigned yet.</div>
          <table v-else class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-gray-200">
              <tr>
                <th class="px-4 py-2 text-left font-medium text-gray-600">Test</th>
                <th class="px-4 py-2 text-left font-medium text-gray-600 w-28">Status</th>
                <th class="px-4 py-2 text-left font-medium text-gray-600 w-32">Completed At</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
              <tr v-for="inv in data.invitations" :key="inv.id" class="hover:bg-gray-50">
                <td class="px-4 py-2 text-gray-900 font-medium">{{ inv.test?.title ?? '—' }}</td>
                <td class="px-4 py-2">
                  <span :class="statusBadge(inv.status)" class="capitalize">{{ inv.status }}</span>
                </td>
                <td class="px-4 py-2 text-gray-500">{{ inv.completed_at ? fmtDate(inv.completed_at) : '—' }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <!-- ── RECRUITER / ADMIN / AUTHOR VIEW ───────────────────── -->
      <template v-else>
        <!-- Stat cards -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
          <div v-for="card in statCards" :key="card.label" class="card flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl flex items-center justify-center" :class="card.bg">
              <span class="text-2xl">{{ card.icon }}</span>
            </div>
            <div>
              <p class="text-sm text-gray-500">{{ card.label }}</p>
              <p class="text-2xl font-bold text-gray-900">{{ card.value }}</p>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
          <!-- Recent invitations -->
          <div class="card p-0 overflow-hidden">
            <h3 class="text-base font-semibold text-gray-900 px-4 py-3 border-b border-gray-100">Recent Invitations</h3>
            <div v-if="!data.recent_invitations.length" class="px-4 py-6 text-sm text-gray-500">No invitations yet.</div>
            <table v-else class="w-full text-sm">
              <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                  <th class="px-4 py-2 text-left font-medium text-gray-600">Candidate</th>
                  <th class="px-4 py-2 text-left font-medium text-gray-600 w-28">Test</th>
                  <th class="px-4 py-2 text-left font-medium text-gray-600 w-24">Status</th>
                  <th class="px-4 py-2 w-20"></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr v-for="inv in data.recent_invitations" :key="inv.id" class="hover:bg-gray-50">
                  <td class="px-4 py-2 text-gray-800 truncate max-w-[140px]">{{ inv.candidate_email }}</td>
                  <td class="px-4 py-2 text-gray-600 truncate max-w-[100px]">{{ inv.test?.title ?? '—' }}</td>
                  <td class="px-4 py-2">
                    <span :class="statusBadge(inv.status)" class="capitalize">{{ inv.status }}</span>
                  </td>
                  <td class="px-4 py-2 text-right">
                    <RouterLink
                      v-if="inv.status === 'completed'"
                      :to="{ name: 'Report', params: { id: inv.id } }"
                      class="text-xs text-primary-600 hover:underline font-medium"
                    >View Report</RouterLink>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Quick actions (non-candidate only) -->
          <div class="card">
            <h3 class="text-base font-semibold text-gray-900 mb-4">Quick Actions</h3>
            <div class="space-y-2">
              <RouterLink
                v-if="['Admin','Author'].includes(data.role)"
                to="/questions/create"
                class="btn-primary block text-center"
              >Create Question</RouterLink>
              <RouterLink
                v-if="['Admin','Recruiter'].includes(data.role)"
                to="/tests/create"
                class="btn-secondary block text-center"
              >Build Test</RouterLink>
              <RouterLink
                v-if="['Admin','Recruiter'].includes(data.role)"
                to="/tests"
                class="btn-secondary block text-center"
              >View All Tests</RouterLink>
            </div>
          </div>
        </div>
      </template>

    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/plugins/axios'

const data    = ref(null)
const loading = ref(true)

onMounted(async () => {
  try {
    const res = await api.get('/dashboard/stats')
    data.value = res.data
  } finally {
    loading.value = false
  }
})

const statCards = computed(() => {
  if (!data.value) return []
  return [
    { label: 'Total Questions',  value: data.value.total_questions,  icon: '❓', bg: 'bg-blue-100' },
    { label: 'Active Tests',     value: data.value.active_tests,     icon: '📋', bg: 'bg-green-100' },
    { label: 'Invitations Sent', value: data.value.invitations_sent, icon: '✉️', bg: 'bg-yellow-100' },
    { label: 'Completed',        value: data.value.completed,        icon: '✅', bg: 'bg-purple-100' },
  ]
})

function statusBadge(s) {
  const map = { sent: 'badge-blue', opened: 'badge-yellow', started: 'badge-yellow', completed: 'badge-green' }
  return map[s] || 'badge-gray'
}

function fmtDate(d) {
  return d ? new Date(d).toLocaleDateString() : '—'
}
</script>
