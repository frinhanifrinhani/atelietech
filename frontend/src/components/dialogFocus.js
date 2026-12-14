const dialogs = []
const controls = 'button, [href], input, select, textarea, [tabindex]'
const available = (node) => node && !node.matches(':disabled, [hidden]') && !node.closest('[hidden], [inert]')

export default {
  mounted(element, { value }) {
    const entry = { element, trigger: document.activeElement, close: value }
    dialogs.push(entry)
    element.focus()

    entry.keydown = (event) => {
      if (dialogs.at(-1) !== entry) return
      if (event.key === 'Escape') {
        event.preventDefault()
        event.stopPropagation()
        entry.close()
      }
      if (event.key !== 'Tab') return
      const items = [...element.querySelectorAll(controls)]
        .filter((item) => item.tabIndex >= 0 && available(item) && getComputedStyle(item).visibility !== 'hidden' && item.getClientRects().length)
      const index = items.indexOf(document.activeElement)
      const boundary = event.shiftKey ? index <= 0 : index < 0 || index === items.length - 1
      if (boundary) {
        event.preventDefault()
        const target = event.shiftKey ? items.at(-1) : items[0]
        if (target) target.focus()
        else element.focus()
      }
    }
    document.addEventListener('keydown', entry.keydown, true)
  },
  updated(element, { value }) {
    const entry = dialogs.find((item) => item.element === element)
    if (entry) entry.close = value
  },
  beforeUnmount(element) {
    const index = dialogs.findIndex((item) => item.element === element)
    if (index < 0) return
    const wasTop = index === dialogs.length - 1
    const [entry] = dialogs.splice(index, 1)
    document.removeEventListener('keydown', entry.keydown, true)
    if (!wasTop) return
    queueMicrotask(() => {
      const parent = dialogs.at(-1)?.element
      if (entry.trigger?.isConnected && available(entry.trigger) && (!parent || parent.contains(entry.trigger))) {
        entry.trigger.focus()
      } else {
        const fallback = parent ?? document.querySelector('#main-content')
        fallback?.focus()
      }
    })
  },
}
