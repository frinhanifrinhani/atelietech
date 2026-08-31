import { api } from './api'

export async function listProjects(params = {}) {
  const { data } = await api.get('/projects', { params })
  return data
}

export async function listProjectKanban(params = {}) {
  const { data } = await api.get('/projects/kanban', { params })
  return data.data
}

export async function getProject(id) {
  const { data } = await api.get(`/projects/${id}`)
  return data.data
}

export async function createProject(payload) {
  const { data } = await api.post('/projects', payload)
  return data
}

export async function updateProject(id, payload) {
  const { data } = await api.patch(`/projects/${id}`, payload)
  return data.data
}

export async function updateProjectStatus(id, status) {
  const { data } = await api.patch(`/projects/${id}/status`, { status })
  return data.data
}

export async function moveProject(id, payload) {
  const { data } = await api.post(`/projects/${id}/move`, payload)
  return data.data
}

export async function startProjectIteration(id) {
  const { data } = await api.post(`/projects/${id}/start-iteration`)
  return data.data
}

export async function completeProject(id, payload = {}) {
  const { data } = await api.post(`/projects/${id}/complete`, payload)
  return data.data
}

export async function cancelProject(id, payload = {}) {
  const { data } = await api.post(`/projects/${id}/cancel`, payload)
  return data.data
}

export async function listProjectMovements(id) {
  const { data } = await api.get(`/projects/${id}/movements`)
  return data
}

export async function deleteProject(id) {
  await api.delete(`/projects/${id}`)
}
