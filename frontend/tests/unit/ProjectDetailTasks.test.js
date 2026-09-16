import { DOMWrapper, flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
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
  removeTaskResponsible,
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
    document.body.innerHTML = ''
    vi.clearAllMocks()
    getProject.mockResolvedValue(projectPayload())
    listProjectMovements.mockResolvedValue({ data: [] })
    listProcessStages.mockResolvedValue({ data: [] })
    listUsers.mockResolvedValue({ data: [{ id: 7, name: 'Dev', is_active: true }, { id: 8, name: 'PO', is_active: true }, { id: 9, name: 'QA', is_active: true }] })
    listProjectTaskKanban.mockResolvedValue(kanbanPayload())
    createTask.mockResolvedValue(taskPayload({ id: 21 }))
    updateTask.mockResolvedValue(taskPayload({ title: 'Atualizada' }))
    moveTask.mockResolvedValue(taskPayload({ workflowStageId: 2, workflowStageName: 'Desenvolvimento', status: 'EM_ANDAMENTO', started_at: '2026-08-31T13:00:00Z' }))
    assignTaskResponsible.mockResolvedValue(taskPayload({ responsible: { id: 7, name: 'Dev' } }))
    addTaskCollaborator
      .mockResolvedValueOnce(taskPayload({ collaborators: [{ id: 8, name: 'PO' }] }))
      .mockResolvedValue(taskPayload({ collaborators: [{ id: 8, name: 'PO' }, { id: 9, name: 'QA' }] }))
    removeTaskCollaborator.mockResolvedValue(taskPayload())
    removeTaskResponsible.mockResolvedValue(taskPayload({ responsible: null }))
  })

  afterEach(() => {
    document.body.innerHTML = ''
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
    expect(document.body.querySelector('.modal-title')?.textContent).toContain('Nova tarefa')
    await new DOMWrapper(document.body.querySelector('#task_title')).setValue('Nova tarefa')
    await new DOMWrapper(document.body.querySelector('#task_responsible')).setValue('Dev')
    const createCollaborators = new DOMWrapper(document.body.querySelector('#task_collaborators'))
    await createCollaborators.setValue('PO')
    await createCollaborators.trigger('keydown', { key: ',' })
    expect(document.body.querySelector('#task_collaborators')?.value).toBe('')
    await createCollaborators.setValue('QA')
    await new DOMWrapper(document.body.querySelector('form.task-form')).trigger('submit')
    await flushPromises()

    expect(createTask).toHaveBeenCalledWith(expect.objectContaining({
      project_id: 10,
      title: 'Nova tarefa',
      responsible_user_id: 7,
      collaborator_user_ids: [8, 9],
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
    expect(document.body.querySelector('.modal-title')?.textContent).toContain('Implementar endpoint')
    const detailResponsible = new DOMWrapper(document.body.querySelector('#task_detail_responsible'))
    await detailResponsible.setValue('Dev')
    await detailResponsible.trigger('blur')
    expect(document.body.querySelector('#task_detail_responsible')?.value).toBe('')
    expect([...document.body.querySelectorAll('.assignee-autocomplete .rule-badge')].some((badge) => badge.textContent.includes('Dev'))).toBe(true)
    await new DOMWrapper([...document.body.querySelectorAll('button')].find((button) => button.textContent === 'Adicionar responsável')).trigger('click')
    await flushPromises()

    expect(assignTaskResponsible).toHaveBeenCalledWith(20, 7)
    expect(document.body.querySelector('#task_detail_responsible')?.value).toBe('')

    const detailCollaborator = new DOMWrapper(document.body.querySelector('#task_detail_collaborator'))
    await detailCollaborator.setValue('PO')
    await detailCollaborator.trigger('keydown', { key: ',' })
    expect(document.body.querySelector('#task_detail_collaborator')?.value).toBe('')
    await detailCollaborator.setValue('QA')
    await detailCollaborator.trigger('keydown', { key: ',' })
    expect(document.body.querySelector('#task_detail_collaborator')?.value).toBe('')
    await new DOMWrapper([...document.body.querySelectorAll('button')].find((button) => button.textContent === 'Adicionar colaborador(es)')).trigger('click')
    await flushPromises()

    expect(addTaskCollaborator).toHaveBeenCalledWith(20, 8)
    expect(addTaskCollaborator).toHaveBeenCalledWith(20, 9)
  })

  it('mostra responsavel no mesmo formato de colaborador e permite remover no detalhe', async () => {
    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.openTaskDetail(taskPayload({
      responsible: { id: 7, name: 'Dev' },
      collaborators: [{ id: 8, name: 'PO' }],
    }))
    await flushPromises()

    const detailBadges = [...document.body.querySelectorAll('.detail-grid .rule-badge')]
    expect(detailBadges.some((badge) => badge.textContent.includes('Dev'))).toBe(true)
    expect(detailBadges.some((badge) => badge.textContent.includes('PO'))).toBe(true)

    const responsibleRemoveButton = detailBadges
      .find((badge) => badge.textContent.includes('Dev'))
      .querySelector('button')
    await new DOMWrapper(responsibleRemoveButton).trigger('click')

    expect(removeTaskResponsible).toHaveBeenCalledWith(20)
  })

  it('formata responsavel como chip ao pressionar tab', async () => {
    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.openTaskDetail(wrapper.vm.taskStages[0].tasks[0])
    await flushPromises()

    const detailResponsible = new DOMWrapper(document.body.querySelector('#task_detail_responsible'))
    await detailResponsible.setValue('Dev')
    await detailResponsible.trigger('keydown', { key: 'Tab' })
    await detailResponsible.trigger('blur')

    expect(document.body.querySelector('#task_detail_responsible')?.value).toBe('')
    expect([...document.body.querySelectorAll('.assignee-autocomplete .rule-badge')].some((badge) => badge.textContent.includes('Dev'))).toBe(true)
  })

  it('remove chips dos autocompletes sem remover responsavel ou colaborador da tarefa', async () => {
    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.openTaskDetail(taskPayload({
      responsible: { id: 7, name: 'Dev' },
      collaborators: [{ id: 8, name: 'PO' }],
    }))
    await flushPromises()

    const autocompleteRemoveButtons = [...document.body.querySelectorAll('.assignee-autocomplete .btn-link')]
    expect(autocompleteRemoveButtons).toHaveLength(0)

    const detailCollaborator = new DOMWrapper(document.body.querySelector('#task_detail_collaborator'))
    await detailCollaborator.setValue('QA')
    await detailCollaborator.trigger('keydown', { key: ',' })

    const pendingRemoveButtons = [...document.body.querySelectorAll('.assignee-autocomplete .btn-link')]
    expect(pendingRemoveButtons).toHaveLength(1)
    await new DOMWrapper(pendingRemoveButtons[0]).trigger('click')

    expect(assignTaskResponsible).not.toHaveBeenCalled()
    expect(removeTaskCollaborator).not.toHaveBeenCalled()
  })

  it('exibe tarefas em modo leitura quando nao possui permissoes de acao', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view'])
    await flushPromises()

    expect(wrapper.text()).toContain('Somente leitura')
    expect(wrapper.text()).not.toContain('Nova Tarefa')
    expect(wrapper.find('[data-test="task-kanban-card"]').attributes('draggable')).toBe('false')
  })
})
