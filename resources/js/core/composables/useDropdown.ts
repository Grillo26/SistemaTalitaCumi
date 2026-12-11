import { ref } from 'vue'

const activeDropdown = ref<string | null>(null)

export function useDropdown() {
  return {
    activeDropdown,
    get activeDropdownId(): string | null {
      return activeDropdown.value
    },
    open: (id: string) => (activeDropdown.value = id),
    toggle: (id: string) => {
      activeDropdown.value = activeDropdown.value === id ? null : id
    },
    close: (id?: string) => {
      if (!id || activeDropdown.value === id) activeDropdown.value = null
    },
    closeAll: () => (activeDropdown.value = null),
    isOpen: (id: string) => activeDropdown.value === id,
  }
}
