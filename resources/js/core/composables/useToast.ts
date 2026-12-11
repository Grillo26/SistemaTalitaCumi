import { ref } from 'vue'

export type ToastVariant = 'success' | 'info' | 'warning' | 'error'

export interface ToastItem {
  id: number
  variant: ToastVariant
  title: string
  message: string
  show: boolean
  closing: boolean
}

const toasts = ref<ToastItem[]>([])
let nextId = 1

function removeToast(id: number): void {
  toasts.value = toasts.value.filter((t) => t.id !== id)
}

function show(variant: ToastVariant, title: string, message: string, duration = 3000): number {
  const id = nextId++
  const item: ToastItem = { id, variant, title, message, show: false, closing: false }
  toasts.value.push(item)
  requestAnimationFrame(() => {
    const current = toasts.value.find((t) => t.id === id)
    if (current) current.show = true
  })
  setTimeout(() => {
    const current = toasts.value.find((t) => t.id === id)
    if (current) current.closing = true
  }, duration)
  setTimeout(() => removeToast(id), duration + 320)
  return id
}

export function useToast() {
  return {
    toasts,
    show,
    success: (title: string, message: string, duration = 3000) => show('success', title, message, duration),
    warning: (title: string, message: string, duration = 3000) => show('warning', title, message, duration),
    error: (title: string, message: string, duration = 3000) => show('error', title, message, duration),
    info: (title: string, message: string, duration = 3000) => show('info', title, message, duration),
    showSuccess: (title: string, message: string) => show('success', title, message),
    showError: (title: string, message: string) => show('error', title, message),
    showWarning: (title: string, message: string) => show('warning', title, message),
    showInfo: (title: string, message: string) => show('info', title, message),
    removeToast,
  }
}
