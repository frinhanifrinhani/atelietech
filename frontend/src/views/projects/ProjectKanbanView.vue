<script setup>
import StageMoveControl from '@/components/StageMoveControl.vue'
import vDialogFocus from '@/components/dialogFocus'
import { computed, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import ProjectForm from '@/components/ProjectForm.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { listClients } from '@/services/clientService'
import { listProjectKanban, moveProject, updateProject } from '@/services/projectService'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const canFilterByClient = computed(() => auth.hasPermission('clients.view'))

const stages = ref([])
const clients = ref([])
const loading = ref(false)
const loadingClients = ref(false)
const message = ref('')
const success = ref('')
const draggedProject = ref(null)
const draggedFromStageId = ref(null)
const movingProjectIds = ref(new Set())
const pendingMove = ref(null)
const selectedProject = ref(null)
const savingProject = ref(false)
const projectFormMessage = ref('')
const projectFormErrors = ref({})
const showJustificationModal = ref(false)
const justification = ref('')
const justificationError = ref('')
let debounceTimer = null

const filters = reactive({
  search: '',
  clientId: '',
  status: 'ATIVO',
})

const hasStages = computed(() => stages.value.length > 0)
const totalProjects = computed(() => stages.value.reduce((total, stage) => total + stage.projects.length, 0))
const canMove = computed(() => auth.hasPermission('projects.move'))
const projectFormClients = computed(() => {
  const currentClient = selectedProject.value?.client
  if (!currentClient || clients.value.some((client) => client.id === currentClient.id)) {
    return clients.value
  }

  return [currentClient, ...clients.value]
})

async function loadClients() {
  loadingClients.value = true

  try {
    const response = await listClients({ per_page: 50, status: 'ATIVO', sort: 'company_name', direction: 'asc' })
    clients.value = response.data || []
  } catch {
    clients.value = []
  } finally {
    loadingClients.value = false
  }
}

async function loadKanban() {
  loading.value = true
  message.value = ''

  try {
    const response = await listProjectKanban({
      search: filters.search || undefined,
      client_id: canFilterByClient.value ? filters.clientId || undefined : undefined,
      status: filters.status || undefined,
    })
    stages.value = (response.stages || []).map(normalizeStage)
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o Kanban.')
  } finally {
    loading.value = false
  }
}

function normalizeStage(stage) {
  return { ...stage, projects: stage.projects || [] }
}

function scheduleLoad() {
  window.clearTimeout(debounceTimer)
  debounceTimer = window.setTimeout(() => { loadKanban() }, 350)
}

function statusLabel(status) {
  return status?.name || status?.slug || 'Nao informado'
}

function openProjectDetail(project) {
  selectedProject.value = project
  projectFormMessage.value = ''
  projectFormErrors.value = {}
}

function closeProjectModal() {
  selectedProject.value = null
  projectFormMessage.value = ''
  projectFormErrors.value = {}
}

function replaceProjectInStages(updatedProject) {
  stages.value = stages.value.map((stage) => ({
    ...stage,
    projects: stage.projects.map((project) => (project.id === updatedProject.id ? updatedProject : project)),
  }))
}

async function saveSelectedProject(payload) {
  if (!selectedProject.value) return

  savingProject.value = true
  projectFormMessage.value = ''
  projectFormErrors.value = {}

  try {
    const updatedProject = await updateProject(selectedProject.value.id, payload)
    replaceProjectInStages(updatedProject)
    selectedProject.value = null
    success.value = 'Projeto atualizado com sucesso.'
  } catch (error) {
    projectFormMessage.value = extractErrorMessage(error, 'Nao foi possivel atualizar o projeto.')
    projectFormErrors.value = extractValidationErrors(error)
  } finally {
    savingProject.value = false
  }
}

function isMoving(projectId) {
  return movingProjectIds.value.has(projectId)
}

function setMoving(projectId, active) {
  const next = new Set(movingProjectIds.value)
  if (active) next.add(projectId)
  else next.delete(projectId)
  movingProjectIds.value = next
}

function canDragProject(project) {
  return canMove.value && project.status?.slug === 'ATIVO' && !isMoving(project.id)
}

function startDrag(project, stageId) {
  if (!canDragProject(project)) return
  draggedProject.value = project
  draggedFromStageId.value = stageId
}

function clearDrag() {
  draggedProject.value = null
  draggedFromStageId.value = null
}

function snapshotStages() {
  return stages.value.map((stage) => ({ ...stage, projects: stage.projects.map((project) => ({ ...project })) }))
}

function restoreStages(snapshot) {
  stages.value = snapshot.map(normalizeStage)
}

function findProjectPosition(projectId) {
  for (const stage of stages.value) {
    const index = stage.projects.findIndex((project) => project.id === projectId)
    if (index >= 0) return { stage, index }
  }
  return null
}

function moveProjectLocally(project, toStageId) {
  const position = findProjectPosition(project.id)
  const destination = stages.value.find((stage) => stage.id === toStageId)
  if (!position || !destination) return

  const [removed] = position.stage.projects.splice(position.index, 1)
  destination.projects.push({
    ...removed,
    current_process_stage: {
      id: destination.id,
      name: destination.name,
      sort_order: destination.sort_order,
      require_completed_tasks: destination.require_completed_tasks,
    },
  })
}

function replaceProject(updatedProject) {
  const position = findProjectPosition(updatedProject.id)
  if (position) position.stage.projects.splice(position.index, 1, updatedProject)
}

function needsJustification(error) {
  const errors = extractValidationErrors(error)
  const messageText = extractErrorMessage(error, '')
  return Boolean(errors.justification?.length) || messageText.toLowerCase().includes('justificativa')
}

async function completeDrop(toStageId) {
  const project = draggedProject.value
  const fromStageId = draggedFromStageId.value
  clearDrag()

  await moveFromBoard(project, fromStageId, toStageId)
}

async function moveFromBoard(project, fromStageId, toStageId) {
  if (!project || fromStageId === toStageId || !canDragProject(project)) return

  const snapshot = snapshotStages()
  message.value = ''
  success.value = ''
  setMoving(project.id, true)
  moveProjectLocally(project, toStageId)

  try {
    const updated = await moveProject(project.id, { to_process_stage_id: toStageId })
    replaceProject(updated)
    success.value = 'Projeto movimentado com sucesso.'
  } catch (error) {
    restoreStages(snapshot)
    if (needsJustification(error)) {
      pendingMove.value = { project, toStageId }
      justification.value = ''
      justificationError.value = ''
      showJustificationModal.value = true
    } else {
      message.value = extractErrorMessage(error, 'Nao foi possivel mover o projeto.')
      if ([404, 409].includes(error.response?.status)) await loadKanban()
    }
  } finally {
    setMoving(project.id, false)
  }
}

async function confirmJustificationMove() {
  if (!pendingMove.value || isMoving(pendingMove.value.project.id)) return

  if (!justification.value.trim()) {
    justificationError.value = 'Informe uma justificativa para continuar.'
    return
  }

  const { project, toStageId } = pendingMove.value
  const snapshot = snapshotStages()
  message.value = ''
  success.value = ''
  justificationError.value = ''
  setMoving(project.id, true)
  moveProjectLocally(project, toStageId)

  try {
    const updated = await moveProject(project.id, {
      to_process_stage_id: toStageId,
      justification: justification.value.trim(),
    })
    replaceProject(updated)
    success.value = 'Projeto movimentado com sucesso.'
    closeJustificationModal()
  } catch (error) {
    restoreStages(snapshot)
    justificationError.value = extractErrorMessage(error, 'Nao foi possivel mover o projeto.')
    if ([404, 409].includes(error.response?.status)) await loadKanban()
  } finally {
    setMoving(project.id, false)
  }
}

function closeJustificationModal() {
  pendingMove.value = null
  showJustificationModal.value = false
  justification.value = ''
  justificationError.value = ''
}

watch(() => [filters.search, filters.clientId, filters.status], scheduleLoad)

onMounted(() => {
  if (canFilterByClient.value) loadClients()
  loadKanban()
})

onBeforeUnmount(() => {
  window.clearTimeout(debounceTimer)
})

defineExpose({ completeDrop, confirmJustificationMove, closeJustificationModal, filters, openProjectDetail, saveSelectedProject, stages, startDrag })
</script>

<template>
  <PageHeader title="Kanban do Processo" subtitle="Projetos distribuidos pelas etapas configuradas">
    <template #actions>
      <RouterLink class="btn btn-outline-primary" to="/projects">Lista</RouterLink>
      <RouterLink v-if="auth.hasPermission('projects.create')" class="btn btn-accent" to="/projects/create">Novo projeto</RouterLink>
    </template>
  </PageHeader>

  <ErrorAlert :message="message" />
  <div v-if="success" class="alert alert-success" role="status">{{ success }}</div>

  <section class="panel module-toolbar mb-3">
    <form class="kanban-filter-bar" @submit.prevent="loadKanban">
      <div class="filter-field filter-field--search">
        <label for="kanban_search" class="form-label">Busca</label>
        <input id="kanban_search" v-model.trim="filters.search" type="search" class="form-control" placeholder="Buscar projetos..." />
      </div>
      <div v-if="canFilterByClient" class="filter-field">
        <label for="kanban_client" class="form-label">Cliente</label>
        <select id="kanban_client" v-model="filters.clientId" class="form-select" :disabled="loadingClients">
          <option value="">Todos</option>
          <option v-for="client in clients" :key="client.id" :value="client.id">{{ client.company_name }}</option>
        </select>
      </div>
      <div class="filter-field">
        <label for="kanban_status" class="form-label">Status</label>
        <select id="kanban_status" v-model="filters.status" class="form-select">
          <option value="ATIVO">Ativos</option>
          <option value="INATIVO">Inativos</option>
          <option value="CONCLUIDO">Concluidos</option>
          <option value="CANCELADO">Cancelados</option>
          <option value="ALL">Todos</option>
        </select>
      </div>
      <button type="submit" class="btn btn-outline-primary filter-submit" :disabled="loading">Buscar</button>
    </form>
  </section>

  <section class="panel kanban-panel">
    <div class="table-panel-header">
      <div>
        <div class="fw-semibold">Quadro operacional</div>
        <div class="small text-muted-strong">{{ totalProjects }} projeto{{ totalProjects === 1 ? '' : 's' }} encontrado{{ totalProjects === 1 ? '' : 's' }}</div>
      </div>
      <span v-if="!canMove" class="small text-muted-strong">Somente leitura</span>
    </div>

    <div v-if="loading" class="p-4"><LoadingSpinner label="Carregando Kanban" /></div>

    <div v-else-if="!hasStages" class="kanban-empty-state">
      <div class="fw-semibold mb-1">Nao existem etapas ativas configuradas.</div>
      <div class="text-muted-strong mb-3">Configure ao menos uma etapa do processo para utilizar o Kanban.</div>
      <RouterLink v-if="auth.hasPermission('process_stages.view')" class="btn btn-outline-primary" to="/process-stages">Ver etapas</RouterLink>
    </div>

    <div v-else-if="totalProjects === 0" class="kanban-empty-state">
      <div class="fw-semibold mb-1">Nenhum projeto encontrado.</div>
      <div class="text-muted-strong mb-3">Crie um projeto para comecar a utilizar o Kanban.</div>
      <RouterLink v-if="auth.hasPermission('projects.create')" class="btn btn-accent" to="/projects/create">Novo projeto</RouterLink>
    </div>

    <div v-else class="kanban-board" data-test="kanban-board">
      <section v-for="stage in stages" :key="stage.id" class="kanban-column" data-test="kanban-column" @dragover.prevent @drop.prevent="completeDrop(stage.id)">
        <header class="kanban-column-header">
          <h2>{{ stage.name }}</h2>
          <span>{{ stage.projects.length }}</span>
        </header>

        <div class="kanban-card-list">
          <div v-if="stage.projects.length === 0" class="kanban-column-empty">Nenhum projeto nesta etapa</div>
          <article
            v-for="project in stage.projects"
            :key="project.id"
            class="kanban-card"
            :class="{ 'kanban-card--moving': isMoving(project.id), 'kanban-card--readonly': !canDragProject(project) }"
            :draggable="canDragProject(project)"
            data-test="kanban-card"
            @dragstart="startDrag(project, stage.id)"
            @dragend="clearDrag"
          >
            <button type="button" class="kanban-card-link kanban-card-button" @click="openProjectDetail(project)">
              <span class="kanban-card-title">{{ project.name }}</span>
              <span class="kanban-card-client">{{ project.client?.company_name || 'Cliente nao informado' }}</span>
              <span class="kanban-card-meta">Iteracao {{ project.iteration_number || 1 }}</span>
              <StatusBadge :active="project.status?.slug === 'ATIVO'" :label="statusLabel(project.status)" />
            </button>
            <StageMoveControl v-if="canDragProject(project) || isMoving(project.id)" :stages="stages" :current-stage-id="stage.id" :item-name="project.name" :busy="isMoving(project.id)" @move="moveFromBoard(project, stage.id, $event)" />
            <span v-if="isMoving(project.id)" class="kanban-card-loading">Movendo...</span>
          </article>
        </div>
      </section>
    </div>
  </section>

  <Teleport to="body">
    <div v-if="selectedProject" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" :aria-label="selectedProject.name" v-dialog-focus="closeProjectModal">
      <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <div class="text-muted-strong small mb-1">Projeto</div>
              <h2 class="modal-title fs-5">{{ selectedProject.name }}</h2>
            </div>
            <button type="button" class="btn-close" aria-label="Fechar" @click="closeProjectModal"></button>
          </div>
          <div class="modal-body">
            <ProjectForm
              mode="edit"
              :clients="projectFormClients"
              :initial-value="selectedProject"
              :loading="savingProject"
              :errors="projectFormErrors"
              :message="projectFormMessage"
              :cancel-to="null"
              :show-header="false"
              @submit="saveSelectedProject"
              @cancel="closeProjectModal"
            />
          </div>
        </div>
      </div>
    </div>
    <div v-if="selectedProject" class="modal-backdrop fade show"></div>
  </Teleport>

  <div v-if="showJustificationModal" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-label="Justificar movimentação do projeto" v-dialog-focus="() => { if (!isMoving(pendingMove?.project.id)) closeJustificationModal() }">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form @submit.prevent="confirmJustificationMove">
          <div class="modal-header">
            <h2 class="modal-title fs-5">Mover projeto</h2>
            <button type="button" class="btn-close" aria-label="Fechar" :disabled="isMoving(pendingMove?.project.id)" @click="closeJustificationModal"></button>
          </div>
          <div class="modal-body">
            <p class="text-muted-strong">Existem tarefas pendentes nesta etapa. Para continuar, informe uma justificativa.</p>
            <label for="kanban_justification" class="form-label">Justificativa</label>
            <textarea id="kanban_justification" v-model.trim="justification" class="form-control" rows="4" required :disabled="isMoving(pendingMove?.project.id)" :aria-invalid="Boolean(justificationError)" :aria-describedby="justificationError ? 'kanban_justification_error' : undefined"></textarea>
            <div v-if="justificationError" id="kanban_justification_error" role="alert" class="text-danger small mt-2">{{ justificationError }}</div>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-outline-secondary" :disabled="isMoving(pendingMove?.project.id)" @click="closeJustificationModal">Cancelar</button>
            <button type="submit" class="btn btn-accent" :disabled="isMoving(pendingMove?.project.id)">Confirmar movimentação</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <div v-if="showJustificationModal" class="modal-backdrop fade show"></div>
</template>


