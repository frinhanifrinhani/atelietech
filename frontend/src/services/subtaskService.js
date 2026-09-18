import { api } from './api'

export async function listTaskSubtasks(taskId, params = {}) {
  const { data } = await api.get(`/tasks/${taskId}/subtasks`, { params })
  return data
}

export async function createSubtask(taskId, payload) {
  const { data } = await api.post(`/tasks/${taskId}/subtasks`, payload)
  return data.data
}

export async function updateSubtask(id, payload) {
  const { data } = await api.patch(`/subtasks/${id}`, payload)
  return data.data
}

export async function completeSubtask(id) {
  const { data } = await api.post(`/subtasks/${id}/complete`)
  return data.data
}

export async function cancelSubtask(id) {
  const { data } = await api.post(`/subtasks/${id}/cancel`)
  return data.data
}

export async function reopenSubtask(id) {
  const { data } = await api.post(`/subtasks/${id}/reopen`)
  return data.data
}

export async function assignSubtaskResponsible(id, responsibleUserId) {
  const { data } = await api.put(`/subtasks/${id}/responsible`, { responsible_user_id: responsibleUserId })
  return data.data
}

export async function removeSubtaskResponsible(id) {
  const { data } = await api.delete(`/subtasks/${id}/responsible`)
  return data.data
}

export async function addSubtaskCollaborator(id, userId) {
  const { data } = await api.post(`/subtasks/${id}/collaborators`, { user_id: userId })
  return data.data
}

export async function removeSubtaskCollaborator(id, userId) {
  const { data } = await api.delete(`/subtasks/${id}/collaborators/${userId}`)
  return data.data
}

export async function deleteSubtask(id) {
  await api.delete(`/subtasks/${id}`)
}
