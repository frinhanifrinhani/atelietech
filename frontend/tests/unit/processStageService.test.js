import { beforeEach, describe, expect, it, vi } from 'vitest'
import {
  createProcessStage,
  listProcessStages,
  reorderProcessStages,
  updateProcessStage,
  updateProcessStageStatus,
} from '@/services/processStageService'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({
  api: {
    get: vi.fn(),
    post: vi.fn(),
    patch: vi.fn(),
    put: vi.fn(),
  },
}))

describe('processStageService', () => {
  beforeEach(() => {
    vi.clearAllMocks()
  })

  it('lista etapas com filtros', async () => {
    api.get.mockResolvedValueOnce({ data: { data: [] } })

    await listProcessStages({ is_active: true })

    expect(api.get).toHaveBeenCalledWith('/process-stages', { params: { is_active: true } })
  })

  it('cria e atualiza etapa', async () => {
    api.post.mockResolvedValueOnce({ data: { data: { id: 1 } } })
    api.patch.mockResolvedValueOnce({ data: { data: { id: 1 } } })

    await createProcessStage({ name: 'Homologação' })
    await updateProcessStage(1, { name: 'Validação' })

    expect(api.post).toHaveBeenCalledWith('/process-stages', { name: 'Homologação' })
    expect(api.patch).toHaveBeenCalledWith('/process-stages/1', { name: 'Validação' })
  })

  it('reordena e altera situacao', async () => {
    api.put.mockResolvedValueOnce({ data: { data: [] } })
    api.patch.mockResolvedValueOnce({ data: { data: { id: 2, is_active: false } } })

    await reorderProcessStages([2, 1])
    await updateProcessStageStatus(2, false)

    expect(api.put).toHaveBeenCalledWith('/process-stages/reorder', { stages: [2, 1] })
    expect(api.patch).toHaveBeenCalledWith('/process-stages/2/status', { is_active: false })
  })
})
