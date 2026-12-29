<script setup>
import { computed, reactive, ref } from 'vue'
import { api, extractErrorMessage } from '@/services/api'
import { formatDate } from '@/utils/dateUtils'
import vDialogFocus from '@/components/dialogFocus'

const props = defineProps({ projectId: { type: Number, required: true }, sprints: { type: Array, default: () => [] }, canCreate: Boolean, canUpdate: Boolean, canStart: Boolean, canFinish: Boolean })
const emit = defineEmits(['updated'])
const form = reactive({ description: '', starts_on: '', ends_on: '' })
const editingId = ref(null)
const showForm = ref(false)
const busy = ref(false)
const error = ref('')
const title = computed(() => editingId.value ? 'Editar sprint' : 'Nova sprint')
const nextSprintName = computed(() => {
  const numbers = props.sprints.map((sprint) => sprint.number).filter(Number.isInteger)
  return `Sprint-${Math.max(-1, ...numbers) + 1}`
})
const canManage = computed(() => props.canUpdate || props.canStart || props.canFinish)
const labels = { PLANEJAMENTO: 'Planejamento', INICIADA: 'Iniciada', FINALIZADA: 'Finalizada' }

function openForm(sprint = null) {
  editingId.value = sprint?.id || null
  Object.assign(form, { description: sprint?.description || '', starts_on: sprint?.starts_on || '', ends_on: sprint?.ends_on || '' })
  error.value = ''
  showForm.value = true
}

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
</script>

<template>
  <section class="panel mt-3" aria-label="Sprints">
    <details class="project-metadata">
      <summary>Sprints</summary>
      <div class="px-4 pb-4">
    <div class="d-flex justify-content-end gap-2 mb-3">
      <button v-if="canCreate" class="btn btn-sm btn-outline-primary" type="button" @click="openForm()">Nova sprint</button>
    </div>
    <div v-if="error && !showForm" class="alert alert-danger" role="alert">{{ error }}</div>
    <p v-if="!sprints.length" class="mb-0 text-muted">Nenhuma sprint cadastrada.</p>
    <div v-else class="table-responsive"><table class="table align-middle mb-0">
      <thead><tr><th>Sprint</th><th>Objetivo</th><th>Início</th><th>Fim</th><th>Status</th><th v-if="canManage">Ações</th></tr></thead>
      <tbody><tr v-for="sprint in sprints" :key="sprint.id">
        <td>{{ sprint.name }}</td><td>{{ sprint.description || '—' }}</td><td>{{ formatDate(sprint.starts_on, '—') }}</td><td>{{ formatDate(sprint.ends_on, '—') }}</td><td>{{ labels[sprint.status] || sprint.status }}</td>
        <td v-if="canManage" class="d-flex gap-2"><button v-if="canUpdate && sprint.status !== 'FINALIZADA'" class="btn btn-sm btn-outline-secondary" type="button" @click="openForm(sprint)">Editar</button><button v-if="canStart && sprint.status === 'PLANEJAMENTO'" class="btn btn-sm btn-outline-primary" type="button" :disabled="busy" @click="changeStatus(sprint, 'INICIADA')">Iniciar</button><button v-if="canFinish && sprint.status === 'INICIADA'" class="btn btn-sm btn-outline-primary" type="button" :disabled="busy" @click="changeStatus(sprint, 'FINALIZADA')">Finalizar</button></td>
      </tr></tbody>
    </table></div>
      </div>
    </details>
  </section>
  <Teleport to="body">
    <div v-if="showForm" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" :aria-label="title" v-dialog-focus="closeForm">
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
    <div v-if="showForm" class="modal-backdrop fade show"></div>
  </Teleport>
</template>
