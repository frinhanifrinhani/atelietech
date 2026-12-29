import { DOMWrapper, flushPromises, mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ProjectDetailView from '@/views/projects/ProjectDetailView.vue'
import ConfirmModal from '@/components/ConfirmModal.vue'
import { useAuthStore } from '@/stores/auth'
import {
  deleteAttachment,
  downloadAttachment,
  listTaskAttachments,
  uploadTaskAttachment,
} from '@/services/attachmentService'
import { cancelProject, getProject, listProjectMovements, moveProject } from '@/services/projectService'
import { listProcessStages } from '@/services/processStageService'
import { listTaskAssignees } from '@/services/userService'
import { listProjectSprints, listTaskSprints } from '@/services/sprintService'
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
import {
  assignSubtaskResponsible,
  removeSubtaskResponsible,
  removeSubtaskCollaborator,
  completeSubtask,
  createSubtask,
  listTaskSubtasks,
  reopenSubtask,
} from '@/services/subtaskService'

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
vi.mock('@/services/userService', () => ({ listTaskAssignees: vi.fn() }))
vi.mock('@/services/sprintService', () => ({ listProjectSprints: vi.fn(), listTaskSprints: vi.fn() }))
vi.mock('@/services/attachmentService', () => ({
  ALLOWED_ATTACHMENT_EXTENSIONS: ['pdf', 'png'],
  MAX_ATTACHMENT_SIZE_BYTES: 10 * 1024 * 1024,
  deleteAttachment: vi.fn(),
  downloadAttachment: vi.fn(),
  listTaskAttachments: vi.fn(),
  uploadTaskAttachment: vi.fn(),
}))
vi.mock('@/services/subtaskService', () => ({
  addSubtaskCollaborator: vi.fn(),
  assignSubtaskResponsible: vi.fn(),
  cancelSubtask: vi.fn(),
  completeSubtask: vi.fn(),
  createSubtask: vi.fn(),
  deleteSubtask: vi.fn(),
  listTaskSubtasks: vi.fn(),
  removeSubtaskCollaborator: vi.fn(),
  removeSubtaskResponsible: vi.fn(),
  reopenSubtask: vi.fn(),
  updateSubtask: vi.fn(),
}))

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

vi.mock('@/services/api', async (importOriginal) => ({
  extractValidationErrors: (await importOriginal()).extractValidationErrors,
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
  sprint: overrides.sprint || { id: 11, number: 0, name: 'Sprint-0', status: 'PLANEJAMENTO' },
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

const subtaskPayload = (overrides = {}) => ({
  id: overrides.id || 30,
  title: overrides.title || 'Criar migration',
  description: overrides.description || 'Descricao da subtarefa.',
  status: { slug: overrides.status || 'PENDENTE', name: overrides.status || 'Pendente' },
  responsible: overrides.responsible || null,
  collaborators: overrides.collaborators || [],
  completed_at: overrides.completed_at || null,
})

const kanbanPayload = () => ({
  project: projectPayload(),
  current_sprint: { id: 12, name: 'Sprint-1' },
  sprint_filter_options: [{ id: 11, name: 'Sprint-0' }, { id: 12, name: 'Sprint-1' }, { id: 13, name: 'Sprint-2' }],
  stages: [
    { id: 1, name: 'Aberta', sort_order: 1, is_initial: true, is_final: false, tasks: [taskPayload()] },
    { id: 2, name: 'Desenvolvimento', sort_order: 2, is_initial: false, is_final: false, tasks: [] },
  ],
})

function mountView(permissions = [
  'projects.view',
  'sprints.view',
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
      },
    },
  })
}

describe('ProjectDetailView tasks', () => {
  beforeEach(() => {
    document.body.innerHTML = ''
    vi.resetAllMocks()
    getProject.mockResolvedValue(projectPayload())
    listProjectSprints.mockResolvedValue([{ id: 11, name: 'Sprint-0', status: 'PLANEJAMENTO' }])
    listTaskSprints.mockResolvedValue([{ id: 11, number: 0, name: 'Sprint-0', status: 'PLANEJAMENTO' }, { id: 12, number: 1, name: 'Sprint-1', status: 'INICIADA' }])
    listProjectMovements.mockResolvedValue({ data: [] })
    listProcessStages.mockResolvedValue({ data: [] })
    listTaskAssignees.mockResolvedValue([{ id: 7, name: 'Dev', is_active: true }, { id: 8, name: 'PO', is_active: true }, { id: 9, name: 'QA', is_active: true }])
    listProjectTaskKanban.mockResolvedValue(kanbanPayload())
    listTaskAttachments.mockResolvedValue({ data: [{ id: 30, original_name: 'requisitos.pdf', size_formatted: '1.0 KB', uploaded_by: { id: 1, name: 'Admin' }, created_at: '2026-08-31T12:00:00Z' }] })
    uploadTaskAttachment.mockResolvedValue({ id: 31, original_name: 'layout.png' })
    downloadAttachment.mockResolvedValue()
    deleteAttachment.mockResolvedValue()
    createTask.mockResolvedValue(taskPayload({ id: 21 }))
    updateTask.mockResolvedValue(taskPayload({ title: 'Atualizada' }))
    moveTask.mockResolvedValue(taskPayload({ workflowStageId: 2, workflowStageName: 'Desenvolvimento', status: 'EM_ANDAMENTO', started_at: '2026-08-31T13:00:00Z' }))
    assignTaskResponsible.mockResolvedValue(taskPayload({ responsible: { id: 7, name: 'Dev' } }))
    addTaskCollaborator
      .mockResolvedValueOnce(taskPayload({ collaborators: [{ id: 8, name: 'PO' }] }))
      .mockResolvedValue(taskPayload({ collaborators: [{ id: 8, name: 'PO' }, { id: 9, name: 'QA' }] }))
    removeTaskCollaborator.mockResolvedValue(taskPayload())
    removeTaskResponsible.mockResolvedValue(taskPayload({ responsible: null }))
    listTaskSubtasks.mockResolvedValue({ data: [subtaskPayload()] })
    createSubtask.mockResolvedValue(subtaskPayload({ id: 31, title: 'Criar service' }))
    completeSubtask.mockResolvedValue(subtaskPayload({ status: 'CONCLUIDA', completed_at: '2026-08-31T14:00:00Z' }))
    reopenSubtask.mockResolvedValue(subtaskPayload())
  })

  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('carrega contexto do projeto e Kanban dinamico de tarefas', async () => {
    const wrapper = mountView()
    await flushPromises()

    expect(wrapper.text()).toContain('Projeto ERP')
    expect(wrapper.text()).not.toContain('Iteracao 2')
    expect(wrapper.text()).not.toContain('Etapa atual')
    expect(wrapper.text()).toContain('Aberta')
    expect(wrapper.text()).toContain('Implementar endpoint')
    expect(listProjectTaskKanban).toHaveBeenCalledWith(10, {})
  })

  it('consulta responsáveis do projeto sem exigir permissão para administrar usuários', async () => {
    const wrapper = mountView(['projects.view', 'sprints.view', 'tasks.view', 'tasks.create'])
    await flushPromises()
    expect(listTaskAssignees).toHaveBeenCalledWith(10)
    await wrapper.findAll('button').find((button) => button.text().includes('Nova Tarefa')).trigger('click')
    expect(document.body.textContent).toContain('Dev')
  })

  it('não consulta responsáveis quando não há permissão de atribuição ou criação', async () => {
    mountView(['projects.view', 'tasks.view'])
    await flushPromises()
    expect(listTaskAssignees).not.toHaveBeenCalled()
  })

  it('oferece cadastro de sprint sem descartar o rascunho da tarefa', async () => {
    listTaskSprints.mockResolvedValue([])
    listProjectSprints.mockResolvedValue([])
    const wrapper = mountView(['projects.view', 'sprints.view', 'sprints.create', 'tasks.view', 'tasks.create'])
    await flushPromises()
    await wrapper.findAll('button').find((button) => button.text() === 'Nova Tarefa').trigger('click')
    const taskModal = new DOMWrapper(document.body).get('[role="dialog"][aria-label="Nova tarefa"]')
    await taskModal.get('#task_title').setValue('Rascunho preservado')
    await taskModal.findAll('button').find((button) => button.text() === 'Criar sprint').trigger('click')
    const sprintModal = new DOMWrapper(document.body).get('[role="dialog"][aria-label="Nova sprint"]')
    await sprintModal.findAll('button').find((button) => button.text() === 'Cancelar').trigger('click')
    expect(taskModal.get('#task_title').element.value).toBe('Rascunho preservado')
    wrapper.unmount()
  })

  it('permite criar tarefa sem visualizar a seção de sprints', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view', 'tasks.create'])
    await flushPromises()
    expect(listProjectSprints).not.toHaveBeenCalled()
    expect(listTaskSprints).toHaveBeenCalledWith(10)
    expect(wrapper.find('section[aria-label="Sprints"]').exists()).toBe(false)
    await wrapper.findAll('button').find((button) => button.text() === 'Nova Tarefa').trigger('click')
    const select = new DOMWrapper(document.body.querySelector('#task_sprint'))
    expect(select.text()).toContain('Sprint-0')
    expect(select.text()).toContain('Sprint-1')
    await select.setValue('12')
    await new DOMWrapper(document.body.querySelector('#task_title')).setValue('Nova tarefa')
    await new DOMWrapper(document.body.querySelector('form.task-form')).trigger('submit')
    await flushPromises()
    expect(createTask).toHaveBeenCalledWith(expect.objectContaining({ project_id: 10, sprint_id: 12 }))
  })

  it('permite alterar a sprint da tarefa sem acesso à seção de sprints', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view', 'tasks.update', 'tasks.transfer_sprint'])
    await flushPromises()
    await wrapper.get('[data-test="task-kanban-card"] button').trigger('click')
    await flushPromises()
    expect(listProjectSprints).not.toHaveBeenCalled()
    await new DOMWrapper(document.body.querySelector('#task-sprint-change')).setValue('12')
    await flushPromises()
    expect(updateTask).toHaveBeenCalledWith(20, { sprint_id: 12 })
  })

  it('leva a tarefa para a próxima sprint elegível sem permissão de gerenciar sprints', async () => {
    updateTask.mockResolvedValueOnce(taskPayload({ sprint: { id: 12, number: 1, name: 'Sprint-1', status: 'INICIADA' } }))
    const wrapper = mountView(['projects.view', 'tasks.view', 'tasks.update', 'tasks.transfer_sprint'])
    await flushPromises()
    await wrapper.get('[data-test="task-kanban-card"] button').trigger('click')
    await flushPromises()
    const nextButton = [...document.body.querySelectorAll('button')].find((button) => button.textContent.includes('Levar para próxima sprint'))
    expect(nextButton.textContent).toContain('Sprint-1')
    await new DOMWrapper(nextButton).trigger('click')
    await flushPromises()
    expect(updateTask).toHaveBeenCalledWith(20, { sprint_id: 12 })
    expect(document.body.textContent).toContain('Sprint da tarefa atualizada com sucesso.')
    expect(document.body.textContent).toContain('Não há próxima sprint em planejamento ou iniciada.')
  })

  it('não oferece transferência para próxima sprint sem permissão de editar tarefas', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view'])
    await flushPromises()
    await wrapper.get('[data-test="task-kanban-card"] button').trigger('click')
    await flushPromises()
    expect(document.body.textContent).not.toContain('Levar para próxima sprint')
  })

  it('não oferece transferência sem a permissão específica, mantendo a edição', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view', 'tasks.update'])
    await flushPromises()
    await wrapper.get('[data-test="task-kanban-card"] button').trigger('click')
    await flushPromises()
    expect(document.body.querySelector('#task-sprint-change')).toBeNull()
    expect(document.body.textContent).not.toContain('Levar para próxima sprint')
    expect(document.body.querySelector('form.task-basic-form')).not.toBeNull()
  })

  it('cria tarefa a partir do projeto atual com atribuicoes no mesmo padrao visual do detalhe', async () => {
    const wrapper = mountView()
    await flushPromises()

    await wrapper.findAll('button').find((button) => button.text() === 'Nova Tarefa').trigger('click')
    expect(document.body.querySelector('.modal-title')?.textContent).toContain('Nova tarefa')
    expect(document.body.querySelector('.task-assignment-panel')).not.toBeNull()
    expect(document.body.textContent).not.toContain('Adicionar responsavel')
    expect(document.body.textContent).not.toContain('Adicionar colaborador(es)')

    await new DOMWrapper(document.body.querySelector('#task_sprint')).setValue('11')
    await new DOMWrapper(document.body.querySelector('#task_title')).setValue('Nova tarefa')
    await new DOMWrapper(document.body.querySelector('#task_description')).setValue('Descricao da tarefa')
    await new DOMWrapper(document.body.querySelector('#task_responsible')).setValue('Dev')
    await new DOMWrapper(document.body.querySelector('#task_responsible')).trigger('blur')
    expect([...document.body.querySelectorAll('.assignee-autocomplete .rule-badge')].some((badge) => badge.textContent.includes('Dev'))).toBe(true)

    const createCollaborators = new DOMWrapper(document.body.querySelector('#task_collaborators'))
    await createCollaborators.setValue('PO')
    await createCollaborators.trigger('keydown', { key: ',' })
    expect(document.body.querySelector('#task_collaborators')?.value).toBe('')
    await createCollaborators.setValue('QA')
    await createCollaborators.trigger('keydown', { key: ',' })
    expect([...document.body.querySelectorAll('.assignee-autocomplete .rule-badge')].some((badge) => badge.textContent.includes('PO'))).toBe(true)
    expect([...document.body.querySelectorAll('.assignee-autocomplete .rule-badge')].some((badge) => badge.textContent.includes('QA'))).toBe(true)

    await new DOMWrapper(document.body.querySelector('form.task-form')).trigger('submit')
    await flushPromises()

    expect(createTask).toHaveBeenCalledWith(expect.objectContaining({
      project_id: 10,
      sprint_id: 11,
      title: 'Nova tarefa',
      description: 'Descricao da tarefa',
      responsible_user_id: 7,
      collaborator_user_ids: [8, 9],
    }))
  })

  it('mostra tarefas em raias finais inativas sem oferecê-las como destino', async () => {
    listProjectTaskKanban.mockResolvedValue({ ...kanbanPayload(), stages: [
      { id: 1, name: 'Aberta', is_active: true, tasks: [taskPayload()] },
      { id: 9, name: 'Concluída antiga', is_active: false, is_final: true, tasks: [taskPayload({ id: 29, title: 'Histórica' })] },
    ] })
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('Concluída antiga (inativa)')
    expect(wrapper.text()).toContain('Histórica')
    wrapper.vm.startTaskDrag(wrapper.vm.taskStages[0].tasks[0], 1)
    await wrapper.vm.completeTaskDrop(9)
    expect(moveTask).not.toHaveBeenCalled()
    await wrapper.findAll('[data-test="task-kanban-card"] button')[0].trigger('click')
    await flushPromises()
    const select = new DOMWrapper(document.body).find('select[aria-label^="Destino de"]')
    expect(select.exists() ? select.text() : '').not.toContain('Concluída antiga')
    wrapper.unmount()
  })

  it('solicita confirmação antes de concluir tarefa com subtarefas pendentes', async () => {
    const task = { ...taskPayload(), subtasks_summary: { total: 1, pending: 1, completed: 0 } }
    listProjectTaskKanban.mockResolvedValue({ ...kanbanPayload(), stages: [
      { id: 1, name: 'Aberta', is_active: true, tasks: [task] },
      { id: 3, name: 'Concluída', is_active: true, is_final: true, final_status: { slug: 'CONCLUIDA' }, tasks: [] },
    ] })
    const wrapper = mountView()
    await flushPromises()
    wrapper.vm.startTaskDrag(wrapper.vm.taskStages[0].tasks[0], 1)
    await wrapper.vm.completeTaskDrop(3)
    expect(moveTask).not.toHaveBeenCalled()
    const modal = new DOMWrapper(document.body).get('[role="dialog"]')
    expect(modal.text()).toContain('subtarefas pendentes')
    await modal.findAll('button').find((button) => button.text() === 'Concluir mesmo assim').trigger('click')
    await flushPromises()
    expect(moveTask).toHaveBeenCalledWith(20, 3, true)
    wrapper.unmount()
  })

  it('filtra o quadro por sprint', async () => {
    const wrapper = mountView()
    await flushPromises()
    expect(wrapper.text()).toContain('Projeto: Projeto ERP | Sprint: Sprint-1')
    await wrapper.get('#task-sprint-filter').setValue('11')
    await flushPromises()
    expect(listProjectTaskKanban).toHaveBeenLastCalledWith(10, { sprint_id: 11 })
    expect(wrapper.text()).toContain('Projeto: Projeto ERP | Sprint: Sprint-1')
  })

  it('disponibiliza filtro incluindo sprints finalizadas sem permissão de sprints', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view'])
    await flushPromises()
    expect(listProjectSprints).not.toHaveBeenCalled()
    expect(wrapper.find('section[aria-label="Sprints"]').exists()).toBe(false)
    expect(wrapper.get('#task-sprint-filter').text()).toContain('Sprint-2')
    await wrapper.get('#task-sprint-filter').setValue('13')
    await flushPromises()
    expect(listProjectTaskKanban).toHaveBeenLastCalledWith(10, { sprint_id: 13 })
  })

  it('mostra quando não existe sprint iniciada', async () => {
    listProjectTaskKanban.mockResolvedValue({ ...kanbanPayload(), current_sprint: null })
    const wrapper = mountView(['projects.view', 'tasks.view'])
    await flushPromises()
    expect(wrapper.text()).toContain('Projeto: Projeto ERP | Sprint: Nenhuma iniciada')
  })

  it('exige justificativa na modal antes de cancelar o projeto', async () => {
    cancelProject.mockResolvedValue({ ...projectPayload(), status: { slug: 'CANCELADO', name: 'Cancelado' } })
    const wrapper = mountView(['projects.view', 'projects.cancel', 'tasks.view'])
    await flushPromises()
    await wrapper.findAll('button').find((button) => button.text() === 'Cancelar').trigger('click')
    const modal = new DOMWrapper(document.body).get('[role="dialog"][aria-label="Cancelar projeto"]')
    const submit = modal.findAll('button').find((button) => button.text() === 'Cancelar projeto')
    expect(submit.element.disabled).toBe(true)
    await modal.get('#project-cancellation-notes').setValue('Contrato encerrado')
    await modal.get('form').trigger('submit')
    await flushPromises()
    expect(cancelProject).toHaveBeenCalledWith(10, { cancellation_notes: 'Contrato encerrado' })
    expect(wrapper.text()).not.toContain('Nova Tarefa')
    wrapper.unmount()
  })

  it('oculta operações de tarefas e sprints em projeto inativo', async () => {
    getProject.mockResolvedValue({ ...projectPayload(), status: { slug: 'INATIVO', name: 'Inativo' } })
    const wrapper = mountView(['projects.view', 'sprints.view', 'sprints.create', 'tasks.view', 'tasks.create', 'tasks.move'])
    await flushPromises()
    expect(wrapper.text()).not.toContain('Nova Tarefa')
    expect(wrapper.text()).not.toContain('Nova sprint')
    expect(wrapper.find('[data-test="task-kanban-card"]').attributes('draggable')).toBe('false')
    wrapper.unmount()
  })

  it('move a tarefa pelo seletor dentro do detalhe', async () => {
    const wrapper = mountView()
    await flushPromises()
    await wrapper.get('[data-test="task-kanban-card"] button').trigger('click')
    const dialog = new DOMWrapper(document.body).get('[role="dialog"]')
    await dialog.get('.stage-move-control select').setValue(2)
    await dialog.get('.stage-move-control').trigger('submit')
    await flushPromises()

    expect(moveTask).toHaveBeenCalledWith(20, 2)
    expect(dialog.text()).toContain('Tarefa movimentada com sucesso.')
    wrapper.unmount()
  })

  it('não oferece movimentação de etapa de projeto', async () => {
    const wrapper = mountView(['projects.view', 'projects.move', 'tasks.view'])
    await flushPromises()
    expect(wrapper.text()).not.toContain('Mover etapa')
    expect(moveProject).not.toHaveBeenCalled()
    wrapper.unmount()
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


  it('carrega, cria, conclui e reabre subtarefas no detalhe da tarefa', async () => {
    const wrapper = mountView([...[
      'projects.view',
      'tasks.view',
      'tasks.create',
      'tasks.update',
      'tasks.assign',
      'tasks.move',
      'tasks.delete',
      'subtasks.view',
      'subtasks.create',
      'subtasks.update',
    ]])
    await flushPromises()

    wrapper.vm.openTaskDetail(wrapper.vm.taskStages[0].tasks[0])
    await flushPromises()

    expect(listTaskSubtasks).toHaveBeenCalledWith(20)
    expect(document.body.textContent).toContain('Subtarefas')
    expect(document.body.textContent).toContain('Criar migration')

    await new DOMWrapper([...document.body.querySelectorAll('button')].find((button) => button.textContent === 'Nova subtarefa')).trigger('click')
    await new DOMWrapper(document.body.querySelector('#subtask_title')).setValue('Criar service')
    await new DOMWrapper(document.body.querySelector('.subtask-form')).trigger('submit')
    await flushPromises()

    expect(createSubtask).toHaveBeenCalledWith(20, expect.objectContaining({ title: 'Criar service' }))

    await new DOMWrapper([...document.body.querySelectorAll('button')].find((button) => button.textContent === 'Concluir')).trigger('click')
    await flushPromises()
    expect(completeSubtask).toHaveBeenCalledWith(30)

    await new DOMWrapper([...document.body.querySelectorAll('button')].find((button) => button.textContent === 'Reabrir')).trigger('click')
    await flushPromises()
    expect(reopenSubtask).toHaveBeenCalledWith(30)
  })

  it('lista, envia, baixa e exclui anexos no detalhe da tarefa', async () => {
    const wrapper = mountView([
      'projects.view',
      'tasks.view',
      'attachments.view',
      'attachments.upload',
      'attachments.delete',
    ])
    await flushPromises()

    wrapper.vm.openTaskDetail(wrapper.vm.taskStages[0].tasks[0])
    await flushPromises()

    expect(listTaskAttachments).toHaveBeenCalledWith(20)
    expect(document.body.textContent).toContain('requisitos.pdf')

    const fileInput = document.body.querySelector('#task_attachment_file')
    const file = new File(['conteudo'], 'layout.png', { type: 'image/png' })
    Object.defineProperty(fileInput, 'files', { configurable: true, value: [file] })
    await new DOMWrapper(fileInput).trigger('change')
    await new DOMWrapper(document.body.querySelector('form.attachment-upload')).trigger('submit')
    await flushPromises()

    expect(uploadTaskAttachment).toHaveBeenCalledWith(20, file)

    await new DOMWrapper([...document.body.querySelectorAll('button')].find((button) => button.textContent.includes('Baixar'))).trigger('click')
    await flushPromises()
    expect(downloadAttachment).toHaveBeenCalledWith(expect.objectContaining({ id: 30, original_name: 'requisitos.pdf' }))

    await new DOMWrapper([...document.body.querySelectorAll('button')].find((button) => button.textContent === 'Excluir')).trigger('click')
    await flushPromises()
    await wrapper.vm.confirmDeleteAttachment()
    await flushPromises()
    expect(deleteAttachment).toHaveBeenCalledWith(30)
  })

  it('exibe tarefas em modo leitura quando nao possui permissoes de acao', async () => {
    const wrapper = mountView(['projects.view', 'tasks.view'])
    await flushPromises()

    expect(wrapper.text()).toContain('Somente leitura')
    expect(wrapper.text()).not.toContain('Nova Tarefa')
    expect(wrapper.find('[data-test="task-kanban-card"]').attributes('draggable')).toBe('false')
  })

  const permissions = ['projects.view', 'sprints.view', 'tasks.view', 'tasks.create', 'tasks.update', 'attachments.view', 'attachments.upload', 'subtasks.view', 'subtasks.update', 'tasks.assign']
  const body = () => new DOMWrapper(document.body)
  const button = (label) => body().findAll('button').find((item) => item.text() === label)
  const selectFiles = async (selector, files) => {
    const input = body().get(selector)
    Object.defineProperty(input.element, 'files', { configurable: true, value: files })
    await input.trigger('change')
  }
  const openCreate = async (allowed = permissions) => {
    const wrapper = mountView(allowed)
    await flushPromises()
    await wrapper.findAll('button').find((item) => item.text() === 'Nova Tarefa').trigger('click')
    await body().get('#task_sprint').setValue('11')
    await body().get('#task_title').setValue('Nova com anexos')
    return wrapper
  }
  const openDetail = async (allowed = permissions, task = taskPayload()) => {
    const wrapper = mountView(allowed)
    await flushPromises()
    wrapper.vm.openTaskDetail(task)
    await flushPromises()
    return wrapper
  }

  it.each([0, 1, 3])('cria tarefa com %i arquivos usando somente o ID retornado', async (count) => {
    const wrapper = await openCreate()
    const files = Array.from({ length: count }, (_, index) => new File(['pdf'], `${index}.pdf`))
    await selectFiles('#task_create_attachments', files)
    expect(uploadTaskAttachment).not.toHaveBeenCalled()
    let resolveCreate
    createTask.mockReturnValueOnce(new Promise((resolve) => { resolveCreate = resolve }))
    await body().get('.task-form').trigger('submit')
    expect(uploadTaskAttachment).not.toHaveBeenCalled()
    expect(button('Criar tarefa').element.disabled).toBe(true)
    resolveCreate(taskPayload({ id: 99 }))
    await flushPromises()
    expect(uploadTaskAttachment).toHaveBeenCalledTimes(count)
    files.forEach((file) => expect(uploadTaskAttachment).toHaveBeenCalledWith(99, file))
    expect(createTask.mock.calls[0][0]).not.toHaveProperty('files')
    expect(body().find('.task-form').exists()).toBe(false)
    expect(wrapper.text()).toContain('Tarefa criada com sucesso.')
  })

  it('permite criar sem permissao de upload e sem seletor de arquivos', async () => {
    await openCreate(['projects.view', 'sprints.view', 'tasks.view', 'tasks.create'])
    expect(body().find('#task_create_attachments').exists()).toBe(false)
    await body().get('.task-form').trigger('submit')
    await flushPromises()
    expect(createTask).toHaveBeenCalledTimes(1)
    expect(uploadTaskAttachment).not.toHaveBeenCalled()
  })

  it('remove arquivo localmente e rejeita tipo ou tamanho invalido', async () => {
    await openCreate()
    const large = new File(['x'], 'grande.pdf')
    Object.defineProperty(large, 'size', { value: 10 * 1024 * 1024 + 1 })
    await selectFiles('#task_create_attachments', [new File(['x'], 'ok.pdf'), new File(['x'], 'script.exe'), large])
    expect(body().text()).toContain('Tipo de arquivo nao permitido')
    expect(body().text()).toContain('no maximo 10 MB')
    expect(body().findAll('.attachment-item')).toHaveLength(1)
    await body().get('[aria-label="Remover ok.pdf"]').trigger('click')
    expect(deleteAttachment).not.toHaveBeenCalled()
    await body().get('.task-form').trigger('submit')
    await flushPromises()
    expect(uploadTaskAttachment).not.toHaveBeenCalled()
  })

  it('falha na criacao preserva formulario e arquivos sem iniciar uploads', async () => {
    createTask.mockRejectedValueOnce(new Error('Projeto indisponivel'))
    await openCreate()
    await selectFiles('#task_create_attachments', [new File(['x'], 'ok.pdf')])
    await body().get('.task-form').trigger('submit')
    await flushPromises()
    expect(body().get('#task_title').element.value).toBe('Nova com anexos')
    expect(body().text()).toContain('ok.pdf')
    expect(body().text()).toContain('Projeto indisponivel')
    expect(uploadTaskAttachment).not.toHaveBeenCalled()
    await body().get('.task-form').trigger('submit')
    await flushPromises()
    expect(uploadTaskAttachment).toHaveBeenCalledTimes(1)
  })

  it('continua uploads apos falha parcial e informa arquivo sem recriar a tarefa', async () => {
    const wrapper = await openCreate()
    uploadTaskAttachment.mockResolvedValueOnce({ id: 1 }).mockRejectedValueOnce(new Error('Sem espaco')).mockResolvedValueOnce({ id: 2 })
    await selectFiles('#task_create_attachments', ['a.pdf', 'b.pdf', 'c.pdf'].map((name) => new File(['x'], name)))
    await body().get('.task-form').trigger('submit')
    await flushPromises()
    expect(createTask).toHaveBeenCalledTimes(1)
    expect(uploadTaskAttachment).toHaveBeenCalledTimes(3)
    expect(wrapper.text()).toContain('A tarefa foi criada, mas alguns anexos nao puderam ser enviados: b.pdf: Sem espaco')
    expect(body().find('.task-form').exists()).toBe(false)
    expect(listProjectTaskKanban).toHaveBeenCalledTimes(2)
  })

  it('abre editavel, compara titulo/descricao e restaura dirty ao retornar aos originais', async () => {
    await openDetail()
    expect(body().get('.task-detail-modal').findAll('button').some((item) => item.text() === 'Editar')).toBe(false)
    expect(button('Salvar').element.disabled).toBe(true)
    await body().get('#task_detail_title').setValue('Outro titulo')
    expect(button('Salvar').element.disabled).toBe(false)
    await body().get('#task_detail_title').setValue('Implementar endpoint')
    expect(button('Salvar').element.disabled).toBe(true)
    await body().get('#task_detail_description').setValue('Outra descricao')
    expect(button('Salvar').element.disabled).toBe(false)
    await body().get('#task_detail_description').setValue('Descricao.')
    expect(button('Salvar').element.disabled).toBe(true)
  })

  it('salva apenas campos basicos, atualiza card e mantem modal aberta sem dirty', async () => {
    const wrapper = await openDetail()
    await body().get('#task_detail_title').setValue('Atualizada')
    await body().get('#task_detail_description').setValue('  texto\ncom espacos  ')
    expect(wrapper.text()).toContain('Implementar endpoint')
    updateTask.mockResolvedValueOnce({ ...taskPayload({ title: 'Atualizada' }), description: '  texto\ncom espacos  ' })
    await body().get('.task-basic-form').trigger('submit')
    await flushPromises()
    expect(updateTask).toHaveBeenCalledWith(20, { title: 'Atualizada', description: '  texto\ncom espacos  ' })
    expect(body().find('.task-basic-form').exists()).toBe(true)
    expect(button('Salvar').element.disabled).toBe(true)
    expect(body().text()).toContain('Tarefa atualizada com sucesso.')
    expect(wrapper.vm.allTasks[0].title).toBe('Atualizada')
    await body().get('[aria-label="Fechar tarefa"]').trigger('click')
    wrapper.vm.openTaskDetail(wrapper.vm.allTasks[0])
    await flushPromises()
    expect(body().get('#task_detail_description').element.value).toBe('  texto\ncom espacos  ')
  })

  it('normaliza descricao nula e permite limpar descricao', async () => {
    const wrapper = await openDetail(permissions, { ...taskPayload(), description: null })
    expect(button('Salvar').element.disabled).toBe(true)
    await body().get('[aria-label="Fechar tarefa"]').trigger('click')
    wrapper.vm.openTaskDetail(taskPayload())
    await flushPromises()
    await body().get('#task_detail_description').setValue('')
    updateTask.mockResolvedValueOnce({ ...taskPayload(), description: null })
    await body().get('.task-basic-form').trigger('submit')
    await flushPromises()
    expect(updateTask).toHaveBeenCalledWith(20, { title: 'Implementar endpoint', description: '' })
    expect(button('Salvar').element.disabled).toBe(true)
  })

  it('preserva rascunho no erro e impede envio duplicado durante salvamento', async () => {
    await openDetail()
    let rejectSave
    updateTask.mockReturnValueOnce(new Promise((resolve, reject) => { rejectSave = reject }))
    await body().get('#task_detail_title').setValue('Rascunho')
    await body().get('.task-basic-form').trigger('submit')
    await body().get('.task-basic-form').trigger('submit')
    expect(button('Salvando...').element.disabled).toBe(true)
    expect(updateTask).toHaveBeenCalledTimes(1)
    rejectSave(new Error('Falha ao salvar'))
    await flushPromises()
    expect(body().get('#task_detail_title').element.value).toBe('Rascunho')
    expect(body().text()).toContain('Falha ao salvar')
    expect(button('Salvar').element.disabled).toBe(false)
  })

  it('exige confirmacao ao fechar com dirty e permite continuar ou descartar', async () => {
    const wrapper = await openDetail()
    await body().get('#task_detail_description').setValue('Rascunho')
    await body().get('[aria-label="Fechar tarefa"]').trigger('click')
    expect(button('Continuar editando')).toBeDefined()
    await button('Continuar editando').trigger('click')
    expect(body().get('#task_detail_description').element.value).toBe('Rascunho')
    await body().get('[aria-label="Fechar tarefa"]').trigger('click')
    await button('Descartar alteracoes').trigger('click')
    expect(body().find('.task-basic-form').exists()).toBe(false)
    expect(updateTask).not.toHaveBeenCalled()
    wrapper.vm.openTaskDetail(taskPayload())
    await flushPromises()
    await body().get('[aria-label="Fechar tarefa"]').trigger('click')
    expect(wrapper.findAllComponents(ConfirmModal).some((modal) => modal.props('show'))).toBe(false)
  })

  it('preserva rascunho durante upload, subtarefa e atribuicao e depois salva', async () => {
    await openDetail()
    await body().get('#task_detail_title').setValue('Titulo local')
    await body().get('#task_detail_description').setValue('Descricao local')
    await selectFiles('#task_attachment_file', [new File(['x'], 'novo.pdf')])
    await body().get('.attachment-upload').trigger('submit')
    await flushPromises()
    await button('Concluir').trigger('click')
    await flushPromises()
    await body().get('#task_detail_responsible').setValue('Dev')
    await button('Adicionar responsável').trigger('click')
    await flushPromises()
    expect(completeSubtask).toHaveBeenCalledWith(30)
    expect(assignTaskResponsible).toHaveBeenCalledWith(20, 7)
    expect(body().get('#task_detail_title').element.value).toBe('Titulo local')
    expect(body().get('#task_detail_description').element.value).toBe('Descricao local')
    expect(button('Salvar').element.disabled).toBe(false)
    await body().get('.task-basic-form').trigger('submit')
    await flushPromises()
    expect(updateTask).toHaveBeenCalledWith(20, { title: 'Titulo local', description: 'Descricao local' })
  })

  it('separa permissao de edicao, atribuicao e anexos', async () => {
    const wrapper = await openDetail(['projects.view', 'tasks.view', 'attachments.upload'])
    expect(body().find('#task_detail_title').exists()).toBe(false)
    expect(body().text()).toContain('Descricao.')
    expect(button('Salvar')).toBeUndefined()
    expect(body().find('#task_detail_responsible').exists()).toBe(false)
    expect(body().find('#task_attachment_file').exists()).toBe(true)
    expect(listTaskAttachments).not.toHaveBeenCalled()
    wrapper.unmount()
    await openDetail(['projects.view', 'tasks.view', 'tasks.update'])
    expect(body().find('#task_detail_title').exists()).toBe(true)
    expect(body().find('#task_attachment_file').exists()).toBe(false)
    expect(body().find('#task_detail_responsible').exists()).toBe(false)
  })

  it('mostra atribuicoes da subtarefa em chips e mantem painel aberto apos atribuir', async () => {
    listTaskSubtasks.mockResolvedValueOnce({ data: [subtaskPayload({ responsible: { id: 7, name: 'Dev' }, collaborators: [{ id: 8, name: 'PO' }] })] })
    assignSubtaskResponsible.mockResolvedValueOnce(subtaskPayload({ responsible: { id: 9, name: 'QA' }, collaborators: [{ id: 8, name: 'PO' }] }))
    removeSubtaskResponsible.mockResolvedValueOnce(subtaskPayload({ collaborators: [{ id: 8, name: 'PO' }] }))
    removeSubtaskCollaborator.mockResolvedValueOnce(subtaskPayload())
    await openDetail([...permissions, 'subtasks.assign'])
    const item = body().get('[data-test="subtask-item"]')
    expect(item.get('.subtask-current-assignees').findAll('.rule-badge')).toHaveLength(2)
    await button('Atribuir').trigger('click')
    await body().get('#subtask_detail_responsible').setValue('QA')
    await item.get('.assignee-autocomplete .rule-badge button').trigger('click')
    expect(removeSubtaskResponsible).not.toHaveBeenCalled()
    await body().get('#subtask_detail_responsible').setValue('QA')
    await button('Alterar responsavel').trigger('click')
    await flushPromises()
    expect(assignSubtaskResponsible).toHaveBeenCalledWith(30, 9)
    expect(body().find('#subtask_detail_responsible').exists()).toBe(true)
    expect(item.get('.subtask-current-assignees').text()).toContain('QA')
    await item.get('.subtask-current-assignees .rule-badge button').trigger('click')
    await flushPromises()
    expect(removeSubtaskResponsible).toHaveBeenCalledWith(30)
    expect(button('Adicionar responsavel')).toBeDefined()
    await item.get('.subtask-current-assignees .rule-badge button').trigger('click')
    await flushPromises()
    expect(removeSubtaskCollaborator).toHaveBeenCalledWith(30, 8)
  })
})

