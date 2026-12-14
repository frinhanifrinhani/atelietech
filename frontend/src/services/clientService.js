import { api } from './api'

export async function listClients(params = {}) {
  const { data } = await api.get('/clients', { params })
  return data
}

export async function getClient(id) {
  const { data } = await api.get(`/clients/${id}`)
  return data.data
}

export async function createClient(payload) {
  const { data } = await api.post('/clients', payload)
  return data
}

export async function updateClient(id, payload) {
  const { data } = await api.patch(`/clients/${id}`, payload)
  return data.data
}

export async function updateClientStatus(id, status) {
  const { data } = await api.patch(`/clients/${id}/status`, { status })
  return data.data
}

export async function deleteClient(id) {
  await api.delete(`/clients/${id}`)
}
