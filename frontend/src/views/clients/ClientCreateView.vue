<script setup>
import { ref } from 'vue'
import { useRouter } from 'vue-router'
import ClientForm from '@/components/ClientForm.vue'
import PageHeader from '@/components/PageHeader.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { createClient } from '@/services/clientService'

const router = useRouter()

const loading = ref(false)
const errors = ref({})
const message = ref('')

async function submit(payload) {
  loading.value = true
  errors.value = {}
  message.value = ''

  try {
    const response = await createClient(payload)
    router.push({ path: `/clients/${response.data.id}`, query: { created: '1' } })
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <PageHeader title="Novo cliente" subtitle="Cadastro de cliente atendido pelo Atelie Tech" />
  <ClientForm
    mode="create"
    :loading="loading"
    :errors="errors"
    :message="message"
    @submit="submit"
  />
</template>
