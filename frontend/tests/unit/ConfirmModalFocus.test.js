import { mount } from '@vue/test-utils'
import { nextTick } from 'vue'
import { expect, it } from 'vitest'
import ConfirmModal from '@/components/ConfirmModal.vue'

it('nomeia a confirmação, permite sair com Escape e devolve o foco ao disparador', async () => {
  const trigger = document.createElement('button')
  document.body.append(trigger)
  trigger.focus()
  const wrapper = mount(ConfirmModal, { attachTo: document.body, props: { show: true, title: 'Excluir projeto' } })
  try {
    const dialog = document.querySelector('[role="dialog"]')
    expect(dialog.getAttribute('aria-label')).toBe('Excluir projeto')
    expect(document.activeElement).toBe(dialog)
    dialog.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }))
    expect(wrapper.emitted('cancel')).toHaveLength(1)
    await wrapper.setProps({ show: false })
    await nextTick()
    expect(document.activeElement).toBe(trigger)
  } finally {
    wrapper.unmount()
    trigger.remove()
  }
})
