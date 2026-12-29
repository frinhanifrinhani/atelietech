import { api } from './api'

export async function listTaskAssignees(projectId) {
  const { data } = await api.get(`/projects/${projectId}/task-assignees`)
  return data.data
}

export async function listUsers(params = {}) {
  const { data } = await api.get('/users', { params })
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
