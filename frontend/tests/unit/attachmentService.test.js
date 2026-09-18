import { beforeEach, describe, expect, it, vi } from 'vitest'
import { api } from '@/services/api'
import {
  deleteAttachment,
  downloadAttachment,
  listTaskAttachments,
  uploadTaskAttachment,
} from '@/services/attachmentService'

vi.mock('@/services/api', () => ({
  api: {
    delete: vi.fn(),
    get: vi.fn(),
    post: vi.fn(),
  },
}))

describe('attachmentService', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    global.URL.createObjectURL = vi.fn(() => 'blob:attachment')
    global.URL.revokeObjectURL = vi.fn()
    document.body.innerHTML = ''
  })

  it('lista anexos da tarefa', async () => {
    api.get.mockResolvedValue({ data: { data: [{ id: 1 }] } })

    await expect(listTaskAttachments(10)).resolves.toEqual({ data: [{ id: 1 }] })
    expect(api.get).toHaveBeenCalledWith('/tasks/10/attachments')
  })

  it('envia arquivo usando FormData', async () => {
    const file = new File(['conteudo'], 'requisitos.pdf', { type: 'application/pdf' })
    api.post.mockResolvedValue({ data: { data: { id: 2 } } })

    await expect(uploadTaskAttachment(10, file)).resolves.toEqual({ id: 2 })
    expect(api.post).toHaveBeenCalledWith('/tasks/10/attachments', expect.any(FormData))
  })

  it('baixa anexo autenticado como blob usando nome original', async () => {
    const click = vi.spyOn(HTMLAnchorElement.prototype, 'click').mockImplementation(() => {})
    api.get.mockResolvedValue({ data: 'conteudo', headers: { 'content-type': 'application/pdf' } })

    await downloadAttachment({ id: 3, original_name: 'requisitos.pdf', mime_type: 'application/pdf' })

    expect(api.get).toHaveBeenCalledWith('/attachments/3/download', { responseType: 'blob' })
    expect(global.URL.createObjectURL).toHaveBeenCalled()
    expect(click).toHaveBeenCalled()
    expect(global.URL.revokeObjectURL).toHaveBeenCalledWith('blob:attachment')
    click.mockRestore()
  })

  it('exclui anexo', async () => {
    api.delete.mockResolvedValue({})

    await deleteAttachment(4)
    expect(api.delete).toHaveBeenCalledWith('/attachments/4')
  })
})
