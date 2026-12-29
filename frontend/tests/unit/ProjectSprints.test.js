import { DOMWrapper, flushPromises, mount } from '@vue/test-utils'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import ProjectSprints from '@/components/ProjectSprints.vue'
import { api } from '@/services/api'

vi.mock('@/services/api', () => ({
  api: { post: vi.fn(), patch: vi.fn() },
  extractErrorMessage: (error, fallback) => error.response?.data?.message || fallback,
}))

describe('ProjectSprints', () => {
  beforeEach(() => vi.resetAllMocks())

  it('inicia recolhida e exibe datas no formato brasileiro ao abrir', async () => {
    const wrapper = mount(ProjectSprints, { props: { projectId: 5, sprints: [
      { id: 1, name: 'Sprint-0', status: 'PLANEJAMENTO', starts_on: '2026-02-01', ends_on: '2026-02-15' },
      { id: 2, name: 'Sprint-1', status: 'PLANEJAMENTO', starts_on: null, ends_on: null },
    ] } })
    expect(wrapper.get('details').element.open).toBe(false)
    await wrapper.get('summary').trigger('click')
    expect(wrapper.get('details').element.open).toBe(true)
    expect(wrapper.text()).toContain('01/02/2026')
    expect(wrapper.text()).toContain('15/02/2026')
    expect(wrapper.text()).toContain('—')
  })

  it('cadastra objetivo e datas sem fornecer o nome da sprint', async () => {
    api.post.mockResolvedValue({ data: {} })
    const wrapper = mount(ProjectSprints, { props: { projectId: 5, sprints: [], canCreate: true } })
    await wrapper.get('button').trigger('click')
    const modal = new DOMWrapper(document.body).get('[role="dialog"]')
    expect(modal.attributes('aria-modal')).toBe('true')
    expect(modal.get('#sprint-name').element.value).toBe('Sprint-0')
    expect(modal.get('#sprint-name').element.disabled).toBe(true)
    expect(modal.get('#sprint-description').element.tagName).toBe('TEXTAREA')
    expect(modal.get('label[for="sprint-description"]').text()).toBe('Objetivo')
    await modal.get('#sprint-description').setValue('Entrega inicial')
    await modal.get('#sprint-start').setValue('2026-01-01')
    await modal.get('#sprint-end').setValue('2026-01-15')
    await modal.get('form').trigger('submit')
    await flushPromises()
    expect(api.post).toHaveBeenCalledWith('/projects/5/sprints', expect.objectContaining({ description: 'Entrega inicial', starts_on: '2026-01-01', ends_on: '2026-01-15' }))
    expect(api.post.mock.calls[0][1]).not.toHaveProperty('name')
    expect(wrapper.emitted('updated')).toHaveLength(1)
    expect(document.body.querySelector('[role="dialog"]')).toBeNull()
    wrapper.unmount()
  })

  it('preenche o próximo número a partir de todas as sprints existentes', async () => {
    const wrapper = mount(ProjectSprints, { props: { projectId: 5, canCreate: true, sprints: [
      { id: 2, number: 3, name: 'Sprint-3', status: 'FINALIZADA' },
      { id: 1, number: 0, name: 'Sprint-0', status: 'PLANEJAMENTO' },
    ] } })
    await wrapper.findAll('button').find((button) => button.text() === 'Nova sprint').trigger('click')
    const modal = new DOMWrapper(document.body).get('[role="dialog"]')
    expect(modal.get('#sprint-name').element.value).toBe('Sprint-4')
    await modal.findAll('button').find((button) => button.text() === 'Cancelar').trigger('click')
    wrapper.unmount()
  })

  it('abre edição preenchida, preserva dados em caso de erro e permite cancelar', async () => {
    api.patch.mockRejectedValue({ response: { data: { message: 'Falha ao salvar' } } })
    const wrapper = mount(ProjectSprints, { props: { projectId: 5, canUpdate: true, sprints: [{ id: 9, name: 'Sprint-0', status: 'PLANEJAMENTO', description: 'Plano', starts_on: '2026-01-01', ends_on: '2026-01-15' }] } })
    await wrapper.findAll('button').find((button) => button.text() === 'Editar').trigger('click')
    const modal = new DOMWrapper(document.body).get('[role="dialog"]')
    expect(modal.text()).toContain('Editar sprint')
    expect(modal.get('#sprint-description').element.value).toBe('Plano')
    await modal.get('#sprint-description').setValue('Plano revisado')
    await modal.get('form').trigger('submit')
    await flushPromises()
    expect(modal.get('[role="alert"]').text()).toContain('Falha ao salvar')
    expect(modal.get('#sprint-description').element.value).toBe('Plano revisado')
    await modal.findAll('button').find((button) => button.text() === 'Cancelar').trigger('click')
    expect(document.body.querySelector('[role="dialog"]')).toBeNull()
    wrapper.unmount()
  })

  it('exibe erro da API quando tarefas pendentes impedem a finalização', async () => {
    api.patch.mockRejectedValue({ response: { data: { message: 'Conclua ou mova as tarefas pendentes.' } } })
    const wrapper = mount(ProjectSprints, { props: { projectId: 5, canFinish: true, sprints: [{ id: 1, name: 'Sprint-0', status: 'INICIADA' }] } })
    await wrapper.findAll('button').find((button) => button.text() === 'Finalizar').trigger('click')
    await flushPromises()
    expect(wrapper.get('[role="alert"]').text()).toContain('tarefas pendentes')
  })

  it('não exibe ações de gerenciamento sem permissão', () => {
    const wrapper = mount(ProjectSprints, { props: { projectId: 5, sprints: [{ id: 1, name: 'Sprint-0', status: 'PLANEJAMENTO' }] } })
    expect(wrapper.text()).toContain('Sprint-0')
    expect(wrapper.findAll('button')).toHaveLength(0)
  })

  it('mostra somente as ações autorizadas para cada perfil', () => {
    const wrapper = mount(ProjectSprints, { props: { projectId: 5, canStart: true, sprints: [{ id: 1, name: 'Sprint-0', status: 'PLANEJAMENTO' }] } })
    expect(wrapper.text()).toContain('Iniciar')
    expect(wrapper.text()).not.toContain('Editar')
    expect(wrapper.text()).not.toContain('Nova sprint')
    expect(wrapper.text()).not.toContain('Finalizar')
  })
})
