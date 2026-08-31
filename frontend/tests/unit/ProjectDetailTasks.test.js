import { flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import ProjectDetailView from '@/views/projects/ProjectDetailView.vue'
import { useAuthStore } from '@/stores/auth'
import { getProject, listProjectMovements } from '@/services/projectService'
import { listProcessStages } from '@/services/processStageService'
import { listUsers } from '@/services/userService'
import {
  addTaskCollaborator,
  assignTaskResponsible,
  createTask,
  listProjectTaskKanban,
  moveTask,
  removeTaskCollaborator,
  updateTask,
} from '@/services/taskService'

vi.mock('vue-router', () => ({
  useRoute: () => ({ params: { id: 10 }, query: {} }),
  RouterLink: { props: ['to'], template: '<a :href="to"><slot /></a>' },
}))

vi.mock('@/services/projectService', () => ({
  cancelProject: vi.fn(),
  completeProject: vi.fn(),
  deleteProject: vi.fn(),
  getProject: vi.fn(),
  listProjectMovements: vi.fn(),
  moveProject: vi.fn(),
  startProjectIteration: vi.fn(),
  updateProjectStatus: vi.fn(),
}))

vi.mock('@/services/processStageService', () => ({ listProcessStages: vi.fn() }))
vi.mock('@/services/userService', () => ({ listUsers: vi.fn() }))
vi.mock('@/services/taskService', () => ({
  addTaskCollaborator: vi.fn(),
  assignTaskResponsible: vi.fn(),
  createTask: vi.fn(),
  deleteTask: vi.fn(),
  listProjectTaskKanban: vi.fn(),
  moveTask: vi.fn(),
  removeTaskCollaborator: vi.fn(),
  removeTaskResponsible: vi.fn(),
  updateTask: vi.fn(),
}))

vi.mock('@/services/api', () => ({
  extractErrorMessage: (error, fallback = 'Erro') => error.response?.data?.message || error.message || fallback,
  getStoredToken: () => null,
  setForbiddenHandler: vi.fn(),
  setStoredToken: vi.fn(),
  setUnauthorizedHandler: vi.fn(),
}))

const projectPayload = () => ({
  id: 10,
  name: 'Projeto ERP',
  iteration_number: 2,
  status: { slug: 'ATIVO', name: 'Ativo' },
  client: { id: 1, company_name: 'Empresa ABC' },
  current_process_stage: { id: 4, name: 'Implementação' },
  created_at: '2026-08-31T12:00:00Z',
  updated_at: '2026-08-31T12:00:00Z',
})

const taskPayload = (overrides = {}) => ({
  id: overrides.id || 20,
  task_code: overrides.task_code || 'TASK-000001',
  title: overrides.title || 'Implementar endpoint',
  description: 'Descricao.',
  iteration_number: 2,
  project: { id: 10, name: 'Projeto ERP' },
  process_stage: { id: 4, name: 'Implementação' },
  workflow_stage: { id: overrides.workflowStageId || 1, name: overrides.workflowStageName || 'Aberta' },
  status: { slug: overrides.status || 'ABERTA', name: overrides.status || 'Aberta' },
  responsible: overrides.responsible || null,
  collaborators: overrides.collaborators || [],
  opened_at: '2026-08-31T12:00:00Z',
  started_at: overrides.started_at || null,
  completed_at: overrides.completed_at || null,
})

const kanbanPayload = () => ({
  project: projectPayload(),
  stages: [
    { id: 1, name: 'Aberta', sort_order: 1, is_initial: true, is_final: false, tasks: [taskPayload()] },
    { id: 2, name: 'Desenvolvimento', sort_order: 2, is_initial: false, is_final: false, tasks: [] },
  ],
})

function mountView(permissions = [
  'projects.view',
  'tasks.view',
  'tasks.create',
  'tasks.update',
  'tasks.assign',
  'tasks.move',
  'tasks.delete',
]) {
  setActivePinia(createPinia())
  const auth = useAuthStore()
  auth.user = { name: 'Admin', permissions }
  auth.token = 'token'

  return mount(ProjectDetailView, {
    global: {
      stubs: {
        RouterLink: { props: ['to'], template: '<a :href="to"><slot /></a>' },
        PageHeader: { props: ['title', 'subtitle'], template: '<header><h1>{{ title }}</h1><slot name="actions" /></header>' },
        LoadingSpinner: { props: ['label'], template: '<div>{{ label }}</div>' },
        ErrorAlert: { props: ['message'], template: '<div v-if="message">{{ message }}</div>' },
        StatusBadge: { props: ['label'], template: '<span>{{ label }}</span>' },
        ConfirmModal: { props: ['show'], template: '<div v-if="show"><slot /></div>' },
      },
    },
  })
}

describe('ProjectDetailView tasks', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    getProject.mockResolvedValue(projectPayload())
    listProjectMovements.mockResolvedValue({ data: [] })
    listProcessStages.mockResolvedValue({ data: [] })
    listUsers.mockResolvedValue({ data: [{ id: 7, name: 'Dev', is_active: true }, { id: 8, name: 'PO', is_active: true }] })
    listProjectTaskKanban.mockResolvedValue(kanbanPayload())
    createTask.mockResolvedValue(taskPayload({ id: 21 }))
    updateTask.mockResolvedValue(taskPayload({ title: 'Atualizada' }))
    moveTask.mockResolvedValue(taskPayload({ workflowStageId: 2, workflowStageName: 'Desenvolvimento', status: 'EM_ANDAMENTO', started_at: '2026-08-31T13:00:00Z' }))
    assignTaskResponsible.mockResolvedValue(taskPayload({ responsible: { id: 7, name: 'Dev' } }))
    addTaskCollaborator.mockResolvedValue(taskPayload({ collaborators: [{ id: 8, name: 'PO' }] }))
    removeTaskCollaborator.mockResolvedValue(taskPayload())
  })

  it('carrega contexto do projeto e Kanban dinamico de tarefas', async () => {
    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.text()).toContain('Projeto ERP')
    expect(wrapper.text()).toContain('Iteracao 2')
    expect(wrapper.text()).toContain('Implementação')
    expect(wrapper.text()).toContain('Aberta')
    expect(wrapper.text()).toContain('Implementar endpoint')
    expect(listProjectTaskKanban).toHaveBeenCalledWith(10)
  })

  it('cria tarefa a partir do projeto atual', async () => {
    const wrapper = mountView()
    await flushPromises()

    await wrapper.findAll('button').find((button) => button.text() === 'Nova Tarefa').trigger('click')
    await wrapper.find('#task_title').setValue('Nova tarefa')
    await wrapper.find('#task_responsible').setValue('7')
    await wrapper.find('form.task-form').trigger('submit')
    await flushPromises()

    expect(createTask).toHaveBeenCalledWith(expect.objectContaining({
      project_id: 10,
      title: 'Nova tarefa',
      responsible_user_id: 7,
    }))
  })

  it('move tarefa com rollback quando a API rejeita', async () => {
    moveTask.mockRejectedValueOnce({ response: { data: { message: 'Destino inativo' } } })
    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.startTaskDrag(wrapper.vm.taskStages[0].tasks[0], 1)
    await wrapper.vm.completeTaskDrop(2)

    expect(moveTask).toHaveBeenCalledWith(20, 2)
    expect(wrapper.vm.taskStages[0].tasks).toHaveLength(1)
    expect(wrapper.text()).toContain('Destino inativo')
  })

  it('atualiza detalhe, responsavel e colaboradores', async () => {
    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.openTaskDetail(wrapper.vm.taskStages[0].tasks[0])
    await flushPromises()
    await wrapper.find('#task_detail_responsible').setValue('7')
    await wrapper.findAll('button').find((button) => button.text() === 'Salvar').trigger('click')
    await flushPromises()

    expect(assignTaskResponsible).toHaveBeenCalledWith(20, 7)

    await wrapper.find('#task_detail_collaborator').setValue('8')
    await wrapper.findAll('button').find((button) => button.text() === 'Adicionar').trigger('click')
    await flushPromises()

    expect(addTaskCollaborator).toHaveBeenCalledWith(20, 8)
  })

  it('exibe tarefas em modo leitura quando nao possui permissoes de acao', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view'])
    await flushPromises()

    expect(wrapper.text()).toContain('Somente leitura')
    expect(wrapper.text()).not.toContain('Nova Tarefa')
    expect(wrapper.find('[data-test="task-kanban-card"]').attributes('draggable')).toBe('false')
  })
})
