<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { CALENDAR_VIEW_OPTIONS, CalendarViewOption } from './types';
const props = withDefaults(defineProps<{ currentView?: string }>(), { currentView: 'dayGridMonth' })
const emit = defineEmits<{ (e: 'viewChange', value: string): void }>()
const elementRef = { get nativeElement() { return __rootEl.value } } as any
const __rootEl = useTemplateRef<HTMLElement>('__root')
const currentView = computed(() => props.currentView)
const viewChange = { emit: (...args: any[]) => (emit as any)('viewChange', ...args) }
const isOpen = ref(false)
const viewOptions = ref<CalendarViewOption[]>(CALENDAR_VIEW_OPTIONS)
const activeOption = computed(() => {
    return (
      viewOptions.value.find((v) => v.key === currentView.value) ||
      viewOptions.value.find((v) => v.key === 'dayGridMonth') ||
      viewOptions.value[1]
    );
  })
function toggleOpen(event?: MouseEvent) {
    if (event) {
      event.stopPropagation();
    }
    isOpen.value = !isOpen.value;
  }
function handleSelect(viewKey: string) {
    viewChange.emit(viewKey);
    isOpen.value = false;
  }
function onDocumentClick(event: MouseEvent) {
    if (!elementRef.nativeElement.contains(event.target)) {
      isOpen.value = false;
    }
  }
onMounted(() => document.addEventListener('click', onDocumentClick as any))
onUnmounted(() => document.removeEventListener('click', onDocumentClick as any))
import AppButton from '@/shared/components/ui/button/Button.vue'
</script>

<template>

    <div class="calendar-view-dropdown relative" ref="__root">
      <AppButton class="calendar-view-btn flex h-9 w-full min-w-18 items-center justify-center gap-1 rounded-lg border border-gray-300 ps-2.5 pe-1.5 text-xs font-medium text-gray-700 shadow-xs sm:min-w-20 sm:gap-1.5 sm:ps-3 sm:pe-2 sm:text-sm dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400" variant="unstyled" type="button" :aria-expanded="isOpen" aria-haspopup="listbox" @click="toggleOpen($event)" tag="button">
        <span class="calendar-view-label">{{ activeOption.label }}</span>
        <svg :class="['calendar-view-chevron h-4 w-4 transition-transform duration-200 sm:h-4.5 sm:w-4.5', { 'rotate-180': isOpen }]" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="m6 9 6 6 6-6" />
        </svg>
      </AppButton>

      <template v-if="isOpen">
        <div class="calendar-view-menu absolute end-0 z-50 mt-1.5 w-36 max-w-[calc(100vw-32px)] space-y-0.5 rounded-xl border border-gray-200 bg-white p-1.5 shadow-lg sm:w-38 dark:border-gray-700 dark:bg-gray-900">
          <template v-for="view in viewOptions" :key="view.key">
            <AppButton :class="['calendar-view-option w-full rounded-lg px-2.5 py-1.5 text-start text-xs text-gray-700 hover:bg-gray-100 sm:text-sm dark:text-gray-300 dark:hover:bg-white/5', { 'bg-gray-100': currentView === view.key, 'font-medium': currentView === view.key, 'dark:bg-whit': null, 'font-normal': currentView !== view.key }]" variant="unstyled" type="button" :data-view-key="view.key" @click="handleSelect(view.key)" tag="button">
              {{ view.label }}
            </AppButton>
          </template></div>
      </template>
    </div>
  
</template>
