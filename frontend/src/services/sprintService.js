import { api } from './api'

export async function listProjectSprints(projectId) {
  const { data } = await api.get(`/projects/${projectId}/sprints`)
  return data.data
}

export async function listTaskSprints(projectId) {
  const { data } = await api.get(`/projects/${projectId}/task-sprints`)
  return data.data
}
