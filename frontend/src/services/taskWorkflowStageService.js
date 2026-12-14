import { api } from './api'

export async function listTaskWorkflowStages(params = {}) {
  const { data } = await api.get('/task-workflow-stages', { params })
  return data
}

export async function listTaskWorkflowFinalStatuses() {
  const { data } = await api.get('/task-workflow-stages/final-statuses')
  return data
}

export async function getTaskWorkflowStage(id) {
  const { data } = await api.get(`/task-workflow-stages/${id}`)
  return data.data
}

export async function createTaskWorkflowStage(payload) {
  const { data } = await api.post('/task-workflow-stages', payload)
  return data
}

export async function updateTaskWorkflowStage(id, payload) {
  const { data } = await api.patch(`/task-workflow-stages/${id}`, payload)
  return data.data
}

export async function reorderTaskWorkflowStages(stages) {
  const { data } = await api.put('/task-workflow-stages/reorder', { stages })
  return data
}

export async function updateTaskWorkflowStageStatus(id, isActive) {
  const { data } = await api.patch(`/task-workflow-stages/${id}/status`, { is_active: isActive })
  return data.data
}
