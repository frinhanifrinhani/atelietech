<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import ErrorAlert from '@/components/ErrorAlert.vue'
import LoadingSpinner from '@/components/LoadingSpinner.vue'
import PageHeader from '@/components/PageHeader.vue'
import StatusBadge from '@/components/StatusBadge.vue'
import TaskWorkflowStageForm from '@/components/TaskWorkflowStageForm.vue'
import { extractErrorMessage, extractValidationErrors } from '@/services/api'
import {
  createTaskWorkflowStage,
  listTaskWorkflowFinalStatuses,
  listTaskWorkflowStages,
  reorderTaskWorkflowStages,
  updateTaskWorkflowStage,
  updateTaskWorkflowStageStatus,
} from '@/services/taskWorkflowStageService'
import { useAuthStore } from '@/stores/auth'
import { formatDate } from '@/utils/dateUtils'

const auth = useAuthStore()

const stages = ref([])
const finalStatusOptions = ref([])
const loading = ref(false)
const saving = ref(false)
const reordering = ref(false)
const actionLoading = ref(false)
const message = ref('')
const formMessage = ref('')
const success = ref('')
const errors = ref({})
const editingStage = ref(null)
const showForm = ref(false)
const confirmTarget = ref(null)

const filters = reactive({
  isActive: '',
})

const formMode = computed(() => (editingStage.value ? 'edit' : 'create'))
const hasRows = computed(() => stages.value.length > 0)

async function loadStages() {
  loading.value = true
  message.value = ''

  try {
    const [stagesResponse, statusesResponse] = await Promise.all([
      listTaskWorkflowStages({
        is_active: filters.isActive === '' ? undefined : filters.isActive,
      }),
      listTaskWorkflowFinalStatuses(),
    ])
    stages.value = stagesResponse.data || []
    finalStatusOptions.value = statusesResponse.data || []
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel carregar o fluxo das tarefas.')
  } finally {
    loading.value = false
  }
}

function openCreateForm() {
  editingStage.value = null
  errors.value = {}
  formMessage.value = ''
  showForm.value = true
}

function openEditForm(stage) {
  editingStage.value = stage
  errors.value = {}
  formMessage.value = ''
  showForm.value = true
}

function closeForm() {
  editingStage.value = null
  errors.value = {}
  formMessage.value = ''
  showForm.value = false
}

async function submit(payload) {
  saving.value = true
  errors.value = {}
  formMessage.value = ''
  success.value = ''

  try {
    if (editingStage.value) {
      await updateTaskWorkflowStage(editingStage.value.id, payload)
      success.value = 'Raia atualizada com sucesso.'
    } else {
      await createTaskWorkflowStage(payload)
      success.value = 'Raia cadastrada com sucesso.'
    }

    closeForm()
    await loadStages()
  } catch (error) {
    errors.value = extractValidationErrors(error)
    formMessage.value = Object.keys(errors.value).length ? '' : extractErrorMessage(error)
  } finally {
    saving.value = false
  }
}

async function moveStage(index, direction) {
  const nextIndex = index + direction
  if (nextIndex < 0 || nextIndex >= stages.value.length) {
    return
  }

  const nextStages = [...stages.value]
  const [stage] = nextStages.splice(index, 1)
  nextStages.splice(nextIndex, 0, stage)

  reordering.value = true
  message.value = ''
  success.value = ''

  try {
    const response = await reorderTaskWorkflowStages(nextStages.map((item) => item.id))
    stages.value = response.data || []
    success.value = 'Ordem das raias atualizada com sucesso.'
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel reordenar raias.')
    await loadStages()
  } finally {
    reordering.value = false
  }
}

function askStatusChange(stage) {
  if (stage.is_active && stage.is_initial) {
    return
  }

  confirmTarget.value = stage
}

async function confirmStatusChange() {
  if (!confirmTarget.value) {
    return
  }

  actionLoading.value = true
  message.value = ''
  success.value = ''

  const stage = confirmTarget.value

  try {
    await updateTaskWorkflowStageStatus(stage.id, !stage.is_active)
    success.value = stage.is_active ? 'Raia inativada com sucesso.' : 'Raia reativada com sucesso.'
    confirmTarget.value = null
    await loadStages()
  } catch (error) {
    message.value = extractErrorMessage(error, 'Nao foi possivel alterar a situacao da raia.')
  } finally {
    actionLoading.value = false
  }
}

onMounted(loadStages)
</script>

<template>
  <PageHeader title="Fluxo das Tarefas" subtitle="Configure as raias internas usadas pelas tarefas">
    <template #actions>
      <button
        v-if="auth.hasPermission('task_workflow_stages.create')"
        type="button"
        class="btn btn-accent"
        @click="openCreateForm"
      >
        Nova raia
      </button>
    </template>
  </PageHeader>

  <ErrorAlert :message="message" />
  <div v-if="success" class="alert alert-success">{{ success }}</div>

  <TaskWorkflowStageForm
    v-if="showForm"
    class="mb-3"
    :mode="formMode"
    :initial-value="editingStage || {}"
    :final-status-options="finalStatusOptions"
    :loading="saving"
    :errors="errors"
    :message="formMessage"
    @submit="submit"
    @cancel="closeForm"
  />

  <section class="panel module-toolbar mb-3">
    <form class="process-stage-filter-bar" @submit.prevent="loadStages">
      <div class="filter-field">
        <label for="task_workflow_stage_status_filter" class="form-label">Situacao</label>
        <select id="task_workflow_stage_status_filter" v-model="filters.isActive" class="form-select" @change="loadStages">
          <option value="">Todas</option>
          <option value="true">Ativas</option>
          <option value="false">Inativas</option>
        </select>
      </div>
      <button type="submit" class="btn btn-outline-primary filter-submit" :disabled="loading">Buscar</button>
    </form>
  </section>

  <section class="panel">
    <div class="table-panel-header">
      <div>
        <div class="fw-semibold">Raias configuradas</div>
        <div class="small text-muted-strong">
          {{ stages.length }} raia{{ stages.length === 1 ? '' : 's' }} encontrada{{ stages.length === 1 ? '' : 's' }}
        </div>
      </div>
      <div v-if="reordering" class="small text-muted-strong">Salvando ordem...</div>
    </div>

    <div class="client-list-wrap">
      <table class="table client-table process-stage-table task-workflow-stage-table align-middle mb-0">
        <thead>
          <tr>
            <th>#</th>
            <th>Raia</th>
            <th>Situacao</th>
            <th>Inicial</th>
            <th>Final</th>
            <th>Status final</th>
            <th class="text-end">Acoes</th>
          </tr>
        </thead>
        <tbody>
          <tr v-if="loading">
            <td colspan="7" class="p-4"><LoadingSpinner label="Carregando raias" /></td>
          </tr>
          <tr v-else-if="!hasRows">
            <td colspan="7" class="p-4 text-muted-strong">
              Nenhuma raia configurada.
              <button
                v-if="auth.hasPermission('task_workflow_stages.create')"
                type="button"
                class="btn btn-link p-0 ms-2 align-baseline"
                @click="openCreateForm"
              >
                Criar primeira raia
              </button>
            </td>
          </tr>
          <tr v-for="(stage, index) in stages" v-else :key="stage.id">
            <td data-label="#">
              <span class="sort-order-badge">{{ stage.sort_order }}</span>
            </td>
            <td data-label="Raia">
              <div class="fw-semibold">{{ stage.name }}</div>
              <div class="small text-muted-strong">{{ stage.description || 'Descricao nao informada' }}</div>
            </td>
            <td data-label="Situacao">
              <StatusBadge :active="stage.is_active" :label="stage.is_active ? 'Ativa' : 'Inativa'" />
            </td>
            <td data-label="Inicial">
              <span class="rule-badge" :class="{ 'rule-badge--enabled': stage.is_initial }">
                {{ stage.is_initial ? 'Sim' : 'Nao' }}
              </span>
            </td>
            <td data-label="Final">
              <span class="rule-badge" :class="{ 'rule-badge--enabled': stage.is_final }">
                {{ stage.is_final ? 'Sim' : 'Nao' }}
              </span>
            </td>
            <td data-label="Status final">
              {{ stage.final_status?.name || '-' }}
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
                    <button
                      v-if="auth.hasPermission('task_workflow_stages.update')"
                      type="button"
                      class="dropdown-item"
                      @click="openEditForm(stage)"
                    >
                      Editar
                    </button>
                  </li>
                  <li v-if="auth.hasPermission('task_workflow_stages.reorder')">
                    <button
                      type="button"
                      class="dropdown-item"
                      :disabled="index === 0 || reordering"
                      @click="moveStage(index, -1)"
                    >
                      Subir
                    </button>
                  </li>
                  <li v-if="auth.hasPermission('task_workflow_stages.reorder')">
                    <button
                      type="button"
                      class="dropdown-item"
                      :disabled="index === stages.length - 1 || reordering"
                      @click="moveStage(index, 1)"
                    >
                      Descer
                    </button>
                  </li>
                  <li v-if="auth.hasPermission('task_workflow_stages.inactivate')"><hr class="dropdown-divider"></li>
                  <li>
                    <button
                      v-if="auth.hasPermission('task_workflow_stages.inactivate')"
                      type="button"
                      class="dropdown-item"
                      :class="stage.is_active ? 'text-warning-emphasis' : 'text-success'"
                      :disabled="stage.is_active && stage.is_initial"
                      :title="stage.is_active && stage.is_initial ? 'Defina outra raia inicial antes de inativar esta.' : ''"
                      @click="askStatusChange(stage)"
                    >
                      {{ stage.is_active ? 'Inativar' : 'Reativar' }}
                    </button>
                  </li>
                </ul>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </section>

  <ConfirmModal
    :show="Boolean(confirmTarget)"
    :busy="actionLoading"
    :title="confirmTarget?.is_active ? 'Inativar raia' : 'Reativar raia'"
    :message="confirmTarget?.is_active
      ? `Deseja realmente inativar a raia ${confirmTarget?.name}? Ela deixara de estar disponivel para novas tarefas.`
      : `Deseja realmente reativar a raia ${confirmTarget?.name}?`"
    @cancel="confirmTarget = null"
    @confirm="confirmStatusChange"
  />
</template>
