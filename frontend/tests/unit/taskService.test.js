import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
  addTaskCollaborator,
  assignTaskResponsible,
  createTask,
  deleteTask,
  listProjectTaskKanban,
  listTasks,
  moveTask,
  removeTaskCollaborator,
  removeTaskResponsible,
  updateTask,
} from '@/services/taskService'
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

describe('taskService', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('lista tarefas e kanban contextual', async () => {
    api.get.mockResolvedValue({ data: { data: [] } })

    await listTasks({ project_id: 1 })
    await listProjectTaskKanban(1)

    expect(api.get).toHaveBeenNthCalledWith(1, '/tasks', { params: { project_id: 1 } })
    expect(api.get).toHaveBeenNthCalledWith(2, '/projects/1/tasks/kanban', { params: {} })
  })

  it('cria, atualiza, move e exclui tarefa', async () => {
    api.post.mockResolvedValue({ data: { data: { id: 2 } } })
    api.patch.mockResolvedValue({ data: { data: { id: 2 } } })
    api.delete.mockResolvedValue({ data: null })

    await createTask({ project_id: 1, title: 'Tarefa' })
    await updateTask(2, { title: 'Atualizada' })
    await moveTask(2, 5)
    await deleteTask(2)

    expect(api.post).toHaveBeenNthCalledWith(1, '/tasks', { project_id: 1, title: 'Tarefa' })
    expect(api.patch).toHaveBeenCalledWith('/tasks/2', { title: 'Atualizada' })
    expect(api.post).toHaveBeenNthCalledWith(2, '/tasks/2/move', { task_workflow_stage_id: 5 })
    expect(api.delete).toHaveBeenCalledWith('/tasks/2')
  })

  it('gerencia responsavel e colaboradores', async () => {
    api.put.mockResolvedValue({ data: { data: { id: 2 } } })
    api.post.mockResolvedValue({ data: { data: { id: 2 } } })
    api.delete.mockResolvedValue({ data: { data: { id: 2 } } })

    await assignTaskResponsible(2, 7)
    await removeTaskResponsible(2)
    await addTaskCollaborator(2, 8)
    await removeTaskCollaborator(2, 8)

    expect(api.put).toHaveBeenCalledWith('/tasks/2/responsible', { responsible_user_id: 7 })
    expect(api.delete).toHaveBeenNthCalledWith(1, '/tasks/2/responsible')
    expect(api.post).toHaveBeenCalledWith('/tasks/2/collaborators', { user_id: 8 })
    expect(api.delete).toHaveBeenNthCalledWith(2, '/tasks/2/collaborators/8')
  })
})
