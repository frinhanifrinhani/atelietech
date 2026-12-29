import { flushPromises, mount } from '@vue/test-utils'
import { expect, it, vi } from 'vitest'
import MovementHistory from '@/components/MovementHistory.vue'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({ api: { get: vi.fn() }, extractErrorMessage: (_, fallback) => fallback }))

it('carrega e exibe usuário, alteração e justificativa ao abrir o histórico', async () => {
  api.get.mockResolvedValue({ data: { data: [{ id: 1, occurred_at: '2026-01-02T12:00:00Z', user: 'Ana', justification: 'Solicitação', changes: [{ field: 'Status', before: 'PLANEJAMENTO', after: 'INICIADA' }] }] } })
  const wrapper = mount(MovementHistory, { props: { url: '/projects/1/status-history' } })
  expect(api.get).not.toHaveBeenCalled()
  wrapper.get('details').element.open = true
  await wrapper.get('details').trigger('toggle')
  await flushPromises()
  expect(api.get).toHaveBeenCalledWith('/projects/1/status-history')
  expect(wrapper.text()).toContain('Ana')
  expect(wrapper.text()).toContain('Planejamento → Iniciada')
  expect(wrapper.text()).toContain('Solicitação')
})
