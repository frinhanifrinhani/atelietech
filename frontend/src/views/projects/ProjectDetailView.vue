<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage } from '@/services/api'
import { listProcessStages } from '@/services/processStageService'
import {
  cancelProject,
  completeProject,
  deleteProject,
  getProject,
  listProjectMovements,
  moveProject,
  startProjectIteration,
  updateProjectStatus,
} from '@/services/projectService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'

const auth = useAuthStore()
const route = useRoute()

const project = ref(null)
const stages = ref([])
const movements = ref([])
const loading = ref(false)
const loadingStages = ref(false)
const loadingMovements = ref(false)
const actionLoading = ref(false)
const message = ref('')
const movementMessage = ref('')
const success = ref('')
const confirmAction = ref(null)
const showMoveForm = ref(false)

const moveForm = reactive({
  to_process_stage_id: '',
  justification: '',
})

const isActive = computed(() => project.value?.status?.slug === 'ATIVO')
const canToggleStatus = computed(() => ['ATIVO', 'INATIVO'].includes(project.value?.status?.slug))
const statusLabel = computed(() => project.value?.status?.name || project.value?.status?.slug || 'Nao informado')
const groupedMovements = computed(() => {
  const groups = new Map()

  movements.value.forEach((movement) => {
    const key = movement.iteration_number || 1
    if (!groups.has(key)) {
      groups.set(key, [])
    }
    groups.get(key).push(movement)
  })

  return Array.from(groups.entries())
    .sort((a, b) => b[0] - a[0])
    .map(([iteration, items]) => ({ iteration, items }))
})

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

async function loadStages() {
  if (!auth.hasPermission('projects.move')) {
    return
  }

  loadingStages.value = true

  try {
    const response = await listProcessStages({ is_active: true })
    stages.value = response.data || []
  } catch {
    stages.value = []
  } finally {
    loadingStages.value = false
  }
}

async function loadMovements() {
  if (!project.value) {
    return
  }

  loadingMovements.value = true
  movementMessage.value = ''

  try {
    const response = await listProjectMovements(project.value.id)
    movements.value = response.data || []
  } catch (error) {
    movementMessage.value = extractErrorMessage(error, 'Nao foi possivel carregar o historico de etapas.')
  } finally {
    loadingMovements.value = false
  }
}

async function submitMove() {
  if (!project.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  try {
    project.value = await moveProject(project.value.id, {
      to_process_stage_id: Number(moveForm.to_process_stage_id),
      justification: moveForm.justification || null,
    })
    success.value = 'Projeto movimentado com sucesso.'
    showMoveForm.value = false
    moveForm.to_process_stage_id = ''
    moveForm.justification = ''
    await loadMovements()
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel movimentar o projeto.')
  } finally {
    actionLoading.value = false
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
    }

    if (confirmAction.value === 'delete') {
      await deleteProject(project.value.id)
      success.value = 'Projeto excluido com sucesso.'
    }

    if (confirmAction.value === 'iteration') {
      project.value = await startProjectIteration(project.value.id)
      success.value = 'Nova iteracao iniciada com sucesso.'
      await loadMovements()
    }

    if (confirmAction.value === 'complete') {
      project.value = await completeProject(project.value.id)
      success.value = 'Projeto concluido com sucesso.'
    }

    if (confirmAction.value === 'cancel') {
      project.value = await cancelProject(project.value.id)
      success.value = 'Projeto cancelado com sucesso.'
    }

    confirmAction.value = null
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel concluir a operacao.')
  } finally {
    actionLoading.value = false
  }
}

function openMoveForm() {
  moveForm.to_process_stage_id = ''
  moveForm.justification = ''
  showMoveForm.value = true
}

function movementLabel(movement) {
  const from = movement.from_process_stage?.name || 'Entrada no processo'
  const to = movement.to_process_stage?.name || 'Nao informado'
  return `${from} -> ${to}`
}

const confirmTitle = computed(() => {
  if (confirmAction.value === 'delete') return 'Excluir projeto'
  if (confirmAction.value === 'iteration') return 'Iniciar nova iteracao'
  if (confirmAction.value === 'complete') return 'Concluir projeto'
  if (confirmAction.value === 'cancel') return 'Cancelar projeto'
  return isActive.value ? 'Inativar projeto' : 'Reativar projeto'
})

const confirmMessage = computed(() => {
  if (confirmAction.value === 'delete') {
    return 'Deseja realmente excluir este projeto? O registro sera removido da operacao normal do sistema, mas permanecera preservado para fins de historico.'
  }
  if (confirmAction.value === 'iteration') {
    return 'Deseja iniciar uma nova iteracao deste projeto? O historico atual sera preservado e o projeto retornara a primeira etapa ativa do processo.'
  }
  if (confirmAction.value === 'complete') {
    return 'Deseja concluir este projeto? O historico de etapas sera preservado.'
  }
  if (confirmAction.value === 'cancel') {
    return 'Deseja cancelar este projeto? Isso altera o estado funcional, sem excluir o registro.'
  }
  return isActive.value ? 'Deseja realmente inativar este projeto?' : 'Deseja realmente reativar este projeto?'
})

onMounted(async () => {
  if (route.query.created) {
    success.value = 'Projeto cadastrado com sucesso.'
  }
  if (route.query.updated) {
    success.value = 'Projeto atualizado com sucesso.'
  }

  await loadProject()
  await Promise.all([loadStages(), loadMovements()])
})
</script>

<template>
  <PageHeader title="Detalhes do projeto" subtitle="Informacoes principais, etapa atual e iteracao">
    <template #actions>
      <button
        v-if="project && auth.hasPermission('projects.move')"
        type="button"
        class="btn btn-outline-primary"
        @click="openMoveForm"
      >
        Mover etapa
      </button>
      <button
        v-if="project && auth.hasPermission('projects.start_iteration')"
        type="button"
        class="btn btn-outline-primary"
        @click="confirmAction = 'iteration'"
      >
        Iniciar nova iteracao
      </button>
      <button
        v-if="project && auth.hasPermission('projects.complete')"
        type="button"
        class="btn btn-outline-success"
        @click="confirmAction = 'complete'"
      >
        Concluir
      </button>
      <button
        v-if="project && auth.hasPermission('projects.cancel')"
        type="button"
        class="btn btn-outline-warning"
        @click="confirmAction = 'cancel'"
      >
        Cancelar
      </button>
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
        <div class="text-muted-strong small mb-1">Iteracao atual</div>
        <div class="fw-semibold">{{ project.iteration_number }}</div>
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
        <div class="text-muted-strong small mb-1">Etapa atual</div>
        <div>{{ project.current_process_stage?.name || 'Nao informado' }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Iteracao</div>
        <div>{{ project.iteration_number }}</div>
      </div>
      <div class="detail-item">
        <div class="text-muted-strong small mb-1">Criado em</div>
        <div>{{ formatDate(project.created_at) }}</div>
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

  <section v-if="project && showMoveForm" class="panel entity-form mt-3">
    <div class="entity-form-header">
      <div>
        <h2 class="fs-5 mb-1">Mover etapa</h2>
        <p class="text-muted-strong mb-0">Movimentacao direta do projeto na iteracao atual</p>
      </div>
    </div>
    <form class="row g-3" @submit.prevent="submitMove">
      <div class="col-12 col-lg-5">
        <label for="project_to_stage" class="form-label">Etapa de destino</label>
        <select id="project_to_stage" v-model="moveForm.to_process_stage_id" class="form-select" :disabled="loadingStages" required>
          <option value="" disabled>Selecione uma etapa</option>
          <option v-for="stage in stages" :key="stage.id" :value="stage.id">
            {{ stage.name }}
          </option>
        </select>
      </div>
      <div class="col-12 col-lg-7">
        <label for="project_move_justification" class="form-label">Justificativa</label>
        <input id="project_move_justification" v-model.trim="moveForm.justification" type="text" class="form-control" />
      </div>
      <div class="col-12 d-flex justify-content-end gap-2">
        <button type="button" class="btn btn-outline-secondary" :disabled="actionLoading" @click="showMoveForm = false">Cancelar</button>
        <button type="submit" class="btn btn-accent" :disabled="actionLoading">
          <span v-if="actionLoading" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
          Mover
        </button>
      </div>
    </form>
  </section>

  <section v-if="project" class="panel mt-3">
    <div class="table-panel-header">
      <div>
        <div class="fw-semibold">Historico de etapas</div>
        <div class="small text-muted-strong">Movimentacoes agrupadas por iteracao</div>
      </div>
    </div>

    <ErrorAlert :message="movementMessage" />

    <div v-if="loadingMovements" class="p-4">
      <LoadingSpinner label="Carregando historico" />
    </div>
    <div v-else-if="!movements.length" class="p-4 text-muted-strong">Nenhuma movimentacao registrada.</div>
    <div v-else class="movement-history">
      <div v-for="group in groupedMovements" :key="group.iteration" class="movement-group">
        <div class="fw-semibold mb-2">Iteracao {{ group.iteration }}</div>
        <div class="client-list-wrap">
          <table class="table client-table align-middle mb-0">
            <thead>
              <tr>
                <th>Movimento</th>
                <th>Responsavel</th>
                <th>Pendencias</th>
                <th>Data</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="movement in group.items" :key="movement.id">
                <td data-label="Movimento">{{ movementLabel(movement) }}</td>
                <td data-label="Responsavel">{{ movement.moved_by?.name || 'Sistema' }}</td>
                <td data-label="Pendencias">
                  {{ movement.pending_tasks_count || 0 }}
                  <div v-if="movement.pending_tasks_justification" class="small text-muted-strong">
                    {{ movement.pending_tasks_justification }}
                  </div>
                </td>
                <td data-label="Data">{{ formatDate(movement.moved_at, '-') }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </section>

  <ConfirmModal
    :show="Boolean(confirmAction)"
    :busy="actionLoading"
    :title="confirmTitle"
    :message="confirmMessage"
    @cancel="confirmAction = null"
    @confirm="confirm"
  />
</template>