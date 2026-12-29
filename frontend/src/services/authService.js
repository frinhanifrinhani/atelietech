import { api } from './api'

export async function login(credentials) {
  const { data } = await api.post('/auth/login', credentials)
  return data
}

export async function logout() {
  await api.post('/auth/logout')
}

export async function changePassword(payload) {
  const { data } = await api.put('/auth/change-password', payload)
  return data
}

export async function firstAccess(payload) {
  const { data } = await api.post('/auth/first-access', payload)
  return data
}

export async function resendFirstAccess(email) {
  const { data } = await api.post('/auth/first-access/resend', { email })
  return data
}

export async function requestPasswordReset(email) {
  const { data } = await api.post('/auth/forgot-password', { email })
  return data
}

export async function resetPassword(payload) {
  const { data } = await api.post('/auth/reset-password', payload)
  return data
}

export async function updateAvatar(file) {
  const form = new FormData()
  form.append('avatar', file)
  const { data } = await api.post('/auth/profile/avatar', form)
  return data.avatar
}

export async function me() {
  const { data } = await api.get('/auth/me')
  return { ...data.data, __expires_at: data.expires_at }
}
