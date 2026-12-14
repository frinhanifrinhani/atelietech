<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { listClients } from '@/services/clientService'
import { deleteProject, listProjects, updateProjectStatus } from '@/services/projectService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'

const auth = useAuthStore()
const canFilterByClient = computed(() => auth.hasPermission('clients.view'))
const route = useRoute()

const projects = ref([])
const clients = ref([])
const meta = ref(null)
const loading = ref(false)
const loadingClients = ref(false)
const actionLoading = ref(false)
const message = ref('')
const success = ref('')
const page = ref(1)
const confirmAction = ref(null)
const confirmTarget = ref(null)

const filters = reactive({
  search: '',
  clientId: '',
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

async function loadClients() {
  loadingClients.value = true

  try {
    const response = await listClients({
      per_page: 50,
      sort: 'company_name',
      direction: 'asc',
    })
    clients.value = response.data || []
  } catch {
    clients.value = []
  } finally {
    loadingClients.value = false
  }
}

async function loadProjects(nextPage = 1) {
  loading.value = true
  message.value = ''

  try {
    const response = await listProjects({
      page: nextPage,
      per_page: filters.perPage,
      search: filters.search || undefined,
      client_id: canFilterByClient.value ? filters.clientId || undefined : undefined,
      status: filters.status || undefined,
      sort: filters.sort,
      direction: filters.direction,
    })
    projects.value = response.data || []
    meta.value = response.meta || null
    page.value = nextPage
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar projetos.')
  } finally {
    loading.value = false
  }
}

function search() {
  loadProjects(1)
}

function statusLabel(status) {
  return status?.name || status?.slug || 'Nao informado'
}

function canToggleStatus(project) {
  return ['ATIVO', 'INATIVO'].includes(project.status?.slug)
}

function askStatusChange(project) {
  confirmTarget.value = project
  confirmAction.value = 'status'
}

function askDelete(project) {
  confirmTarget.value = project
  confirmAction.value = 'delete'
}

async function confirm() {
  if (!confirmTarget.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  const project = confirmTarget.value

  try {
    if (confirmAction.value === 'status') {
      const nextStatus = project.status?.slug === 'ATIVO' ? 'INATIVO' : 'ATIVO'
      await updateProjectStatus(project.id, nextStatus)
      success.value = nextStatus === 'INATIVO' ? 'Projeto inativado com sucesso.' : 'Projeto reativado com sucesso.'
    } else {
      await deleteProject(project.id)
      success.value = 'Projeto excluido com sucesso.'
    }

    confirmTarget.value = null
    confirmAction.value = null
    await loadProjects(page.value)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel concluir a operacao.')
  } finally {
    actionLoading.value = false
  }
}

onMounted(() => {
  if (canFilterByClient.value && route.query.client_id) {
    filters.clientId = Number(route.query.client_id)
  }

  if (canFilterByClient.value) loadClients()
  loadProjects()
})
</script>

<template>
  <PageHeader title="Projetos" subtitle="Consulte projetos e abra suas tarefas">
    <template #actions>
      <RouterLink v-if="auth.hasPermission('kanban.view')" class="btn btn-outline-primary" to="/projects/kanban">Kanban</RouterLink>
      <RouterLink v-if="auth.hasPermission('projects.create')" class="btn btn-accent" to="/projects/create">
        Novo projeto
      </RouterLink>
    </template>
  </PageHeader>

  <ErrorAlert :message="message" />
  <div v-if="success" class="alert alert-success">{{ success }}</div>

  <section class="panel module-toolbar mb-3">
    <form class="project-filter-bar" @submit.prevent="search">
      <div class="filter-field filter-field--search">
        <label for="project_search" class="form-label">Busca</label>
        <input
          id="project_search"
          v-model.trim="filters.search"
          type="search"
          class="form-control"
          placeholder="Projeto, cliente ou documento"
        />
      </div>
      <div v-if="canFilterByClient" class="filter-field">
        <label for="project_client" class="form-label">Cliente</label>
        <select id="project_client" v-model="filters.clientId" class="form-select" :disabled="loadingClients">
          <option value="">Todos</option>
          <option v-for="client in clients" :key="client.id" :value="client.id">
            {{ client.company_name }}
          </option>
        </select>
      </div>
      <div class="filter-field">
        <label for="project_status" class="form-label">Status</label>
        <select id="project_status" v-model="filters.status" class="form-select">
          <option value="">Todos</option>
          <option value="ATIVO">Ativos</option>
          <option value="INATIVO">Inativos</option>
          <option value="CONCLUIDO">Concluidos</option>
          <option value="CANCELADO">Cancelados</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="project_sort" class="form-label">Ordenar por</label>
        <select id="project_sort" v-model="filters.sort" class="form-select">
          <option value="name">Nome</option>
          <option value="created_at">Criacao</option>
          <option value="updated_at">Atualizacao</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="project_direction" class="form-label">Direcao</label>
        <select id="project_direction" v-model="filters.direction" class="form-select">
          <option value="asc">Crescente</option>
          <option value="desc">Decrescente</option>
        </select>
      </div>
      <div class="filter-field filter-field--per-page">
        <label for="project_per_page" class="form-label">Por pagina</label>
        <select id="project_per_page" v-model.number="filters.perPage" class="form-select" @change="search">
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
    <div class="table-panel-header">
      <div>
        <div class="fw-semibold">Carteira de projetos</div>
        <div class="small text-muted-strong">
          {{ meta?.total ?? projects.length }} registro{{ (meta?.total ?? projects.length) === 1 ? '' : 's' }} encontrado{{ (meta?.total ?? projects.length) === 1 ? '' : 's' }}
        </div>
      </div>
    </div>
    <div class="client-list-wrap">
      <table class="table client-table project-table align-middle mb-0">
        <thead>
          <tr>
            <th>Projeto</th>
            <th>Cliente</th>
            <th>Status</th>
            <th>Criacao</th>
            <th class="text-end">Acoes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="5" class="p-4"><LoadingSpinner label="Carregando projetos" /></td>
          </tr>
          <tr v-else-if="!projects.length">
            <td colspan="5" class="p-4 text-muted-strong">Nenhum projeto encontrado.</td>
          </tr>
          <tr v-for="project in projects" v-else :key="project.id">
            <td data-label="Projeto">
              <RouterLink
                v-if="auth.hasPermission('projects.view')"
                class="table-primary-link"
                :to="`/projects/${project.id}`"
              >
                {{ project.name }}
              </RouterLink>
              <div v-else class="fw-semibold">{{ project.name }}</div>
              <div class="small text-muted-strong">{{ project.description || 'Descricao nao informada' }}</div>
              <RouterLink v-if="auth.hasPermission('tasks.view')" class="d-block small mt-1" :to="{ name: 'projects.show', params: { id: project.id }, hash: '#tarefas' }" :aria-label="'Ver tarefas de ' + project.name">Ver tarefas</RouterLink>
            </td>
            <td data-label="Cliente">
              <RouterLink
                v-if="auth.hasPermission('clients.view') && project.client"
                class="table-primary-link"
                :to="`/clients/${project.client.id}`"
              >
                {{ project.client.company_name }}
              </RouterLink>
              <div v-else>{{ project.client?.company_name || 'Cliente nao informado' }}</div>
            </td>
            <td data-label="Status">
              <StatusBadge :active="project.status?.slug === 'ATIVO'" :label="statusLabel(project.status)" />
            </td>
            <td data-label="Criacao">
              <div>{{ formatDate(project.created_at, '-') }}</div>
              <div class="small text-muted-strong">Atualizado: {{ formatDate(project.updated_at, '-') }}</div>
            </td>
            <td data-label="Acoes">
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
                    <RouterLink v-if="auth.hasPermission('projects.view')" class="dropdown-item" :to="`/projects/${project.id}`">
                      Visualizar
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink v-if="auth.hasPermission('tasks.view')" class="dropdown-item" :to="`/projects/${project.id}#tarefas`">
                      Tarefas
                    </RouterLink>
                  </li>
                  <li>
                    <RouterLink v-if="auth.hasPermission('projects.update')" class="dropdown-item" :to="`/projects/${project.id}/edit`">
                      Editar
                    </RouterLink>
                  </li>
                  <li v-if="(auth.hasPermission('projects.inactivate') && canToggleStatus(project)) || auth.hasPermission('projects.delete')"><hr class="dropdown-divider"></li>
                  <li>
                    <button
                      v-if="auth.hasPermission('projects.inactivate') && canToggleStatus(project)"
                      type="button"
                      class="dropdown-item"
                      :class="project.status?.slug === 'ATIVO' ? 'text-warning-emphasis' : 'text-success'"
                      @click="askStatusChange(project)"
                    >
                      {{ project.status?.slug === 'ATIVO' ? 'Inativar' : 'Reativar' }}
                    </button>
                  </li>
                  <li>
                    <button
                      v-if="auth.hasPermission('projects.delete')"
                      type="button"
                      class="dropdown-item text-danger"
                      @click="askDelete(project)"
                    >
                      Excluir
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
      <nav aria-label="Paginacao de projetos">
        <ul class="pagination pagination-sm mb-0">
          <li class="page-item" :class="{ disabled: page <= 1 || loading }">
            <button class="page-link" type="button" :disabled="page <= 1 || loading" @click="loadProjects(page - 1)">
              Anterior
            </button>
          </li>
          <li v-for="pageNumber in paginationPages" :key="pageNumber" class="page-item" :class="{ active: pageNumber === page }">
            <button
              class="page-link"
              type="button"
              :disabled="loading || pageNumber === page"
              @click="loadProjects(pageNumber)"
            >
              {{ pageNumber }}
            </button>
          </li>
          <li class="page-item" :class="{ disabled: page >= meta.last_page || loading }">
            <button
              class="page-link"
              type="button"
              :disabled="page >= meta.last_page || loading"
              @click="loadProjects(page + 1)"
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
    :title="confirmAction === 'delete' ? 'Excluir projeto' : (confirmTarget?.status?.slug === 'ATIVO' ? 'Inativar projeto' : 'Reativar projeto')"
    :message="confirmAction === 'delete'
      ? 'Deseja realmente excluir este projeto? O registro sera removido da operacao normal do sistema, mas permanecera preservado para fins de historico.'
      : (confirmTarget?.status?.slug === 'ATIVO' ? 'Deseja realmente inativar este projeto?' : 'Deseja realmente reativar este projeto?')"
    @cancel="confirmTarget = null; confirmAction = null"
    @confirm="confirm"
  />
</template>
