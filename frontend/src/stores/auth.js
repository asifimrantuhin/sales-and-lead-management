import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import api from '../services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(localStorage.getItem('token'))

  const isAuthenticated = computed(() => !!token.value)
  const userRole = computed(() => user.value?.role)
  const isSuperAdmin = computed(() => userRole.value === 'super_admin')
  const isSalesManager = computed(() => userRole.value === 'sales_manager')
  const isSalesRep = computed(() => userRole.value === 'sales_representative')
  const isViewer = computed(() => userRole.value === 'viewer')

  async function login(credentials) {
    try {
      const response = await api.post('/login', credentials)
      token.value = response.data.token
      user.value = response.data.user
      localStorage.setItem('token', token.value)
      api.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
      return response.data
    } catch (error) {
      throw error
    }
  }

  async function logout() {
    try {
      await api.post('/logout')
    } catch (error) {
      console.error('Logout error:', error)
    } finally {
      token.value = null
      user.value = null
      localStorage.removeItem('token')
      delete api.defaults.headers.common['Authorization']
    }
  }

  async function fetchUser() {
    try {
      const response = await api.get('/me')
      user.value = response.data
      return response.data
    } catch (error) {
      await logout()
      throw error
    }
  }

  function init() {
    if (token.value) {
      api.defaults.headers.common['Authorization'] = `Bearer ${token.value}`
      fetchUser().catch(() => {
        logout()
      })
    }
  }

  return {
    user,
    token,
    isAuthenticated,
    userRole,
    isSuperAdmin,
    isSalesManager,
    isSalesRep,
    isViewer,
    login,
    logout,
    fetchUser,
    init
  }
})

