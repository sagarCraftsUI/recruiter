<template>
  <div class="min-h-screen flex bg-gray-50">
    <!-- Sidebar -->
    <aside class="w-64 bg-white border-r border-gray-200 flex flex-col">
      <div class="px-6 py-5 border-b border-gray-200">
        <div class="flex items-center gap-3">
          <img v-if="branding.logo_url" :src="branding.logo_url" alt="Logo"
               class="h-9 w-9 rounded-lg object-contain border border-gray-200 bg-white" />
          <div v-else class="h-9 w-9 rounded-lg bg-primary-600 flex items-center justify-center text-white text-sm font-bold shrink-0">
            {{ (branding.name || 'A')[0].toUpperCase() }}
          </div>
          <span class="text-lg font-bold text-primary-700 truncate">{{ branding.name || 'AssessHub' }}</span>
        </div>
      </div>

      <nav class="flex-1 px-4 py-4 space-y-1 overflow-y-auto">
        <RouterLink
          v-for="item in navItems"
          :key="item.name"
          :to="item.to"
          class="flex items-center gap-3 px-3 py-2 rounded-lg text-sm font-medium transition-colors"
          :class="isActive(item.to) ? 'bg-primary-50 text-primary-700' : 'text-gray-600 hover:bg-gray-100'"
        >
          {{ item.name }}
        </RouterLink>
      </nav>

      <div class="px-4 py-4 border-t border-gray-200">
        <div class="flex items-center gap-3 mb-3">
          <div class="w-8 h-8 rounded-full bg-primary-600 flex items-center justify-center text-white text-sm font-bold">
            {{ initials }}
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-sm font-medium text-gray-900 truncate">{{ auth.user?.name }}</p>
            <p class="text-xs text-gray-500">{{ auth.role }}</p>
          </div>
        </div>
        <button @click="auth.logout(); $router.push('/login')"
          class="w-full text-left text-sm text-red-600 hover:text-red-700 px-3 py-1.5 rounded-lg hover:bg-red-50 transition-colors">
          Sign out
        </button>
      </div>
    </aside>

    <!-- Main content -->
    <div class="flex-1 flex flex-col min-w-0">
      <header class="bg-white border-b border-gray-200 px-6 py-4 flex items-center justify-between">
        <h1 class="text-lg font-semibold text-gray-900">{{ pageTitle }}</h1>
      </header>
      <main class="flex-1 p-6 overflow-auto">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'
import { useBranding } from '@/composables/useBranding'

const auth  = useAuthStore()
const route = useRoute()
const { branding } = useBranding()

const initials = computed(() => {
  const name = auth.user?.name || ''
  return name.split(' ').map(w => w[0]).join('').toUpperCase().slice(0, 2)
})

const pageTitle = computed(() => route.meta?.title || 'Dashboard')

const allItems = [
  { name: 'Dashboard',   to: '/',                  roles: ['Admin', 'Recruiter', 'Author', 'Candidate'] },
  { name: 'Questions',   to: '/questions',         permission: 'questions.view', roles: ['Admin', 'Author', 'Recruiter'] },
  { name: 'Tests',       to: '/tests',             permission: 'tests.view', roles: ['Admin', 'Recruiter', 'Author'] },
  { name: 'Users',       to: '/admin/users',       permission: 'admin.users', roles: ['Admin'] },
  { name: 'Permissions', to: '/admin/permissions', permission: 'admin.permissions', roles: ['Admin'] },
  { name: 'Settings',    to: '/admin/settings',    permission: 'admin.settings', roles: ['Admin'] },
]

const navItems = computed(() =>
  allItems.filter(i => {
    const roleAllowed = i.roles.includes(auth.role)
    if (!roleAllowed) return false
    if (!i.permission) return true
    return auth.can(i.permission)
  })
)

function isActive(to) {
  if (to === '/') return route.path === '/'
  return route.path === to || route.path.startsWith(`${to}/`)
}
</script>
