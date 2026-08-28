<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { deleteProject, getProject, updateProjectStatus } from '@/services/projectService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'

const auth = useAuthStore()
const route = useRoute()

const project = ref(null)
const loading = ref(false)
const actionLoading = ref(false)
const message = ref('')
const success = ref('')
const confirmAction = ref(null)

const isActive = computed(() => project.value?.status?.slug === 'ATIVO')
const canToggleStatus = computed(() => ['ATIVO', 'INATIVO'].includes(project.value?.status?.slug))
const statusLabel = computed(() => project.value?.status?.name || project.value?.status?.slug || 'Nao informado')

async function loadProject() {
  loading.value = true
  message.value = ''

  try {
    project.value = await getProject(route.params.id)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o projeto.')
  } finally {
    loading.value = false
  }
}

async function confirm() {
  if (!project.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  try {
    if (confirmAction.value === 'status') {
      const nextStatus = isActive.value ? 'INATIVO' : 'ATIVO'
      project.value = await updateProjectStatus(project.value.id, nextStatus)
      success.value = nextStatus === 'INATIVO' ? 'Projeto inativado com sucesso.' : 'Projeto reativado com sucesso.'
    } else {
      await deleteProject(project.value.id)
      success.value = 'Projeto excluido com sucesso.'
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
    success.value = 'Projeto cadastrado com sucesso.'
  }
  if (route.query.updated) {
    success.value = 'Projeto atualizado com sucesso.'
  }

  await loadProject()
})
</script>

<template>
  <PageHeader title="Detalhes do projeto" subtitle="Informacoes principais e situacao funcional">
    <template #actions>
      <RouterLink v-if="project && auth.hasPermission('projects.update')" class="btn btn-outline-primary" :to="`/projects/${project.id}/edit`">
        Editar
      </RouterLink>
      <button
        v-if="project && auth.hasPermission('projects.inactivate') && canToggleStatus"
        type="button"
        class="btn"
        :class="isActive ? 'btn-outline-warning' : 'btn-outline-success'"
        @click="confirmAction = 'status'"
      >
        {{ isActive ? 'Inativar' : 'Reativar' }}
      </button>
      <button
        v-if="project && auth.hasPermission('projects.delete')"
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
    <LoadingSpinner label="Carregando projeto" />
  </div>

  <ErrorAlert v-else-if="message" :message="message" />

  <section v-else-if="project" class="panel entity-detail">
    <div class="entity-summary">
      <div>
        <div class="text-muted-strong small mb-1">Projeto</div>
        <h2 class="fs-4 mb-2">{{ project.name }}</h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <StatusBadge :active="isActive" :label="statusLabel" />
          <RouterLink
            v-if="auth.hasPermission('clients.view') && project.client"
            class="table-primary-link"
            :to="`/clients/${project.client.id}`"
          >
            {{ project.client.company_name }}
          </RouterLink>
          <span v-else>{{ project.client?.company_name || 'Cliente nao informado' }}</span>
        </div>
      </div>
      <div class="summary-date">
        <div class="text-muted-strong small mb-1">Data de criacao</div>
        <div class="fw-semibold">{{ formatDate(project.created_at) }}</div>
      </div>
    </div>

    <div class="detail-grid">
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Cliente</div>
        <RouterLink
          v-if="auth.hasPermission('clients.view') && project.client"
          class="table-primary-link"
          :to="`/clients/${project.client.id}`"
        >
          {{ project.client.company_name }}
        </RouterLink>
        <div v-else>{{ project.client?.company_name || 'Nao informado' }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Status</div>
        <div>{{ statusLabel }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Atualizado em</div>
        <div>{{ formatDate(project.updated_at) }}</div>
      </div>
      <div class="detail-item detail-item--wide">
        <div class="text-muted-strong small mb-1">Descricao</div>
        <div>{{ project.description || 'Nao informado' }}</div>
      </div>
    </div>
  </section>

  <ConfirmModal
    :show="Boolean(confirmAction)"
    :busy="actionLoading"
    :title="confirmAction === 'delete' ? 'Excluir projeto' : (isActive ? 'Inativar projeto' : 'Reativar projeto')"
    :message="confirmAction === 'delete'
      ? 'Deseja realmente excluir este projeto? O registro sera removido da operacao normal do sistema, mas permanecera preservado para fins de historico.'
      : (isActive ? 'Deseja realmente inativar este projeto?' : 'Deseja realmente reativar este projeto?')"
    @cancel="confirmAction = null"
    @confirm="confirm"
  />
</template>
