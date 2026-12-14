<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ClientForm from '@/components/ClientForm.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { getClient, updateClient } from '@/services/clientService'

const route = useRoute()
const router = useRouter()

const client = ref(null)
const loading = ref(false)
const saving = ref(false)
const errors = ref({})
const message = ref('')

async function loadClient() {
  loading.value = true
  message.value = ''

  try {
    client.value = await getClient(route.params.id)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o cliente.')
  } finally {
    loading.value = false
  }
}

async function submit(payload) {
  saving.value = true
  errors.value = {}
  message.value = ''

  try {
    const updated = await updateClient(route.params.id, payload)
    router.push({ path: `/clients/${updated.id}`, query: { updated: '1' } })
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error)
  } finally {
    saving.value = false
  }
}

onMounted(loadClient)
</script>

<template>
  <PageHeader title="Editar cliente" subtitle="Atualize os dados funcionais do cliente" />

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando cliente" />
  </div>
  <ErrorAlert v-else-if="message && !client" :message="message" />
  <ClientForm
    v-else-if="client"
    mode="edit"
    :initial-value="client"
    :loading="saving"
    :errors="errors"
    :message="message"
    @submit="submit"
  />
</template>
