import axios from 'axios'

export const TOKEN_STORAGE_KEY = 'atelie_tech_token'

let onUnauthorized = null
let onForbidden = null

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api/v1',
  headers: {
    Accept: 'application/json',
  },
})

export function setUnauthorizedHandler(handler) {
  onUnauthorized = handler
}

export function setForbiddenHandler(handler) {
  onForbidden = handler
}

export function getStoredToken() {
  return localStorage.getItem(TOKEN_STORAGE_KEY)
}

export function setStoredToken(token) {
  if (token) {
    localStorage.setItem(TOKEN_STORAGE_KEY, token)
    return
  }

  localStorage.removeItem(TOKEN_STORAGE_KEY)
}

api.interceptors.request.use((config) => {
  const token = getStoredToken()

  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }

  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    const status = error.response?.status

    if (status === 401) {
      setStoredToken(null)
      onUnauthorized?.(error)
    }

    if (status === 403) {
      onForbidden?.(error)
    }

    return Promise.reject(error)
  },
)

export function extractValidationErrors(error) {
  return error.response?.status === 422 ? error.response.data?.errors || {} : {}
}

export function extractErrorMessage(error, fallback = 'Nao foi possivel concluir a operacao.') {
  return error.response?.data?.message || error.message || fallback
}
