<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { deleteClient, getClient, updateClientStatus } from '@/services/clientService'
import { listProjects } from '@/services/projectService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'
import { formatDocument } from '@/utils/documentUtils'

const auth = useAuthStore()
const route = useRoute()

const client = ref(null)
const projects = ref([])
const projectsMeta = ref(null)
const loading = ref(false)
const loadingProjects = ref(false)
const actionLoading = ref(false)
const message = ref('')
const projectsMessage = ref('')
const success = ref('')
const confirmAction = ref(null)

const isActive = computed(() => client.value?.status?.slug === 'ATIVO')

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

async function loadClientProjects() {
  if (!auth.hasPermission('projects.view') || !client.value) {
    return
  }

  loadingProjects.value = true
  projectsMessage.value = ''

  try {
    const response = await listProjects({
      client_id: client.value.id,
      per_page: 5,
      sort: 'created_at',
      direction: 'desc',
    })
    projects.value = response.data || []
    projectsMeta.value = response.meta || null
  } catch (error) {
    projectsMessage.value = extractErrorMessage(error, 'Nao foi possivel carregar projetos do cliente.')
  } finally {
    loadingProjects.value = false
  }
}

async function confirm() {
  if (!client.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  try {
    if (confirmAction.value === 'status') {
      const nextStatus = isActive.value ? 'INATIVO' : 'ATIVO'
      client.value = await updateClientStatus(client.value.id, nextStatus)
      success.value = nextStatus === 'INATIVO' ? 'Cliente inativado com sucesso.' : 'Cliente reativado com sucesso.'
    } else {
      await deleteClient(client.value.id)
      success.value = 'Cliente excluido com sucesso.'
    }

    confirmAction.value = null
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel concluir a operacao.')
  } finally {
    actionLoading.value = false
  }
}

onMounted(async () => {
  if (route.query.created) {
    success.value = 'Cliente cadastrado com sucesso.'
  }
  if (route.query.updated) {
    success.value = 'Cliente atualizado com sucesso.'
  }

  await loadClient()
  await loadClientProjects()
})
</script>

<template>
  <PageHeader title="Detalhes do cliente" subtitle="Informacoes cadastrais e situacao funcional">
    <template #actions>
      <RouterLink v-if="client && auth.hasPermission('clients.update')" class="btn btn-outline-primary" :to="`/clients/${client.id}/edit`">
        Editar
      </RouterLink>
      <button
        v-if="client && auth.hasPermission('clients.inactivate')"
        type="button"
        class="btn"
        :class="isActive ? 'btn-outline-warning' : 'btn-outline-success'"
        @click="confirmAction = 'status'"
      >
        {{ isActive ? 'Inativar' : 'Reativar' }}
      </button>
      <button
        v-if="client && auth.hasPermission('clients.delete')"
        type="button"
        class="btn btn-outline-danger"
        @click="confirmAction = 'delete'"
      >
        Excluir
      </button>
    </template>
  </PageHeader>

  <div v-if="success" class="alert alert-success">{{ success }}</div>

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando cliente" />
  </div>

  <ErrorAlert v-else-if="message" :message="message" />

  <section v-else-if="client" class="panel entity-detail">
    <div class="entity-summary">
      <div>
        <div class="text-muted-strong small mb-1">Cliente</div>
        <h2 class="fs-4 mb-2">{{ client.company_name }}</h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <StatusBadge :active="isActive" />
          <span class="document-type-badge">{{ client.document_type }}</span>
          <span class="font-monospace small">{{ formatDocument(client.document_type, client.document_number) }}</span>
        </div>
      </div>
      <div class="summary-date">
        <div class="text-muted-strong small mb-1">Data de cadastro</div>
        <div class="fw-semibold">{{ formatDate(client.registered_at) }}</div>
      </div>
    </div>

    <div class="detail-grid">
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">E-mail</div>
        <div>{{ client.email }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Telefone</div>
        <div>{{ client.phone || 'Nao informado' }}</div>
      </div>
      <div class="detail-item detail-item--wide">
        <div class="text-muted-strong small mb-1">Endereco</div>
        <div v-if="client.street || client.city || client.state || client.postal_code">
          {{ [client.street, [client.city, client.state].filter(Boolean).join(' - '), client.postal_code?.replace(/^(\d{5})(\d{3})$/, '$1-$2')].filter(Boolean).join(', ') }}
        </div>
        <div v-if="client.address">{{ client.address }}</div>
        <div v-else-if="!client.street && !client.city && !client.state && !client.postal_code">Não informado</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Ramo de atividade</div>
        <div>{{ client.business_area || 'Nao informado' }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Atualizado em</div>
        <div>{{ formatDate(client.updated_at) }}</div>
      </div>
      <div class="detail-item detail-item--wide">
        <div class="text-muted-strong small mb-1">Resumo inicial</div>
        <div>{{ client.initial_project_summary || 'Nao informado' }}</div>
      </div>
    </div>
  </section>

  <section v-if="client && auth.hasPermission('projects.view')" class="panel mt-3">
    <div class="table-panel-header">
      <div>
        <div class="fw-semibold">Projetos do cliente</div>
        <div class="small text-muted-strong">
          {{ projectsMeta?.total ?? projects.length }} registro{{ (projectsMeta?.total ?? projects.length) === 1 ? '' : 's' }} encontrado{{ (projectsMeta?.total ?? projects.length) === 1 ? '' : 's' }}
        </div>
      </div>
      <RouterLink
        v-if="auth.hasPermission('projects.create')"
        class="btn btn-sm btn-accent"
        :to="`/projects/create?client_id=${client.id}`"
      >
        Novo projeto
      </RouterLink>
    </div>

    <ErrorAlert :message="projectsMessage" />

    <div class="client-list-wrap">
      <table class="table client-table project-table align-middle mb-0">
        <thead>
          <tr>
            <th>Projeto</th>
            <th>Status</th>
            <th>Criacao</th>
            <th class="text-end">Acoes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loadingProjects">
            <td colspan="4" class="p-4"><LoadingSpinner label="Carregando projetos" /></td>
          </tr>
          <tr v-else-if="!projects.length">
            <td colspan="4" class="p-4 text-muted-strong">Nenhum projeto vinculado a este cliente.</td>
          </tr>
          <tr v-for="project in projects" v-else :key="project.id">
            <td data-label="Projeto">
              <RouterLink class="table-primary-link" :to="`/projects/${project.id}`">
                {{ project.name }}
              </RouterLink>
              <div class="small text-muted-strong">{{ project.description || 'Descricao nao informada' }}</div>
            </td>
            <td data-label="Status">
              <StatusBadge :active="project.status?.slug === 'ATIVO'" :label="project.status?.name || project.status?.slug" />
            </td>
            <td data-label="Criacao">
              <div>{{ formatDate(project.created_at, '-') }}</div>
            </td>
            <td data-label="Acoes">
              <div class="row-actions">
                <RouterLink class="btn btn-sm btn-outline-primary" :to="`/projects/${project.id}`">Visualizar</RouterLink>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div v-if="projectsMeta && projectsMeta.last_page > 1" class="table-pagination">
      <span class="text-muted-strong small">Mostrando os 5 projetos mais recentes.</span>
      <RouterLink class="btn btn-sm btn-outline-primary" :to="`/projects?client_id=${client.id}`">
        Ver todos
      </RouterLink>
    </div>
  </section>

  <ConfirmModal
    :show="Boolean(confirmAction)"
    :busy="actionLoading"
    :title="confirmAction === 'delete' ? 'Excluir cliente' : (isActive ? 'Inativar cliente' : 'Reativar cliente')"
    :message="confirmAction === 'delete'
      ? 'Deseja realmente excluir este cliente? O registro sera removido da operacao normal do sistema, mas permanecera preservado para fins de historico.'
      : (isActive ? 'Deseja realmente inativar este cliente?' : 'Deseja realmente reativar este cliente?')"
    @cancel="confirmAction = null"
    @confirm="confirm"
  />
</template>
