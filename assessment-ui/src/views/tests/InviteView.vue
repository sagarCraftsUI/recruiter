<template>
  <div class="max-w-2xl mx-auto space-y-6">
    <div class="flex items-center gap-4">
      <RouterLink to="/tests" class="text-gray-500 hover:text-gray-700">← Back to Tests</RouterLink>
      <h2 class="text-2xl font-bold text-gray-900">Invite Candidates</h2>
    </div>

    <div class="card space-y-5">
      <p class="text-sm text-gray-600">Enter email addresses separated by commas or paste a CSV list (one per line).</p>

      <div>
        <label class="label">Candidate emails</label>
        <textarea v-model="emailsInput" rows="6" class="input font-mono text-sm"
          placeholder="candidate@example.com&#10;another@company.com"></textarea>
      </div>

      <div>
        <label class="label">Link expires in (days)</label>
        <input v-model.number="expiresIn" type="number" min="1" max="30" class="input w-32" />
      </div>

      <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
      <p v-if="success" class="text-sm text-green-600">{{ success }}</p>

      <div class="flex gap-3 justify-end">
        <RouterLink :to="`/tests/${route.params.id}/edit`" class="btn-secondary">Edit Test</RouterLink>
        <button @click="send" class="btn-primary" :disabled="sending">
          {{ sending ? 'Sending…' : `Send Invitations` }}
        </button>
      </div>
    </div>

    <!-- Status table -->
    <div v-if="invitations.length" class="card p-0 overflow-hidden">
      <h3 class="px-4 py-3 font-semibold text-gray-800 border-b border-gray-200">Invitation Status</h3>
      <table class="w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-4 py-2 text-left font-medium text-gray-600">Email</th>
            <th class="px-4 py-2 text-left font-medium text-gray-600 w-28">Status</th>
            <th class="px-4 py-2 text-left font-medium text-gray-600 w-32">Expires</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="inv in invitations" :key="inv.id">
            <td class="px-4 py-2">{{ inv.candidate_email }}</td>
            <td class="px-4 py-2"><span :class="statusBadge(inv.status)">{{ inv.status }}</span></td>
            <td class="px-4 py-2 text-gray-500">{{ formatDate(inv.expires_at) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import api from '@/plugins/axios'

const route       = useRoute()
const emailsInput = ref('')
const expiresIn   = ref(7)
const sending     = ref(false)
const error       = ref('')
const success     = ref('')
const invitations = ref([])

function statusBadge(s) {
  const map = { sent: 'badge-blue', opened: 'badge-yellow', started: 'badge-yellow', completed: 'badge-green' }
  return map[s] || 'badge-gray'
}
function formatDate(d) { return d ? new Date(d).toLocaleDateString() : '—' }

async function load() {
  const res = await api.get(`/tests/${route.params.id}/invitations`)
  invitations.value = res.data
}

async function send() {
  error.value   = ''
  success.value = ''
  const emails = emailsInput.value
    .split(/[\n,]+/)
    .map(e => e.trim())
    .filter(Boolean)
  if (!emails.length) { error.value = 'Enter at least one email.'; return }
  sending.value = true
  try {
    const res = await api.post(`/tests/${route.params.id}/invitations`, { emails, expires_in_days: expiresIn.value })
    success.value = `${res.data.sent} invitation(s) sent.`
    emailsInput.value = ''
    await load()
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to send invitations.'
  } finally {
    sending.value = false
  }
}

onMounted(load)
</script>
