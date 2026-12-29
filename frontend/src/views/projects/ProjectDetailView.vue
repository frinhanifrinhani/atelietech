<script setup>
import StageMoveControl from '@/components/StageMoveControl.vue'
import ProjectSprints from '@/components/ProjectSprints.vue'
import MovementHistory from '@/components/MovementHistory.vue'
import { listProjectSprints, listTaskSprints } from '@/services/sprintService'
import vDialogFocus from '@/components/dialogFocus'
import { computed, nextTick, onMounted, reactive, ref } from 'vue'
import { useRoute } from 'vue-router'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import SubtaskForm from '@/components/SubtaskForm.vue'
import TaskForm from '@/components/TaskForm.vue'
import {
  ALLOWED_ATTACHMENT_EXTENSIONS,
  deleteAttachment,
  downloadAttachment,
  listTaskAttachments,
  uploadTaskAttachment,
} from '@/services/attachmentService'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import { listProcessStages } from '@/services/processStageService'
import {
  addProjectParticipant,
  listProjectParticipants,
  listProjectParticipantCandidates,
  removeProjectParticipant,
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
import {
  addSubtaskCollaborator,
  assignSubtaskResponsible,
  cancelSubtask,
  completeSubtask,
  createSubtask,
  deleteSubtask,
  listTaskSubtasks,
  removeSubtaskCollaborator,
  removeSubtaskResponsible,
  reopenSubtask,
  updateSubtask,
} from '@/services/subtaskService'
import { listTaskAssignees } from '@/services/userService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'
import { validateAttachment } from '@/utils/attachmentUtils'

const auth = useAuthStore()
const route = useRoute()

const participants = ref([])
const participantCandidates = ref([])
const participantQuery = ref('')
const selectedParticipantIds = ref([])
const selectedParticipants = computed(() => participantCandidates.value.filter(user => selectedParticipantIds.value.includes(user.id)))
const participantError = ref('')
const participantBusy = ref(false)
const availableParticipants = computed(() => participantCandidates.value.filter(user => !participants.value.some(item => item.id === user.id)))
async function loadParticipants() {
  if (!auth.hasPermission('projects.participants')) return
  try {
    participants.value = await listProjectParticipants(project.value.id)
    if (auth.hasPermission('projects.create')) participantCandidates.value = await listProjectParticipantCandidates(project.value.id)
  } catch (error) { participantError.value = extractErrorMessage(error, 'Não foi possível carregar os participantes.') }
}
function selectParticipant() {
  const selected = findUsersByAutocompleteList(participantQuery.value, availableParticipants.value)
  if (selected.length) {
    selectedParticipantIds.value = [...new Set([...selectedParticipantIds.value, ...selected.map(user => user.id)])]
    participantQuery.value = ''
  }
}
async function changeParticipant(userId, remove = false) {
  if (!remove) {
    selectParticipant()
    if (!selectedParticipantIds.value.length) return
  }
  participantBusy.value = true
  participantError.value = ''
  try {
    participants.value = remove ? await removeProjectParticipant(project.value.id, userId) : await addProjectParticipant(project.value.id, selectedParticipantIds.value)
    if (!remove) { selectedParticipantIds.value = []; participantQuery.value = '' }
  } catch (error) { participantError.value = extractErrorMessage(error, 'Não foi possível atualizar os participantes.') }
  finally { participantBusy.value = false }
}
const project = ref(null)
const projectSprints = ref(null)
const sprints = ref([])
const taskSprints = ref([])
const filterSprints = ref([])
const selectedSprintId = ref('')
const currentSprintLabel = ref('Não informada')
const sprintError = ref('')
const taskSprintError = ref('')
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
const cancellationNotes = ref('')
const cancellationError = ref('')
const showMoveForm = ref(false)
const taskStages = ref([])
const users = ref([])
const loadingTasks = ref(false)
const taskMessage = ref('')
const taskSuccess = ref('')
const showTaskForm = ref(false)
const selectedTask = ref(null)
const movingToSprint = ref(false)
const nextTaskSprint = computed(() => {
  const number = selectedTask.value?.sprint?.number
  if (!Number.isInteger(number)) return null
  return taskSprints.value.filter((sprint) => ['PLANEJAMENTO', 'INICIADA'].includes(sprint.status) && Number.isInteger(sprint.number) && sprint.number > number)
    .sort((a, b) => a.number - b.number)[0] || null
})
const taskDraft = reactive({ title: '', description: '' })
const taskOriginal = reactive({ title: '', description: '' })
const taskDirty = computed(() => taskDraft.title !== taskOriginal.title || taskDraft.description !== taskOriginal.description)
const savingTaskDetails = ref(false)
const detailMessage = ref('')
const detailErrors = ref({})
const detailSuccess = ref('')
const confirmDiscardTask = ref(false)
const taskUploadWarning = ref('')
const taskViewMode = ref('kanban')
const draggedTask = ref(null)
const draggedFromWorkflowStageId = ref(null)
const movingTaskIds = ref(new Set())
const pendingTaskMove = ref(null)
const savingTask = ref(false)
const taskErrors = ref({})
const taskFormMessage = ref('')
const confirmTask = ref(null)
const subtasks = ref([])
const loadingSubtasks = ref(false)
const subtaskMessage = ref('')
const subtaskSuccess = ref('')
const showSubtaskForm = ref(false)
const editingSubtask = ref(null)
const savingSubtask = ref(false)
const subtaskErrors = ref({})
const subtaskFormMessage = ref('')
const confirmSubtask = ref(null)
const subtaskBusyIds = ref(new Set())
const attachments = ref([])
const loadingAttachments = ref(false)
const attachmentMessage = ref('')
const attachmentSuccess = ref('')
const attachmentFile = ref(null)
const uploadingAttachment = ref(false)
const downloadingAttachmentIds = ref(new Set())
const confirmAttachment = ref(null)
const subtaskAssignmentForm = reactive({
  subtask_id: '',
  responsible_user_id: '',
  responsible_query: '',
  collaborator_query: '',
  collaborator_preview_ids: [],
})
const assignmentForm = reactive({
  responsible_user_id: '',
  collaborator_user_id: '',
  responsible_query: '',
  collaborator_query: '',
  collaborator_preview_ids: [],
})

const taskSection = ref(null)
const moveError = ref('')
const moveBlockedByTasks = ref(false)
const justificationRequired = ref(false)
const moveForm = reactive({
  to_process_stage_id: '',
  justification: '',
})

const isActive = computed(() => project.value?.status?.slug === 'ATIVO')
const isTerminal = computed(() => ['CONCLUIDO', 'CANCELADO'].includes(project.value?.status?.slug))
function canOperate(permission) { return isActive.value && auth.hasPermission(permission) }
const canToggleStatus = computed(() => ['ATIVO', 'INATIVO'].includes(project.value?.status?.slug))
const statusLabel = computed(() => project.value?.status?.name || project.value?.status?.slug || 'Nao informado')
const canManageProject = computed(() => ['update', 'delete'].some((action) => auth.hasPermission('projects.' + action))
  || (!isTerminal.value && ['complete', 'cancel'].some((action) => auth.hasPermission('projects.' + action)))
  || (canToggleStatus.value && auth.hasPermission('projects.inactivate')))
const taskFormMode = 'create'
const taskFormTitle = 'Nova tarefa'
const canMoveTasks = computed(() => canOperate('tasks.move'))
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
const subtaskFormMode = computed(() => (editingSubtask.value ? 'edit' : 'create'))
const subtaskFormTitle = computed(() => (editingSubtask.value ? 'Editar subtarefa' : 'Nova subtarefa'))
const subtaskCounts = computed(() => ({
  total: subtasks.value.length,
  completed: subtasks.value.filter((subtask) => subtask.status?.slug === 'CONCLUIDA').length,
  pending: subtasks.value.filter((subtask) => subtask.status?.slug === 'PENDENTE').length,
  cancelled: subtasks.value.filter((subtask) => subtask.status?.slug === 'CANCELADA').length,
}))
const selectedSubtaskAssignment = computed(() => subtasks.value.find((subtask) => subtask.id === Number(subtaskAssignmentForm.subtask_id)))
const subtaskResponsiblePreview = computed(() => activeUsers.value.find((user) => user.id === Number(subtaskAssignmentForm.responsible_user_id)))
const subtaskCollaboratorOptions = computed(() => activeUsers.value.filter((user) => (
  user.id !== Number(subtaskAssignmentForm.responsible_user_id)
    && !selectedSubtaskAssignment.value?.collaborators?.some((collaborator) => collaborator.id === user.id)
)))
const subtaskCollaboratorPreviews = computed(() => subtaskAssignmentForm.collaborator_preview_ids
  .map((userId) => activeUsers.value.find((user) => user.id === Number(userId)))
  .filter(Boolean))
const attachmentAccept = computed(() => ALLOWED_ATTACHMENT_EXTENSIONS.map((extension) => `.${extension}`).join(','))
const confirmAttachmentMessage = computed(() => `Deseja excluir o anexo "${confirmAttachment.value?.original_name || ''}"? O arquivo deixara de ficar disponivel no sistema.`)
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
  if (!project.value || !auth.hasPermission('projects.history')) {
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
  if (!project.value || !['tasks.create', 'tasks.assign', 'subtasks.create', 'subtasks.assign'].some((permission) => auth.hasPermission(permission))) {
    return
  }

  try {
    users.value = await listTaskAssignees(project.value.id)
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
    const response = await listProjectTaskKanban(project.value.id, selectedSprintId.value ? { sprint_id: selectedSprintId.value } : {})
    currentSprintLabel.value = response.current_sprint?.name || 'Nenhuma iniciada'
    filterSprints.value = response.sprint_filter_options || []
    taskStages.value = (response.stages || []).map((stage) => ({ ...stage, tasks: stage.tasks || [] }))
  } catch (error) {
    currentSprintLabel.value = 'Não disponível'
    taskMessage.value = extractErrorMessage(error, 'Nao foi possivel carregar tarefas.')
  } finally {
    loadingTasks.value = false
  }
}

async function loadSprints() {
  if (!project.value || !auth.hasPermission('sprints.view')) return
  try {
    sprints.value = await listProjectSprints(project.value.id)
    sprintError.value = ''
  } catch (error) {
    sprintError.value = extractErrorMessage(error, 'Não foi possível carregar as sprints.')
  }
}

async function loadTaskSprints() {
  if (!project.value || (!canOperate('tasks.create') && !canOperate('tasks.update'))) return
  try {
    taskSprints.value = await listTaskSprints(project.value.id)
    taskSprintError.value = ''
  } catch (error) {
    taskSprints.value = []
    taskSprintError.value = extractErrorMessage(error, 'Não foi possível carregar as sprints para as tarefas.')
  }
}

async function refreshSprints() {
  await Promise.all([loadSprints(), loadTaskSprints(), loadTasks()])
}

async function moveTaskToSprint(sprintId) {
  if (!selectedTask.value || !sprintId || movingToSprint.value) return
  movingToSprint.value = true
  taskMessage.value = ''
  taskSuccess.value = ''
  try {
    selectedTask.value = await updateTask(selectedTask.value.id, { sprint_id: Number(sprintId) })
    await loadTasks()
    taskSuccess.value = 'Sprint da tarefa atualizada com sucesso.'
  } catch (error) {
    taskMessage.value = extractErrorMessage(error, 'Não foi possível alterar a sprint da tarefa.')
    await loadTaskSprints()
  } finally {
    movingToSprint.value = false
  }
}

async function changeTaskSprint(event) {
  await moveTaskToSprint(event.target.value)
  if (selectedTask.value) {
    event.target.value = String(selectedTask.value.sprint?.id || '')
  }
}

async function submitMove() {
  if (!project.value) {
    return
  }

  actionLoading.value = true
  moveError.value = ''
  moveBlockedByTasks.value = false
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
    const issues = extractValidationErrors(error)
    moveError.value = extractErrorMessage(error, 'Não foi possível movimentar o projeto.')
    moveBlockedByTasks.value = Boolean(issues.to_process_stage_id?.some((issue) => /tarefas pendentes/i.test(issue)))
    justificationRequired.value = Boolean(issues.justification?.length)
  } finally {
    actionLoading.value = false
  }
}

async function confirm() {
  if (!project.value) {
    return
  }

  if (confirmAction.value === 'cancel' && !cancellationNotes.value.trim()) {
    cancellationError.value = 'Informe uma justificativa para o cancelamento.'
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
      project.value = await cancelProject(project.value.id, { cancellation_notes: cancellationNotes.value.trim() })
      cancellationNotes.value = ''
      cancellationError.value = ''
      success.value = 'Projeto cancelado com sucesso.'
      await refreshSprints()
    }

    confirmAction.value = null
  } catch (error) {
    if (confirmAction.value === 'cancel') cancellationError.value = extractErrorMessage(error, 'Não foi possível cancelar o projeto.')
    else message.value = extractErrorMessage(error, 'Nao foi possivel concluir a operacao.')
  } finally {
    actionLoading.value = false
  }
}

function openCreateTaskForm() {
  taskErrors.value = {}
  taskFormMessage.value = ''
  showTaskForm.value = true
}

function closeTaskForm() {
  taskErrors.value = {}
  taskFormMessage.value = ''
  showTaskForm.value = false
}

async function submitTask(payload, files = []) {
  if (!project.value || savingTask.value) return

  savingTask.value = true
  taskErrors.value = {}
  taskFormMessage.value = ''
  taskSuccess.value = ''
  taskUploadWarning.value = ''

  try {
    const created = await createTask({ ...payload, project_id: project.value.id })
    const failed = []
    for (const file of canOperate('attachments.upload') ? files : []) {
      try {
        await uploadTaskAttachment(created.id, file)
      } catch (error) {
        failed.push(`${file.name}: ${extractErrorMessage(error, 'Falha no envio.')}`)
      }
    }
    taskSuccess.value = 'Tarefa criada com sucesso.'
    if (failed.length) taskUploadWarning.value = `A tarefa foi criada, mas alguns anexos nao puderam ser enviados: ${failed.join('; ')}`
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

  await moveTaskOnBoard(task, fromWorkflowStageId, toWorkflowStageId)
}

async function moveTaskOnBoard(task, fromWorkflowStageId, toWorkflowStageId, confirmed = false) {
  if (!task || fromWorkflowStageId === toWorkflowStageId || !canDragTask(task)) return
  const destination = taskStages.value.find((stage) => stage.id === Number(toWorkflowStageId))
  if (destination?.is_active === false) return
  if (!confirmed && destination?.final_status?.slug === 'CONCLUIDA' && task.subtasks_summary?.pending > 0) {
    pendingTaskMove.value = { task, fromWorkflowStageId, toWorkflowStageId }
    return
  }

  const snapshot = snapshotTaskStages()
  taskMessage.value = ''
  taskSuccess.value = ''
  setMovingTask(task.id, true)
  moveTaskLocally(task, toWorkflowStageId)

  try {
    const updated = confirmed ? await moveTask(task.id, toWorkflowStageId, true) : await moveTask(task.id, toWorkflowStageId)
    replaceTask(updated)
    if (selectedTask.value?.id === updated.id) selectedTask.value = updated
    taskSuccess.value = 'Tarefa movimentada com sucesso.'
  } catch (error) {
    restoreTaskStages(snapshot)
    if (!confirmed && error.response?.data?.errors?.confirm_pending_subtasks) {
      pendingTaskMove.value = { task, fromWorkflowStageId, toWorkflowStageId }
    } else {
      taskMessage.value = extractErrorMessage(error, 'Nao foi possivel mover a tarefa.')
    }
  } finally {
    setMovingTask(task.id, false)
  }
}

async function confirmTaskMoveWithPending() {
  const pending = pendingTaskMove.value
  pendingTaskMove.value = null
  if (pending) await moveTaskOnBoard(pending.task, pending.fromWorkflowStageId, pending.toWorkflowStageId, true)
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
  taskMessage.value = ''
  taskSuccess.value = ''
  Object.assign(taskOriginal, { title: task.title, description: task.description ?? '' })
  Object.assign(taskDraft, taskOriginal)
  detailMessage.value = ''
  detailErrors.value = {}
  detailSuccess.value = ''
  confirmDiscardTask.value = false
  subtasks.value = []
  attachments.value = []
  subtaskMessage.value = ''
  subtaskSuccess.value = ''
  attachmentMessage.value = ''
  attachmentSuccess.value = ''
  attachmentFile.value = null
  closeSubtaskForm()
  closeSubtaskAssignment()
  loadAttachments(task.id)
  loadSubtasks(task.id)
  assignmentForm.responsible_user_id = ''
  assignmentForm.responsible_query = ''
  assignmentForm.collaborator_user_id = ''
  assignmentForm.collaborator_query = ''
  assignmentForm.collaborator_preview_ids = []
}

function closeTaskDetail() {
  if (savingTaskDetails.value || isMovingTask(selectedTask.value?.id)) return
  if (taskDirty.value) confirmDiscardTask.value = true
  else selectedTask.value = null
}

function discardTaskChanges() {
  confirmDiscardTask.value = false
  selectedTask.value = null
}

async function saveTaskDetails() {
  if (!selectedTask.value || !canOperate('tasks.update') || !taskDirty.value || savingTaskDetails.value) return
  savingTaskDetails.value = true
  detailMessage.value = ''
  detailErrors.value = {}
  detailSuccess.value = ''
  try {
    const updated = await updateTask(selectedTask.value.id, { title: taskDraft.title, description: taskDraft.description })
    // Merge only basic fields: independent actions may have updated assignments or subtasks.
    const basic = { title: updated.title, description: updated.description, updated_at: updated.updated_at }
    selectedTask.value = { ...selectedTask.value, ...basic }
    const current = findTaskPosition(updated.id)
    if (current) replaceTask({ ...current.stage.tasks[current.index], ...basic })
    Object.assign(taskOriginal, { title: updated.title, description: updated.description ?? '' })
    Object.assign(taskDraft, taskOriginal)
    detailSuccess.value = 'Tarefa atualizada com sucesso.'
  } catch (error) {
    detailErrors.value = error.response?.data?.errors || {}
    detailMessage.value = extractErrorMessage(error, 'Nao foi possivel salvar a tarefa.')
  } finally {
    savingTaskDetails.value = false
  }
}

async function loadAttachments(taskId = selectedTask.value?.id) {
  if (!taskId || !auth.hasPermission('attachments.view')) return

  loadingAttachments.value = true
  attachmentMessage.value = ''

  try {
    const response = await listTaskAttachments(taskId)
    attachments.value = response.data || []
  } catch (error) {
    attachmentMessage.value = extractErrorMessage(error, 'Nao foi possivel carregar anexos.')
  } finally {
    loadingAttachments.value = false
  }
}

function handleAttachmentFileChange(event) {
  attachmentMessage.value = ''
  attachmentSuccess.value = ''
  attachmentFile.value = event.target.files?.[0] || null
}

function validateSelectedAttachment() {
  attachmentMessage.value = validateAttachment(attachmentFile.value)
  return !attachmentMessage.value
}

async function submitAttachment() {
  if (!selectedTask.value || !validateSelectedAttachment()) return

  uploadingAttachment.value = true
  attachmentMessage.value = ''
  attachmentSuccess.value = ''

  try {
    await uploadTaskAttachment(selectedTask.value.id, attachmentFile.value)
    attachmentFile.value = null
    const input = document.getElementById('task_attachment_file')
    if (input) input.value = ''
    attachmentSuccess.value = 'Anexo enviado com sucesso.'
    await loadAttachments()
  } catch (error) {
    attachmentMessage.value = extractErrorMessage(error, 'Nao foi possivel enviar o anexo.')
  } finally {
    uploadingAttachment.value = false
  }
}

function isDownloadingAttachment(id) {
  return downloadingAttachmentIds.value.has(id)
}

async function downloadSelectedAttachment(attachment) {
  const next = new Set(downloadingAttachmentIds.value)
  next.add(attachment.id)
  downloadingAttachmentIds.value = next
  attachmentMessage.value = ''

  try {
    await downloadAttachment(attachment)
  } catch (error) {
    attachmentMessage.value = extractErrorMessage(error, 'Nao foi possivel baixar o anexo.')
  } finally {
    const remaining = new Set(downloadingAttachmentIds.value)
    remaining.delete(attachment.id)
    downloadingAttachmentIds.value = remaining
  }
}

async function confirmDeleteAttachment() {
  if (!confirmAttachment.value) return

  await deleteAttachment(confirmAttachment.value.id)
  attachmentSuccess.value = 'Anexo excluido com sucesso.'
  confirmAttachment.value = null
  await loadAttachments()
}

async function confirmDeleteTask() {
  if (!confirmTask.value) return

  await deleteTask(confirmTask.value.id)
  taskSuccess.value = 'Tarefa excluida com sucesso.'
  confirmTask.value = null
  selectedTask.value = null
  await loadTasks()
}

async function loadSubtasks(taskId = selectedTask.value?.id) {
  if (!taskId || !auth.hasPermission('subtasks.view')) return

  loadingSubtasks.value = true
  subtaskMessage.value = ''
  try {
    const response = await listTaskSubtasks(taskId)
    subtasks.value = response.data || []
  } catch (error) {
    subtaskMessage.value = extractErrorMessage(error, 'Nao foi possivel carregar subtarefas.')
  } finally {
    loadingSubtasks.value = false
  }
}

function openCreateSubtaskForm() {
  editingSubtask.value = null
  subtaskErrors.value = {}
  subtaskFormMessage.value = ''
  showSubtaskForm.value = true
}

function openEditSubtaskForm(subtask) {
  editingSubtask.value = subtask
  subtaskErrors.value = {}
  subtaskFormMessage.value = ''
  showSubtaskForm.value = true
}

function closeSubtaskForm() {
  editingSubtask.value = null
  subtaskErrors.value = {}
  subtaskFormMessage.value = ''
  showSubtaskForm.value = false
}

function replaceSubtask(updatedSubtask) {
  const index = subtasks.value.findIndex((subtask) => subtask.id === updatedSubtask.id)
  if (index >= 0) subtasks.value.splice(index, 1, updatedSubtask)
  selectedTask.value = { ...selectedTask.value, subtasks_summary: subtaskCounts.value }
}

async function submitSubtask(payload) {
  if (!selectedTask.value) return

  savingSubtask.value = true
  subtaskErrors.value = {}
  subtaskFormMessage.value = ''
  subtaskSuccess.value = ''
  try {
    if (editingSubtask.value) {
      replaceSubtask(await updateSubtask(editingSubtask.value.id, payload))
      subtaskSuccess.value = 'Subtarefa atualizada com sucesso.'
    } else {
      subtasks.value.push(await createSubtask(selectedTask.value.id, payload))
      selectedTask.value = { ...selectedTask.value, subtasks_summary: subtaskCounts.value }
      subtaskSuccess.value = 'Subtarefa criada com sucesso.'
    }
    closeSubtaskForm()
    await loadTasks()
  } catch (error) {
    subtaskErrors.value = error.response?.data?.errors || {}
    subtaskFormMessage.value = Object.keys(subtaskErrors.value).length ? '' : extractErrorMessage(error)
  } finally {
    savingSubtask.value = false
  }
}

function isSubtaskBusy(subtaskId) {
  return subtaskBusyIds.value.has(subtaskId)
}

async function runSubtaskAction(subtask, action) {
  const next = new Set(subtaskBusyIds.value)
  next.add(subtask.id)
  subtaskBusyIds.value = next
  subtaskMessage.value = ''
  subtaskSuccess.value = ''
  try {
    let updated = subtask
    if (action === 'complete') {
      updated = await completeSubtask(subtask.id)
      subtaskSuccess.value = 'Subtarefa concluida.'
    }
    if (action === 'cancel') {
      updated = await cancelSubtask(subtask.id)
      subtaskSuccess.value = 'Subtarefa cancelada.'
    }
    if (action === 'reopen') {
      updated = await reopenSubtask(subtask.id)
      subtaskSuccess.value = 'Subtarefa reaberta.'
    }
    replaceSubtask(updated)
    await loadTasks()
  } catch (error) {
    subtaskMessage.value = extractErrorMessage(error, 'Nao foi possivel atualizar a subtarefa.')
  } finally {
    const remaining = new Set(subtaskBusyIds.value)
    remaining.delete(subtask.id)
    subtaskBusyIds.value = remaining
  }
}

async function confirmDeleteSubtask() {
  if (!confirmSubtask.value) return

  await deleteSubtask(confirmSubtask.value.id)
  subtasks.value = subtasks.value.filter((subtask) => subtask.id !== confirmSubtask.value.id)
  selectedTask.value = { ...selectedTask.value, subtasks_summary: subtaskCounts.value }
  subtaskSuccess.value = 'Subtarefa excluida com sucesso.'
  confirmSubtask.value = null
  await loadTasks()
}

function openSubtaskAssignment(subtask) {
  subtaskAssignmentForm.subtask_id = subtask.id
  subtaskAssignmentForm.responsible_user_id = ''
  subtaskAssignmentForm.responsible_query = ''
  subtaskAssignmentForm.collaborator_query = ''
  subtaskAssignmentForm.collaborator_preview_ids = []
}

function closeSubtaskAssignment() {
  subtaskAssignmentForm.subtask_id = ''
  subtaskAssignmentForm.responsible_user_id = ''
  subtaskAssignmentForm.responsible_query = ''
  subtaskAssignmentForm.collaborator_query = ''
  subtaskAssignmentForm.collaborator_preview_ids = []
}

function selectSubtaskResponsible() {
  if (!subtaskAssignmentForm.responsible_query.trim()) return
  const user = findUserByAutocomplete(subtaskAssignmentForm.responsible_query)
  subtaskAssignmentForm.responsible_user_id = user?.id || ''
  if (user) subtaskAssignmentForm.responsible_query = ''
}

function syncSubtaskCollaboratorPreviews() {
  const selectedIds = findUsersByAutocompleteList(subtaskAssignmentForm.collaborator_query, subtaskCollaboratorOptions.value).map((user) => user.id)
  subtaskAssignmentForm.collaborator_preview_ids = [...subtaskAssignmentForm.collaborator_preview_ids, ...selectedIds].filter((userId, index, ids) => ids.indexOf(userId) === index)
  if (selectedIds.length) subtaskAssignmentForm.collaborator_query = ''
}

function formatSubtaskCollaboratorOnComma(event) {
  if (event.key !== ',') return
  event.preventDefault()
  syncSubtaskCollaboratorPreviews()
}

async function saveSubtaskResponsible() {
  if (!selectedSubtaskAssignment.value) return
  selectSubtaskResponsible()
  if (!subtaskAssignmentForm.responsible_user_id) return
  replaceSubtask(await assignSubtaskResponsible(selectedSubtaskAssignment.value.id, Number(subtaskAssignmentForm.responsible_user_id)))
  subtaskSuccess.value = 'Responsavel atualizado.'
  subtaskAssignmentForm.responsible_user_id = ''
  subtaskAssignmentForm.responsible_query = ''
  await loadTasks()
}

async function removeResponsibleFromSubtask(subtask) {
  replaceSubtask(await removeSubtaskResponsible(subtask.id))
  subtaskSuccess.value = 'Responsavel removido.'
  await loadTasks()
}

async function addCollaboratorsToSubtask() {
  if (!selectedSubtaskAssignment.value) return
  syncSubtaskCollaboratorPreviews()
  let updated = selectedSubtaskAssignment.value
  for (const user of subtaskCollaboratorPreviews.value) {
    updated = await addSubtaskCollaborator(updated.id, Number(user.id))
  }
  replaceSubtask(updated)
  subtaskSuccess.value = 'Colaboradores atualizados.'
  subtaskAssignmentForm.collaborator_preview_ids = []
  subtaskAssignmentForm.collaborator_query = ''
  await loadTasks()
}

async function removeCollaboratorFromSubtask(subtask, userId) {
  replaceSubtask(await removeSubtaskCollaborator(subtask.id, userId))
  subtaskSuccess.value = 'Colaborador removido.'
  await loadTasks()
}

function openMoveForm() {
  moveError.value = ''
  moveBlockedByTasks.value = false
  justificationRequired.value = false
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
    return 'Deseja concluir este projeto?'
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
  await Promise.all([loadUsers(), loadTasks(), loadParticipants(), loadSprints(), loadTaskSprints()])
  if (route.hash === '#tarefas') {
    await nextTick()
    taskSection.value?.focus({ preventScroll: true })
    taskSection.value?.scrollIntoView?.()
  }
})

defineExpose({ completeTaskDrop, startTaskDrag, taskStages, allTasks, openTaskDetail, submitTask, attachments, submitAttachment, downloadSelectedAttachment, confirmDeleteAttachment })
</script>

<template>
  <PageHeader :title="project?.name || 'Projeto'">
    <template #actions>
      <a v-if="project && auth.hasPermission('tasks.view')" class="btn btn-accent" href="#tarefas">Ver tarefas</a>
      <div v-if="project && canManageProject" class="dropdown">
        <button type="button" class="btn btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">Gerenciar projeto</button>
        <div class="dropdown-menu dropdown-menu-end">
          <button
            v-if="project && !isTerminal && auth.hasPermission('projects.complete')"
            type="button"
            class="dropdown-item"
            @click="confirmAction = 'complete'"
          >
            Concluir
          </button>
          <button
            v-if="project && !isTerminal && auth.hasPermission('projects.cancel')"
            type="button"
            class="dropdown-item"
            @click="cancellationNotes = ''; cancellationError = ''; confirmAction = 'cancel'"
          >
            Cancelar
          </button>
          <RouterLink v-if="project && auth.hasPermission('projects.update')" class="dropdown-item" :to="`/projects/${project.id}/edit`">
            Editar
          </RouterLink>
          <button
            v-if="project && auth.hasPermission('projects.inactivate') && canToggleStatus"
            type="button"
            class="dropdown-item"
            @click="confirmAction = 'status'"
          >
            {{ isActive ? 'Inativar' : 'Reativar' }}
          </button>
          <button
            v-if="project && auth.hasPermission('projects.delete')"
            type="button"
            class="dropdown-item text-danger"
            @click="confirmAction = 'delete'"
          >
            Excluir
          </button>
        </div>
      </div>
    </template>
  </PageHeader>

  <div v-if="success" role="status" class="alert alert-success">{{ success }}</div>

  <div v-if="loading" class="panel p-4">
    <LoadingSpinner label="Carregando projeto" />
  </div>

  <ErrorAlert v-if="message" :message="message" />

  <section v-if="project && !loading" class="panel entity-detail">
    <div class="entity-summary">
      <div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <StatusBadge :active="isActive" :label="statusLabel" />
          <span class="text-muted-strong">Cliente:</span>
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
    </div>

    <details class="project-metadata"><summary>Informações do projeto</summary>
      <div class="detail-grid">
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
      <MovementHistory v-if="auth.hasPermission('projects.history')" :url="`/projects/${project.id}/status-history`" />
    </details>
  </section>

  <section v-if="project && !loading && auth.hasPermission('projects.participants')" class="panel mt-3">
    <details class="project-metadata">
    <summary>Participantes do projeto</summary>
    <div class="px-4 pb-4">
    <p class="text-muted-strong">Pessoas vinculadas a este projeto.</p>
    <ErrorAlert v-if="participantError" :message="participantError" />
    <ul v-if="participants.length" class="list-group mb-3">
      <li v-for="person in participants" :key="person.id" class="list-group-item d-flex justify-content-between align-items-center gap-2">
        <span>{{ person.name }} <small class="text-muted">{{ person.email }}</small></span>
        <button v-if="auth.hasPermission('projects.create')" type="button" class="btn btn-outline-danger btn-sm" :disabled="participantBusy" @click="changeParticipant(person.id, true)">Remover</button>
      </li>
    </ul>
    <p v-else>Nenhum participante vinculado.</p>
    <form v-if="auth.hasPermission('projects.create')" class="d-flex flex-wrap gap-2" @submit.prevent="changeParticipant(null)">
      <div class="task-assignment-field">
        <label class="form-label" for="project-participant">Buscar participantes</label>
        <div class="assignee-autocomplete">
          <span v-for="person in selectedParticipants" :key="person.id" class="rule-badge">
            {{ person.name }} <button type="button" class="btn btn-sm btn-link p-0 ms-2" :aria-label="'Remover ' + person.name" @click="selectedParticipantIds = selectedParticipantIds.filter(id => id !== person.id)">Remover</button>
          </span>
          <input id="project-participant" v-model="participantQuery" type="text" list="project-participant-options" placeholder="Informe um ou mais participantes" @input="selectParticipant" @change="selectParticipant" @blur="selectParticipant" @keydown.enter.prevent="selectParticipant" />
        </div>
        <datalist id="project-participant-options"><option v-for="person in availableParticipants.filter(user => !selectedParticipantIds.includes(user.id))" :key="person.id" :value="userOptionLabel(person)">{{ person.name }}</option></datalist>
      </div>
      <button class="btn btn-accent align-self-end" :disabled="participantBusy || !selectedParticipantIds.length">Adicionar participantes</button>
    </form>
    </div>
    </details>
  </section>

  <ProjectSprints v-if="project && auth.hasPermission('sprints.view')" ref="projectSprints" :project-id="project.id" :sprints="sprints" :can-create="canOperate('sprints.create')" :can-update="canOperate('sprints.update')" :can-start="canOperate('sprints.start')" :can-finish="canOperate('sprints.finish')" :can-view-history="auth.hasPermission('tasks.view') && auth.hasPermission('sprints.history')" :can-view-status-history="auth.hasPermission('sprints.history')" @updated="refreshSprints" />
  <ErrorAlert :message="sprintError" />

  <section id="tarefas" ref="taskSection" tabindex="-1" v-if="project && auth.hasPermission('tasks.view')" class="panel mt-3 task-workspace">
    <div class="table-panel-header">
      <div>
        <h2 class="fs-6 fw-semibold mb-0">Tarefas</h2>
        <div class="small text-muted-strong">
          Projeto: {{ project.name }} | Sprint: {{ currentSprintLabel }}
        </div>
      </div>
      <div class="d-flex flex-wrap gap-2">
        <label for="task-sprint-filter" class="visually-hidden">Filtrar por sprint</label>
        <select id="task-sprint-filter" v-model="selectedSprintId" class="form-select form-select-sm w-auto" @change="loadTasks"><option value="">Todas as sprints</option><option v-for="sprint in filterSprints" :key="sprint.id" :value="sprint.id">{{ sprint.name }}</option></select>
        <span v-if="!canMoveTasks" class="small text-muted-strong align-self-center">Somente leitura</span>
        <div class="btn-group" role="group" aria-label="Modo de visualizacao das tarefas">
          <button type="button" class="btn btn-sm" :class="taskViewMode === 'kanban' ? 'btn-primary' : 'btn-outline-primary'" @click="taskViewMode = 'kanban'">Kanban</button>
          <button type="button" class="btn btn-sm" :class="taskViewMode === 'list' ? 'btn-primary' : 'btn-outline-primary'" @click="taskViewMode = 'list'">Lista</button>
        </div>
        <button v-if="canOperate('tasks.create')" type="button" class="btn btn-accent btn-sm" @click="openCreateTaskForm">Nova Tarefa</button>
      </div>
    </div>

    <ErrorAlert :message="taskMessage" />
    <div v-if="taskSprintError" class="alert alert-danger mx-3" role="alert">{{ taskSprintError }} <button type="button" class="btn btn-sm btn-outline-danger" @click="loadTaskSprints">Tentar novamente</button></div>
    <div v-if="taskSuccess" role="status" class="alert alert-success mx-3 mt-3">{{ taskSuccess }}</div>
    <div v-if="taskUploadWarning" role="alert" class="alert alert-warning mx-3 mt-3">{{ taskUploadWarning }}</div>

    <Teleport to="body">
      <div v-if="showTaskForm" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-label="Nova tarefa" v-dialog-focus="closeTaskForm">
        <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
          <div class="modal-content">
            <div class="modal-header">
              <div>
                <h2 class="modal-title fs-5">{{ taskFormTitle }}</h2>
                <p class="text-muted-strong mb-0">A tarefa será vinculada ao projeto.</p>
              </div>
              <button type="button" class="btn-close" :disabled="savingTask" @click="closeTaskForm"></button>
            </div>
            <div class="modal-body p-0">
              <TaskForm
                :sprints="taskSprints"
                :can-create-sprint="canOperate('sprints.create') && auth.hasPermission('sprints.view')"
                :sprint-load-failed="Boolean(taskSprintError)"
                @request-sprint="projectSprints?.openCreate()"
                @reload-sprints="loadTaskSprints"
                class="task-form--modal"
                :mode="taskFormMode"
                :can-upload-attachments="canOperate('attachments.upload')"
                :users="users"
                :loading="savingTask"
                :errors="taskErrors"
                :message="taskFormMessage || taskSprintError"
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
      <div class="fw-semibold mb-1">{{ selectedSprintId ? 'Nenhuma tarefa nesta sprint.' : 'Nenhuma tarefa cadastrada neste projeto.' }}</div>
      <button v-if="canOperate('tasks.create')" type="button" class="btn btn-accent mt-2" @click="openCreateTaskForm">Nova Tarefa</button>
    </div>

    <div v-else-if="taskViewMode === 'kanban'" class="kanban-board task-kanban-board" data-test="task-kanban-board">
      <section v-for="stage in taskStages" :key="stage.id" class="kanban-column" data-test="task-kanban-column" @dragover.prevent @drop.prevent="completeTaskDrop(stage.id)">
        <header class="kanban-column-header">
          <h2>{{ stage.name }}<small v-if="stage.is_active === false"> (inativa)</small></h2>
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
              <span class="kanban-card-meta">{{ task.sprint?.name || 'Sem sprint' }}</span>
              <span class="kanban-card-meta">{{ task.task_code }}</span><span v-if="task.subtasks_summary?.total" class="kanban-card-meta">Subtarefas {{ task.subtasks_summary.completed }}/{{ task.subtasks_summary.total }}</span>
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
            <th>Sprint</th>
            <th>Raia</th>
            <th>Status</th>
            <th>Responsavel</th><th>Subtarefas</th>
            <th class="text-end">Acoes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="task in allTasks" :key="task.id">
            <td data-label="Tarefa">
              <button type="button" class="table-primary-link border-0 bg-transparent p-0" @click="openTaskDetail(task)">{{ task.task_code }} - {{ task.title }}</button>
            </td>
            <td data-label="Sprint">{{ task.sprint?.name || 'Sem sprint' }}</td>
            <td data-label="Raia">{{ task.workflow_stage?.name || '-' }}</td>
            <td data-label="Status">{{ task.status?.name || '-' }}</td>
            <td data-label="Responsavel">{{ task.responsible?.name || 'Sem responsavel' }}</td><td data-label="Subtarefas">{{ task.subtasks_summary?.total ? `${task.subtasks_summary.completed}/${task.subtasks_summary.total}` : '-' }}</td>
            <td data-label="Acoes" class="text-end">
              <button v-if="canOperate('tasks.update')" type="button" class="btn btn-sm btn-outline-primary me-2" @click="openTaskDetail(task)">Abrir</button>
              <button v-if="canOperate('tasks.delete')" type="button" class="btn btn-sm btn-outline-danger" @click="confirmTask = task">Excluir</button>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <Teleport to="body">
    <div v-if="selectedTask" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" :aria-label="selectedTask.title" v-dialog-focus="closeTaskDetail">
      <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
        <div class="modal-content">
          <div class="modal-header">
            <div>
              <div class="text-muted-strong small mb-1">{{ selectedTask.task_code }}</div>
              <h2 class="modal-title fs-5">{{ selectedTask.title }}</h2>
            </div>
            <button type="button" class="btn-close" aria-label="Fechar tarefa" :disabled="savingTaskDetails || isMovingTask(selectedTask.id)" @click="closeTaskDetail"></button>
          </div>
          <div class="modal-body">
            <section class="entity-detail task-detail-modal">
              <div class="entity-summary task-modal-summary">
                <div class="d-flex flex-wrap gap-2">
                  <StatusBadge :active="selectedTask.status?.slug !== 'CANCELADA'" :label="selectedTask.status?.name || selectedTask.status?.slug" />
                  <span>{{ selectedTask.workflow_stage?.name || 'Raia nao informada' }}</span>
                  <span>{{ selectedTask.sprint?.name || 'Sem sprint' }}</span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                  <button v-if="canOperate('tasks.delete')" type="button" class="btn btn-outline-danger btn-sm" @click="confirmTask = selectedTask">Excluir</button>
                </div>
              </div>
              <MovementHistory v-if="auth.hasPermission('tasks.history')" :key="selectedTask.id" :url="`/tasks/${selectedTask.id}/status-history`" />
              <StageMoveControl v-if="(canDragTask(selectedTask) || isMovingTask(selectedTask.id)) && selectedTask.workflow_stage?.id"
                :stages="taskStages.filter((stage) => stage.is_active !== false)" :current-stage-id="selectedTask.workflow_stage.id" :item-name="selectedTask.title"
                :busy="isMovingTask(selectedTask.id)" @move="moveTaskOnBoard(selectedTask, selectedTask.workflow_stage.id, $event)" />
              <ErrorAlert :message="taskMessage" />
              <div v-if="canOperate('tasks.update') && auth.hasPermission('tasks.transfer_sprint')" class="mb-3">
                <label for="task-sprint-change" class="form-label">Sprint da tarefa</label>
                <select id="task-sprint-change" class="form-select" :value="selectedTask.sprint?.id || ''" :disabled="movingToSprint" @change="changeTaskSprint"><option value="" disabled>Selecione uma sprint</option><option v-if="selectedTask.sprint?.status === 'FINALIZADA'" :value="selectedTask.sprint.id">{{ selectedTask.sprint.name }} (finalizada)</option><option v-for="sprint in taskSprints" :key="sprint.id" :value="sprint.id">{{ sprint.name }}</option></select>
                <button v-if="nextTaskSprint" type="button" class="btn btn-sm btn-outline-primary mt-2" :disabled="movingToSprint" @click="moveTaskToSprint(nextTaskSprint.id)">Levar para próxima sprint ({{ nextTaskSprint.name }})</button>
                <p v-else class="form-text mb-0">Não há próxima sprint em planejamento ou iniciada.</p>
              </div>
              <p v-if="taskSuccess" role="status" class="text-success">{{ taskSuccess }}</p>
              <form v-if="canOperate('tasks.update')" class="task-basic-form mb-3" @submit.prevent="saveTaskDetails">
                <ErrorAlert :message="detailMessage" :errors="detailErrors" />
                <div v-if="detailSuccess" role="status" class="alert alert-success">{{ detailSuccess }}</div>
                <label for="task_detail_title" class="form-label">Titulo</label>
                <input id="task_detail_title" v-model.trim="taskDraft.title" class="form-control mb-3" maxlength="200" required :disabled="savingTaskDetails" />
                <label for="task_detail_description" class="form-label">Descricao</label>
                <textarea id="task_detail_description" v-model="taskDraft.description" class="form-control mb-3" rows="4" :disabled="savingTaskDetails"></textarea>
                <button type="submit" class="btn btn-accent" :disabled="!taskDirty || savingTaskDetails">{{ savingTaskDetails ? 'Salvando...' : 'Salvar' }}</button>
              </form>
              <div class="detail-grid">
                <div class="detail-item"><div class="text-muted-strong small mb-1">Projeto</div><div>{{ selectedTask.project?.name || project.name }}</div></div>
                <div class="detail-item">
                  <div class="text-muted-strong small mb-1">Responsavel</div>
                  <div class="d-flex flex-wrap gap-2">
                    <span v-if="!selectedTask.responsible">Sem responsavel</span>
                    <span v-else class="rule-badge">
                      {{ selectedTask.responsible.name }}
                      <button v-if="canOperate('tasks.assign')" type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeResponsibleFromSelectedTask">Remover</button>
                    </span>
                  </div>
                </div>
                <div class="detail-item detail-item--wide">
                  <div class="text-muted-strong small mb-1">Colaboradores</div>
                  <div class="d-flex flex-wrap gap-2">
                    <span v-if="!selectedTask.collaborators?.length">Nenhum colaborador</span>
                    <span v-for="user in selectedTask.collaborators" :key="user.id" class="rule-badge">
                      {{ user.name }}
                      <button v-if="canOperate('tasks.assign')" type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeCollaboratorFromSelectedTask(user.id)">Remover</button>
                    </span>
                  </div>
                </div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Abertura</div><div>{{ formatDate(selectedTask.opened_at, '-') }}</div></div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Inicio</div><div>{{ formatDate(selectedTask.started_at, '-') }}</div></div>
                <div class="detail-item"><div class="text-muted-strong small mb-1">Conclusao</div><div>{{ formatDate(selectedTask.completed_at, '-') }}</div></div>
                <div v-if="!canOperate('tasks.update')" class="detail-item detail-item--wide"><div class="text-muted-strong small mb-1">Descricao</div><div>{{ selectedTask.description || 'Nao informado' }}</div></div>
                <div v-if="canOperate('tasks.assign')" class="detail-item detail-item--wide">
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

            <section v-if="auth.hasPermission('attachments.view') || canOperate('attachments.upload')" class="attachment-section mt-4">
              <div class="table-panel-header px-0">
                <div>
                  <div class="fw-semibold">Anexos</div>
                  <div class="small text-muted-strong">Arquivos privados vinculados a esta tarefa</div>
                </div>
              </div>
              <ErrorAlert :message="attachmentMessage" />
              <div v-if="attachmentSuccess" class="alert alert-success mt-3">{{ attachmentSuccess }}</div>

              <form v-if="canOperate('attachments.upload')" class="attachment-upload" @submit.prevent="submitAttachment">
                <div class="attachment-upload-field">
                  <label for="task_attachment_file" class="form-label">Arquivo</label>
                  <input
                    id="task_attachment_file"
                    type="file"
                    class="form-control"
                    :accept="attachmentAccept"
                    :disabled="uploadingAttachment"
                    @change="handleAttachmentFileChange"
                  />
                </div>
                <button type="submit" class="btn btn-accent attachment-upload-button" :disabled="uploadingAttachment || !attachmentFile">
                  <span v-if="uploadingAttachment" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                  Enviar
                </button>
              </form>

              <div v-if="loadingAttachments" class="p-3"><LoadingSpinner label="Carregando anexos" /></div>
              <div v-else-if="auth.hasPermission('attachments.view') && !attachments.length" class="kanban-empty-state text-start px-0">
                <div class="fw-semibold mb-1">Nenhum anexo cadastrado.</div>
              </div>
              <div v-else-if="auth.hasPermission('attachments.view')" class="attachment-list">
                <article v-for="attachment in attachments" :key="attachment.id" class="attachment-item">
                  <div class="attachment-main">
                    <div class="fw-semibold attachment-name">{{ attachment.original_name }}</div>
                    <div class="small text-muted-strong">
                      {{ attachment.size_formatted }} | {{ attachment.uploaded_by?.name || 'Usuario nao informado' }} | {{ formatDate(attachment.created_at, '-') }}
                    </div>
                  </div>
                  <div class="attachment-actions">
                    <button type="button" class="btn btn-sm btn-outline-primary" :disabled="isDownloadingAttachment(attachment.id)" @click="downloadSelectedAttachment(attachment)">
                      <span v-if="isDownloadingAttachment(attachment.id)" class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>
                      Baixar
                    </button>
                    <button v-if="canOperate('attachments.delete')" type="button" class="btn btn-sm btn-outline-danger" @click="confirmAttachment = attachment">Excluir</button>
                  </div>
                </article>
              </div>
            </section>

            <section v-if="auth.hasPermission('subtasks.view')" class="subtask-section mt-4">
              <div class="table-panel-header px-0">
                <div>
                  <div class="fw-semibold">Subtarefas</div>
                  <div class="small text-muted-strong">Total: {{ subtaskCounts.total }} | Concluidas: {{ subtaskCounts.completed }} | Pendentes: {{ subtaskCounts.pending }} | Canceladas: {{ subtaskCounts.cancelled }}</div>
                </div>
                <button v-if="canOperate('subtasks.create')" type="button" class="btn btn-accent btn-sm" @click="openCreateSubtaskForm">Nova subtarefa</button>
              </div>
              <ErrorAlert :message="subtaskMessage" />
              <div v-if="subtaskSuccess" class="alert alert-success mt-3">{{ subtaskSuccess }}</div>
              <div v-if="showSubtaskForm" class="subtask-form-panel">
                <div class="fw-semibold mb-1">{{ subtaskFormTitle }}</div>
                <div class="small text-muted-strong mb-3">A subtarefa fica vinculada somente a esta tarefa</div>
                <SubtaskForm :mode="subtaskFormMode" :initial-value="editingSubtask || {}" :users="users" :loading="savingSubtask" :errors="subtaskErrors" :message="subtaskFormMessage" @submit="submitSubtask" @cancel="closeSubtaskForm" />
              </div>
              <div v-if="loadingSubtasks" class="p-3"><LoadingSpinner label="Carregando subtarefas" /></div>
              <div v-else-if="!subtasks.length" class="kanban-empty-state text-start px-0">
                <div class="fw-semibold mb-1">Nenhuma subtarefa cadastrada.</div>
                <button v-if="canOperate('subtasks.create')" type="button" class="btn btn-accent btn-sm mt-2" @click="openCreateSubtaskForm">Nova Subtarefa</button>
              </div>
              <div v-else class="subtask-list">
                <article v-for="subtask in subtasks" :key="subtask.id" class="subtask-item" data-test="subtask-item">
                  <div class="subtask-main">
                    <div class="d-flex flex-wrap align-items-center gap-2">
                      <span class="subtask-check">{{ subtask.status?.slug === 'CONCLUIDA' ? '✓' : '□' }}</span>
                      <span class="fw-semibold">{{ subtask.title }}</span>
                      <StatusBadge :active="subtask.status?.slug !== 'CANCELADA'" :label="subtask.status?.name || subtask.status?.slug" />
                    </div>
                    <div v-if="subtask.description" class="small text-muted-strong mt-1">{{ subtask.description }}</div>
                  </div>
                  <div class="subtask-actions">
                    <button v-if="canOperate('subtasks.update') && subtask.status?.slug === 'PENDENTE'" type="button" class="btn btn-sm btn-outline-success" :disabled="isSubtaskBusy(subtask.id)" @click="runSubtaskAction(subtask, 'complete')">Concluir</button>
                    <button v-if="canOperate('subtasks.update') && subtask.status?.slug === 'PENDENTE'" type="button" class="btn btn-sm btn-outline-warning" :disabled="isSubtaskBusy(subtask.id)" @click="runSubtaskAction(subtask, 'cancel')">Cancelar</button>
                    <button v-if="canOperate('subtasks.update') && ['CONCLUIDA', 'CANCELADA'].includes(subtask.status?.slug)" type="button" class="btn btn-sm btn-outline-primary" :disabled="isSubtaskBusy(subtask.id)" @click="runSubtaskAction(subtask, 'reopen')">Reabrir</button>
                    <button v-if="canOperate('subtasks.update')" type="button" class="btn btn-sm btn-outline-primary" @click="openEditSubtaskForm(subtask)">Editar</button>
                    <button v-if="canOperate('subtasks.assign')" type="button" class="btn btn-sm btn-outline-primary" @click="openSubtaskAssignment(subtask)">Atribuir</button>
                    <button v-if="canOperate('subtasks.delete')" type="button" class="btn btn-sm btn-outline-danger" @click="confirmSubtask = subtask">Excluir</button>
                  </div>
                  <div class="subtask-current-assignees">
                    <div>
                      <div class="text-muted-strong small mb-1">Responsavel</div>
                      <div class="d-flex flex-wrap gap-2">
                        <span v-if="!subtask.responsible" class="small">Sem responsavel</span>
                        <span v-else class="rule-badge">{{ subtask.responsible.name }}<button v-if="canOperate('subtasks.assign')" type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeResponsibleFromSubtask(subtask)">Remover</button></span>
                      </div>
                    </div>
                    <div>
                      <div class="text-muted-strong small mb-1">Colaboradores</div>
                      <div class="d-flex flex-wrap gap-2">
                        <span v-if="!subtask.collaborators?.length" class="small">Nenhum colaborador</span>
                        <span v-for="user in subtask.collaborators" :key="user.id" class="rule-badge">{{ user.name }}<button v-if="canOperate('subtasks.assign')" type="button" class="btn btn-sm btn-link p-0 ms-2" @click="removeCollaboratorFromSubtask(subtask, user.id)">Remover</button></span>
                      </div>
                    </div>
                  </div>
                  <div v-if="canOperate('subtasks.assign') && subtaskAssignmentForm.subtask_id === subtask.id" class="subtask-assignment-panel">
                    <div class="task-assignment-field"><label for="subtask_detail_responsible" class="form-label">Responsavel</label><div class="assignee-autocomplete"><span v-if="subtaskResponsiblePreview" class="rule-badge">{{ subtaskResponsiblePreview.name }}<button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="subtaskAssignmentForm.responsible_user_id = ''; subtaskAssignmentForm.responsible_query = ''">Remover</button></span><input id="subtask_detail_responsible" v-model="subtaskAssignmentForm.responsible_query" type="text" list="subtask_detail_responsible_options" placeholder="Digite para buscar" @input="selectSubtaskResponsible" @change="selectSubtaskResponsible" @blur="selectSubtaskResponsible" /></div><datalist id="subtask_detail_responsible_options"><option v-for="user in activeUsers" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option></datalist></div>
                    <div class="task-assignment-action"><button type="button" class="btn btn-outline-primary task-assignment-button" @click="saveSubtaskResponsible">{{ subtask.responsible ? 'Alterar responsavel' : 'Adicionar responsavel' }}</button></div>
                    <div class="task-assignment-field"><label for="subtask_detail_collaborator" class="form-label">Colaborador</label><div class="assignee-autocomplete"><span v-for="user in subtaskCollaboratorPreviews" :key="user.id" class="rule-badge">{{ user.name }}<button type="button" class="btn btn-sm btn-link p-0 ms-2" @click="subtaskAssignmentForm.collaborator_preview_ids = subtaskAssignmentForm.collaborator_preview_ids.filter((id) => id !== user.id)">Remover</button></span><input id="subtask_detail_collaborator" v-model="subtaskAssignmentForm.collaborator_query" type="text" list="subtask_detail_collaborator_options" placeholder="Informe um ou mais colaboradores" @input="syncSubtaskCollaboratorPreviews" @keydown="formatSubtaskCollaboratorOnComma" @change="syncSubtaskCollaboratorPreviews" @blur="syncSubtaskCollaboratorPreviews" @keydown.enter.prevent="addCollaboratorsToSubtask" /></div><datalist id="subtask_detail_collaborator_options"><option v-for="user in subtaskCollaboratorOptions" :key="user.id" :value="userOptionLabel(user)">{{ user.name }}</option></datalist></div>
                    <div class="task-assignment-action"><button type="button" class="btn btn-outline-primary task-assignment-button" @click="addCollaboratorsToSubtask">Adicionar colaborador(es)</button></div>
                  </div>
                </article>
              </div>
            </section>
          </div>
        </div>
      </div>
    </div>
    <div v-if="selectedTask" class="modal-backdrop fade show"></div>
    <ConfirmModal
      :show="confirmDiscardTask"
      title="Alteracoes nao salvas"
      message="Existem alteracoes nao salvas. Deseja sair sem salvar?"
      cancel-label="Continuar editando"
      confirm-label="Descartar alteracoes"
      @cancel="confirmDiscardTask = false"
      @confirm="discardTaskChanges"
    />
  </Teleport>

  <ConfirmModal
    :show="Boolean(pendingTaskMove)"
    title="Subtarefas pendentes"
    message="Esta tarefa possui subtarefas pendentes. Deseja concluí-la mesmo assim?"
    confirm-label="Concluir mesmo assim"
    @cancel="pendingTaskMove = null"
    @confirm="confirmTaskMoveWithPending"
  />

  <ConfirmModal
    :show="Boolean(confirmAction) && confirmAction !== 'cancel'"
    :busy="actionLoading"
    :title="confirmTitle"
    :message="confirmMessage"
    @cancel="confirmAction = null"
    @confirm="confirm"
  />

  <Teleport to="body">
    <div v-if="confirmAction === 'cancel'" class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-label="Cancelar projeto" v-dialog-focus="() => { if (!actionLoading) confirmAction = null }">
      <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5">Cancelar projeto</h2><button type="button" class="btn-close" aria-label="Fechar" :disabled="actionLoading" @click="confirmAction = null"></button></div>
        <form @submit.prevent="confirm"><div class="modal-body">
          <p>As tarefas abertas e as sprints em andamento ou planejamento serão canceladas. Projetos cancelados não podem ser reabertos.</p>
          <div v-if="cancellationError" class="alert alert-danger" role="alert">{{ cancellationError }}</div>
          <label for="project-cancellation-notes" class="form-label">Justificativa</label><textarea id="project-cancellation-notes" v-model="cancellationNotes" class="form-control" rows="4" maxlength="2000" required></textarea>
        </div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" :disabled="actionLoading" @click="confirmAction = null">Voltar</button><button type="submit" class="btn btn-danger" :disabled="actionLoading || !cancellationNotes.trim()">Cancelar projeto</button></div></form>
      </div></div>
    </div><div v-if="confirmAction === 'cancel'" class="modal-backdrop fade show"></div>
  </Teleport>

  <ConfirmModal
    :show="Boolean(confirmSubtask)"
    :busy="false"
    title="Excluir subtarefa"
    message="Deseja excluir esta subtarefa? A exclusao sera logica e o registro sera preservado para auditoria."
    @cancel="confirmSubtask = null"
    @confirm="confirmDeleteSubtask"
  />

  <ConfirmModal
    :show="Boolean(confirmAttachment)"
    :busy="false"
    title="Excluir anexo"
    :message="confirmAttachmentMessage"
    @cancel="confirmAttachment = null"
    @confirm="confirmDeleteAttachment"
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




