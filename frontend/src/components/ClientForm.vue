<script setup>
import { computed, reactive, watch } from 'vue'
import ErrorAlert from './ErrorAlert.vue'
import { documentMaxLength, formatDocument, formatPhone, onlyDigits } from '@/utils/documentUtils'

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

const emit = defineEmits(['submit'])

const form = reactive({
  company_name: '',
  document_type: 'CPF',
  document_number: '',
  phone: '',
  address: '',
  email: '',
  business_area: '',
  initial_project_summary: '',
})

const title = computed(() => (props.mode === 'create' ? 'Cadastrar cliente' : 'Editar cliente'))
const submitLabel = computed(() => (props.mode === 'create' ? 'Cadastrar' : 'Salvar alteracoes'))
const documentLabel = computed(() => (form.document_type === 'CNPJ' ? 'CNPJ' : 'CPF'))
const documentPlaceholder = computed(() => (form.document_type === 'CNPJ' ? '00.000.000/0000-00' : '000.000.000-00'))

watch(
  () => props.initialValue,
  (client) => {
    form.company_name = client?.company_name || ''
    form.document_type = client?.document_type || 'CPF'
    form.document_number = formatDocument(form.document_type, client?.document_number || '')
    form.phone = client?.phone || ''
    form.address = client?.address || ''
    form.email = client?.email || ''
    form.business_area = client?.business_area || ''
    form.initial_project_summary = client?.initial_project_summary || ''
  },
  { immediate: true },
)

watch(
  () => form.document_type,
  () => {
    form.document_number = formatDocument(form.document_type, form.document_number)
  },
)

function formatDocumentInput() {
  form.document_number = formatDocument(form.document_type, form.document_number)
}

function formatPhoneInput() {
  form.phone = formatPhone(form.phone)
}

function submit() {
  emit('submit', {
    company_name: form.company_name,
    document_type: form.document_type,
    document_number: onlyDigits(form.document_number),
    phone: form.phone,
    address: form.address,
    email: form.email,
    business_area: form.business_area,
    initial_project_summary: form.initial_project_summary,
  })
}
</script>

<template>
  <form class="panel entity-form" @submit.prevent="submit">
    <div class="entity-form-header">
      <div>
        <h2 class="fs-5 mb-1">{{ title }}</h2>
        <p class="text-muted-strong mb-0">Dados cadastrais e contato principal</p>
      </div>
    </div>
    <ErrorAlert :message="message" :errors="errors" />

    <div class="form-section">
      <div class="section-heading">Identificacao</div>
      <div class="row g-3">
      <div class="col-12">
        <label for="company_name" class="form-label">Nome / Razao Social</label>
        <input
          id="company_name"
          v-model.trim="form.company_name"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': errors.company_name }"
          maxlength="200"
          required
        />
        <div v-if="errors.company_name" class="invalid-feedback">{{ errors.company_name[0] }}</div>
      </div>

      <div class="col-12 col-md-4">
        <label for="document_type" class="form-label">Tipo de documento</label>
        <select
          id="document_type"
          v-model="form.document_type"
          class="form-select"
          :class="{ 'is-invalid': errors.document_type }"
          required
        >
          <option value="CPF">CPF</option>
          <option value="CNPJ">CNPJ</option>
        </select>
        <div v-if="errors.document_type" class="invalid-feedback">{{ errors.document_type[0] }}</div>
      </div>

      <div class="col-12 col-md-8">
        <label for="document_number" class="form-label">{{ documentLabel }}</label>
        <input
          id="document_number"
          v-model="form.document_number"
          type="text"
          inputmode="numeric"
          class="form-control"
          :class="{ 'is-invalid': errors.document_number }"
          :maxlength="documentMaxLength(form.document_type)"
          :placeholder="documentPlaceholder"
          required
          @input="formatDocumentInput"
        />
        <div v-if="errors.document_number" class="invalid-feedback">{{ errors.document_number[0] }}</div>
      </div>
      </div>
    </div>

    <div class="form-section">
      <div class="section-heading">Contato</div>
      <div class="row g-3">
      <div class="col-12 col-md-6">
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

      <div class="col-12 col-md-6">
        <label for="phone" class="form-label">Telefone</label>
        <input
          id="phone"
          v-model.trim="form.phone"
          type="tel"
          class="form-control"
          :class="{ 'is-invalid': errors.phone }"
          maxlength="30"
          @input="formatPhoneInput"
        />
        <div v-if="errors.phone" class="invalid-feedback">{{ errors.phone[0] }}</div>
      </div>

      <div class="col-12">
        <label for="address" class="form-label">Endereco</label>
        <textarea
          id="address"
          v-model.trim="form.address"
          class="form-control"
          :class="{ 'is-invalid': errors.address }"
          rows="2"
        ></textarea>
        <div v-if="errors.address" class="invalid-feedback">{{ errors.address[0] }}</div>
      </div>
      </div>
    </div>

    <div class="form-section">
      <div class="section-heading">Contexto comercial</div>
      <div class="row g-3">
      <div class="col-12">
        <label for="business_area" class="form-label">Ramo de atividade</label>
        <input
          id="business_area"
          v-model.trim="form.business_area"
          type="text"
          class="form-control"
          :class="{ 'is-invalid': errors.business_area }"
          maxlength="150"
        />
        <div v-if="errors.business_area" class="invalid-feedback">{{ errors.business_area[0] }}</div>
      </div>

      <div class="col-12">
        <label for="initial_project_summary" class="form-label">Resumo inicial do projeto</label>
        <textarea
          id="initial_project_summary"
          v-model.trim="form.initial_project_summary"
          class="form-control"
          :class="{ 'is-invalid': errors.initial_project_summary }"
          rows="4"
        ></textarea>
        <div v-if="errors.initial_project_summary" class="invalid-feedback">{{ errors.initial_project_summary[0] }}</div>
      </div>
      </div>
    </div>

    <div class="entity-form-actions">
      <RouterLink class="btn btn-outline-secondary" to="/clients">Cancelar</RouterLink>
      <button type="submit" class="btn btn-accent" :disabled="loading">
        <span v-if="loading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
        {{ submitLabel }}
      </button>
    </div>
  </form>
</template>
