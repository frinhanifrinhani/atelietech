import { api } from './api'

export async function listTasks(params = {}) {
  const { data } = await api.get('/tasks', { params })
  return data
}

export async function listProjectTaskKanban(projectId, params = {}) {
  const { data } = await api.get(`/projects/${projectId}/tasks/kanban`, { params })
  return data.data
}

export async function createTask(payload) {
  const { data } = await api.post('/tasks', payload)
  return data.data
}

export async function updateTask(id, payload) {
  const { data } = await api.patch(`/tasks/${id}`, payload)
  return data.data
}

export async function moveTask(id, workflowStageId, confirmPendingSubtasks = false) {
  const payload = { task_workflow_stage_id: workflowStageId }
  if (confirmPendingSubtasks) payload.confirm_pending_subtasks = true
  const { data } = await api.post(`/tasks/${id}/move`, payload)
  return data.data
}

export async function assignTaskResponsible(id, responsibleUserId) {
  const { data } = await api.put(`/tasks/${id}/responsible`, { responsible_user_id: responsibleUserId })
  return data.data
}

export async function removeTaskResponsible(id) {
  const { data } = await api.delete(`/tasks/${id}/responsible`)
  return data.data
}

export async function addTaskCollaborator(id, userId) {
  const { data } = await api.post(`/tasks/${id}/collaborators`, { user_id: userId })
  return data.data
}

export async function removeTaskCollaborator(id, userId) {
  const { data } = await api.delete(`/tasks/${id}/collaborators/${userId}`)
  return data.data
}

export async function deleteTask(id) {
  await api.delete(`/tasks/${id}`)
}
