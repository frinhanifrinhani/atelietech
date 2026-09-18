<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ProjectForm from '@/components/ProjectForm.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { listClients } from '@/services/clientService'
import { createProject } from '@/services/projectService'

const route = useRoute()
const router = useRouter()

const clients = ref([])
const loadingClients = ref(false)
const saving = ref(false)
const errors = ref({})
const message = ref('')
const initialValue = ref({})

async function loadClients() {
  loadingClients.value = true
  message.value = ''

  try {
    const response = await listClients({
      per_page: 50,
      status: 'ATIVO',
      sort: 'company_name',
      direction: 'asc',
    })
    clients.value = response.data || []
    initialValue.value = {
      client_id: route.query.client_id ? Number(route.query.client_id) : '',
    }
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar clientes.')
  } finally {
    loadingClients.value = false
  }
}

async function submit(payload) {
  saving.value = true
  errors.value = {}
  message.value = ''

  try {
    const response = await createProject(payload)
    router.push({ path: `/projects/${response.data.id}`, query: { created: '1' } })
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error)
  } finally {
    saving.value = false
  }
}

onMounted(loadClients)
</script>

<template>
  <PageHeader title="Novo projeto" subtitle="Cadastro de projeto vinculado a um cliente" />

  <div v-if="loadingClients" class="panel p-4">
    <LoadingSpinner label="Carregando clientes" />
  </div>
  <ErrorAlert v-else-if="message && !clients.length" :message="message" />
  <ProjectForm
    v-else
    mode="create"
    :clients="clients"
    :initial-value="initialValue"
    :loading="saving"
    :errors="errors"
    :message="message"
    @submit="submit"
  />
</template>

