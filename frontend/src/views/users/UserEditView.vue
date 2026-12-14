<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import UserForm from '@/components/UserForm.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { listRoles } from '@/services/roleService'
import { getUser, updateUser } from '@/services/userService'

const route = useRoute()
const router = useRouter()

const user = ref(null)
const roles = ref([])
const loading = ref(false)
const rolesLoading = ref(false)
const saving = ref(false)
const errors = ref({})
const message = ref('')

async function loadRoles() {
  rolesLoading.value = true

  try {
    roles.value = await listRoles()
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar os perfis.')
  } finally {
    rolesLoading.value = false
  }
}

async function loadUser() {
  loading.value = true
  message.value = ''

  try {
    user.value = await getUser(route.params.id)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o usuario.')
  } finally {
    loading.value = false
  }
}

async function submit(payload) {
  saving.value = true
  errors.value = {}
  message.value = ''

  try {
    const updated = await updateUser(route.params.id, payload)
    router.push(`/users/${updated.id}`)
  } catch (error) {
    errors.value = extractValidationErrors(error)
    message.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error)
  } finally {
    saving.value = false
  }
}

onMounted(async () => {
  await Promise.all([loadUser(), loadRoles()])
})
</script>

<template>
  <PageHeader title="Editar usuario" subtitle="Atualize dados cadastrais e perfil" />

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando usuario" />
  </div>
  <ErrorAlert v-else-if="message && !user" :message="message" />
  <UserForm
    v-else-if="user"
    mode="edit"
    :initial-value="user"
    :loading="saving"
    :roles="roles"
    :roles-loading="rolesLoading"
    :errors="errors"
    :message="message"
    @submit="submit"
  />
</template>
