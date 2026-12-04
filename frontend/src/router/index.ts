import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import HomePage from '@/pages/public/HomePage.vue'
import { useAuthStore } from '@/stores/auth'

export const routes: RouteRecordRaw[] = [
  {
    path: '/',
    component: PublicLayout,
    children: [
      {
        path: '',
        name: 'home',
        component: HomePage,
        meta: { title: 'My Graduation Journey' },
      },
      {
        path: 'donate',
        name: 'donate',
        component: () => import('@/pages/public/DonatePage.vue'),
        meta: { title: 'Support & Submit Payment Proof — My Graduation Journey' },
      },
      {
        path: 'donate/confirmed',
        name: 'donate-confirmed',
        component: () => import('@/pages/public/DonationConfirmedPage.vue'),
        meta: { title: 'Submission Received — My Graduation Journey' },
      },
      {
        path: 'privacy-policy',
        name: 'privacy-policy',
        component: () => import('@/pages/public/PolicyPage.vue'),
        props: { policyType: 'privacy' },
        meta: { title: 'Privacy Policy — My Graduation Journey' },
      },
      {
        path: 'donation-policy',
        name: 'donation-policy',
        component: () => import('@/pages/public/PolicyPage.vue'),
        props: { policyType: 'donation' },
        meta: { title: 'Donation & Refund Policy — My Graduation Journey' },
      },
    ],
  },
  {
    path: '/admin/login',
    name: 'admin-login',
    component: () => import('@/pages/admin/AdminLoginPage.vue'),
    meta: { title: 'Owner Sign In — My Graduation Journey', guestOnly: true },
  },
  {
    path: '/admin',
    component: () => import('@/layouts/AdminLayout.vue'),
    meta: { requiresOwnerAuth: true },
    children: [
      {
        path: '',
        name: 'admin-dashboard',
        component: () => import('@/pages/admin/AdminDashboardPage.vue'),
        meta: { title: 'Dashboard — Owner Portal' },
      },
      {
        path: 'donations',
        name: 'admin-donations',
        component: () => import('@/pages/admin/AdminDonationsPage.vue'),
        meta: { title: 'Verification Queue — Owner Portal' },
      },
      {
        path: 'donations/:id',
        name: 'admin-donation-detail',
        component: () => import('@/pages/admin/AdminDonationDetailPage.vue'),
        meta: { title: 'Donation Receipt Review — Owner Portal' },
      },
      {
        path: 'expenses',
        name: 'admin-expenses',
        component: () => import('@/pages/admin/AdminExpensesPage.vue'),
        meta: { title: 'Expenses — Owner Portal' },
      },
      {
        path: 'payment-methods',
        name: 'admin-payment-methods',
        component: () => import('@/pages/admin/AdminPaymentMethodsPage.vue'),
        meta: { title: 'Payment Methods — Owner Portal' },
      },
      {
        path: 'settings',
        name: 'admin-settings',
        component: () => import('@/pages/admin/AdminSettingsPage.vue'),
        meta: { title: 'Site Settings — Owner Portal' },
      },
      {
        path: 'audit-logs',
        name: 'admin-audit-logs',
        component: () => import('@/pages/admin/AdminAuditLogsPage.vue'),
        meta: { title: 'Audit Logs — Owner Portal' },
      },
      {
        path: 'profile',
        name: 'admin-profile',
        component: () => import('@/pages/admin/AdminProfilePage.vue'),
        meta: { title: 'Profile & Password — Owner Portal' },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/pages/public/NotFoundPage.vue'),
    meta: { title: 'Page Not Found — My Graduation Journey' },
  },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, _from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.hash) {
      const reduced =
        typeof window !== 'undefined' &&
        typeof window.matchMedia === 'function' &&
        window.matchMedia('(prefers-reduced-motion: reduce)').matches
      return {
        el: to.hash,
        top: 96,
        behavior: reduced ? 'auto' : 'smooth',
      }
    }
    return { top: 0 }
  },
})

router.beforeEach(async (to) => {
  if (typeof document !== 'undefined' && typeof to.meta.title === 'string') {
    document.title = to.meta.title
  }

  const requiresAuth = to.matched.some((record) => record.meta.requiresOwnerAuth)
  const guestOnly = to.matched.some((record) => record.meta.guestOnly)

  if (!requiresAuth && !guestOnly) {
    return true
  }

  const authStore = useAuthStore()
  if (!authStore.initialized) {
    await authStore.fetchCurrentOwner()
  }

  if (requiresAuth && !authStore.isAuthenticated) {
    return { name: 'admin-login', query: { redirect: to.fullPath } }
  }

  if (guestOnly && authStore.isAuthenticated) {
    return { name: 'admin-dashboard' }
  }

  return true
})

export default router
