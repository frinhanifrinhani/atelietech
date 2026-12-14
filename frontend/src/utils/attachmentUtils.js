import { ALLOWED_ATTACHMENT_EXTENSIONS, MAX_ATTACHMENT_SIZE_BYTES } from '@/services/attachmentService'

export function validateAttachment(file) {
  if (!file) return 'Selecione um arquivo para enviar.'
  const extension = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : ''
  if (!ALLOWED_ATTACHMENT_EXTENSIONS.includes(extension)) return 'Tipo de arquivo nao permitido.'
  if (file.size > MAX_ATTACHMENT_SIZE_BYTES) return 'O arquivo deve ter no maximo 10 MB.'
  return ''
}

export function formatAttachmentSize(size) {
  if (size < 1024) return `${size} B`
  const unit = size >= 1024 * 1024 ? 'MB' : 'KB'
  const value = size / (unit === 'MB' ? 1024 * 1024 : 1024)
  return `${value.toLocaleString('pt-BR', { maximumFractionDigits: 1 })} ${unit}`
}
