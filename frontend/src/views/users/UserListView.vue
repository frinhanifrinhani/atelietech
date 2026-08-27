<script setup>
import { onMounted, ref } from 'vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { listUsers, updateUserStatus } from '@/services/userService'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()

const users = ref([])
const meta = ref(null)
const loading = ref(false)
const actionLoading = ref(false)
const message = ref('')
const success = ref('')
const page = ref(1)
const confirmTarget = ref(null)

async function loadUsers(nextPage = 1) {
  loading.value = true
  message.value = ''

  try {
    const response = await listUsers(nextPage)
    users.value = response.data || []
    meta.value = response.meta || null
    page.value = nextPage
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar usuarios.')
  } finally {
    loading.value = false
  }
}

function askStatusChange(user) {
  confirmTarget.value = user
}

async function confirmStatusChange() {
  if (!confirmTarget.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  const user = confirmTarget.value

  try {
    await updateUserStatus(user.id, !user.is_active)
    confirmTarget.value = null
    success.value = user.is_active ? 'Usuario inativado com sucesso.' : 'Usuario ativado com sucesso.'
    await loadUsers(page.value)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel alterar a situacao do usuario.')
  } finally {
    actionLoading.value = false
  }
}

onMounted(() => loadUsers())
</script>

<template>
  <PageHeader title="Usuarios" subtitle="Gerencie acessos, perfis e situacao dos usuarios">
    <template #actions>
      <RouterLink v-if="auth.hasPermission('users.create')" class="btn btn-accent" to="/users/create">
        Novo usuario
      </RouterLink>
    </template>
  </PageHeader>

  <ErrorAlert :message="message" />
  <div v-if="success" class="alert alert-success">{{ success }}</div>

  <section class="panel">
    <div class="table-responsive">
      <table class="table align-middle mb-0">
        <thead>
          <tr>
            <th>Nome</th>
            <th>E-mail</th>
            <th>Perfil</th>
            <th>Situacao</th>
            <th class="text-end">Acoes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="5" class="p-4"><LoadingSpinner label="Carregando usuarios" /></td>
          </tr>
          <tr v-else-if="!users.length">
            <td colspan="5" class="p-4 text-muted-strong">Nenhum usuario encontrado.</td>
          </tr>
          <tr v-for="user in users" v-else :key="user.id">
            <td class="fw-semibold">{{ user.name }}</td>
            <td>{{ user.email }}</td>
            <td>{{ user.role?.name || 'Nao informado' }}</td>
            <td><StatusBadge :active="user.is_active" /></td>
            <td>
              <div class="d-flex justify-content-end gap-2">
                <RouterLink v-if="auth.hasPermission('users.view')" class="btn btn-sm btn-outline-secondary" :to="`/users/${user.id}`">
                  Visualizar
                </RouterLink>
                <RouterLink v-if="auth.hasPermission('users.update')" class="btn btn-sm btn-outline-primary" :to="`/users/${user.id}/edit`">
                  Editar
                </RouterLink>
                <button
                  v-if="auth.hasPermission('users.activate')"
                  type="button"
                  class="btn btn-sm"
                  :class="user.is_active ? 'btn-outline-danger' : 'btn-outline-success'"
                  @click="askStatusChange(user)"
                >
                  {{ user.is_active ? 'Inativar' : 'Ativar' }}
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="meta && meta.last_page > 1" class="d-flex justify-content-between align-items-center border-top p-3">
      <span class="text-muted-strong small">Pagina {{ meta.current_page }} de {{ meta.last_page }}</span>
      <div class="btn-group">
        <button class="btn btn-outline-secondary btn-sm" :disabled="page <= 1 || loading" @click="loadUsers(page - 1)">
          Anterior
        </button>
        <button
          class="btn btn-outline-secondary btn-sm"
          :disabled="page >= meta.last_page || loading"
          @click="loadUsers(page + 1)"
        >
          Proxima
        </button>
      </div>
    </div>
  </section>

  <ConfirmModal
    :show="Boolean(confirmTarget)"
    :busy="actionLoading"
    :title="confirmTarget?.is_active ? 'Inativar usuario' : 'Ativar usuario'"
    :message="confirmTarget?.is_active ? 'Deseja realmente inativar este usuario?' : 'Deseja realmente ativar este usuario?'"
    @cancel="confirmTarget = null"
    @confirm="confirmStatusChange"
  />
</template>
