<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <h2 class="text-2xl font-bold text-gray-900">Tests</h2>
      <RouterLink to="/tests/create" class="btn-primary">+ New Test</RouterLink>
    </div>

    <div class="card p-0 overflow-hidden">
      <div v-if="store.loading" class="p-8 text-center text-gray-400">Loading…</div>
      <table v-else class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Title</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600 w-32">Duration</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600 w-32">Invitations</th>
            <th class="px-4 py-3 text-right font-medium text-gray-600 w-40">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-if="!store.tests.length">
            <td colspan="4" class="px-4 py-8 text-center text-gray-400">No tests yet.</td>
          </tr>
          <tr v-for="t in store.tests" :key="t.id" class="hover:bg-gray-50">
            <td class="px-4 py-3 font-medium text-gray-900">{{ t.title }}</td>
            <td class="px-4 py-3 text-gray-600">{{ t.duration_minutes }} min</td>
            <td class="px-4 py-3 text-gray-600">{{ t.invitations_count ?? 0 }}</td>
            <td class="px-4 py-3 text-right space-x-2">
              <button
                class="text-green-600 hover:underline text-xs"
                @click="openInvite(t)"
              >Invite</button>
              <RouterLink :to="`/tests/${t.id}/edit`" class="text-primary-600 hover:underline text-xs">Edit</RouterLink>
              <button @click="remove(t.id)" class="text-red-500 hover:underline text-xs">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Invite Modal -->
    <InviteModal
      :open="showInviteModal"
      :test-id="inviteTest?.id"
      :test-title="inviteTest?.title"
      @close="showInviteModal = false"
      @sent="onSent"
    />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useTestStore } from '@/stores/testStore'
import InviteModal from '@/views/tests/InviteModal.vue'

const store = useTestStore()

const showInviteModal = ref(false)
const inviteTest      = ref(null)

function openInvite(test) {
  inviteTest.value      = test
  showInviteModal.value = true
}

function onSent(count) {
  // bump the count optimistically in the list
  if (inviteTest.value) {
    const t = store.tests.find(t => t.id === inviteTest.value.id)
    if (t) t.invitations_count = (t.invitations_count ?? 0) + count
  }
}

async function remove(id) {
  if (!confirm('Delete this test?')) return
  await store.deleteTest(id)
}

onMounted(() => store.fetchTests())
</script>
