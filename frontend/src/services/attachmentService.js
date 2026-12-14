import { api } from './api'

export const MAX_ATTACHMENT_SIZE_BYTES = 10 * 1024 * 1024
export const ALLOWED_ATTACHMENT_EXTENSIONS = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'doc', 'docx', 'xls', 'xlsx', 'txt', 'csv', 'zip']

export async function listTaskAttachments(taskId) {
  const { data } = await api.get(`/tasks/${taskId}/attachments`)
  return data
}

export async function uploadTaskAttachment(taskId, file) {
  const formData = new FormData()
  formData.append('file', file)

  const { data } = await api.post(`/tasks/${taskId}/attachments`, formData)

  return data.data
}

export async function downloadAttachment(attachment) {
  const response = await api.get(`/attachments/${attachment.id}/download`, {
    responseType: 'blob',
  })

  const blob = new Blob([response.data], { type: response.headers?.['content-type'] || attachment.mime_type })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')

  link.href = url
  link.download = attachment.original_name
  document.body.appendChild(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(url)
}

export async function deleteAttachment(id) {
  await api.delete(`/attachments/${id}`)
}
