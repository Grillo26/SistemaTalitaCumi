import { computed, ref } from 'vue'

export type Direction = 'ltr' | 'rtl'

const direction = ref<Direction>('ltr')
let observer: MutationObserver | undefined

function read(): Direction {
  if (typeof document === 'undefined') return 'ltr'
  const dir = document.documentElement.dir || document.body?.dir
  return dir === 'rtl' ? 'rtl' : 'ltr'
}

export function setDirection(next: Direction): void {
  if (typeof document !== 'undefined') {
    document.documentElement.setAttribute('dir', next)
  }
  if (typeof localStorage !== 'undefined') localStorage.setItem('dir', next)
  direction.value = next
}

export function initDirection(): void {
  if (typeof localStorage !== 'undefined' && localStorage.getItem('dir') === 'rtl') {
    document.documentElement.setAttribute('dir', 'rtl')
  }
  direction.value = read()
  if (typeof MutationObserver !== 'undefined') {
    observer?.disconnect()
    observer = new MutationObserver(() => {
      direction.value = read()
    })
    observer.observe(document.documentElement, { attributes: true, attributeFilter: ['dir'] })
  }
}

export function useDirection() {
  return {
    direction,
    isRtl: computed(() => direction.value === 'rtl'),
    setDirection,
  }
}
