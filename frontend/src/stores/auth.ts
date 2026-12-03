import { ref, computed } from 'vue'
import { defineStore } from 'pinia'
import { apiRequest, ensureCsrfCookie } from '@/api/http'
import type { AdminUser } from '@/types/domain'

export const useAuthStore = defineStore('auth', () => {
  const user = ref<AdminUser | null>(null)
  const initialized = ref(false)
  const loading = ref(false)

  const isAuthenticated = computed(() => user.value !== null)

  async function fetchCurrentOwner(): Promise<void> {
    loading.value = true
    try {
      const response = await apiRequest<{ data: AdminUser }>('/api/auth/me')
      user.value = response.data
    } catch {
      user.value = null
    } finally {
      initialized.value = true
      loading.value = false
    }
  }

  async function login(email: string, password: string): Promise<void> {
    loading.value = true
    try {
      await ensureCsrfCookie()
      const response = await apiRequest<{ data: AdminUser }>('/api/auth/login', {
        method: 'POST',
        body: { email, password },
      })
      user.value = response.data
      initialized.value = true
    } finally {
      loading.value = false
    }
  }

  async function logout(): Promise<void> {
    loading.value = true
    try {
      await apiRequest('/api/auth/logout', { method: 'POST' })
    } finally {
      user.value = null
      loading.value = false
    }
  }

  return {
    user,
    initialized,
    loading,
    isAuthenticated,
    fetchCurrentOwner,
    login,
    logout,
  }
})
