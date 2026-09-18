import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
  addSubtaskCollaborator,
  assignSubtaskResponsible,
  cancelSubtask,
  completeSubtask,
  createSubtask,
  deleteSubtask,
  listTaskSubtasks,
  removeSubtaskCollaborator,
  removeSubtaskResponsible,
  reopenSubtask,
  updateSubtask,
} from '@/services/subtaskService'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({
  api: {
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    put: vi.fn(),
    delete: vi.fn(),
  },
}))

describe('subtaskService', () => {
  beforeEach(() => vi.clearAllMocks())

  it('lista, cria, atualiza e exclui subtarefas no contexto da tarefa', async () => {
    api.get.mockResolvedValue({ data: { data: [] } })
    api.post.mockResolvedValue({ data: { data: { id: 3 } } })
    api.patch.mockResolvedValue({ data: { data: { id: 3 } } })
    api.delete.mockResolvedValue({ data: null })

    await listTaskSubtasks(2, { status: 'PENDENTE' })
    await createSubtask(2, { title: 'Criar model' })
    await updateSubtask(3, { title: 'Criar service' })
    await deleteSubtask(3)

    expect(api.get).toHaveBeenCalledWith('/tasks/2/subtasks', { params: { status: 'PENDENTE' } })
    expect(api.post).toHaveBeenNthCalledWith(1, '/tasks/2/subtasks', { title: 'Criar model' })
    expect(api.patch).toHaveBeenCalledWith('/subtasks/3', { title: 'Criar service' })
    expect(api.delete).toHaveBeenCalledWith('/subtasks/3')
  })

  it('executa status e atribuicoes de subtarefas', async () => {
    api.post.mockResolvedValue({ data: { data: { id: 3 } } })
    api.put.mockResolvedValue({ data: { data: { id: 3 } } })
    api.delete.mockResolvedValue({ data: { data: { id: 3 } } })

    await completeSubtask(3)
    await cancelSubtask(3)
    await reopenSubtask(3)
    await assignSubtaskResponsible(3, 7)
    await removeSubtaskResponsible(3)
    await addSubtaskCollaborator(3, 8)
    await removeSubtaskCollaborator(3, 8)

    expect(api.post).toHaveBeenNthCalledWith(1, '/subtasks/3/complete')
    expect(api.post).toHaveBeenNthCalledWith(2, '/subtasks/3/cancel')
    expect(api.post).toHaveBeenNthCalledWith(3, '/subtasks/3/reopen')
    expect(api.put).toHaveBeenCalledWith('/subtasks/3/responsible', { responsible_user_id: 7 })
    expect(api.delete).toHaveBeenNthCalledWith(1, '/subtasks/3/responsible')
    expect(api.post).toHaveBeenNthCalledWith(4, '/subtasks/3/collaborators', { user_id: 8 })
    expect(api.delete).toHaveBeenNthCalledWith(2, '/subtasks/3/collaborators/8')
  })
})
