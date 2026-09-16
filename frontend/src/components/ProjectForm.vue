<script setup>
import { computed, reactive, watch } from 'vue'
import ErrorAlert from './ErrorAlert.vue'

const props = defineProps({
  clients: {
    type: Array,
    default: () => [],
  },
  initialValue: {
    type: Object,
    default: () => ({}),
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
  cancelTo: {
    type: [String, Object],
    default: '/projects',
  },
  showHeader: {
    type: Boolean,
    default: true,
  },
})

const emit = defineEmits(['submit', 'cancel'])

const form = reactive({
  client_id: '',
  name: '',
  description: '',
})

const title = computed(() => (props.mode === 'create' ? 'Cadastrar projeto' : 'Editar projeto'))
const submitLabel = computed(() => (props.mode === 'create' ? 'Cadastrar' : 'Salvar alteracoes'))

watch(
  () => props.initialValue,
  (project) => {
    form.client_id = project?.client_id || project?.client?.id || ''
    form.name = project?.name || ''
    form.description = project?.description || ''
  },
  { immediate: true },
)

function submit() {
  emit('submit', {
    client_id: Number(form.client_id),
    name: form.name,
    description: form.description,
  })
}
</script>

<template>
  <form class="panel entity-form" @submit.prevent="submit">
    <div v-if="showHeader" class="entity-form-header">
      <div>
        <h2 class="fs-5 mb-1">{{ title }}</h2>
        <p class="text-muted-strong mb-0">Vinculo com cliente e dados principais do projeto</p>
      </div>
    </div>
    <ErrorAlert :message="message" :errors="errors" />

    <div class="form-section">
      <div class="section-heading">Identificacao</div>
      <div class="row g-3">
        <div class="col-12 col-lg-5">
          <label for="project_client_id" class="form-label">Cliente</label>
          <select
            id="project_client_id"
            v-model="form.client_id"
            class="form-select"
            :class="{ 'is-invalid': errors.client_id }"
            required
          >
            <option value="" disabled>Selecione um cliente</option>
            <option v-for="client in clients" :key="client.id" :value="client.id">
              {{ client.company_name }}
            </option>
          </select>
          <div v-if="errors.client_id" class="invalid-feedback">{{ errors.client_id[0] }}</div>
        </div>

        <div class="col-12 col-lg-7">
          <label for="project_name" class="form-label">Nome do projeto</label>
          <input
            id="project_name"
            v-model.trim="form.name"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': errors.name }"
            maxlength="200"
            required
          />
          <div v-if="errors.name" class="invalid-feedback">{{ errors.name[0] }}</div>
        </div>
      </div>
    </div>

    <div class="form-section">
      <div class="section-heading">Contexto</div>
      <div class="row g-3">
        <div class="col-12">
          <label for="project_description" class="form-label">Descricao</label>
          <textarea
            id="project_description"
            v-model.trim="form.description"
            class="form-control"
            :class="{ 'is-invalid': errors.description }"
            rows="5"
          ></textarea>
          <div v-if="errors.description" class="invalid-feedback">{{ errors.description[0] }}</div>
        </div>
      </div>
    </div>

    <div class="entity-form-actions">
      <RouterLink v-if="cancelTo" class="btn btn-outline-secondary" :to="cancelTo">Cancelar</RouterLink>
      <button v-else type="button" class="btn btn-outline-secondary" @click="emit('cancel')">Cancelar</button>
      <button type="submit" class="btn btn-accent" :disabled="loading">
        <span v-if="loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ submitLabel }}
      </button>
    </div>
  </form>
</template>
