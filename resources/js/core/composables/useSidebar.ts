import { ref } from 'vue'

const isExpanded = ref(true)
const isMobileOpen = ref(false)
const isHovered = ref(false)

export function useSidebar() {
  return {
    isExpanded,
    isMobileOpen,
    isHovered,
    setExpanded: (value: boolean) => (isExpanded.value = value),
    toggleExpanded: () => (isExpanded.value = !isExpanded.value),
    setMobileOpen: (value: boolean) => (isMobileOpen.value = value),
    toggleMobileOpen: () => (isMobileOpen.value = !isMobileOpen.value),
    setHovered: (value: boolean) => (isHovered.value = value),
  }
}
