import { createRouter, createWebHistory, type RouteRecordRaw } from 'vue-router'
import PublicLayout from '@/layouts/PublicLayout.vue'
import AdminLayout from '@/layouts/AdminLayout.vue'
import HomePage from '@/pages/public/HomePage.vue'
import DonatePage from '@/pages/public/DonatePage.vue'
import DonationConfirmedPage from '@/pages/public/DonationConfirmedPage.vue'
import PolicyPage from '@/pages/public/PolicyPage.vue'
import NotFoundPage from '@/pages/public/NotFoundPage.vue'
import AdminLoginPage from '@/pages/admin/AdminLoginPage.vue'
import AdminDashboardPage from '@/pages/admin/AdminDashboardPage.vue'
import AdminDonationsPage from '@/pages/admin/AdminDonationsPage.vue'
import AdminDonationDetailPage from '@/pages/admin/AdminDonationDetailPage.vue'
import AdminExpensesPage from '@/pages/admin/AdminExpensesPage.vue'
import AdminPaymentMethodsPage from '@/pages/admin/AdminPaymentMethodsPage.vue'
import AdminSettingsPage from '@/pages/admin/AdminSettingsPage.vue'
import AdminAuditLogsPage from '@/pages/admin/AdminAuditLogsPage.vue'
import AdminProfilePage from '@/pages/admin/AdminProfilePage.vue'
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
        component: DonatePage,
        meta: { title: 'Support & Submit Payment Proof — My Graduation Journey' },
      },
      {
        path: 'donate/confirmed',
        name: 'donate-confirmed',
        component: DonationConfirmedPage,
        meta: { title: 'Submission Received — My Graduation Journey' },
      },
      {
        path: 'privacy-policy',
        name: 'privacy-policy',
        component: PolicyPage,
        props: { policyType: 'privacy' },
        meta: { title: 'Privacy Policy — My Graduation Journey' },
      },
      {
        path: 'donation-policy',
        name: 'donation-policy',
        component: PolicyPage,
        props: { policyType: 'donation' },
        meta: { title: 'Donation & Refund Policy — My Graduation Journey' },
      },
    ],
  },
  {
    path: '/admin/login',
    name: 'admin-login',
    component: AdminLoginPage,
    meta: { title: 'Owner Sign In — My Graduation Journey', guestOnly: true },
  },
  {
    path: '/admin',
    component: AdminLayout,
    meta: { requiresOwnerAuth: true },
    children: [
      {
        path: '',
        name: 'admin-dashboard',
        component: AdminDashboardPage,
        meta: { title: 'Dashboard — Owner Portal' },
      },
      {
        path: 'donations',
        name: 'admin-donations',
        component: AdminDonationsPage,
        meta: { title: 'Verification Queue — Owner Portal' },
      },
      {
        path: 'donations/:id',
        name: 'admin-donation-detail',
        component: AdminDonationDetailPage,
        meta: { title: 'Donation Receipt Review — Owner Portal' },
      },
      {
        path: 'expenses',
        name: 'admin-expenses',
        component: AdminExpensesPage,
        meta: { title: 'Expenses — Owner Portal' },
      },
      {
        path: 'payment-methods',
        name: 'admin-payment-methods',
        component: AdminPaymentMethodsPage,
        meta: { title: 'Payment Methods — Owner Portal' },
      },
      {
        path: 'settings',
        name: 'admin-settings',
        component: AdminSettingsPage,
        meta: { title: 'Site Settings — Owner Portal' },
      },
      {
        path: 'audit-logs',
        name: 'admin-audit-logs',
        component: AdminAuditLogsPage,
        meta: { title: 'Audit Logs — Owner Portal' },
      },
      {
        path: 'profile',
        name: 'admin-profile',
        component: AdminProfilePage,
        meta: { title: 'Profile & Password — Owner Portal' },
      },
    ],
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: NotFoundPage,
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
