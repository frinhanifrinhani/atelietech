import { flushPromises, mount } from '@vue/test-utils'
import { createPinia } from 'pinia'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import DashboardView from '@/views/dashboard/DashboardView.vue'
import { getDashboard } from '@/services/dashboardService'
import { useAuthStore } from '@/stores/auth'

vi.mock('@/services/dashboardService', () => ({ getDashboard: vi.fn() }))

const permissions = ['clients.view', 'projects.view', 'tasks.view', 'kanban.view']
const summary = {
  clients: { active: 4 },
  projects: {
    active: 12,
    completed: 5,
    by_stage: [{ id: 1, name: 'Design', count: 0 }],
    has_more: true,
    recent: [{
      id: 9,
      name: 'Portal Cliente',
      client: { name: 'Empresa A' },
      current_process_stage: { name: 'Planejamento' },
      iteration_number: 2,
      updated_at: '2026-11-17T12:00:00Z',
    }],
  },
  tasks: { open: 7, in_progress: 3, completed: 24, by_status: [{ slug: 'CANCELADA', name: 'Cancelada', count: 1 }] },
}

function mountDashboard(granted = []) {
  const pinia = createPinia()
  useAuthStore(pinia).user = { permissions: granted }

  return mount(DashboardView, {
    global: {
      plugins: [pinia],
      stubs: {
        PageHeader: true,
        RouterLink: {
          props: ['to'],
          template: '<a :href="typeof to === \'string\' ? to : to.name" :data-project-id="to.params?.id"><slot /></a>',
        },
      },
    },
  })
}

describe('DashboardView', () => {
  beforeEach(() => {
    getDashboard.mockReset().mockResolvedValue(summary)
  })

  it('carrega uma vez e exibe indicadores, gráficos, projetos e atalhos autorizados', async () => {
    const wrapper = mountDashboard(permissions)
    expect(wrapper.get('[role="status"]').text()).toContain('Carregando dashboard')
    expect(wrapper.find('.metric-value').exists()).toBe(false)
    await flushPromises()

    expect(getDashboard).toHaveBeenCalledTimes(1)
    expect(wrapper.findAll('.metric-value').map((card) => card.text())).toEqual(['4', '12', '5', '7', '3', '24'])
    for (const label of ['Clientes ativos', 'Projetos ativos', 'Projetos concluídos', 'Tarefas abertas', 'Tarefas em andamento', 'Tarefas concluídas', 'Tarefas por Status', 'Cancelada', 'Empresa A']) {
      expect(wrapper.text()).toContain(label)
    }
    expect(wrapper.text()).not.toContain('Projetos por Etapa')
    expect(wrapper.text()).not.toContain('Usuarios')
    expect(wrapper.get('a[href="projects.show"][data-project-id="9"]').text()).toBe('Portal Cliente')
    expect(wrapper.get('a[href="projects.index"]').text()).toBe('Ver todos os projetos')
  })

  it('esconde dados sem permissão mesmo quando presentes na resposta', async () => {
    const wrapper = mountDashboard(['tasks.view'])
    await flushPromises()
    expect(wrapper.text()).toContain('Tarefas por Status')
    expect(wrapper.text()).not.toMatch(/Clientes ativos|Projetos ativos|Portal Cliente/)
  })

  it('esconde a coluna de cliente sem clients.view', async () => {
    const wrapper = mountDashboard(['projects.view'])
    await flushPromises()
    expect(wrapper.text()).toContain('Portal Cliente')
    expect(wrapper.text()).not.toContain('Empresa A')
    expect(wrapper.findAll('th').map((heading) => heading.text())).not.toContain('Cliente')
  })

  it('exibe zeros e estados vazios', async () => {
    getDashboard.mockResolvedValue({
      clients: { active: 0 },
      projects: { active: 0, completed: 0, by_stage: [], recent: [], has_more: false },
      tasks: { open: 0, in_progress: 0, completed: 0, by_status: [{ slug: 'ABERTA', name: 'Aberta', count: 0 }] },
    })
    const wrapper = mountDashboard(permissions)
    await flushPromises()
    expect(wrapper.findAll('.metric-value').map((card) => card.text())).toEqual(Array(6).fill('0'))
    expect(wrapper.text()).toContain('Nenhum projeto em andamento.')
    expect(wrapper.text()).not.toMatch(/undefined|NaN|null/)
    expect(wrapper.get('.status-ring-center').text()).toMatch(/0.*Total de tarefas/)
    expect(wrapper.get('.status-ring').element.style.backgroundImage).toBe('')
    expect(wrapper.find('a[href="projects.index"]').exists()).toBe(false)
  })

  it('exibe estado neutro quando nenhum bloco é autorizado', async () => {
    getDashboard.mockResolvedValue({})
    const wrapper = mountDashboard()
    await flushPromises()
    expect(wrapper.text()).toContain('Não há informações disponíveis para o seu perfil.')
    expect(wrapper.text()).toContain('Nenhum modulo liberado para este perfil.')
  })

  it('permite carregar novamente após um erro', async () => {
    getDashboard.mockRejectedValueOnce(new Error('offline'))
    const wrapper = mountDashboard(permissions)
    await flushPromises()
    expect(wrapper.get('[role="alert"]').text()).toContain('Não foi possível carregar o Dashboard.')
    await wrapper.get('button').trigger('click')
    await flushPromises()
    expect(wrapper.find('[role="alert"]').exists()).toBe(false)
    expect(wrapper.text()).toContain('Clientes ativos')
  })
})
