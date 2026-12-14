import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import TaskWorkflowStageListView from '@/views/taskWorkflowStages/TaskWorkflowStageListView.vue'
import { useAuthStore } from '@/stores/auth'
import {
  createTaskWorkflowStage,
  listTaskWorkflowFinalStatuses,
  listTaskWorkflowStages,
  reorderTaskWorkflowStages,
  updateTaskWorkflowStage,
  updateTaskWorkflowStageStatus,
} from '@/services/taskWorkflowStageService'

vi.mock('@/services/taskWorkflowStageService', () => ({
  createTaskWorkflowStage: vi.fn(),
  listTaskWorkflowFinalStatuses: vi.fn(),
  listTaskWorkflowStages: vi.fn(),
  reorderTaskWorkflowStages: vi.fn(),
  updateTaskWorkflowStage: vi.fn(),
  updateTaskWorkflowStageStatus: vi.fn(),
}))

vi.mock('@/services/api', () => ({
  extractErrorMessage: (error, fallback = 'Erro') => error.response?.data?.message || error.message || fallback,
  extractValidationErrors: (error) => error.response?.data?.errors || {},
  getStoredToken: () => null,
  setForbiddenHandler: vi.fn(),
  setStoredToken: vi.fn(),
  setUnauthorizedHandler: vi.fn(),
}))

const stagesPayload = () => ({
  data: [
    {
      id: 1,
      name: 'Aberta',
      description: 'Raia inicial',
      sort_order: 1,
      is_active: true,
      is_initial: true,
      is_final: false,
      final_status: null,
      updated_at: '2026-08-31T12:00:00.000000Z',
    },
    {
      id: 2,
      name: 'Concluída',
      description: 'Raia final',
      sort_order: 2,
      is_active: true,
      is_initial: false,
      is_final: true,
      final_status: { id: 9, entity_type: 'TASK', slug: 'CONCLUIDA', name: 'Concluida' },
      updated_at: '2026-08-31T12:00:00.000000Z',
    },
  ],
})

const finalStatusesPayload = () => ({
  data: [
    { id: 9, entity_type: 'TASK', slug: 'CONCLUIDA', name: 'Concluida' },
    { id: 10, entity_type: 'TASK', slug: 'CANCELADA', name: 'Cancelada' },
  ],
})

function mountView(permissions = [
  'task_workflow_stages.view',
  'task_workflow_stages.create',
  'task_workflow_stages.update',
  'task_workflow_stages.reorder',
  'task_workflow_stages.inactivate',
]) {
  setActivePinia(createPinia())
  const auth = useAuthStore()
  auth.user = { name: 'Admin', permissions }
  auth.token = 'token'

  return mount(TaskWorkflowStageListView, {
    global: {
      stubs: {
        PageHeader: { props: ['title', 'subtitle'], template: '<header><h1>{{ title }}</h1><p>{{ subtitle }}</p><slot name="actions" /><slot /></header>' },
        LoadingSpinner: { props: ['label'], template: '<div>{{ label }}</div>' },
        ErrorAlert: {
          props: ['message', 'errors'],
          template: '<div><div v-if="message">{{ message }}</div><div v-for="(items, key) in errors" :key="key">{{ items[0] }}</div></div>',
        },
        StatusBadge: { props: ['label'], template: '<span>{{ label }}</span>' },
        ConfirmModal: {
          props: ['show', 'title', 'message', 'busy'],
          emits: ['confirm', 'cancel'],
          template: '<div v-if="show"><p>{{ title }}</p><p>{{ message }}</p><button @click="$emit(\'confirm\')">Confirmar</button></div>',
        },
      },
    },
  })
}

describe('TaskWorkflowStageListView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    listTaskWorkflowStages.mockResolvedValue(stagesPayload())
    listTaskWorkflowFinalStatuses.mockResolvedValue(finalStatusesPayload())
    createTaskWorkflowStage.mockResolvedValue({ data: { id: 3 } })
    updateTaskWorkflowStage.mockResolvedValue({ id: 2 })
    reorderTaskWorkflowStages.mockResolvedValue(stagesPayload())
    updateTaskWorkflowStageStatus.mockResolvedValue({ id: 2, is_active: false })
  })

  it('carrega lista ordenada, raia inicial, raia final e status final', async () => {
    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.text()).toContain('Fluxo das Tarefas')
    expect(wrapper.text()).toContain('Aberta')
    expect(wrapper.text()).toContain('Concluída')
    expect(wrapper.text()).toContain('Concluida')
    expect(wrapper.text()).toContain('2 raias encontradas')
    expect(listTaskWorkflowStages).toHaveBeenCalledWith({ is_active: undefined })
    expect(listTaskWorkflowFinalStatuses).toHaveBeenCalled()
  })

  it('respeita permissoes e exibe modo leitura', async () => {
    const wrapper = mountView(['task_workflow_stages.view'])
    await flushPromises()

    expect(wrapper.text()).not.toContain('Nova raia')
    expect(wrapper.text()).not.toContain('Editar')
    expect(wrapper.text()).not.toContain('Subir')
    expect(wrapper.text()).not.toContain('Inativar')
  })

  it('cria raia final com status selecionado', async () => {
    const wrapper = mountView()
    await flushPromises()

    await wrapper.find('button.btn-accent').trigger('click')
    await wrapper.find('#task_workflow_stage_name').setValue('Cancelada')
    await wrapper.find('#task_workflow_stage_is_final').setValue(true)
    await wrapper.find('#task_workflow_stage_final_status').setValue('10')
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(createTaskWorkflowStage).toHaveBeenCalledWith({
      name: 'Cancelada',
      description: '',
      is_initial: false,
      is_final: true,
      final_status_id: 10,
    })
  })

  it('edita raia inicial e reordena usando a API', async () => {
    const wrapper = mountView()
    await flushPromises()

    await wrapper.vm.openEditForm(wrapper.vm.stages[1])
    await wrapper.find('#task_workflow_stage_is_initial').setValue(true)
    await wrapper.find('form').trigger('submit')
    await flushPromises()

    expect(updateTaskWorkflowStage).toHaveBeenCalledWith(2, expect.objectContaining({
      is_initial: true,
      is_final: false,
      final_status_id: null,
    }))

    await wrapper.vm.moveStage(1, -1)
    expect(reorderTaskWorkflowStages).toHaveBeenCalledWith([2, 1])
  })

  it('bloqueia inativacao da raia inicial na UI e permite reativacao/inativacao das demais', async () => {
    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.askStatusChange(wrapper.vm.stages[0])
    expect(wrapper.vm.confirmTarget).toBe(null)

    wrapper.vm.askStatusChange(wrapper.vm.stages[1])
    await wrapper.vm.confirmStatusChange()

    expect(updateTaskWorkflowStageStatus).toHaveBeenCalledWith(2, false)
  })

  it('exibe validacao condicional enviada pelo backend', async () => {
    createTaskWorkflowStage.mockRejectedValueOnce({
      response: { data: { errors: { final_status_id: ['Informe o status final da raia.'] } } },
    })

    const wrapper = mountView()
    await flushPromises()

    await wrapper.find('button.btn-accent').trigger('click')
    await wrapper.vm.submit({ name: 'Final sem status', is_final: true, final_status_id: null })
    await flushPromises()

    expect(wrapper.text()).toContain('Informe o status final da raia.')
  })
})
