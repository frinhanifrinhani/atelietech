<script setup>
import { computed, reactive, ref } from 'vue'
import { api, extractErrorMessage } from '@/services/api'
import { formatDate } from '@/utils/dateUtils'
import vDialogFocus from '@/components/dialogFocus'
import ConfirmModal from '@/components/ConfirmModal.vue'
import MovementHistory from '@/components/MovementHistory.vue'

const props = defineProps({ projectId: { type: Number, required: true }, sprints: { type: Array, default: () => [] }, canCreate: Boolean, canUpdate: Boolean, canStart: Boolean, canFinish: Boolean, canViewHistory: Boolean, canViewStatusHistory: Boolean })
const emit = defineEmits(['updated'])
const form = reactive({ description: '', starts_on: '', ends_on: '' })
const editingId = ref(null)
const showForm = ref(false)
const detailsElement = ref(null)
const busy = ref(false)
const error = ref('')
const pendingStart = ref(null)
const historySprintId = ref(null)
const historyItems = ref([])
const historyLoading = ref(false)
const historyError = ref('')
const title = computed(() => editingId.value ? 'Editar sprint' : 'Nova sprint')
const nextSprintName = computed(() => {
  const numbers = props.sprints.map((sprint) => sprint.number).filter(Number.isInteger)
  return `Sprint-${Math.max(-1, ...numbers) + 1}`
})
const today = () => {
  const date = new Date()
  return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`
}
const hasOverlap = computed(() => form.starts_on && form.ends_on && props.sprints.some((sprint) => (
  sprint.id !== editingId.value && sprint.status !== 'CANCELADA' && sprint.starts_on && sprint.ends_on
  && form.starts_on <= sprint.ends_on && form.ends_on >= sprint.starts_on
)))
const labels = { PLANEJAMENTO: 'Planejamento', INICIADA: 'Iniciada', FINALIZADA: 'Finalizada', CANCELADA: 'Cancelada' }
function sprintName(id) { return props.sprints.find((sprint) => sprint.id === Number(id))?.name || 'Não informada' }

async function toggleHistory(sprint) {
  if (historySprintId.value === sprint.id) { historySprintId.value = null; return }
  historySprintId.value = sprint.id
  historyItems.value = []
  historyError.value = ''
  historyLoading.value = true
  try {
    const { data } = await api.get(`/projects/${props.projectId}/sprints/${sprint.id}/history`)
    if (historySprintId.value === sprint.id) historyItems.value = data.data
  } catch (failure) {
    if (historySprintId.value === sprint.id) historyError.value = extractErrorMessage(failure, 'Não foi possível carregar o histórico.')
  } finally {
    if (historySprintId.value === sprint.id) historyLoading.value = false
  }
}

function openForm(sprint = null) {
  editingId.value = sprint?.id || null
  Object.assign(form, { description: sprint?.description || '', starts_on: sprint?.starts_on || '', ends_on: sprint?.ends_on || '' })
  error.value = ''
  showForm.value = true
}

function openCreate() {
  if (!props.canCreate) return
  if (detailsElement.value) detailsElement.value.open = true
  openForm()
}

defineExpose({ openCreate })

function closeForm() {
  if (busy.value) return
  showForm.value = false
  error.value = ''
}

async function save() {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    const url = `/projects/${props.projectId}/sprints`
    if (editingId.value) await api.patch(`${url}/${editingId.value}`, form)
    else await api.post(url, form)
    showForm.value = false
    emit('updated')
  } catch (failure) { error.value = extractErrorMessage(failure, 'Não foi possível salvar a sprint.') }
  finally { busy.value = false }
}

async function changeStatus(sprint, status) {
  if (busy.value) return
  busy.value = true
  error.value = ''
  try {
    await api.patch(`/projects/${props.projectId}/sprints/${sprint.id}/status`, { status })
    emit('updated')
  } catch (failure) { error.value = extractErrorMessage(failure, 'Não foi possível atualizar a sprint.') }
  finally { busy.value = false }
}

function requestStart(sprint) {
  if (sprint.starts_on && sprint.starts_on > today()) pendingStart.value = sprint
  else changeStatus(sprint, 'INICIADA')
}

async function confirmStart() {
  if (!pendingStart.value) return
  await changeStatus(pendingStart.value, 'INICIADA')
  pendingStart.value = null
}
</script>

<template>
  <section class="panel mt-3" aria-label="Sprints">
    <details ref="detailsElement" class="project-metadata">
      <summary>Sprints</summary>
      <div class="px-4 pb-4">
    <div class="d-flex justify-content-end gap-2 mb-3">
      <button v-if="canCreate" class="btn btn-sm btn-outline-primary" type="button" @click="openForm()">Nova sprint</button>
    </div>
    <div v-if="error && !showForm" class="alert alert-danger" role="alert">{{ error }}</div>
    <p v-if="!sprints.length" class="mb-0 text-muted">Nenhuma sprint cadastrada.</p>
    <div v-else class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Sprint</th><th>Objetivo</th><th>Início previsto</th><th>Fim previsto</th><th>Início real</th><th>Fim real</th><th>Status</th><th>Ações</th></tr></thead>
      <tbody><template v-for="sprint in sprints" :key="sprint.id"><tr>
        <td>{{ sprint.name }}<MovementHistory v-if="canViewStatusHistory" :url="`/projects/${projectId}/sprints/${sprint.id}/movements`" /></td><td>{{ sprint.description || '—' }}</td><td>{{ formatDate(sprint.starts_on, '—') }}</td><td>{{ formatDate(sprint.ends_on, '—') }}</td><td>{{ formatDate(sprint.actual_started_at, '—') }}</td><td>{{ formatDate(sprint.actual_finished_at, '—') }}</td><td>{{ labels[sprint.status] || sprint.status }}<span v-if="sprint.status === 'INICIADA' && sprint.ends_on && sprint.ends_on < today()" class="text-warning-emphasis"> (prazo encerrado)</span></td>
        <td class="d-flex gap-2"><button v-if="canUpdate && ['PLANEJAMENTO', 'INICIADA'].includes(sprint.status)" class="btn btn-sm btn-outline-secondary" type="button" @click="openForm(sprint)">Editar</button><button v-if="canStart && sprint.status === 'PLANEJAMENTO'" class="btn btn-sm btn-outline-primary" type="button" :disabled="busy" @click="requestStart(sprint)">Iniciar</button><button v-if="canFinish && sprint.status === 'INICIADA'" class="btn btn-sm btn-outline-primary" type="button" :disabled="busy" @click="changeStatus(sprint, 'FINALIZADA')">Finalizar</button><button v-if="canViewHistory && ['FINALIZADA', 'CANCELADA'].includes(sprint.status)" class="btn btn-sm btn-outline-secondary" type="button" :aria-expanded="historySprintId === sprint.id" @click="toggleHistory(sprint)">Histórico</button></td>
      </tr><tr v-if="historySprintId === sprint.id"><td colspan="8"><div v-if="historyLoading" role="status">Carregando histórico…</div><div v-else-if="historyError" role="alert">{{ historyError }}</div><div v-else-if="!historyItems.length">Nenhuma tarefa registrada no encerramento.</div><div v-else><p class="small text-muted">Tarefas registradas no encerramento. Registros legados representam os dados disponíveis no momento da migração.</p><ul class="mb-0"><li v-for="item in historyItems" :key="item.task_id">{{ item.task_code }} — {{ item.title }} ({{ item.status }})<span v-if="item.source === 'LEGADO'"> — registro legado</span><ul v-if="item.changes?.length"><li v-for="(change, index) in item.changes" :key="index">{{ formatDate(change.occurred_at, '—') }} — {{ change.user_name || 'Sistema' }}: <span v-if="change.fields.sprint_id">sprint {{ sprintName(change.fields.sprint_id.before) }} → {{ sprintName(change.fields.sprint_id.after) }}. </span><span v-if="change.fields.title">título alterado para “{{ change.fields.title.after }}”. </span><span v-if="change.fields.description">descrição alterada.</span></li></ul></li></ul></div></td></tr></template></tbody>
    </table></div>
      </div>
    </details>
  </section>
  <Teleport to="body">
    <div v-if="showForm" class="modal fade show d-block" style="z-index: 1060" tabindex="-1" role="dialog" aria-modal="true" :aria-label="title" v-dialog-focus="closeForm">
      <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <h2 class="modal-title fs-5">{{ title }}</h2>
            <button type="button" class="btn-close" aria-label="Fechar" :disabled="busy" @click="closeForm"></button>
          </div>
          <form @submit.prevent="save">
            <div class="modal-body">
              <div v-if="error" class="alert alert-danger" role="alert">{{ error }}</div>
              <div class="row g-3">
                <div v-if="!editingId" class="col-12"><label class="form-label" for="sprint-name">Nome da sprint</label><input id="sprint-name" :value="nextSprintName" class="form-control" type="text" disabled aria-describedby="sprint-name-help" /><div id="sprint-name-help" class="form-text">O número é confirmado automaticamente ao salvar.</div></div>
                <div class="col-12"><label class="form-label" for="sprint-description">Objetivo</label><textarea id="sprint-description" v-model="form.description" class="form-control" rows="5"></textarea></div>
                <div class="col-md-6"><label class="form-label" for="sprint-start">Início</label><input id="sprint-start" v-model="form.starts_on" class="form-control" type="date" required /></div>
                <div class="col-md-6"><label class="form-label" for="sprint-end">Fim</label><input id="sprint-end" v-model="form.ends_on" class="form-control" type="date" :min="form.starts_on" required /></div>
                <div v-if="hasOverlap" class="col-12"><div class="alert alert-warning mb-0" role="status">O período se sobrepõe ao de outra sprint deste projeto.</div></div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-outline-secondary" :disabled="busy" @click="closeForm">Cancelar</button>
              <button type="submit" class="btn btn-primary" :disabled="busy">Salvar</button>
            </div>
          </form>
        </div>
      </div>
    </div>
    <div v-if="showForm" class="modal-backdrop fade show" style="z-index: 1059"></div>
  </Teleport>
  <ConfirmModal :show="Boolean(pendingStart)" title="Iniciar sprint antes do previsto" message="A data de início prevista ainda não chegou. Deseja iniciar a sprint agora?" :busy="busy" @cancel="pendingStart = null" @confirm="confirmStart" />
</template>
