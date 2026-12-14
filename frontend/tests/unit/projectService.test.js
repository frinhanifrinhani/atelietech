import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
  cancelProject,
  completeProject,
  createProject,
  deleteProject,
  getProject,
  listProjectMovements,
  listProjectKanban,
  listProjects,
  moveProject,
  startProjectIteration,
  updateProject,
  updateProjectStatus,
} from '@/services/projectService'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({
  api: {
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    delete: vi.fn(),
  },
}))

describe('projectService', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('lista, carrega, cria, atualiza e altera status de projetos', async () => {
    api.get.mockResolvedValueOnce({ data: { data: [] } })
    api.get.mockResolvedValueOnce({ data: { data: { stages: [] } } })
    api.get.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.post.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.patch.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.patch.mockResolvedValueOnce({ data: { data: { id: 1 } } })

    await listProjects({ status: 'ATIVO' })
    await listProjectKanban({ status: 'ATIVO' })
    await getProject(1)
    await createProject({ client_id: 2, name: 'Projeto' })
    await updateProject(1, { name: 'Projeto atualizado' })
    await updateProjectStatus(1, 'INATIVO')

    expect(api.get).toHaveBeenCalledWith('/projects', { params: { status: 'ATIVO' } })
    expect(api.get).toHaveBeenCalledWith('/projects/kanban', { params: { status: 'ATIVO' } })
    expect(api.get).toHaveBeenCalledWith('/projects/1')
    expect(api.post).toHaveBeenCalledWith('/projects', { client_id: 2, name: 'Projeto' })
    expect(api.patch).toHaveBeenCalledWith('/projects/1', { name: 'Projeto atualizado' })
    expect(api.patch).toHaveBeenCalledWith('/projects/1/status', { status: 'INATIVO' })
  })

  it('movimenta projeto, inicia iteracao, conclui, cancela, exclui e lista historico', async () => {
    api.post.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.post.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.post.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.post.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.delete.mockResolvedValueOnce({})
    api.get.mockResolvedValueOnce({ data: { data: [] } })

    await moveProject(1, { to_process_stage_id: 3 })
    await startProjectIteration(1)
    await completeProject(1, { conclusion_notes: 'Ok' })
    await cancelProject(2, { cancellation_notes: 'Pausado' })
    await deleteProject(3)
    await listProjectMovements(1)

    expect(api.post).toHaveBeenCalledWith('/projects/1/move', { to_process_stage_id: 3 })
    expect(api.post).toHaveBeenCalledWith('/projects/1/start-iteration')
    expect(api.post).toHaveBeenCalledWith('/projects/1/complete', { conclusion_notes: 'Ok' })
    expect(api.post).toHaveBeenCalledWith('/projects/2/cancel', { cancellation_notes: 'Pausado' })
    expect(api.delete).toHaveBeenCalledWith('/projects/3')
    expect(api.get).toHaveBeenCalledWith('/projects/1/movements')
  })
})
