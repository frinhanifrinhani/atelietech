import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
  createTaskWorkflowStage,
  listTaskWorkflowFinalStatuses,
  listTaskWorkflowStages,
  reorderTaskWorkflowStages,
  updateTaskWorkflowStage,
  updateTaskWorkflowStageStatus,
} from '@/services/taskWorkflowStageService'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({
  api: {
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    put: vi.fn(),
  },
}))

describe('taskWorkflowStageService', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('lista raias e status finais permitidos', async () => {
    api.get.mockResolvedValue({ data: { data: [] } })

    await listTaskWorkflowStages({ is_active: true })
    await listTaskWorkflowFinalStatuses()

    expect(api.get).toHaveBeenNthCalledWith(1, '/task-workflow-stages', { params: { is_active: true } })
    expect(api.get).toHaveBeenNthCalledWith(2, '/task-workflow-stages/final-statuses')
  })

  it('cria e atualiza raia', async () => {
    api.post.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.patch.mockResolvedValueOnce({ data: { data: { id: 1 } } })

    await createTaskWorkflowStage({ name: 'Backlog' })
    await updateTaskWorkflowStage(1, { name: 'Aberta' })

    expect(api.post).toHaveBeenCalledWith('/task-workflow-stages', { name: 'Backlog' })
    expect(api.patch).toHaveBeenCalledWith('/task-workflow-stages/1', { name: 'Aberta' })
  })

  it('reordena e altera situacao', async () => {
    api.put.mockResolvedValueOnce({ data: { data: [] } })
    api.patch.mockResolvedValueOnce({ data: { data: { id: 2, is_active: false } } })

    await reorderTaskWorkflowStages([2, 1])
    await updateTaskWorkflowStageStatus(2, false)

    expect(api.put).toHaveBeenCalledWith('/task-workflow-stages/reorder', { stages: [2, 1] })
    expect(api.patch).toHaveBeenCalledWith('/task-workflow-stages/2/status', { is_active: false })
  })
})
