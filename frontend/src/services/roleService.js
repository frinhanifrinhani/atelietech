import { api } from './api'

export async function listRoles() {
  const { data } = await api.get('/roles')
  return data.data
}
