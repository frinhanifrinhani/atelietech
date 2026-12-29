<script setup>
import { computed, reactive, ref, watch } from 'vue'
import ErrorAlert from './ErrorAlert.vue'
import { ALLOWED_ATTACHMENT_EXTENSIONS } from '@/services/attachmentService'
import { formatAttachmentSize, validateAttachment } from '@/utils/attachmentUtils'

const props = defineProps({
  sprints: { type: Array, default: () => [] },
  canCreateSprint: Boolean,
  sprintLoadFailed: Boolean,
  canUploadAttachments: { type: Boolean, default: false },
  initialValue: {
    type: Object,
    default: () => ({}),
  },
  users: {
    type: Array,
    default: () => [],
  },
  mode: {
    type: String,
    default: 'create',
    validator: (value) => ['create', 'edit'].includes(value),
  },
  loading: {
    type: Boolean,
    default: false,
  },
  errors: {
    type: Object,
    default: () => ({}),
  },
  message: {
    type: String,
    default: '',
  },
  showHeader: {
    type: Boolean,
    default: true,
  },
})

const emit = defineEmits(['submit', 'cancel', 'request-sprint', 'reload-sprints'])
const files = ref([])
const fileMessage = ref('')
const attachmentAccept = ALLOWED_ATTACHMENT_EXTENSIONS.map((extension) => `.${extension}`).join(',')

function selectFiles(event) {
  const errors = []
  for (const file of event.target.files || []) {
    const error = validateAttachment(file)
    if (error) errors.push(`${file.name}: ${error}`)
    else files.value.push(file)
  }
  fileMessage.value = errors.join(' ')
  event.target.value = ''
}

const form = reactive({
  sprint_id: '',
  title: '',
  description: '',
  responsible_user_id: '',
  collaborator_user_ids: [],
})
const autocomplete = reactive({
  responsible: '',
  collaborator: '',
})

const title = computed(() => (props.mode === 'create' ? 'Nova tarefa' : 'Editar tarefa'))
const submitLabel = computed(() => (props.mode === 'create' ? 'Criar tarefa' : 'Salvar alteracoes'))
const activeUsers = computed(() => props.users.filter((user) => user.is_active))
const responsiblePreview = computed(() => activeUsers.value.find((user) => user.id === Number(form.responsible_user_id)))
const collaboratorOptions = computed(() => activeUsers.value.filter((user) => (
  user.id !== Number(form.responsible_user_id)
    && !form.collaborator_user_ids.some((userId) => Number(userId) === user.id)
)))
const selectedCollaborators = computed(() => form.collaborator_user_ids
  .map((userId) => activeUsers.value.find((user) => user.id === Number(userId)))
  .filter(Boolean))

function userOptionLabel(user) {
  return user?.name || ''
}

function findUserByAutocomplete(value, options = activeUsers.value) {
  const normalized = value.trim().toLowerCase()
  return options.find((user) => [user.name, userOptionLabel(user)]
    .filter(Boolean)
    .some((label) => label.toLowerCase() === normalized))
}

function findUsersByAutocompleteList(value, options = activeUsers.value) {
  return value
    .split(',')
    .map((item) => findUserByAutocomplete(item, options))
    .filter(Boolean)
}

watch(
  () => props.initialValue,
  (task) => {
    form.title = task?.title || ''
    form.description = task?.description || ''
    form.responsible_user_id = task?.responsible?.id || ''
    form.collaborator_user_ids = (task?.collaborators || []).map((user) => user.id)
    autocomplete.responsible = ''
    autocomplete.collaborator = ''
  },
  { immediate: true },
)

watch(
  () => form.responsible_user_id,
  (responsibleId) => {
    const id = Number(responsibleId)
    form.collaborator_user_ids = form.collaborator_user_ids.filter((userId) => Number(userId) !== id)
  },
)

function selectResponsible() {
  if (!autocomplete.responsible.trim()) return

  const user = findUserByAutocomplete(autocomplete.responsible)
  form.responsible_user_id = user?.id || ''
  if (user) autocomplete.responsible = ''
}

function removeResponsible() {
  form.responsible_user_id = ''
  autocomplete.responsible = ''
}

function addCollaborator() {
  const selectedUsers = findUsersByAutocompleteList(autocomplete.collaborator, collaboratorOptions.value)
  if (!selectedUsers.length) return

  selectedUsers.forEach((user) => {
    if (!form.collaborator_user_ids.includes(user.id)) {
      form.collaborator_user_ids.push(user.id)
    }
  })
  autocomplete.collaborator = ''
}

function formatCollaboratorOnComma(event) {
  if (event.key !== ',') return

  event.preventDefault()
  addCollaborator()
}

function removeCollaborator(userId) {
  form.collaborator_user_ids = form.collaborator_user_ids.filter((id) => id !== userId)
}

function submit() {
  if (props.loading) return
  selectResponsible()
  if (autocomplete.collaborator.trim()) addCollaborator()

  const payload = {
    title: form.title,
    description: form.description,
  }

  if (props.mode === 'create') {
    payload.sprint_id = Number(form.sprint_id)
    payload.responsible_user_id = form.responsible_user_id ? Number(form.responsible_user_id) : null
    payload.collaborator_user_ids = form.collaborator_user_ids.map(Number)
  }

  emit('submit', payload, props.canUploadAttachments ? [...files.value] : [])
}
</script>

<template>
  <form class="panel entity-form task-form" @submit.prevent="submit">
    <div v-if="showHeader" class="entity-form-header">
      <div>
        <h2 class="fs-5 mb-1">{{ title }}</h2>
        <p class="text-muted-strong mb-0">A tarefa será vinculada ao projeto.</p>
      </div>
    </div>

    <ErrorAlert :message="message" :errors="errors" />
    <button v-if="sprintLoadFailed" type="button" class="btn btn-sm btn-outline-danger mb-3" @click="emit('reload-sprints')">Tentar carregar sprints novamente</button>

    <div class="form-section">
      <div class="section-heading">Dados da tarefa</div>
      <div class="row g-3">
        <div v-if="mode === 'create'" class="col-12">
          <label for="task_sprint" class="form-label">Sprint</label>
          <select id="task_sprint" v-model="form.sprint_id" class="form-select" required>
            <option value="" disabled>Selecione uma sprint</option>
            <option v-for="sprint in sprints.filter((item) => item.status !== 'FINALIZADA')" :key="sprint.id" :value="sprint.id">{{ sprint.name }}</option>
          </select>
          <div v-if="!sprintLoadFailed && !sprints.some((item) => ['PLANEJAMENTO', 'INICIADA'].includes(item.status))" class="form-text">É necessário cadastrar uma sprint em planejamento antes de criar tarefas. <button v-if="canCreateSprint" type="button" class="btn btn-link btn-sm p-0" @click="emit('request-sprint')">Criar sprint</button><span v-else> Solicite o cadastro a um responsável.</span></div>
          <div v-if="errors.sprint_id" class="invalid-feedback d-block">{{ errors.sprint_id[0] }}</div>
        </div>
        <div class="col-12">
          <label for="task_title" class="form-label">Titulo</label>
          <input id="task_title" v-model.trim="form.title" type="text" class="form-control" :class="{ 'is-invalid': errors.title }" maxlength="200" required />
          <div v-if="errors.title" class="invalid-feedback">{{ errors.title[0] }}</div>
        </div>

        <div class="col-12">
          <label for="task_description" class="form-label">Descricao</label>
          <textarea id="task_description" v-model="form.description" class="form-control" :class="{ 'is-invalid': errors.description }" rows="4"></textarea>
          <div v-if="errors.description" class="invalid-feedback">{{ errors.description[0] }}</div>
        </div>
      </div>
    </div>

    <div v-if="mode === 'create'" class="form-section">
      <div class="section-heading">Atribuicoes iniciais</div>
      <div class="task-assignment-panel task-assignment-panel--form">
        <div class="task-assignment-field">
          <label for="task_responsible" class="form-label">Responsavel</label>
          <div class="assignee-autocomplete" :class="{ 'is-invalid': errors.responsible_user_id }">
            <span v-if="responsiblePreview" class="rule-badge">
              {{ responsiblePreview.name }}
              <button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeResponsible">Remover</button>
            </span>
            <input
              id="task_responsible"
              v-model="autocomplete.responsible"
              type="text"
              list="task_responsible_options"
              placeholder="Digite para buscar"
              @input="selectResponsible"
              @change="selectResponsible"
              @blur="selectResponsible"
            />
          </div>
          <datalist id="task_responsible_options">
            <option v-for="user in activeUsers" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option>
          </datalist>
          <div v-if="errors.responsible_user_id" class="invalid-feedback d-block">{{ errors.responsible_user_id[0] }}</div>
        </div>

        <div class="task-assignment-field">
          <label for="task_collaborators" class="form-label">Colaborador</label>
          <div class="assignee-autocomplete" :class="{ 'is-invalid': errors.collaborator_user_ids }">
            <span v-for="user in selectedCollaborators" :key="user.id" class="rule-badge">
              {{ user.name }}
              <button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeCollaborator(user.id)">Remover</button>
            </span>
            <input
              id="task_collaborators"
              v-model="autocomplete.collaborator"
              type="text"
              list="task_collaborator_options"
              placeholder="Informe um ou mais colaboradores"
              @input="addCollaborator"
              @keydown="formatCollaboratorOnComma"
              @change="addCollaborator"
              @blur="addCollaborator"
              @keydown.enter.prevent="addCollaborator"
            />
          </div>
          <datalist id="task_collaborator_options">
            <option v-for="user in collaboratorOptions" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option>
          </datalist>
          <div v-if="errors.collaborator_user_ids" class="invalid-feedback d-block">{{ errors.collaborator_user_ids[0] }}</div>
        </div>

      </div>
    </div>

    <div v-if="mode === 'create' && canUploadAttachments" class="form-section">
      <label for="task_create_attachments" class="form-label">Anexos</label>
      <input id="task_create_attachments" type="file" multiple class="form-control" :accept="attachmentAccept" :disabled="loading" @change="selectFiles" />
      <ErrorAlert :message="fileMessage" />
      <ul v-if="files.length" class="list-unstyled attachment-list mt-3">
        <li v-for="(file, index) in files" :key="index" class="attachment-item">
          <div class="attachment-main"><div class="attachment-name">{{ file.name }}</div><small>{{ formatAttachmentSize(file.size) }}</small></div>
          <button type="button" class="btn btn-sm btn-outline-danger" :disabled="loading" :aria-label="`Remover ${file.name}`" @click="files.splice(index, 1)">Remover</button>
        </li>
      </ul>
    </div>

    <div class="entity-form-actions">
      <button type="button" class="btn btn-outline-secondary" :disabled="loading" @click="$emit('cancel')">Cancelar</button>
      <button type="submit" class="btn btn-accent" :disabled="loading">
        <span v-if="loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ submitLabel }}
      </button>
    </div>
  </form>
</template>
