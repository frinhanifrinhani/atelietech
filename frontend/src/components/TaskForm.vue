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
})

const emit = defineEmits(['submit', 'cancel'])

const form = reactive({
  title: '',
  description: '',
  responsible_user_id: '',
  collaborator_user_ids: [],
})

const title = computed(() => (props.mode === 'create' ? 'Nova tarefa' : 'Editar tarefa'))
const submitLabel = computed(() => (props.mode === 'create' ? 'Cadastrar' : 'Salvar alteracoes'))
const activeUsers = computed(() => props.users.filter((user) => user.is_active))
const collaboratorOptions = computed(() => activeUsers.value.filter((user) => user.id !== Number(form.responsible_user_id)))

watch(
  () => props.initialValue,
  (task) => {
    form.title = task?.title || ''
    form.description = task?.description || ''
    form.responsible_user_id = task?.responsible?.id || ''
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

function submit() {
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
    <div class="entity-form-header">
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
          <select id="task_responsible" v-model="form.responsible_user_id" class="form-select" :class="{ 'is-invalid': errors.responsible_user_id }">
            <option value="">Sem responsavel</option>
            <option v-for="user in activeUsers" :key="user.id" :value="user.id">{{ user.name }}</option>
          </select>
          <div v-if="errors.responsible_user_id" class="invalid-feedback">{{ errors.responsible_user_id[0] }}</div>
        </div>

        <div v-if="mode === 'create'" class="col-12 col-lg-6">
          <label for="task_collaborators" class="form-label">Colaboradores</label>
          <select id="task_collaborators" v-model="form.collaborator_user_ids" class="form-select" :class="{ 'is-invalid': errors.collaborator_user_ids }" multiple>
            <option v-for="user in collaboratorOptions" :key="user.id" :value="user.id">{{ user.name }}</option>
          </select>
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
