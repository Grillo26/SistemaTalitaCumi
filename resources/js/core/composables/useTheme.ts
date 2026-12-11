import { computed, ref } from 'vue'

export type Theme = 'light' | 'dark' | 'auto'
export type ResolvedTheme = 'light' | 'dark'

const theme = ref<Theme>('light')
const isDark = ref(false)
let mediaQueryListener: ((e: MediaQueryListEvent) => void) | undefined

function applyTheme(resolved: ResolvedTheme): void {
  const dark = resolved === 'dark'
  isDark.value = dark
  if (typeof document === 'undefined') return
  const root = document.documentElement
  root.classList.toggle('dark', dark)
  root.dataset.theme = dark ? 'dark' : 'light'
  root.setAttribute('data-color-scheme', dark ? 'dark' : 'light')
  root.style.colorScheme = dark ? 'dark' : 'light'
  if (document.body) {
    document.body.dataset.theme = dark ? 'dark' : 'light'
    document.body.style.colorScheme = dark ? 'dark' : 'light'
  }
}

function cleanupAutoListener(): void {
  if (typeof window !== 'undefined' && mediaQueryListener) {
    window.matchMedia('(prefers-color-scheme: dark)').removeEventListener('change', mediaQueryListener)
    mediaQueryListener = undefined
  }
}

function setupAutoTheme(): void {
  if (typeof window === 'undefined') return
  const mediaQuery = window.matchMedia('(prefers-color-scheme: dark)')
  applyTheme(mediaQuery.matches ? 'dark' : 'light')
  cleanupAutoListener()
  mediaQueryListener = (e: MediaQueryListEvent) => {
    if (theme.value === 'auto') applyTheme(e.matches ? 'dark' : 'light')
  }
  mediaQuery.addEventListener('change', mediaQueryListener)
}

export function setTheme(next: Theme): void {
  theme.value = next
  if (typeof localStorage !== 'undefined') {
    localStorage.setItem('theme-mode', next)
    localStorage.setItem('theme', next)
  }
  if (next === 'auto') setupAutoTheme()
  else {
    cleanupAutoListener()
    applyTheme(next)
  }
}

export function initTheme(): void {
  if (typeof localStorage === 'undefined') {
    applyTheme('light')
    return
  }
  const saved = (localStorage.getItem('theme-mode') || localStorage.getItem('theme')) as Theme | null
  setTheme(saved === 'dark' || saved === 'auto' ? saved : 'light')
}

export function useTheme() {
  return {
    theme,
    isDark,
    isDarkMode: () => isDark.value,
    setTheme,
    toggleTheme: () => setTheme(isDark.value ? 'light' : 'dark'),
    resolvedTheme: computed<ResolvedTheme>(() => (isDark.value ? 'dark' : 'light')),
  }
}
