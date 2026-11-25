<script setup>
import { computed, onBeforeUnmount, ref } from 'vue'
import { extractValidationErrors } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import UserAvatar from '@/components/UserAvatar.vue'

const acceptedTypes = ['image/jpeg', 'image/png', 'image/webp']
const maxSourceSize = 20 * 1024 * 1024
const maxUploadSize = 1024 * 1024
const maxEdge = 480

const auth = useAuthStore()
const file = ref(null)
const input = ref(null)
const preview = ref('')
const saving = ref(false)
const preparing = ref(false)
let disposed = false
const error = ref('')
const saved = ref(false)
const image = computed(() => preview.value || auth.user?.avatar)

function clearPreview() {
  if (preview.value) URL.revokeObjectURL(preview.value)
  preview.value = ''
}

onBeforeUnmount(() => {
  disposed = true
  clearPreview()
})

async function prepareAvatar(source) {
  const bitmap = await createImageBitmap(source)
  try {
    if (source.size <= maxUploadSize && Math.max(bitmap.width, bitmap.height) <= maxEdge) return source

    const scale = Math.min(1, maxEdge / Math.max(bitmap.width, bitmap.height))
    const canvas = document.createElement('canvas')
    canvas.width = Math.max(1, Math.round(bitmap.width * scale))
    canvas.height = Math.max(1, Math.round(bitmap.height * scale))
    const context = canvas.getContext('2d')
    context.imageSmoothingQuality = 'high'
    context.drawImage(bitmap, 0, 0, canvas.width, canvas.height)

    const image = await new Promise((resolve) => canvas.toBlob(resolve, 'image/webp', 0.9))
    if (!image || image.size > maxUploadSize) throw new Error('Imagem acima do limite')

    const extension = image.type === 'image/webp' ? 'webp' : 'png'
    return new File([image], 'avatar.' + extension, { type: image.type })
  } finally {
    bitmap.close()
  }
}

async function selectFile(event) {
  clearPreview()
  file.value = null
  error.value = ''
  saved.value = false
  const selected = event.target.files[0]
  if (!selected) return

  if (!acceptedTypes.includes(selected.type) || selected.size > maxSourceSize) {
    error.value = 'Selecione uma imagem JPG, PNG ou WebP de até 20 MB.'
    event.target.value = ''
    return
  }

  preparing.value = true
  try {
    const prepared = await prepareAvatar(selected)
    if (disposed) return
    file.value = prepared
    preview.value = URL.createObjectURL(prepared)
  } catch {
    error.value = 'Não foi possível preparar esta imagem. Tente outro arquivo.'
    event.target.value = ''
  } finally {
    preparing.value = false
  }
}

async function submit() {
  if (!file.value || saving.value) return

  saving.value = true
  error.value = ''
  saved.value = false
  try {
    await auth.updateAvatar(file.value)
    file.value = null
    if (input.value) input.value.value = ''
    clearPreview()
    saved.value = true
  } catch (failure) {
    error.value = extractValidationErrors(failure).avatar?.[0] || 'Não foi possível salvar a foto. Tente novamente.'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <section class="panel p-4 mb-3">
    <h2 class="h5 mb-3">Foto de perfil</h2>
    <form @submit.prevent="submit">
      <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
        <UserAvatar :image="image" :name="auth.user?.name" class="profile-avatar-preview" />
        <div class="flex-grow-1">
          <label for="profile-avatar" class="form-label">Escolher foto</label>
          <input id="profile-avatar" ref="input" type="file" class="form-control"
            accept="image/jpeg,image/png,image/webp" aria-describedby="avatar-help"
            :disabled="saving || preparing" @change="selectFile" />
          <p id="avatar-help" class="form-text mb-0">JPG, PNG ou WebP de até 20 MB. A imagem é ajustada automaticamente.</p>
        </div>
      </div>
      <p v-if="preparing" role="status">Preparando imagem…</p>
      <p v-if="error" class="alert alert-danger" role="alert">{{ error }}</p>
      <p v-if="saved" class="alert alert-success" role="status">Foto de perfil atualizada.</p>
      <button class="btn btn-accent" type="submit" :disabled="!file || saving">
        {{ saving ? 'Salvando…' : 'Salvar foto' }}
      </button>
    </form>
  </section>
</template>

<style scoped>
.profile-avatar-preview {
  width: 4.5rem;
  height: 4.5rem;
}
</style>
