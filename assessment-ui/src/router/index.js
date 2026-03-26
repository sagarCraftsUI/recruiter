import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/authStore'

const routes = [
  // ─── Auth ────────────────────────────────────────────────────────────────
  {
    path: '/login',
    name: 'Login',
    component: () => import('@/views/auth/LoginView.vue'),
    meta: { guest: true },
  },
  {
    path: '/verify-otp',
    name: 'VerifyOtp',
    component: () => import('@/views/auth/VerifyOtpView.vue'),
    meta: { guest: true },
  },
  {
    path: '/magic/:token',
    name: 'MagicLink',
    component: () => import('@/views/auth/CandidateEntryView.vue'),
    meta: { guest: true },
  },

  // ─── Dashboard ────────────────────────────────────────────────────────────
  {
    path: '/',
    component: () => import('@/layouts/AppLayout.vue'),
    meta: { requiresAuth: true },
    children: [
      {
        path: '',
        name: 'Dashboard',
        component: () => import('@/views/DashboardView.vue'),
      },

      // ─── Questions ───────────────────────────────────────────────────────
      {
        path: 'questions',
        name: 'Questions',
        component: () => import('@/views/questions/QuestionListView.vue'),
        meta: { roles: ['Admin', 'Author', 'Recruiter'], permission: 'questions.view' },
      },
      {
        path: 'questions/create',
        name: 'QuestionCreate',
        component: () => import('@/views/questions/QuestionFormView.vue'),
        meta: { roles: ['Admin', 'Author'], permission: 'questions.create' },
      },
      {
        path: 'questions/:id/edit',
        name: 'QuestionEdit',
        component: () => import('@/views/questions/QuestionFormView.vue'),
        meta: { roles: ['Admin', 'Author'], permission: 'questions.edit' },
      },

      // ─── Tests ───────────────────────────────────────────────────────────
      {
        path: 'tests',
        name: 'Tests',
        component: () => import('@/views/tests/TestListView.vue'),
        meta: { roles: ['Admin', 'Recruiter', 'Author'], permission: 'tests.view' },
      },
      {
        path: 'tests/create',
        name: 'TestCreate',
        component: () => import('@/views/tests/TestBuilderView.vue'),
        meta: { roles: ['Admin', 'Recruiter'], permission: 'tests.create' },
      },
      {
        path: 'tests/:id/edit',
        name: 'TestEdit',
        component: () => import('@/views/tests/TestBuilderView.vue'),
        meta: { roles: ['Admin', 'Recruiter'], permission: 'tests.edit' },
      },
      {
        path: 'tests/:id/invite',
        name: 'TestInvite',
        component: () => import('@/views/tests/InviteView.vue'),
        meta: { roles: ['Admin', 'Recruiter'], permission: 'invitations.send' },
      },

      // ─── Reports ─────────────────────────────────────────────────────────
      {
        path: 'reports/:id',
        name: 'Report',
        component: () => import('@/views/reports/ReportView.vue'),
        meta: { roles: ['Admin', 'Recruiter'], permission: 'reports.view' },
      },

      // ─── Admin ───────────────────────────────────────────────────────────
      {
        path: 'admin/users',
        name: 'AdminUsers',
        component: () => import('@/views/admin/AdminUsersView.vue'),
        meta: { roles: ['Admin'], permission: 'admin.users' },
      },
      {
        path: 'admin/settings',
        name: 'OrgSettings',
        component: () => import('@/views/admin/OrgSettingsView.vue'),
        meta: { roles: ['Admin'], permission: 'admin.settings' },
      },
      {
        path: 'admin/permissions',
        name: 'Permissions',
        component: () => import('@/views/admin/PermissionsMatrixView.vue'),
        meta: { roles: ['Admin'], permission: 'admin.permissions' },
      },
    ],
  },

  // ─── Candidate Assessment ─────────────────────────────────────────────────
  {
    path: '/assessment/:token',
    name: 'Assessment',
    component: () => import('@/views/assessment/AssessmentView.vue'),
    meta: { candidate: true },
  },

  // ─── 404 ─────────────────────────────────────────────────────────────────
  {
    path: '/:pathMatch(.*)*',
    name: 'NotFound',
    component: () => import('@/views/NotFoundView.vue'),
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to, from, next) => {
  const auth = useAuthStore()

  if (to.meta.requiresAuth && !auth.isLoggedIn) {
    return next({ name: 'Login', query: { redirect: to.fullPath } })
  }

  if (to.meta.guest && auth.isLoggedIn && to.name !== 'MagicLink') {
    return next({ name: 'Dashboard' })
  }

  if (to.meta.roles && !to.meta.roles.includes(auth.role)) {
    return next({ name: 'Dashboard' })
  }

  if (to.meta.permission && !auth.can(to.meta.permission)) {
    return next({ name: 'Dashboard' })
  }

  next()
})

export default router
