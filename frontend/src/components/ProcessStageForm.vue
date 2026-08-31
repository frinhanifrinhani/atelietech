<script setup>
import { computed, reactive, watch } from 'vue'
import ErrorAlert from './ErrorAlert.vue'

const props = defineProps({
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
})

const emit = defineEmits(['submit', 'cancel'])

const form = reactive({
  name: '',
  description: '',
  require_completed_tasks: false,
})

const title = computed(() => (props.mode === 'create' ? 'Nova etapa' : 'Editar etapa'))
const submitLabel = computed(() => (props.mode === 'create' ? 'Cadastrar' : 'Salvar alteracoes'))

watch(
  () => props.initialValue,
  (stage) => {
    form.name = stage?.name || ''
    form.description = stage?.description || ''
    form.require_completed_tasks = Boolean(stage?.require_completed_tasks)
  },
  { immediate: true },
)

function submit() {
  emit('submit', {
    name: form.name,
    description: form.description,
    require_completed_tasks: form.require_completed_tasks,
  })
}
</script>

<template>
  <form class="panel entity-form process-stage-form" @submit.prevent="submit">
    <div class="entity-form-header">
      <div>
        <h2 class="fs-5 mb-1">{{ title }}</h2>
        <p class="text-muted-strong mb-0">Configure uma fase macro do processo</p>
      </div>
    </div>

    <ErrorAlert :message="message" :errors="errors" />

    <div class="form-section">
      <div class="section-heading">Dados da etapa</div>
      <div class="row g-3">
        <div class="col-12">
          <label for="process_stage_name" class="form-label">Nome</label>
          <input
            id="process_stage_name"
            v-model.trim="form.name"
            type="text"
            class="form-control"
            :class="{ 'is-invalid': errors.name }"
            maxlength="120"
            required
          />
          <div v-if="errors.name" class="invalid-feedback">{{ errors.name[0] }}</div>
        </div>

        <div class="col-12">
          <label for="process_stage_description" class="form-label">Descricao</label>
          <textarea
            id="process_stage_description"
            v-model.trim="form.description"
            class="form-control"
            :class="{ 'is-invalid': errors.description }"
            rows="4"
          ></textarea>
          <div v-if="errors.description" class="invalid-feedback">{{ errors.description[0] }}</div>
        </div>

        <div class="col-12">
          <div class="form-check form-switch process-rule-switch">
            <input
              id="process_stage_require_completed_tasks"
              v-model="form.require_completed_tasks"
              class="form-check-input"
              type="checkbox"
              role="switch"
            />
            <label class="form-check-label" for="process_stage_require_completed_tasks">
              Exigir conclusao das tarefas para avancar
            </label>
          </div>
          <div class="small text-muted-strong mt-1">
            Quando habilitado, o ciclo nao podera sair desta etapa enquanto houver tarefas pendentes.
          </div>
        </div>
      </div>
    </div>

    <div class="entity-form-actions">
      <button type="button" class="btn btn-outline-secondary" :disabled="loading" @click="$emit('cancel')">
        Cancelar
      </button>
      <button type="submit" class="btn btn-accent" :disabled="loading">
        <span v-if="loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ submitLabel }}
      </button>
    </div>
  </form>
</template>
