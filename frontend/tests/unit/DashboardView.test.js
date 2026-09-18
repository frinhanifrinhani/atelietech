import { mount } from '@vue/test-utils'
import { createPinia, setActivePinia } from 'pinia'
import { beforeEach, describe, expect, it } from 'vitest'
import DashboardView from '@/views/dashboard/DashboardView.vue'
import { useAuthStore } from '@/stores/auth'

function mountDashboard(permissions = []) {
  const pinia = createPinia()
  setActivePinia(pinia)

  const auth = useAuthStore()
  auth.user = {
    name: 'Ana Silva',
    role: { name: 'Administradora' },
    permissions,
  }

  return mount(DashboardView, {
    global: {
      plugins: [pinia],
      stubs: {
        PageHeader: true,
        RouterLink: {
          props: ['to'],
          template: '<a :href="to"><slot /></a>',
        },
      },
    },
  })
}

describe('DashboardView', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
  })

  it('exibe cards dos modulos liberados para o perfil', () => {
    const wrapper = mountDashboard(['clients.view', 'projects.view', 'tasks.view'])

    expect(wrapper.text()).toContain('Clientes')
    expect(wrapper.text()).toContain('Projetos')
    expect(wrapper.text()).toContain('Kanban')
    expect(wrapper.text()).toContain('Tarefas')
    expect(wrapper.text()).not.toContain('Usuarios')
  })

  it('exibe estado vazio quando nao ha modulos liberados', () => {
    const wrapper = mountDashboard([])

    expect(wrapper.text()).toContain('Nenhum modulo liberado para este perfil.')
  })
})
