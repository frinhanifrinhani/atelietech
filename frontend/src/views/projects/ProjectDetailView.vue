<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import TaskForm from '@/components/TaskForm.vue'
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
import {
  addTaskCollaborator,
  assignTaskResponsible,
  createTask,
  deleteTask,
  listProjectTaskKanban,
  moveTask,
  removeTaskCollaborator,
  removeTaskResponsible,
  updateTask,
} from '@/services/taskService'
import { listUsers } from '@/services/userService'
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
const taskStages = ref([])
const users = ref([])
const loadingTasks = ref(false)
const taskMessage = ref('')
const taskSuccess = ref('')
const showTaskForm = ref(false)
const editingTask = ref(null)
const selectedTask = ref(null)
const taskViewMode = ref('kanban')
const draggedTask = ref(null)
const draggedFromWorkflowStageId = ref(null)
const movingTaskIds = ref(new Set())
const savingTask = ref(false)
const taskErrors = ref({})
const taskFormMessage = ref('')
const confirmTask = ref(null)
const assignmentForm = reactive({
  responsible_user_id: '',
  collaborator_user_id: '',
  responsible_query: '',
  collaborator_query: '',
  collaborator_preview_ids: [],
})

const moveForm = reactive({
  to_process_stage_id: '',
  justification: '',
})

const isActive = computed(() => project.value?.status?.slug === 'ATIVO')
const canToggleStatus = computed(() => ['ATIVO', 'INATIVO'].includes(project.value?.status?.slug))
const statusLabel = computed(() => project.value?.status?.name || project.value?.status?.slug || 'Nao informado')
const taskFormMode = computed(() => (editingTask.value ? 'edit' : 'create'))
const taskFormTitle = computed(() => (taskFormMode.value === 'create' ? 'Nova tarefa' : 'Editar tarefa'))
const canMoveTasks = computed(() => auth.hasPermission('tasks.move'))
const allTasks = computed(() => taskStages.value.flatMap((stage) => stage.tasks || []))
const activeUsers = computed(() => users.value.filter((user) => user.is_active))
const detailCollaboratorOptions = computed(() => activeUsers.value.filter((user) => (
  user.id !== Number(assignmentForm.responsible_user_id)
    && !selectedTask.value?.collaborators?.some((collaborator) => collaborator.id === user.id)
)))
const detailResponsiblePreview = computed(() => activeUsers.value.find((user) => user.id === Number(assignmentForm.responsible_user_id)))
const detailCollaboratorPreviews = computed(() => assignmentForm.collaborator_preview_ids
  .map((userId) => activeUsers.value.find((user) => user.id === Number(userId)))
  .filter(Boolean))
const responsibleActionLabel = computed(() => (selectedTask.value?.responsible ? 'Alterar responsável' : 'Adicionar responsável'))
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

async function loadUsers() {
  if (!auth.hasPermission('tasks.create') && !auth.hasPermission('tasks.assign')) {
    return
  }

  try {
    const response = await listUsers({ per_page: 50, status: 'active', sort: 'name', direction: 'asc' })
    users.value = response.data || []
  } catch {
    users.value = []
  }
}

async function loadTasks() {
  if (!project.value || !auth.hasPermission('tasks.view')) {
    return
  }

  loadingTasks.value = true
  taskMessage.value = ''

  try {
    const response = await listProjectTaskKanban(project.value.id)
    taskStages.value = (response.stages || []).map((stage) => ({ ...stage, tasks: stage.tasks || [] }))
  } catch (error) {
    taskMessage.value = extractErrorMessage(error, 'Nao foi possivel carregar tarefas.')
  } finally {
    loadingTasks.value = false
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

function openCreateTaskForm() {
  editingTask.value = null
  taskErrors.value = {}
  taskFormMessage.value = ''
  showTaskForm.value = true
}

function openEditTaskForm(task) {
  editingTask.value = task
  taskErrors.value = {}
  taskFormMessage.value = ''
  showTaskForm.value = true
}

function closeTaskForm() {
  editingTask.value = null
  taskErrors.value = {}
  taskFormMessage.value = ''
  showTaskForm.value = false
}

async function submitTask(payload) {
  if (!project.value) return

  savingTask.value = true
  taskErrors.value = {}
  taskFormMessage.value = ''
  taskSuccess.value = ''

  try {
    if (editingTask.value) {
      await updateTask(editingTask.value.id, payload)
      taskSuccess.value = 'Tarefa atualizada com sucesso.'
    } else {
      await createTask({ ...payload, project_id: project.value.id })
      taskSuccess.value = 'Tarefa cadastrada com sucesso.'
    }
    closeTaskForm()
    await loadTasks()
  } catch (error) {
    taskErrors.value = error.response?.data?.errors || {}
    taskFormMessage.value = Object.keys(taskErrors.value).length ? '' : extractErrorMessage(error)
  } finally {
    savingTask.value = false
  }
}

function isMovingTask(taskId) {
  return movingTaskIds.value.has(taskId)
}

function setMovingTask(taskId, active) {
  const next = new Set(movingTaskIds.value)
  if (active) next.add(taskId)
  else next.delete(taskId)
  movingTaskIds.value = next
}

function canDragTask(task) {
  return canMoveTasks.value && !isMovingTask(task.id)
}

function startTaskDrag(task, workflowStageId) {
  if (!canDragTask(task)) return
  draggedTask.value = task
  draggedFromWorkflowStageId.value = workflowStageId
}

function clearTaskDrag() {
  draggedTask.value = null
  draggedFromWorkflowStageId.value = null
}

function userOptionLabel(user) {
  return user?.name || ''
}

function findUserByAutocomplete(value, options = activeUsers.value) {
  const normalized = value.trim().toLowerCase()
  return options.find((user) => [user.name, userOptionLabel(user)]
    .filter(Boolean)
    .some((label) => label.toLowerCase() === normalized))
}

function findUsersByAutocompleteList(value, options = activeUsers.value) {
  return value
    .split(',')
    .map((item) => findUserByAutocomplete(item, options))
    .filter(Boolean)
}

function syncDetailCollaboratorPreviews() {
  const selectedIds = findUsersByAutocompleteList(assignmentForm.collaborator_query, detailCollaboratorOptions.value)
    .map((user) => user.id)
  assignmentForm.collaborator_preview_ids = [...assignmentForm.collaborator_preview_ids, ...selectedIds]
    .filter((userId, index, ids) => ids.indexOf(userId) === index)
  if (selectedIds.length) assignmentForm.collaborator_query = ''
}

function removeDetailCollaboratorPreview(userId) {
  assignmentForm.collaborator_preview_ids = assignmentForm.collaborator_preview_ids.filter((id) => id !== userId)
  assignmentForm.collaborator_query = ''
}

function removeDetailResponsiblePreview() {
  assignmentForm.responsible_user_id = ''
  assignmentForm.responsible_query = ''
}

function formatDetailCollaboratorOnComma(event) {
  if (event.key !== ',') return

  event.preventDefault()
  syncDetailCollaboratorPreviews()
  assignmentForm.collaborator_query = ''
}

function selectDetailResponsible() {
  if (!assignmentForm.responsible_query.trim()) {
    return
  }

  const user = findUserByAutocomplete(assignmentForm.responsible_query)
  assignmentForm.responsible_user_id = user?.id || ''
  if (user) assignmentForm.responsible_query = ''
}

function snapshotTaskStages() {
  return taskStages.value.map((stage) => ({ ...stage, tasks: stage.tasks.map((task) => ({ ...task })) }))
}

function restoreTaskStages(snapshot) {
  taskStages.value = snapshot.map((stage) => ({ ...stage, tasks: stage.tasks || [] }))
}

function findTaskPosition(taskId) {
  for (const stage of taskStages.value) {
    const index = stage.tasks.findIndex((task) => task.id === taskId)
    if (index >= 0) return { stage, index }
  }
  return null
}

function moveTaskLocally(task, toWorkflowStageId) {
  const position = findTaskPosition(task.id)
  const destination = taskStages.value.find((stage) => stage.id === toWorkflowStageId)
  if (!position || !destination) return

  const [removed] = position.stage.tasks.splice(position.index, 1)
  destination.tasks.push({
    ...removed,
    workflow_stage: {
      id: destination.id,
      name: destination.name,
      sort_order: destination.sort_order,
      is_initial: destination.is_initial,
      is_final: destination.is_final,
    },
  })
}

function replaceTask(updatedTask) {
  const position = findTaskPosition(updatedTask.id)
  if (position) position.stage.tasks.splice(position.index, 1, updatedTask)
}

async function completeTaskDrop(toWorkflowStageId) {
  const task = draggedTask.value
  const fromWorkflowStageId = draggedFromWorkflowStageId.value
  clearTaskDrag()

  if (!task || fromWorkflowStageId === toWorkflowStageId || !canDragTask(task)) return

  const snapshot = snapshotTaskStages()
  taskMessage.value = ''
  taskSuccess.value = ''
  setMovingTask(task.id, true)
  moveTaskLocally(task, toWorkflowStageId)

  try {
    const updated = await moveTask(task.id, toWorkflowStageId)
    replaceTask(updated)
    taskSuccess.value = 'Tarefa movimentada com sucesso.'
  } catch (error) {
    restoreTaskStages(snapshot)
    taskMessage.value = extractErrorMessage(error, 'Nao foi possivel mover a tarefa.')
  } finally {
    setMovingTask(task.id, false)
  }
}

async function saveResponsible() {
  if (!selectedTask.value) return

  selectDetailResponsible()
  if (!assignmentForm.responsible_user_id) return

  const taskId = selectedTask.value.id
  const updated = await assignTaskResponsible(taskId, Number(assignmentForm.responsible_user_id))
  selectedTask.value = updated
  assignmentForm.responsible_user_id = ''
  assignmentForm.responsible_query = ''
  await loadTasks()
}

async function addCollaboratorToSelectedTask() {
  if (!selectedTask.value) return

  syncDetailCollaboratorPreviews()
  const collaborators = detailCollaboratorPreviews.value.filter((user) => (
    !selectedTask.value.collaborators?.some((collaborator) => collaborator.id === user.id)
  ))
  if (!collaborators.length) return

  let updated = selectedTask.value
  for (const user of collaborators) {
    updated = await addTaskCollaborator(updated.id, Number(user.id))
  }

  selectedTask.value = updated
  assignmentForm.collaborator_user_id = ''
  assignmentForm.collaborator_query = ''
  assignmentForm.collaborator_preview_ids = []
  await loadTasks()
}

async function removeResponsibleFromSelectedTask() {
  if (!selectedTask.value) return

  selectedTask.value = await removeTaskResponsible(selectedTask.value.id)
  assignmentForm.responsible_user_id = ''
  assignmentForm.responsible_query = ''
  await loadTasks()
}

async function removeCollaboratorFromSelectedTask(userId) {
  if (!selectedTask.value) return

  selectedTask.value = await removeTaskCollaborator(selectedTask.value.id, userId)
  await loadTasks()
}

function openTaskDetail(task) {
  selectedTask.value = task
  assignmentForm.responsible_user_id = ''
  assignmentForm.responsible_query = ''
  assignmentForm.collaborator_user_id = ''
  assignmentForm.collaborator_query = ''
  assignmentForm.collaborator_preview_ids = []
}

async function confirmDeleteTask() {
  if (!confirmTask.value) return

  await deleteTask(confirmTask.value.id)
  taskSuccess.value = 'Tarefa excluida com sucesso.'
  confirmTask.value = null
  selectedTask.value = null
  await loadTasks()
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
  await Promise.all([loadStages(), loadMovements(), loadUsers(), loadTasks()])
})

defineExpose({ completeTaskDrop, startTaskDrag, taskStages, allTasks, openTaskDetail, submitTask })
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

  <section v-if="project && auth.hasPermission('tasks.view')" class="panel mt-3 task-workspace">
    <div class="table-panel-header">
      <div>
        <div class="fw-semibold">Tarefas</div>
        <div class="small text-muted-strong">
          Projeto: {{ project.name }} | Iteracao {{ project.iteration_number }} | Etapa: {{ project.current_process_stage?.name || 'Nao informado' }}
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <span v-if="!canMoveTasks" class="small text-muted-strong align-self-center">Somente leitura</span>
        <div class="btn-group" role="group" aria-label="Modo de visualizacao das tarefas">
          <button type="button" class="btn btn-sm" :class="taskViewMode === 'kanban' ? 'btn-primary' : 'btn-outline-primary'" @click="taskViewMode = 'kanban'">Kanban</button>
          <button type="button" class="btn btn-sm" :class="taskViewMode === 'list' ? 'btn-primary' : 'btn-outline-primary'" @click="taskViewMode = 'list'">Lista</button>
        </div>
        <button v-if="auth.hasPermission('tasks.create')" type="button" class="btn btn-accent btn-sm" @click="openCreateTaskForm">Nova Tarefa</button>
      </div>
    </div>

    <ErrorAlert :message="taskMessage" />
    <div v-if="taskSuccess" class="alert alert-success mx-3 mt-3">{{ taskSuccess }}</div>

    <Teleport to="body">
      <div v-if="showTaskForm" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
          <div class="modal-content">
            <div class="modal-header">
              <div>
                <h2 class="modal-title fs-5">{{ taskFormTitle }}</h2>
                <p class="text-muted-strong mb-0">A tarefa sera vinculada a iteracao e etapa atuais do projeto</p>
              </div>
              <button type="button" class="btn-close" :disabled="savingTask" @click="closeTaskForm"></button>
            </div>
            <div class="modal-body p-0">
              <TaskForm
                class="task-form--modal"
                :mode="taskFormMode"
                :initial-value="editingTask || {}"
                :users="users"
                :loading="savingTask"
                :errors="taskErrors"
                :message="taskFormMessage"
                :show-header="false"
                @submit="submitTask"
                @cancel="closeTaskForm"
              />
            </div>
          </div>
        </div>
      </div>
      <div v-if="showTaskForm" class="modal-backdrop fade show"></div>
    </Teleport>

    <div v-if="loadingTasks" class="p-4"><LoadingSpinner label="Carregando tarefas" /></div>
    <div v-else-if="!taskStages.length" class="kanban-empty-state">Nenhuma raia ativa configurada para tarefas.</div>
    <div v-else-if="!allTasks.length" class="kanban-empty-state">
      <div class="fw-semibold mb-1">Nenhuma tarefa cadastrada nesta etapa.</div>
      <button v-if="auth.hasPermission('tasks.create')" type="button" class="btn btn-accent mt-2" @click="openCreateTaskForm">Nova Tarefa</button>
    </div>

    <div v-else-if="taskViewMode === 'kanban'" class="kanban-board task-kanban-board" data-test="task-kanban-board">
      <section v-for="stage in taskStages" :key="stage.id" class="kanban-column" data-test="task-kanban-column" @dragover.prevent @drop.prevent="completeTaskDrop(stage.id)">
        <header class="kanban-column-header">
          <h2>{{ stage.name }}</h2>
          <span>{{ stage.tasks.length }}</span>
        </header>
        <div class="kanban-card-list">
          <div v-if="stage.tasks.length === 0" class="kanban-column-empty">Nenhuma tarefa nesta raia</div>
          <article
            v-for="task in stage.tasks"
            :key="task.id"
            class="kanban-card"
            :class="{ 'kanban-card--moving': isMovingTask(task.id), 'kanban-card--readonly': !canDragTask(task) }"
            :draggable="canDragTask(task)"
            data-test="task-kanban-card"
            @dragstart="startTaskDrag(task, stage.id)"
            @dragend="clearTaskDrag"
          >
            <button type="button" class="kanban-card-link kanban-card-button" @click="openTaskDetail(task)">
              <span class="kanban-card-title">{{ task.title }}</span>
              <span class="kanban-card-client">{{ task.responsible?.name || 'Sem responsavel' }}</span>
              <span class="kanban-card-meta">{{ task.task_code }}</span>
              <StatusBadge :active="task.status?.slug !== 'CANCELADA'" :label="task.status?.name || task.status?.slug" />
            </button>
            <span v-if="isMovingTask(task.id)" class="kanban-card-loading">Movendo...</span>
          </article>
        </div>
      </section>
    </div>

    <div v-else-if="allTasks.length" class="client-list-wrap">
      <table class="table client-table task-table align-middle mb-0">
        <thead>
          <tr>
            <th>Tarefa</th>
            <th>Raia</th>
            <th>Status</th>
            <th>Responsavel</th>
            <th class="text-end">Acoes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="task in allTasks" :key="task.id">
            <td data-label="Tarefa">
              <button type="button" class="table-primary-link border-0 bg-transparent p-0" @click="openTaskDetail(task)">{{ task.task_code }} - {{ task.title }}</button>
            </td>
            <td data-label="Raia">{{ task.workflow_stage?.name || '-' }}</td>
            <td data-label="Status">{{ task.status?.name || '-' }}</td>
            <td data-label="Responsavel">{{ task.responsible?.name || 'Sem responsavel' }}</td>
            <td data-label="Acoes" class="text-end">
              <button v-if="auth.hasPermission('tasks.update')" type="button" class="btn btn-sm btn-outline-primary me-2" @click="openEditTaskForm(task)">Editar</button>
              <button v-if="auth.hasPermission('tasks.delete')" type="button" class="btn btn-sm btn-outline-danger" @click="confirmTask = task">Excluir</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <Teleport to="body">
    <div v-if="selectedTask" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
      <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <div class="text-muted-strong small mb-1">{{ selectedTask.task_code }}</div>
              <h2 class="modal-title fs-5">{{ selectedTask.title }}</h2>
            </div>
            <button type="button" class="btn-close" @click="selectedTask = null"></button>
          </div>
          <div class="modal-body">
            <section class="entity-detail task-detail-modal">
              <div class="entity-summary task-modal-summary">
                <div class="d-flex flex-wrap gap-2">
                  <StatusBadge :active="selectedTask.status?.slug !== 'CANCELADA'" :label="selectedTask.status?.name || selectedTask.status?.slug" />
                  <span>{{ selectedTask.workflow_stage?.name || 'Raia nao informada' }}</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                  <button v-if="auth.hasPermission('tasks.update')" type="button" class="btn btn-outline-primary btn-sm" @click="openEditTaskForm(selectedTask)">Editar</button>
                  <button v-if="auth.hasPermission('tasks.delete')" type="button" class="btn btn-outline-danger btn-sm" @click="confirmTask = selectedTask">Excluir</button>
                </div>
              </div>
              <div class="detail-grid">
                <div class="detail-item"><div class="text-muted-strong small mb-1">Projeto</div><div>{{ selectedTask.project?.name || project.name }}</div></div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Iteracao</div><div>{{ selectedTask.iteration_number }}</div></div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Etapa</div><div>{{ selectedTask.process_stage?.name || '-' }}</div></div>
                <div class="detail-item">
                  <div class="text-muted-strong small mb-1">Responsavel</div>
                  <div class="d-flex flex-wrap gap-2">
                    <span v-if="!selectedTask.responsible">Sem responsavel</span>
                    <span v-else class="rule-badge">
                      {{ selectedTask.responsible.name }}
                      <button v-if="auth.hasPermission('tasks.assign')" type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeResponsibleFromSelectedTask">Remover</button>
                    </span>
                  </div>
                </div>
                <div class="detail-item detail-item--wide">
                  <div class="text-muted-strong small mb-1">Colaboradores</div>
                  <div class="d-flex flex-wrap gap-2">
                    <span v-if="!selectedTask.collaborators?.length">Nenhum colaborador</span>
                    <span v-for="user in selectedTask.collaborators" :key="user.id" class="rule-badge">
                      {{ user.name }}
                      <button v-if="auth.hasPermission('tasks.assign')" type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeCollaboratorFromSelectedTask(user.id)">Remover</button>
                    </span>
                  </div>
                </div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Abertura</div><div>{{ formatDate(selectedTask.opened_at, '-') }}</div></div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Inicio</div><div>{{ formatDate(selectedTask.started_at, '-') }}</div></div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Conclusao</div><div>{{ formatDate(selectedTask.completed_at, '-') }}</div></div>
                <div class="detail-item detail-item--wide"><div class="text-muted-strong small mb-1">Descricao</div><div>{{ selectedTask.description || 'Nao informado' }}</div></div>
                <div v-if="auth.hasPermission('tasks.assign')" class="detail-item detail-item--wide">
                  <div class="task-assignment-panel">
                    <div class="task-assignment-field">
                      <label for="task_detail_responsible" class="form-label">Responsavel</label>
                      <div class="assignee-autocomplete">
                        <span v-if="detailResponsiblePreview" class="rule-badge">
                          {{ detailResponsiblePreview.name }}
                          <button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeDetailResponsiblePreview">Remover</button>
                        </span>
                        <input
                          id="task_detail_responsible"
                          v-model="assignmentForm.responsible_query"
                          type="text"
                          list="task_detail_responsible_options"
                          placeholder="Digite para buscar"
                          @input="selectDetailResponsible"
                          @change="selectDetailResponsible"
                          @blur="selectDetailResponsible"
                        />
                      </div>
                      <datalist id="task_detail_responsible_options">
                        <option v-for="user in activeUsers" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option>
                      </datalist>
                    </div>
                    <div class="task-assignment-action">
                      <button type="button" class="btn btn-outline-primary task-assignment-button" @click="saveResponsible">{{ responsibleActionLabel }}</button>
                    </div>
                    <div class="task-assignment-field">
                      <label for="task_detail_collaborator" class="form-label">Colaborador</label>
                      <div class="assignee-autocomplete">
                        <span v-for="user in detailCollaboratorPreviews" :key="user.id" class="rule-badge">
                          {{ user.name }}
                          <button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeDetailCollaboratorPreview(user.id)">Remover</button>
                        </span>
                        <input
                          id="task_detail_collaborator"
                          v-model="assignmentForm.collaborator_query"
                          type="text"
                          list="task_detail_collaborator_options"
                          placeholder="Informe um ou mais colaboradores"
                          @input="syncDetailCollaboratorPreviews"
                          @keydown="formatDetailCollaboratorOnComma"
                          @change="syncDetailCollaboratorPreviews"
                          @blur="syncDetailCollaboratorPreviews"
                          @keydown.enter.prevent="addCollaboratorToSelectedTask"
                        />
                      </div>
                      <datalist id="task_detail_collaborator_options">
                        <option v-for="user in detailCollaboratorOptions" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option>
                      </datalist>
                    </div>
                    <div class="task-assignment-action">
                      <button type="button" class="btn btn-outline-primary task-assignment-button" @click="addCollaboratorToSelectedTask">Adicionar colaborador(es)</button>
                    </div>
                  </div>
                </div>
              </div>
            </section>
          </div>
        </div>
      </div>
    </div>
    <div v-if="selectedTask" class="modal-backdrop fade show"></div>
  </Teleport>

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

  <ConfirmModal
    :show="Boolean(confirmTask)"
    :busy="false"
    title="Excluir tarefa"
    :message="`Deseja realmente excluir a tarefa ${confirmTask?.title}?`"
    @cancel="confirmTask = null"
    @confirm="confirmDeleteTask"
  />
</template>
