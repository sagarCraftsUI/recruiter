<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <div>
        <h2 class="text-2xl font-bold text-gray-900">Permissions Matrix</h2>
        <p class="text-sm text-gray-500 mt-1">View and edit what each role can access.</p>
      </div>
      <button
        v-if="dirty"
        @click="saveAll"
        :disabled="saving"
        class="btn-primary"
      >{{ saving ? 'Saving…' : 'Save Changes' }}</button>
    </div>

    <div v-if="loading" class="text-center py-16 text-gray-400">Loading permissions…</div>

    <template v-else>
      <!-- Group permissions by prefix (e.g. questions, tests, admin …) -->
      <div
        v-for="group in permissionGroups"
        :key="group.prefix"
        class="card p-0 overflow-hidden"
      >
        <div class="px-4 py-3 bg-gray-50 border-b border-gray-200 flex items-center gap-2">
          <span class="text-sm font-semibold text-gray-800 capitalize">{{ group.prefix }}</span>
          <span class="text-xs text-gray-400">({{ group.permissions.length }} permission{{ group.permissions.length !== 1 ? 's' : '' }})</span>
        </div>

        <table class="w-full text-sm">
          <thead>
            <tr class="border-b border-gray-100">
              <th class="px-4 py-2 text-left font-medium text-gray-600 w-56">Permission</th>
              <th
                v-for="role in roles"
                :key="role.id"
                class="px-4 py-2 text-center font-medium w-28"
                :class="roleHeaderColor(role.name)"
              >{{ role.name }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-gray-50">
            <tr
              v-for="perm in group.permissions"
              :key="perm"
              class="hover:bg-gray-50 transition-colors"
            >
              <td class="px-4 py-2.5 text-gray-700 font-mono text-xs">{{ perm }}</td>
              <td
                v-for="role in roles"
                :key="role.id"
                class="px-4 py-2.5 text-center"
              >
                <input
                  type="checkbox"
                  class="w-4 h-4 rounded accent-primary-600 cursor-pointer"
                  :checked="hasPermission(role, perm)"
                  @change="toggle(role, perm)"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Legend -->
      <div class="flex flex-wrap gap-4 text-xs text-gray-500 pt-2">
        <span v-for="role in roles" :key="role.id" class="flex items-center gap-1.5">
          <span class="inline-block w-3 h-3 rounded-full" :class="roleDotColor(role.name)"></span>
          {{ role.name }}
        </span>
        <span class="ml-auto text-gray-400 italic" v-if="dirty">Unsaved changes — click "Save Changes" to apply.</span>
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import api from '@/plugins/axios'

const roles       = ref([])  // [{ id, name, permissions: ['perm.a', ...] }]
const allPerms    = ref([])  // ['questions.view', ...]
const dirty       = ref(false)
const loading     = ref(true)
const saving      = ref(false)

// Local mutable copy: { roleId: Set<permName> }
const localPerms  = ref({})

onMounted(async () => {
  const res = await api.get('/admin/permissions')
  roles.value    = res.data.roles
  allPerms.value = res.data.permissions

  // Build mutable sets
  roles.value.forEach(role => {
    localPerms.value[role.id] = new Set(role.permissions)
  })
  loading.value = false
})

// Group allPerms by dot-prefix
const permissionGroups = computed(() => {
  const map = {}
  allPerms.value.forEach(p => {
    const prefix = p.split('.')[0]
    if (!map[prefix]) map[prefix] = []
    map[prefix].push(p)
  })
  return Object.entries(map).map(([prefix, permissions]) => ({ prefix, permissions }))
})

function hasPermission(role, perm) {
  return localPerms.value[role.id]?.has(perm) ?? false
}

function toggle(role, perm) {
  const set = localPerms.value[role.id]
  if (!set) return
  if (set.has(perm)) {
    set.delete(perm)
  } else {
    set.add(perm)
  }
  dirty.value = true
}

async function saveAll() {
  saving.value = true
  try {
    await Promise.all(
      roles.value.map(role =>
        api.put(`/admin/permissions/${role.id}`, {
          permissions: Array.from(localPerms.value[role.id] || []),
        })
      )
    )
    dirty.value = false
  } finally {
    saving.value = false
  }
}

function roleHeaderColor(name) {
  return {
    Admin:     'text-purple-700',
    Recruiter: 'text-blue-700',
    Author:    'text-green-700',
  }[name] || 'text-gray-700'
}

function roleDotColor(name) {
  return {
    Admin:     'bg-purple-500',
    Recruiter: 'bg-blue-500',
    Author:    'bg-green-500',
  }[name] || 'bg-gray-400'
}
</script>
