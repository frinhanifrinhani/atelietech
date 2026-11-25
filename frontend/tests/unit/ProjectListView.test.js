import { mount, flushPromises } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import ProjectListView from '@/views/projects/ProjectListView.vue'
import { useAuthStore } from '@/stores/auth'
import { listClients } from '@/services/clientService'
import { deleteProject, listProjects, updateProjectStatus } from '@/services/projectService'

vi.mock('vue-router', () => ({
  useRoute: () => ({ query: {} }),
}))

vi.mock('@/services/clientService', () => ({
  listClients: vi.fn(),
}))

vi.mock('@/services/projectService', () => ({
  deleteProject: vi.fn(),
  listProjects: vi.fn(),
  updateProjectStatus: vi.fn(),
}))

vi.mock('@/services/api', () => ({
  extractErrorMessage: (error, fallback = 'Erro') => error.response?.data?.message || error.message || fallback,
  getStoredToken: () => null,
  setForbiddenHandler: vi.fn(),
  setStoredToken: vi.fn(),
  setUnauthorizedHandler: vi.fn(),
}))

function mountView(permissions = ['projects.view', 'tasks.view']) {
  setActivePinia(createPinia())
  const auth = useAuthStore()
  auth.user = { name: 'Dev', permissions }
  auth.token = 'token'

  return mount(ProjectListView, {
    global: {
      stubs: {
        RouterLink: { props: ['to'], template: '<a :href="typeof to === \'string\' ? to : to.path"><slot /></a>' },
        PageHeader: { template: '<header><slot name="actions" /><slot /></header>' },
        LoadingSpinner: { props: ['label'], template: '<div>{{ label }}</div>' },
        ErrorAlert: { props: ['message'], template: '<div v-if="message">{{ message }}</div>' },
        StatusBadge: { props: ['label'], template: '<span>{{ label }}</span>' },
        ConfirmModal: true,
      },
    },
  })
}

describe('ProjectListView', () => {
  beforeEach(() => {
    vi.clearAllMocks()
    listClients.mockResolvedValue({ data: [{ id: 4, company_name: 'Empresa ABC' }] })
    listProjects.mockResolvedValue({
      data: [{
        id: 10,
        name: 'Portal Alpha',
        description: 'Projeto de teste',
        client: { id: 4, company_name: 'Empresa ABC' },
        status: { slug: 'ATIVO', name: 'Ativo' },
        created_at: '2026-08-31T12:00:00Z',
        updated_at: '2026-08-31T13:00:00Z',
      }],
      meta: { total: 1, current_page: 1, last_page: 1, per_page: 10 },
    })
    deleteProject.mockResolvedValue()
    updateProjectStatus.mockResolvedValue({})
  })

  it('permite desenvolvedor com projects.view visualizar projetos sem acoes nao concedidas', async () => {
    const wrapper = mountView()
    await flushPromises()

    expect(listProjects).toHaveBeenCalled()
    expect(listClients).not.toHaveBeenCalled()
    expect(wrapper.find('#project_client').exists()).toBe(false)
    expect(wrapper.text()).toContain('Portal Alpha')
    expect(wrapper.text()).toContain('Visualizar')
    expect(wrapper.text()).toContain('Tarefas')
    expect(wrapper.text()).not.toContain('Novo projeto')
    expect(wrapper.text()).not.toContain('Editar')
    expect(wrapper.text()).not.toContain('Inativar')
    expect(wrapper.text()).not.toContain('Excluir')
  })
})
