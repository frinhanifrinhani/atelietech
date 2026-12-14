<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ProjectForm from '@/components/ProjectForm.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { listClients } from '@/services/clientService'
import { getProject, updateProject } from '@/services/projectService'

const route = useRoute()
const router = useRouter()

const project = ref(null)
const clients = ref([])
const loading = ref(false)
const saving = ref(false)
const errors = ref({})
const message = ref('')

async function loadData() {
  loading.value = true
  message.value = ''

  try {
    const [projectResponse, clientResponse] = await Promise.all([
      getProject(route.params.id),
      listClients({ per_page: 50, status: 'ATIVO', sort: 'company_name', direction: 'asc' }),
    ])

    project.value = projectResponse
    clients.value = clientResponse.data || []

    if (project.value.client && !clients.value.some((client) => client.id === project.value.client.id)) {
      clients.value = [project.value.client, ...clients.value]
    }
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o projeto.')
  } finally {
    loading.value = false
  }
}

async function submit(payload) {
  saving.value = true
  errors.value = {}
  message.value = ''

  try {
    const updated = await updateProject(route.params.id, payload)
    router.push({ path: `/projects/${updated.id}`, query: { updated: '1' } })
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error)
  } finally {
    saving.value = false
  }
}

onMounted(loadData)
</script>

<template>
  <PageHeader title="Editar projeto" subtitle="Atualize cliente, nome e descricao do projeto" />

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando projeto" />
  </div>
  <ErrorAlert v-else-if="message && !project" :message="message" />
  <ProjectForm
    v-else-if="project"
    mode="edit"
    :clients="clients"
    :initial-value="project"
    :loading="saving"
    :errors="errors"
    :message="message"
    @submit="submit"
  />
</template>

