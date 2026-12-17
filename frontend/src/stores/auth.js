import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import * as authService from '@/services/authService'
import {
  getStoredToken,
  setForbiddenHandler,
  setStoredToken,
  setUnauthorizedHandler,
} from '@/services/api'

export const useAuthStore = defineStore('auth', () => {
  const user = ref(null)
  const token = ref(getStoredToken())
  const loading = ref(false)
  const initialized = ref(false)
  const accessDeniedMessage = ref('')
  const expiryKey = 'atelie_tech_token_expires_at'
  let expiryTimer = null
  function scheduleExpiry(expiresAt) {
    clearTimeout(expiryTimer)
    if (!expiresAt) return
    const expiry = Date.parse(expiresAt)
    if (!Number.isFinite(expiry)) return
    localStorage.setItem(expiryKey, expiresAt)
    const check = () => {
      const remaining = expiry - Date.now()
      if (remaining <= 0) { clearSession(); window.dispatchEvent(new Event('atelie-session-expired')) }
      else expiryTimer = setTimeout(check, Math.min(remaining, 60000))
    }
    check()
  }

  const role = computed(() => user.value?.role || null)
  const permissions = computed(() => user.value?.permissions || [])
  const authenticated = computed(() => Boolean(token.value && user.value))
  const mustChangePassword = computed(() => Boolean(user.value?.must_change_password))

  function applySession(nextToken, nextUser = null, expiresAt = null) {
    token.value = nextToken
    user.value = nextUser
    setStoredToken(nextToken)
    if (nextToken && expiresAt) scheduleExpiry(expiresAt)
    if (!nextToken) { clearTimeout(expiryTimer); localStorage.removeItem(expiryKey) }
  }

  function clearSession() {
    applySession(null, null)
  }

  function hasPermission(permission) {
    return permissions.value.includes(permission)
  }

  async function login(credentials) {
    loading.value = true

    try {
      const response = await authService.login(credentials)
      applySession(response.token, {
        ...response.user,
        permissions: response.user?.permissions || response.permissions || [],
      }, response.expires_at)

      await fetchCurrentUser()
    } finally {
      loading.value = false
    }
  }

  async function updateAvatar(file) {
    const userId = user.value?.id
    const avatar = await authService.updateAvatar(file)
    if (user.value && user.value.id === userId) user.value.avatar = avatar
  }

  async function logout() {
    loading.value = true

    try {
      await authService.logout()
    } catch {
      // A sessao local deve ser encerrada mesmo quando o token ja expirou.
    } finally {
      clearSession()
      loading.value = false
    }
  }

  async function changePassword(payload) {
    loading.value = true

    try {
      const response = await authService.changePassword(payload)
      applySession(response.token, {
        ...response.user,
        permissions: response.user?.permissions || response.permissions || [],
      }, response.expires_at)
    } finally {
      loading.value = false
    }
  }

  async function firstAccess(payload) {
    loading.value = true

    try {
      const response = await authService.firstAccess(payload)
      applySession(response.token, {
        ...response.user,
        permissions: response.user?.permissions || response.permissions || [],
      }, response.expires_at)
    } finally {
      loading.value = false
    }
  }

  async function fetchCurrentUser() {
    if (!token.value) {
      clearSession()
      initialized.value = true
      return null
    }

    loading.value = true

    try {
      const current = await authService.me()
      if (current.__expires_at) scheduleExpiry(current.__expires_at)
      if (!token.value) return null
      user.value = current
      return user.value
    } catch (error) {
      if (error.response?.status === 401) {
        clearSession()
      }

      throw error
    } finally {
      loading.value = false
      initialized.value = true
    }
  }

  async function initialize() {
    if (initialized.value) {
      return user.value
    }

    if (!token.value) {
      initialized.value = true
      return null
    }

    return fetchCurrentUser()
  }

  function setAccessDenied(message) {
    accessDeniedMessage.value = message || 'Voce nao possui permissao para acessar este recurso.'
  }

  setUnauthorizedHandler(() => {
    const hadToken = Boolean(token.value)
    clearSession()
    if (hadToken) window.dispatchEvent(new Event('atelie-session-expired'))
  })

  if (token.value) scheduleExpiry(localStorage.getItem(expiryKey))

  setForbiddenHandler((error) => {
    setAccessDenied(error.response?.data?.message)
  })

  return {
    user,
    token,
    role,
    permissions,
    authenticated,
    mustChangePassword,
    loading,
    initialized,
    accessDeniedMessage,
    login,
    logout,
    updateAvatar,
    changePassword,
    firstAccess,
    fetchCurrentUser,
    initialize,
    clearSession,
    hasPermission,
    setAccessDenied,
  }
})
