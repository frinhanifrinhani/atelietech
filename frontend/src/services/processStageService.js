import { api } from './api'

export async function listProcessStages(params = {}) {
  const { data } = await api.get('/process-stages', { params })
  return data
}

export async function getProcessStage(id) {
  const { data } = await api.get(`/process-stages/${id}`)
  return data.data
}

export async function createProcessStage(payload) {
  const { data } = await api.post('/process-stages', payload)
  return data
}

export async function updateProcessStage(id, payload) {
  const { data } = await api.patch(`/process-stages/${id}`, payload)
  return data.data
}

export async function reorderProcessStages(stages) {
  const { data } = await api.put('/process-stages/reorder', { stages })
  return data
}

export async function updateProcessStageStatus(id, isActive) {
  const { data } = await api.patch(`/process-stages/${id}/status`, { is_active: isActive })
  return data.data
}
