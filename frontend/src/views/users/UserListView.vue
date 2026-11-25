<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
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

const filters = reactive({
  search: '',
  status: '',
  sort: 'name',
  direction: 'asc',
  perPage: 10,
})

const paginationPages = computed(() => {
  const lastPage = meta.value?.last_page ?? 1
  const currentPage = meta.value?.current_page ?? page.value
  const maxVisible = 5
  const start = Math.max(1, Math.min(currentPage - 2, lastPage - maxVisible + 1))
  const end = Math.min(lastPage, start + maxVisible - 1)

  return Array.from({ length: end - start + 1 }, (_, index) => start + index)
})

async function loadUsers(nextPage = 1) {
  loading.value = true
  message.value = ''

  try {
    const response = await listUsers({
      page: nextPage,
      per_page: filters.perPage,
      search: filters.search || undefined,
      status: filters.status || undefined,
      sort: filters.sort,
      direction: filters.direction,
    })
    users.value = response.data || []
    meta.value = response.meta || null
    page.value = nextPage
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar usuarios.')
  } finally {
    loading.value = false
  }
}

function search() {
  loadUsers(1)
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

  <section class="panel module-toolbar mb-3">
    <form class="client-filter-bar" @submit.prevent="search">
      <div class="filter-field filter-field--search">
        <label for="user_search" class="form-label">Busca</label>
        <input
          id="user_search"
          v-model.trim="filters.search"
          type="search"
          class="form-control"
          placeholder="Nome, e-mail ou perfil"
        />
      </div>
      <div class="filter-field">
        <label for="user_status" class="form-label">Status</label>
        <select id="user_status" v-model="filters.status" class="form-select">
          <option value="">Todos</option>
          <option value="active">Ativos</option>
          <option value="pending">Primeiro acesso pendente</option>
          <option value="inactive">Inativos</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="user_sort" class="form-label">Ordenar por</label>
        <select id="user_sort" v-model="filters.sort" class="form-select">
          <option value="name">Nome</option>
          <option value="email">E-mail</option>
          <option value="role">Perfil</option>
          <option value="created_at">Criacao</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="user_direction" class="form-label">Direcao</label>
        <select id="user_direction" v-model="filters.direction" class="form-select">
          <option value="asc">Crescente</option>
          <option value="desc">Decrescente</option>
        </select>
      </div>
      <div class="filter-field filter-field--per-page">
        <label for="user_per_page" class="form-label">Por pagina</label>
        <select id="user_per_page" v-model.number="filters.perPage" class="form-select" @change="search">
          <option :value="5">5</option>
          <option :value="10">10</option>
          <option :value="25">25</option>
          <option :value="50">50</option>
        </select>
      </div>
      <button type="submit" class="btn btn-outline-primary filter-submit" :disabled="loading">Buscar</button>
    </form>
  </section>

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
            <td>
              <RouterLink
                v-if="auth.hasPermission('users.view')"
                class="table-primary-link"
                :to="`/users/${user.id}`"
              >
                {{ user.name }}
              </RouterLink>
              <span v-else class="fw-semibold">{{ user.name }}</span>
            </td>
            <td>{{ user.email }}</td>
            <td>{{ user.role?.name || 'Nao informado' }}</td>
            <td><StatusBadge :active="user.is_active" :pending="user.must_change_password" /></td>
            <td>
              <div class="row-actions dropdown">
                <button
                  type="button"
                  class="btn btn-sm btn-outline-secondary dropdown-toggle row-actions-toggle"
                  data-bs-toggle="dropdown"
                  data-bs-boundary="viewport"
                  aria-expanded="false"
                >
                  Ações
                </button>
                <ul class="dropdown-menu dropdown-menu-end row-actions-menu">
                  <li>
                    <RouterLink v-if="auth.hasPermission('users.view')" class="dropdown-item" :to="`/users/${user.id}`">
                      Visualizar
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink v-if="auth.hasPermission('users.update')" class="dropdown-item" :to="`/users/${user.id}/edit`">
                      Editar
                    </RouterLink>
                  </li>
                  <li v-if="auth.hasPermission('users.activate')"><hr class="dropdown-divider"></li>
                  <li>
                    <button
                      v-if="auth.hasPermission('users.activate')"
                      type="button"
                      class="dropdown-item"
                      :class="user.is_active ? 'text-danger' : 'text-success'"
                      @click="askStatusChange(user)"
                    >
                      {{ user.is_active ? 'Inativar' : 'Ativar' }}
                    </button>
                  </li>
                </ul>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="meta && meta.last_page > 1" class="table-pagination">
      <span class="text-muted-strong small">Pagina {{ meta.current_page }} de {{ meta.last_page }}</span>
      <nav aria-label="Paginacao de usuarios">
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item" :class="{ disabled: page <= 1 || loading }">
            <button class="page-link" type="button" :disabled="page <= 1 || loading" @click="loadUsers(page - 1)">
              Anterior
            </button>
          </li>
          <li v-for="pageNumber in paginationPages" :key="pageNumber" class="page-item" :class="{ active: pageNumber === page }">
            <button
              class="page-link"
              type="button"
              :disabled="loading || pageNumber === page"
              @click="loadUsers(pageNumber)"
            >
              {{ pageNumber }}
            </button>
          </li>
          <li class="page-item" :class="{ disabled: page >= meta.last_page || loading }">
            <button
              class="page-link"
              type="button"
              :disabled="page >= meta.last_page || loading"
              @click="loadUsers(page + 1)"
            >
              Proxima
            </button>
          </li>
        </ul>
      </nav>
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
