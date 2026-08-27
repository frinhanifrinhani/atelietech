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
  roles: {
    type: Array,
    default: () => [],
  },
  rolesLoading: {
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

const emit = defineEmits(['submit'])

const form = reactive({
  name: '',
  email: '',
  role_id: '',
})

const title = computed(() => (props.mode === 'create' ? 'Cadastrar usuario' : 'Editar usuario'))
const submitLabel = computed(() => (props.mode === 'create' ? 'Cadastrar' : 'Salvar alteracoes'))

watch(
  () => props.initialValue,
  (user) => {
    form.name = user?.name || ''
    form.email = user?.email || ''
    form.role_id = user?.role?.id || user?.role_id || ''
  },
  { immediate: true },
)

function submit() {
  const payload = {
    name: form.name,
    email: form.email,
    role_id: Number(form.role_id),
  }

  emit('submit', payload)
}
</script>

<template>
  <form class="panel p-4" @submit.prevent="submit">
    <h2 class="fs-5 mb-3">{{ title }}</h2>
    <ErrorAlert :message="message" :errors="errors" />

    <div class="row g-3">
      <div class="col-12">
        <label for="name" class="form-label">Nome</label>
        <input
          id="name"
          v-model.trim="form.name"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': errors.name }"
          maxlength="150"
          required
        />
        <div v-if="errors.name" class="invalid-feedback">{{ errors.name[0] }}</div>
      </div>

      <div class="col-12">
        <label for="email" class="form-label">E-mail</label>
        <input
          id="email"
          v-model.trim="form.email"
          type="email"
          class="form-control"
          :class="{ 'is-invalid': errors.email }"
          maxlength="255"
          required
        />
        <div v-if="errors.email" class="invalid-feedback">{{ errors.email[0] }}</div>
      </div>

      <div v-if="mode === 'create'" class="col-12">
        <div class="alert alert-info mb-0">
          Um link exclusivo de primeiro acesso sera enviado por e-mail.
        </div>
      </div>

      <div class="col-12">
        <label for="role_id" class="form-label">Perfil</label>
        <select
          id="role_id"
          v-model="form.role_id"
          class="form-control"
          :class="{ 'is-invalid': errors.role_id }"
          :disabled="rolesLoading"
          required
        >
          <option value="" disabled>{{ rolesLoading ? 'Carregando perfis...' : 'Selecione um perfil' }}</option>
          <option v-for="role in roles" :key="role.id" :value="role.id">
            {{ role.name }}
          </option>
        </select>
        <div v-if="errors.role_id" class="invalid-feedback">{{ errors.role_id[0] }}</div>
      </div>
    </div>

    <div class="d-flex justify-content-end gap-2 mt-4">
      <RouterLink class="btn btn-outline-secondary" to="/users">Cancelar</RouterLink>
      <button type="submit" class="btn btn-accent" :disabled="loading">
        <span v-if="loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ submitLabel }}
      </button>
    </div>
  </form>
</template>
