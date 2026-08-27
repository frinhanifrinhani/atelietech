<script setup>
import { onMounted, reactive, ref } from 'vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { deleteClient, listClients, updateClientStatus } from '@/services/clientService'
import { useAuthStore } from '@/stores/auth'
import { formatDocument } from '@/utils/documentUtils'

const auth = useAuthStore()

const clients = ref([])
const meta = ref(null)
const loading = ref(false)
const actionLoading = ref(false)
const message = ref('')
const success = ref('')
const page = ref(1)
const confirmAction = ref(null)
const confirmTarget = ref(null)

const filters = reactive({
  search: '',
  status: '',
  sort: 'company_name',
  direction: 'asc',
})

async function loadClients(nextPage = 1) {
  loading.value = true
  message.value = ''

  try {
    const response = await listClients({
      page: nextPage,
      per_page: 10,
      search: filters.search || undefined,
      status: filters.status || undefined,
      sort: filters.sort,
      direction: filters.direction,
    })
    clients.value = response.data || []
    meta.value = response.meta || null
    page.value = nextPage
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar clientes.')
  } finally {
    loading.value = false
  }
}

function search() {
  loadClients(1)
}

function askStatusChange(client) {
  confirmTarget.value = client
  confirmAction.value = 'status'
}

function askDelete(client) {
  confirmTarget.value = client
  confirmAction.value = 'delete'
}

async function confirm() {
  if (!confirmTarget.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  const client = confirmTarget.value

  try {
    if (confirmAction.value === 'status') {
      const nextStatus = client.status?.slug === 'ATIVO' ? 'INATIVO' : 'ATIVO'
      await updateClientStatus(client.id, nextStatus)
      success.value = nextStatus === 'INATIVO' ? 'Cliente inativado com sucesso.' : 'Cliente reativado com sucesso.'
    } else {
      await deleteClient(client.id)
      success.value = 'Cliente excluido com sucesso.'
    }

    confirmTarget.value = null
    confirmAction.value = null
    await loadClients(page.value)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel concluir a operacao.')
  } finally {
    actionLoading.value = false
  }
}

onMounted(() => loadClients())
</script>

<template>
  <PageHeader title="Clientes" subtitle="Gerencie clientes, documentos e situacao funcional">
    <template #actions>
      <RouterLink v-if="auth.hasPermission('clients.create')" class="btn btn-accent" to="/clients/create">
        Novo cliente
      </RouterLink>
    </template>
  </PageHeader>

  <ErrorAlert :message="message" />
  <div v-if="success" class="alert alert-success">{{ success }}</div>

  <section class="panel module-toolbar mb-3">
    <form class="client-filter-bar" @submit.prevent="search">
      <div class="filter-field filter-field--search">
        <label for="client_search" class="form-label">Busca</label>
        <input
          id="client_search"
          v-model.trim="filters.search"
          type="search"
          class="form-control"
          placeholder="Nome, CPF/CNPJ ou e-mail"
        />
      </div>
      <div class="filter-field">
        <label for="client_status" class="form-label">Status</label>
        <select id="client_status" v-model="filters.status" class="form-select">
          <option value="">Todos</option>
          <option value="ATIVO">Ativos</option>
          <option value="INATIVO">Inativos</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="client_sort" class="form-label">Ordenar por</label>
        <select id="client_sort" v-model="filters.sort" class="form-select">
          <option value="company_name">Nome</option>
          <option value="registered_at">Cadastro</option>
          <option value="created_at">Criacao</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="client_direction" class="form-label">Direcao</label>
        <select id="client_direction" v-model="filters.direction" class="form-select">
          <option value="asc">Crescente</option>
          <option value="desc">Decrescente</option>
        </select>
      </div>
      <button type="submit" class="btn btn-outline-primary filter-submit" :disabled="loading">Buscar</button>
    </form>
  </section>

  <section class="panel">
    <div class="table-panel-header">
      <div>
        <div class="fw-semibold">Carteira de clientes</div>
        <div class="small text-muted-strong">
          {{ meta?.total ?? clients.length }} registro{{ (meta?.total ?? clients.length) === 1 ? '' : 's' }} encontrado{{ (meta?.total ?? clients.length) === 1 ? '' : 's' }}
        </div>
      </div>
    </div>
    <div class="client-list-wrap">
      <table class="table client-table align-middle mb-0">
        <thead>
          <tr>
            <th>Cliente</th>
            <th>Documento</th>
            <th>Contato</th>
            <th>Situacao</th>
            <th class="text-end">Acoes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="5" class="p-4"><LoadingSpinner label="Carregando clientes" /></td>
          </tr>
          <tr v-else-if="!clients.length">
            <td colspan="5" class="p-4 text-muted-strong">Nenhum cliente encontrado.</td>
          </tr>
          <tr v-for="client in clients" v-else :key="client.id">
            <td data-label="Cliente">
              <div class="fw-semibold">{{ client.company_name }}</div>
              <div class="small text-muted-strong">{{ client.business_area || 'Ramo nao informado' }}</div>
            </td>
            <td data-label="Documento">
              <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="document-type-badge">{{ client.document_type }}</span>
                <span class="font-monospace small">{{ formatDocument(client.document_type, client.document_number) }}</span>
              </div>
            </td>
            <td data-label="Contato">
              <div>{{ client.email }}</div>
              <div class="small text-muted-strong">{{ client.phone || 'Telefone nao informado' }}</div>
            </td>
            <td data-label="Situacao">
              <StatusBadge :active="client.status?.slug === 'ATIVO'" />
              <div class="small text-muted-strong mt-1">Cadastro: {{ client.registered_at || '-' }}</div>
            </td>
            <td data-label="Acoes">
              <div class="row-actions">
                <RouterLink v-if="auth.hasPermission('clients.view')" class="btn btn-sm btn-outline-secondary" :to="`/clients/${client.id}`">
                  Visualizar
                </RouterLink>
                <RouterLink v-if="auth.hasPermission('clients.update')" class="btn btn-sm btn-outline-primary" :to="`/clients/${client.id}/edit`">
                  Editar
                </RouterLink>
                <button
                  v-if="auth.hasPermission('clients.inactivate')"
                  type="button"
                  class="btn btn-sm"
                  :class="client.status?.slug === 'ATIVO' ? 'btn-outline-warning' : 'btn-outline-success'"
                  @click="askStatusChange(client)"
                >
                  {{ client.status?.slug === 'ATIVO' ? 'Inativar' : 'Reativar' }}
                </button>
                <button
                  v-if="auth.hasPermission('clients.delete')"
                  type="button"
                  class="btn btn-sm btn-outline-danger"
                  @click="askDelete(client)"
                >
                  Excluir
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
        <button class="btn btn-outline-secondary btn-sm" :disabled="page <= 1 || loading" @click="loadClients(page - 1)">
          Anterior
        </button>
        <button
          class="btn btn-outline-secondary btn-sm"
          :disabled="page >= meta.last_page || loading"
          @click="loadClients(page + 1)"
        >
          Proxima
        </button>
      </div>
    </div>
  </section>

  <ConfirmModal
    :show="Boolean(confirmTarget)"
    :busy="actionLoading"
    :title="confirmAction === 'delete' ? 'Excluir cliente' : (confirmTarget?.status?.slug === 'ATIVO' ? 'Inativar cliente' : 'Reativar cliente')"
    :message="confirmAction === 'delete'
      ? 'Deseja realmente excluir este cliente? O registro sera removido da operacao normal do sistema, mas permanecera preservado para fins de historico.'
      : (confirmTarget?.status?.slug === 'ATIVO' ? 'Deseja realmente inativar este cliente?' : 'Deseja realmente reativar este cliente?')"
    @cancel="confirmTarget = null; confirmAction = null"
    @confirm="confirm"
  />
</template>
