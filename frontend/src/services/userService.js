import { api } from './api'

export async function listUsers(page = 1) {
  const { data } = await api.get('/users', { params: { page } })
  return data
}

export async function getUser(id) {
  const { data } = await api.get(`/users/${id}`)
  return data.data
}

export async function createUser(payload) {
  const { data } = await api.post('/users', payload)
  return data.data
}

export async function updateUser(id, payload) {
  const { data } = await api.patch(`/users/${id}`, payload)
  return data.data
}

export async function updateUserStatus(id, isActive) {
  const { data } = await api.patch(`/users/${id}/status`, { is_active: isActive })
  return data.data
}
