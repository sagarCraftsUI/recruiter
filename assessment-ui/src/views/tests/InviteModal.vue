<template>
  <Teleport to="body">
    <div
      v-if="open"
      class="fixed inset-0 bg-black/50 flex items-start justify-center z-50 overflow-y-auto py-10 px-4"
      @mousedown.self="$emit('close')"
    >
      <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">Invite Candidates</h3>
            <p class="text-sm text-gray-500 mt-0.5">{{ testTitle }}</p>
          </div>
          <button class="text-gray-400 hover:text-gray-700 text-xl leading-none" @click="$emit('close')">✕</button>
        </div>

        <!-- Body -->
        <div class="p-6 space-y-5">
          <p class="text-sm text-gray-600">
            Enter email addresses — one per line or comma-separated.
            Each candidate receives a magic link valid for
            <strong>{{ expiresIn }} day{{ expiresIn !== 1 ? 's' : '' }}</strong>.
          </p>

          <div>
            <label class="label">Candidate emails</label>
            <textarea
              v-model="emailsInput"
              rows="5"
              class="input font-mono text-sm"
              :disabled="sending"
              placeholder="candidate@example.com&#10;another@company.com"
            ></textarea>
          </div>

          <div class="flex items-center gap-4">
            <div>
              <label class="label">Link expires in (days)</label>
              <input v-model.number="expiresIn" type="number" min="1" max="30" class="input w-28" :disabled="sending" />
            </div>
            <div class="flex-1"></div>
            <button class="btn-primary mt-5" :disabled="sending || !emailsInput.trim()" @click="send">
              {{ sending ? 'Sending…' : 'Send Invitations' }}
            </button>
          </div>

          <p v-if="error"   class="text-sm text-red-600">{{ error }}</p>
          <p v-if="success" class="text-sm text-green-600">✓ {{ success }}</p>
        </div>

        <!-- Status table -->
        <div class="border-t border-gray-200">
          <div class="px-6 py-3 flex items-center justify-between">
            <h4 class="font-semibold text-gray-700 text-sm">Invitation Status</h4>
            <button class="text-xs text-primary-600 hover:underline" @click="load">↻ Refresh</button>
          </div>
          <div v-if="loadingInvites" class="px-6 pb-4 text-sm text-gray-400">Loading…</div>
          <div v-else-if="!invitations.length" class="px-6 pb-4 text-sm text-gray-400">No invitations yet.</div>
          <div v-else class="overflow-x-auto">
            <table class="w-full text-sm">
              <thead class="bg-gray-50 border-b border-gray-200">
                <tr>
                  <th class="px-4 py-2 text-left font-medium text-gray-600">Email</th>
                  <th class="px-4 py-2 text-left font-medium text-gray-600 w-28">Status</th>
                  <th class="px-4 py-2 text-left font-medium text-gray-600 w-28">Expires</th>
                  <th class="px-4 py-2 w-24"></th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-100">
                <tr v-for="inv in invitations" :key="inv.id" class="hover:bg-gray-50">
                  <td class="px-4 py-2 text-gray-800">{{ inv.candidate_email }}</td>
                  <td class="px-4 py-2">
                    <span :class="statusBadge(inv.status)" class="capitalize">{{ inv.status }}</span>
                  </td>
                  <td class="px-4 py-2 text-gray-500">{{ formatDate(inv.expires_at) }}</td>
                  <td class="px-4 py-2 text-right">
                    <RouterLink
                      v-if="inv.status === 'completed'"
                      :to="{ name: 'Report', params: { id: inv.id } }"
                      class="text-xs text-primary-600 hover:underline font-medium"
                      @click="$emit('close')"
                    >View Report →</RouterLink>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Footer -->
        <div class="px-6 py-4 border-t border-gray-100 flex justify-end">
          <button class="btn-secondary" @click="$emit('close')">Close</button>
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue'
import { RouterLink } from 'vue-router'
import api from '@/plugins/axios'

const props = defineProps({
  open:      { type: Boolean, default: false },
  testId:    { type: Number, default: null },
  testTitle: { type: String, default: '' },
})

const emit = defineEmits(['close', 'sent'])

const emailsInput    = ref('')
const expiresIn      = ref(7)
const sending        = ref(false)
const error          = ref('')
const success        = ref('')
const invitations    = ref([])
const loadingInvites = ref(false)

function statusBadge(s) {
  const map = {
    sent:      'badge-blue',
    opened:    'badge-yellow',
    started:   'badge-yellow',
    completed: 'badge-green',
  }
  return map[s] || 'badge-gray'
}
function formatDate(d) { return d ? new Date(d).toLocaleDateString() : '—' }

async function load() {
  if (!props.testId) return
  loadingInvites.value = true
  try {
    const res = await api.get(`/tests/${props.testId}/invitations`)
    invitations.value = res.data
  } finally {
    loadingInvites.value = false
  }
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
    const res = await api.post(`/tests/${props.testId}/invitations`, {
      emails,
      expires_in_days: expiresIn.value,
    })
    success.value = `${res.data.sent} invitation(s) sent. Magic links delivered to candidate emails.`
    emailsInput.value = ''
    emit('sent', res.data.sent)
    await load()
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to send invitations.'
  } finally {
    sending.value = false
  }
}

// Load invitations whenever the modal opens
watch(() => props.open, (val) => {
  if (val) {
    error.value   = ''
    success.value = ''
    emailsInput.value = ''
    load()
  }
})
</script>
