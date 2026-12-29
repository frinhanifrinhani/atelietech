import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'
import RolePermissionsView from '@/views/users/RolePermissionsView.vue'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({ api: { get: vi.fn(), put: vi.fn() }, extractErrorMessage: () => 'Erro' }))

it('mostra as permissões de sprint e salva a seleção do perfil', async () => {
  api.get.mockResolvedValue({ data: {
    roles: [{ id: 3, name: 'Desenvolvedor', editable: true, permission_ids: [1] }],
    permissions: [
      { id: 1, slug: 'sprints.view', reserved: false },
      { id: 2, slug: 'sprints.create', reserved: false },
      { id: 3, slug: 'sprints.update', reserved: false },
      { id: 4, slug: 'sprints.start', reserved: false },
      { id: 5, slug: 'sprints.finish', reserved: false },
    ],
  } })
  api.put.mockResolvedValue({ data: { permission_ids: [1, 4] } })
  const wrapper = mount(RolePermissionsView, { global: { stubs: { PageHeader: true, LoadingSpinner: true } } })
  await flushPromises()
  expect(wrapper.get('fieldset legend').text()).toBe('Sprints')
  expect(wrapper.text()).toContain('Iniciar')
  expect(wrapper.text()).toContain('Finalizar')
  await wrapper.get('#permission-4').setValue(true)
  await wrapper.get('form').trigger('submit')
  await flushPromises()
  expect(api.put).toHaveBeenCalledWith('/role-permissions/3', { permission_ids: [1, 4], previous_permission_ids: [1] })
})
