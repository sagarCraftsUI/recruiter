<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <h2 class="text-2xl font-bold text-gray-900">User Management</h2>
      <button @click="showCreate = true" class="btn-primary">+ Add User</button>
    </div>

    <div class="card p-0 overflow-hidden">
      <table class="w-full text-sm">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Name</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600">Email</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600 w-28">Role</th>
            <th class="px-4 py-3 text-left font-medium text-gray-600 w-24">Status</th>
            <th class="px-4 py-3 text-right font-medium text-gray-600 w-32">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-if="loading"><td colspan="5" class="px-4 py-8 text-center text-gray-400">Loading…</td></tr>
          <tr v-for="u in users" :key="u.id" class="hover:bg-gray-50">
            <td class="px-4 py-3 font-medium text-gray-900">{{ u.name }}</td>
            <td class="px-4 py-3 text-gray-600">{{ u.email }}</td>
            <td class="px-4 py-3"><span class="badge-blue">{{ u.role }}</span></td>
            <td class="px-4 py-3">
              <span :class="u.is_active ? 'badge-green' : 'badge-red'">{{ u.is_active ? 'Active' : 'Inactive' }}</span>
            </td>
            <td class="px-4 py-3 text-right space-x-2">
              <button @click="toggleActive(u)" class="text-primary-600 hover:underline text-xs">
                {{ u.is_active ? 'Deactivate' : 'Activate' }}
              </button>
              <button @click="deleteUser(u.id)" class="text-red-500 hover:underline text-xs">Delete</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Create user modal -->
    <div v-if="showCreate" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
      <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6 space-y-4">
        <h3 class="text-lg font-semibold">New User</h3>
        <div>
          <label class="label">Name</label>
          <input v-model="newUser.name" class="input" required />
        </div>
        <div>
          <label class="label">Email</label>
          <input v-model="newUser.email" type="email" class="input" required />
        </div>
        <div>
          <label class="label">Role</label>
          <select v-model="newUser.role" class="input">
            <option>Admin</option>
            <option>Recruiter</option>
            <option>Author</option>
          </select>
        </div>
        <p v-if="createError" class="text-sm text-red-600">{{ createError }}</p>
        <div class="flex gap-3 justify-end pt-2">
          <button @click="showCreate = false" class="btn-secondary">Cancel</button>
          <button @click="createUser" class="btn-primary" :disabled="creating">
            {{ creating ? 'Creating…' : 'Create User' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import api from '@/plugins/axios'

const users      = ref([])
const loading    = ref(true)
const showCreate = ref(false)
const creating   = ref(false)
const createError= ref('')
const newUser    = ref({ name: '', email: '', role: 'Recruiter' })

async function load() {
  loading.value = true
  const res = await api.get('/admin/users')
  users.value   = res.data
  loading.value = false
}

async function toggleActive(u) {
  await api.patch(`/admin/users/${u.id}`, { is_active: !u.is_active })
  u.is_active = !u.is_active
}

async function deleteUser(id) {
  if (!confirm('Delete this user?')) return
  await api.delete(`/admin/users/${id}`)
  users.value = users.value.filter(u => u.id !== id)
}

async function createUser() {
  createError.value = ''
  creating.value = true
  try {
    await api.post('/admin/users', newUser.value)
    showCreate.value = false
    newUser.value    = { name: '', email: '', role: 'Recruiter' }
    await load()
  } catch (e) {
    createError.value = e.response?.data?.message || 'Failed to create user.'
  } finally {
    creating.value = false
  }
}

onMounted(load)
</script>
