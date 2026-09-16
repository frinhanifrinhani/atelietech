<script setup>
import { computed, reactive, watch } from 'vue'
import ErrorAlert from './ErrorAlert.vue'

const props = defineProps({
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

const emit = defineEmits(['submit', 'cancel'])

const form = reactive({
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
const submitLabel = computed(() => (props.mode === 'create' ? 'Cadastrar' : 'Salvar alteracoes'))
const activeUsers = computed(() => props.users.filter((user) => user.is_active))
const collaboratorOptions = computed(() => activeUsers.value.filter((user) => user.id !== Number(form.responsible_user_id)))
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
    autocomplete.responsible = userOptionLabel(task?.responsible)
    autocomplete.collaborator = ''
    form.collaborator_user_ids = (task?.collaborators || []).map((user) => user.id)
  },
  { immediate: true },
)

watch(
  () => form.responsible_user_id,
  (responsibleId) => {
    const id = Number(responsibleId)
    form.collaborator_user_ids = form.collaborator_user_ids.filter((userId) => userId !== id)
  },
)

function selectResponsible() {
  if (!autocomplete.responsible.trim()) {
    form.responsible_user_id = ''
    return
  }

  const user = findUserByAutocomplete(autocomplete.responsible)
  form.responsible_user_id = user?.id || ''
  if (user) autocomplete.responsible = userOptionLabel(user)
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
  selectResponsible()
  if (autocomplete.collaborator.trim()) addCollaborator()

  const payload = {
    title: form.title,
    description: form.description,
  }

  if (props.mode === 'create') {
    payload.responsible_user_id = form.responsible_user_id ? Number(form.responsible_user_id) : null
    payload.collaborator_user_ids = form.collaborator_user_ids.map(Number)
  }

  emit('submit', payload)
}
</script>

<template>
  <form class="panel entity-form task-form" @submit.prevent="submit">
    <div v-if="showHeader" class="entity-form-header">
      <div>
        <h2 class="fs-5 mb-1">{{ title }}</h2>
        <p class="text-muted-strong mb-0">A tarefa sera vinculada a iteracao e etapa atuais do projeto</p>
      </div>
    </div>

    <ErrorAlert :message="message" :errors="errors" />

    <div class="form-section">
      <div class="section-heading">Dados da tarefa</div>
      <div class="row g-3">
        <div class="col-12">
          <label for="task_title" class="form-label">Titulo</label>
          <input id="task_title" v-model.trim="form.title" type="text" class="form-control" :class="{ 'is-invalid': errors.title }" maxlength="200" required />
          <div v-if="errors.title" class="invalid-feedback">{{ errors.title[0] }}</div>
        </div>

        <div class="col-12">
          <label for="task_description" class="form-label">Descricao</label>
          <textarea id="task_description" v-model.trim="form.description" class="form-control" :class="{ 'is-invalid': errors.description }" rows="4"></textarea>
          <div v-if="errors.description" class="invalid-feedback">{{ errors.description[0] }}</div>
        </div>

        <div v-if="mode === 'create'" class="col-12 col-lg-6">
          <label for="task_responsible" class="form-label">Responsavel</label>
          <input
            id="task_responsible"
            v-model="autocomplete.responsible"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': errors.responsible_user_id }"
            list="task_responsible_options"
            placeholder="Buscar responsavel..."
            @input="selectResponsible"
            @change="selectResponsible"
            @blur="selectResponsible"
          />
          <datalist id="task_responsible_options">
            <option v-for="user in activeUsers" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option>
          </datalist>
          <div v-if="errors.responsible_user_id" class="invalid-feedback">{{ errors.responsible_user_id[0] }}</div>
        </div>

        <div v-if="mode === 'create'" class="col-12 col-lg-6">
          <label for="task_collaborators" class="form-label">Colaboradores</label>
          <div class="input-group">
            <input
              id="task_collaborators"
              v-model="autocomplete.collaborator"
              type="text"
              class="form-control"
              :class="{ 'is-invalid': errors.collaborator_user_ids }"
              list="task_collaborator_options"
              placeholder="Informe um ou mais colaboradores"
              @input="addCollaborator"
              @keydown="formatCollaboratorOnComma"
              @keydown.enter.prevent="addCollaborator"
            />
            <button type="button" class="btn btn-outline-primary" @click="addCollaborator">Adicionar colaborador(es)</button>
          </div>
          <datalist id="task_collaborator_options">
            <option v-for="user in collaboratorOptions" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option>
          </datalist>
          <div v-if="selectedCollaborators.length" class="d-flex flex-wrap gap-2 mt-2">
            <span v-for="user in selectedCollaborators" :key="user.id" class="rule-badge">
              {{ user.name }}
              <button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeCollaborator(user.id)">Remover</button>
            </span>
          </div>
          <div v-if="errors.collaborator_user_ids" class="invalid-feedback">{{ errors.collaborator_user_ids[0] }}</div>
        </div>
      </div>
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
