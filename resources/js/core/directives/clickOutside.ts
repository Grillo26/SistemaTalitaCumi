import type { Directive } from 'vue'

type ClickOutsideOptions =
  | (() => void)
  | {
      active?: boolean
      handler: () => void
    }

interface ClickOutsideElement extends HTMLElement {
  __clickOutsideHandler?: (event: MouseEvent) => void
}

export const vClickOutside: Directive<ClickOutsideElement, ClickOutsideOptions> = {
  mounted(el, binding) {
    const handler = (event: MouseEvent) => {
      if (el.contains(event.target as Node)) return
      const value = binding.value
      if (typeof value === 'function') {
        value()
        return
      }
      if (value?.active) value.handler()
    }
    el.__clickOutsideHandler = handler
    document.addEventListener('click', handler, true)
  },
  unmounted(el) {
    if (el.__clickOutsideHandler) {
      document.removeEventListener('click', el.__clickOutsideHandler, true)
      delete el.__clickOutsideHandler
    }
  },
}
