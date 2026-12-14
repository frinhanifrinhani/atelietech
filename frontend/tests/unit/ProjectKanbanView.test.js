import { DOMWrapper, mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest'
import ProjectKanbanView from '@/views/projects/ProjectKanbanView.vue'
import { useAuthStore } from '@/stores/auth'
import { listClients } from '@/services/clientService'
import { listProjectKanban, moveProject, updateProject } from '@/services/projectService'

vi.mock('@/services/clientService', () => ({
  listClients: vi.fn(),
}))

vi.mock('@/services/projectService', () => ({
  listProjectKanban: vi.fn(),
  moveProject: vi.fn(),
  updateProject: vi.fn(),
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
  stages: [
    {
      id: 1,
      name: 'Planejamento',
      sort_order: 1,
      is_active: true,
      require_completed_tasks: false,
      projects: [projectPayload({ id: 10, name: 'Portal Alpha', stageId: 1 })],
    },
    {
      id: 2,
      name: 'Diagnostico',
      sort_order: 2,
      is_active: true,
      require_completed_tasks: false,
      projects: [],
    },
  ],
})

function projectPayload(overrides = {}) {
  const stageId = overrides.stageId || 1
  return {
    id: overrides.id || 10,
    name: overrides.name || 'Portal Alpha',
    iteration_number: overrides.iteration_number || 2,
    current_process_stage: { id: stageId, name: stageId === 1 ? 'Planejamento' : 'Diagnostico' },
    status: { slug: overrides.status || 'ATIVO', name: overrides.status || 'Ativo' },
    client: { id: 4, company_name: overrides.client || 'Empresa ABC' },
    description: overrides.description || 'Projeto de teste',
    created_at: overrides.created_at || '2026-08-31T12:00:00Z',
    updated_at: overrides.updated_at || '2026-08-31T13:00:00Z',
  }
}

function mountView(permissions = ['projects.view', 'projects.move', 'projects.create', 'clients.view']) {
  setActivePinia(createPinia())
  const auth = useAuthStore()
  auth.user = { name: 'Admin', permissions }
  auth.token = 'token'

  return mount(ProjectKanbanView, {
    global: {
      stubs: {
        RouterLink: { props: ['to'], template: '<a :href="to"><slot /></a>' },
        PageHeader: { template: '<header><slot name="actions" /><slot /></header>' },
        LoadingSpinner: { props: ['label'], template: '<div>{{ label }}</div>' },
        ErrorAlert: { props: ['message'], template: '<div v-if="message">{{ message }}</div>' },
        StatusBadge: { props: ['label'], template: '<span>{{ label }}</span>' },
      },
    },
  })
}

describe('ProjectKanbanView', () => {
  beforeEach(() => {
    document.body.innerHTML = ''
    vi.clearAllMocks()
    listClients.mockResolvedValue({ data: [{ id: 4, company_name: 'Empresa ABC' }] })
    listProjectKanban.mockResolvedValue(stagesPayload())
    updateProject.mockResolvedValue(projectPayload({ id: 10, name: 'Portal Alpha Editado' }))
  })

  afterEach(() => {
    document.body.innerHTML = ''
  })

  it('carrega colunas, cards, contadores e empty state por etapa', async () => {
    const wrapper = mountView()
    await flushPromises()

    const columns = wrapper.findAll('[data-test="kanban-column"]')
    expect(columns).toHaveLength(2)
    expect(columns[0].text()).toContain('Planejamento')
    expect(columns[0].text()).toContain('Portal Alpha')
    expect(columns[0].text()).toContain('Empresa ABC')
    expect(columns[0].text()).toContain('Iteracao 2')
    expect(columns[1].text()).toContain('Nenhum projeto nesta etapa')
    expect(wrapper.text()).toContain('1 projeto encontrado')
    expect(listProjectKanban).toHaveBeenCalledWith({ search: undefined, client_id: undefined, status: 'ATIVO' })
    expect(listClients).toHaveBeenCalledWith({ per_page: 50, status: 'ATIVO', sort: 'company_name', direction: 'asc' })
  })

  it('abre o projeto em modal editavel ao clicar no card', async () => {
    const wrapper = mountView()
    await flushPromises()

    await wrapper.find('[data-test="kanban-card"] .kanban-card-link').trigger('click')

    expect(document.body.querySelector('.modal-title')?.textContent).toContain('Portal Alpha')
    expect(document.body.querySelector('#project_name')?.value).toBe('Portal Alpha')
    expect(document.body.querySelector('#project_client_id')?.value).toBe('4')

    await new DOMWrapper(document.body.querySelector('#project_name')).setValue('Portal Alpha Editado')
    await new DOMWrapper(document.body.querySelector('form')).trigger('submit')
    await flushPromises()

    expect(updateProject).toHaveBeenCalledWith(10, {
      client_id: 4,
      name: 'Portal Alpha Editado',
      description: 'Projeto de teste',
    })
    expect(wrapper.text()).toContain('Portal Alpha Editado')
    expect(wrapper.text()).toContain('Projeto atualizado com sucesso.')
    expect(document.body.querySelector('.modal-title')).toBeNull()
  })

  it('permite visualizar sem projects.move, mas desabilita drag', async () => {
    const wrapper = mountView(['projects.view'])
    await flushPromises()

    expect(wrapper.text()).toContain('Somente leitura')
    expect(wrapper.text()).not.toContain('Novo projeto')
    expect(wrapper.find('[data-test="kanban-card"]').attributes('draggable')).toBe('false')
  })

  it('movimenta projeto usando a API existente e atualiza contadores', async () => {
    const updated = projectPayload({ id: 10, stageId: 2, name: 'Portal Alpha' })
    moveProject.mockResolvedValue(updated)

    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.startDrag(wrapper.vm.stages[0].projects[0], 1)
    await wrapper.vm.completeDrop(2)

    expect(moveProject).toHaveBeenCalledWith(10, { to_process_stage_id: 2 })
    expect(wrapper.vm.stages[0].projects).toHaveLength(0)
    expect(wrapper.vm.stages[1].projects).toHaveLength(1)
    expect(wrapper.text()).toContain('Projeto movimentado com sucesso.')
  })

  it('restaura o card quando a movimentacao falha', async () => {
    moveProject.mockRejectedValue({ response: { status: 403, data: { message: 'Voce nao possui permissao para movimentar projetos.' } } })

    const wrapper = mountView()
    await flushPromises()

    wrapper.vm.startDrag(wrapper.vm.stages[0].projects[0], 1)
    await wrapper.vm.completeDrop(2)

    expect(wrapper.vm.stages[0].projects).toHaveLength(1)
    expect(wrapper.vm.stages[1].projects).toHaveLength(0)
    expect(wrapper.text()).toContain('Voce nao possui permissao para movimentar projetos.')
  })

  it('abre modal e reenvia com justificativa quando a API exige', async () => {
    moveProject
      .mockRejectedValueOnce({ response: { status: 422, data: { errors: { justification: ['Obrigatoria'] } } } })
      .mockResolvedValueOnce(projectPayload({ id: 10, stageId: 2 }))

    const wrapper = mountView()
    await flushPromises()

    const movement = wrapper.get('.stage-move-control')
    await movement.get('select').setValue(2)
    await movement.trigger('submit')
    await flushPromises()
    expect(wrapper.text()).toContain('Existem tarefas pendentes nesta etapa')

    await wrapper.find('#kanban_justification').setValue('Pendencia aceita pelo cliente')
    await wrapper.vm.confirmJustificationMove()

    expect(moveProject).toHaveBeenLastCalledWith(10, {
      to_process_stage_id: 2,
      justification: 'Pendencia aceita pelo cliente',
    })
  })
})

