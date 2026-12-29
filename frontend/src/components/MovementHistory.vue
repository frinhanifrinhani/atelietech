<script setup>
import { ref, watch } from 'vue'
import { api, extractErrorMessage } from '@/services/api'

const props = defineProps({ url: { type: String, required: true } })
const entries = ref([])
const loading = ref(false)
const error = ref('')
let requestId = 0
watch(() => props.url, () => { entries.value = []; error.value = ''; requestId++ })
async function load(event) {
  if (!event.target.open) return
  const id = ++requestId
  loading.value = true
  error.value = ''
  try { const response = await api.get(props.url); if (id === requestId) entries.value = response.data.data }
  catch (failure) { if (id === requestId) error.value = extractErrorMessage(failure, 'Não foi possível carregar o histórico.') }
  finally { if (id === requestId) loading.value = false }
}
function date(value) { return value ? new Date(value).toLocaleString('pt-BR') : 'Data não informada' }
function label(value) {
  const names = { PLANEJAMENTO: 'Planejamento', INICIADA: 'Iniciada', FINALIZADA: 'Finalizada', CANCELADA: 'Cancelada' }
  return names[value] || value || '—'
}
</script>

<template>
  <details class="project-metadata mt-3" @toggle="load">
    <summary>Histórico de movimentação e status</summary>
    <div class="p-3">
      <p v-if="loading" role="status">Carregando histórico…</p>
      <p v-else-if="error" role="alert">{{ error }}</p>
      <p v-else-if="!entries.length">Nenhuma movimentação registrada.</p>
      <ol v-else reversed class="mb-0">
        <li v-for="entry in entries" :key="entry.id" class="mb-2">
          <strong>{{ date(entry.occurred_at) }}</strong> — {{ entry.user || 'Sistema' }}
          <ul><li v-for="change in entry.changes" :key="change.field">{{ change.field }}: {{ label(change.before) }} → {{ label(change.after) }}</li></ul>
          <span v-if="entry.justification">Justificativa: {{ entry.justification }}</span>
        </li>
      </ol>
      <p class="small text-muted mt-2 mb-0">São exibidos os registros de auditoria disponíveis. Alterações anteriores sem registro não podem ser recuperadas.</p>
    </div>
  </details>
</template>
