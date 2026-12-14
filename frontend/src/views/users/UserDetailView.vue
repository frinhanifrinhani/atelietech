<script setup>
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { getUser } from '@/services/userService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'

const auth = useAuthStore()
const route = useRoute()

const user = ref(null)
const loading = ref(false)
const message = ref('')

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

onMounted(loadUser)
</script>

<template>
  <PageHeader title="Detalhes do usuario" subtitle="Informacoes retornadas pela API">
    <template #actions>
      <RouterLink v-if="user && auth.hasPermission('users.update')" class="btn btn-outline-primary" :to="`/users/${user.id}/edit`">
        Editar
      </RouterLink>
    </template>
  </PageHeader>

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando usuario" />
  </div>

  <ErrorAlert v-else-if="message" :message="message" />

  <section v-else-if="user" class="panel p-4">
    <div class="row g-4">
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Nome</div>
        <div class="fw-semibold">{{ user.name }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">E-mail</div>
        <div class="fw-semibold">{{ user.email }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Perfil</div>
        <div class="fw-semibold">{{ user.role?.name || 'Nao informado' }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Situacao</div>
        <StatusBadge :active="user.is_active" :pending="user.must_change_password" />
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Criado em</div>
        <div>{{ formatDate(user.created_at) }}</div>
      </div>
      <div class="col-12 col-lg-6">
        <div class="text-muted-strong small mb-1">Atualizado em</div>
        <div>{{ formatDate(user.updated_at) }}</div>
      </div>
    </div>
  </section>
</template>
