<script setup>
import { onMounted, ref } from 'vue'
import PageHeader from '@/components/PageHeader.vue'
import UserForm from '@/components/UserForm.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { listRoles } from '@/services/roleService'
import { createUser } from '@/services/userService'

const loading = ref(false)
const rolesLoading = ref(false)
const roles = ref([])
const errors = ref({})
const message = ref('')
const successMessage = ref('')
const formKey = ref(0)

async function loadRoles() {
  rolesLoading.value = true
  message.value = ''

  try {
    roles.value = await listRoles()
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar os perfis.')
  } finally {
    rolesLoading.value = false
  }
}

async function submit(payload) {
  loading.value = true
  errors.value = {}
  message.value = ''
  successMessage.value = ''

  try {
    const response = await createUser(payload)
    successMessage.value = response.message || 'Usuario cadastrado. O link de primeiro acesso foi enviado por e-mail.'
    formKey.value += 1
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error)
  } finally {
    loading.value = false
  }
}

onMounted(loadRoles)
</script>

<template>
  <PageHeader title="Novo usuario" subtitle="Cadastro de acesso ao Atelie Tech" />
  <div v-if="successMessage" class="alert alert-success" role="alert">
    {{ successMessage }}
  </div>
  <UserForm
    :key="formKey"
    mode="create"
    :loading="loading"
    :roles="roles"
    :roles-loading="rolesLoading"
    :errors="errors"
    :message="message"
    @submit="submit"
  />
</template>
