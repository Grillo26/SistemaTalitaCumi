<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type ConfirmModalType = 'danger' | 'warning' | 'info';
const props = withDefaults(defineProps<{ isOpen?: boolean; title?: string; message?: string; confirmText?: string; cancelText?: string; type?: ConfirmModalType; typeToConfirm?: string; typeToConfirmPlaceholder?: string; infoNote?: string; loading?: boolean; hideCancel?: boolean; confirmButtonType?: ConfirmModalType | '' }>(), { isOpen: false, title: 'Confirm action', message: 'Are you sure you want to continue?', confirmText: 'Confirm', cancelText: 'Cancel', type: 'info', typeToConfirm: '', typeToConfirmPlaceholder: '', infoNote: '', loading: false, hideCancel: false, confirmButtonType: '' })
const emit = defineEmits<{ (e: 'confirm', value: void): void; (e: 'cancel', value: void): void }>()
const isOpen = computed(() => props.isOpen)
const title = computed(() => props.title)
const message = computed(() => props.message)
const confirmText = computed(() => props.confirmText)
const cancelText = computed(() => props.cancelText)
const type = computed(() => props.type)
const typeToConfirm = computed(() => props.typeToConfirm)
const typeToConfirmPlaceholder = computed(() => props.typeToConfirmPlaceholder)
const infoNote = computed(() => props.infoNote)
const loading = computed(() => props.loading)
const hideCancel = computed(() => props.hideCancel)
const confirmButtonType = computed(() => props.confirmButtonType)
const confirm = { emit: (...args: any[]) => (emit as any)('confirm', ...args) }
const cancel = { emit: (...args: any[]) => (emit as any)('cancel', ...args) }
const inputValue = ref('')
const canConfirm = computed(
    () => !typeToConfirm.value || inputValue.value === typeToConfirm.value,
  )
const iconBgClass = computed(() => {
    return {
      danger: 'bg-error-100 text-error-600 dark:bg-error-500/15 dark:text-error-400',
      warning: 'bg-warning-100 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400',
      info: 'bg-brand-100 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400',
    }[type.value];
  })
const inputBorderFocusClass = computed(() => {
    return {
      danger:
        'border-error-300 focus:border-error-500 focus:ring-error-400/20 dark:border-error-700/60 dark:focus:border-error-500',
      warning:
        'border-warning-300 focus:border-warning-500 focus:ring-warning-400/20 dark:border-warning-700/60',
      info:
        'border-brand-300 focus:border-brand-500 focus:ring-brand-400/20 dark:border-brand-600',
    }[type.value];
  })
const confirmBtnClass = computed(() => {
    const base =
      'inline-flex items-center justify-center gap-2 rounded-lg px-5 py-2.5 text-sm font-semibold text-white transition-all focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-40';
    const btnType = confirmButtonType.value || type.value;
    const colored = {
      danger: 'bg-error-500 hover:bg-error-600 focus:ring-error-400',
      warning: 'bg-warning-500 hover:bg-warning-600 focus:ring-warning-400',
      info: 'bg-brand-500 hover:bg-brand-600 focus:ring-brand-400',
    }[btnType];
    return `${base} ${colored}`;
  })
const noteBoxClass = computed(() => {
    return {
      danger:
        'rounded-lg border bg-error-50 border-error-200 text-error-700 dark:bg-error-500/10 dark:border-error-500/30 dark:text-error-300',
      warning:
        'rounded-lg border bg-warning-50 border-warning-200 text-warning-700 dark:bg-warning-500/10 dark:border-warning-500/30 dark:text-warning-300',
      info:
        'rounded-lg border bg-brand-50 border-brand-200 text-brand-700 dark:bg-brand-500/15 dark:border-brand-500/25 dark:text-brand-300',
    }[type.value];
  })
function onConfirm(): void {
    if (!canConfirm.value || loading.value) return;
    confirm.emit();
  }
function onCancel(): void {
    if (loading.value) return;
    inputValue.value = '';
    cancel.emit();
  }
function onBackdropClick(event: MouseEvent): void {
    if ((event.target as HTMLElement).classList.contains('modal-backdrop')) {
      onCancel();
    }
  }
function onEscape(): void {
    if (isOpen.value) onCancel();
  }
watch(
  () => props.isOpen,
  (opened, previous) => {
    if (opened && !previous) inputValue.value = ''
  },
)
onMounted(() => document.addEventListener('keydown', onEscape as any))
onUnmounted(() => document.removeEventListener('keydown', onEscape as any))

</script>

<template>
<!-- ─────────────────────────────────────────────────────────────────────
     CONFIRM MODAL
     Variantes: danger | warning | info
     Con o sin campo de verificación por texto (typeToConfirm).
────────────────────────────────────────────────────────────────────────── -->

<template v-if="isOpen">
  <!-- Backdrop -->
  <div class="modal-backdrop modal-overlay-animated backdrop-animated fixed inset-0 z-[100000] flex items-center justify-center bg-black/50 px-4 sm:px-6 dark:bg-black/60" @mousedown="onBackdropClick($event)">
    <!-- Panel del modal -->
    <div class="modal-content-animated relative w-full max-w-md flex flex-col max-h-[90vh] rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-900" @mousedown="$event.stopPropagation()">

      <!-- ── Cuerpo ─────────────────────────────────────────────────────── -->
      <div class="p-6 flex-1 min-h-0 overflow-y-auto custom-scrollbar">

        <!-- Icono + título -->
        <div class="flex items-start gap-4">

          <!-- Icono semántico -->
          <div :class="('flex h-11 w-11 flex-shrink-0 items-center justify-center rounded-full ' + iconBgClass)">
            <template v-if="type === 'danger'">
                <!-- Trash / skull icon -->
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                </svg>
              </template><template v-else-if="type === 'warning'">
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
              </template><template v-else>
                <!-- Info icon -->
                <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                </svg>
              </template>
          </div>

          <!-- Texto -->
          <div class="min-w-0 flex-1">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
              {{ title }}
            </h3>
            <template v-if="message">
              <p class="mt-1.5 text-sm leading-relaxed text-gray-500 dark:text-gray-400">
                {{ message }}
              </p>
            </template>
          </div>
        </div>

        <!-- Nota informativa (opcional) -->
        <template v-if="infoNote">
          <div :class="('mt-4 px-4 py-3 text-xs leading-relaxed ' + noteBoxClass)">
            {{ infoNote }}
          </div>
        </template>

        <!-- Campo de verificación por texto (opcional) -->
        <template v-if="typeToConfirm">
          <div class="mt-5 space-y-1.5">
            <label class="block text-xs font-medium text-gray-600 dark:text-gray-400">
              Type to confirm
              <span class="font-mono font-semibold text-gray-800 dark:text-gray-200">
                {{ typeToConfirm }}
              </span>
            </label>
            <input :class="('block w-full rounded-lg border px-3.5 py-2.5 text-sm text-gray-900 bg-white outline-none ring-2 ring-transparent transition-all placeholder:text-gray-400 focus:ring-2 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-500 disabled:cursor-not-allowed disabled:opacity-60 ' + inputBorderFocusClass)" type="text" :placeholder="typeToConfirmPlaceholder || typeToConfirm" :model-value="inputValue" :disabled="loading" autocomplete="off" autocorrect="off" spellcheck="false" @update:model-value="inputValue = $event" />
          </div>
        </template>

      </div>

      <!-- ── Footer con acciones ────────────────────────────────────────── -->
      <div class="flex flex-col-reverse gap-2 border-t border-gray-100 px-6 py-4 sm:flex-row sm:justify-end dark:border-gray-800 flex-shrink-0">

        <!-- Cancelar -->
        <template v-if="!hideCancel">
        <button class="inline-flex items-center justify-center rounded-lg border border-gray-300 bg-white px-5 py-2.5 text-sm font-medium text-gray-700
                 transition-colors hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-gray-400 focus:ring-offset-2
                 disabled:cursor-not-allowed disabled:opacity-50
                 dark:border-gray-600 dark:bg-transparent dark:text-gray-200 dark:hover:bg-gray-800" type="button" :disabled="loading" @click="onCancel()">
          {{ cancelText }}
        </button>
        </template>

        <!-- Confirmar -->
        <button :class="(confirmBtnClass)" type="button" :disabled="!canConfirm || loading" @click="onConfirm()">
          <template v-if="loading">
            <!-- Spinner -->
            <svg class="h-4 w-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
            </svg>
            Processing…
          </template><template v-else>
            {{ confirmText }}
          </template>
        </button>

      </div>

    </div>
  </div>
</template>


</template>

<style lang="scss">

    .modal-overlay-animated { animation: fadeIn 0.2s ease-out; }
    @keyframes fadeIn {
      from { opacity: 0; }
      to   { opacity: 1; }
    }
    .backdrop-animated { animation: backdropFadeIn 0.3s ease-out; }
    @keyframes backdropFadeIn {
      from { opacity: 0; backdrop-filter: blur(0px); }
      to   { opacity: 1; backdrop-filter: blur(4px); }
    }
    .modal-content-animated { animation: slideUp 0.3s ease-out; }
    @keyframes slideUp {
      from { opacity: 0; transform: translateY(20px) scale(0.95); }
      to   { opacity: 1; transform: translateY(0)   scale(1);    }
    }
  
</style>
