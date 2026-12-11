<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import flatpickr from 'flatpickr';
import type { CalendarEvent, EventFormData } from './types';
const props = withDefaults(defineProps<{ isOpen?: boolean; selectedEvent?: CalendarEvent | null; initialStartDate?: string; initialEndDate?: string }>(), { isOpen: false, selectedEvent: null, initialStartDate: '', initialEndDate: '' })
const emit = defineEmits<{ (e: 'close', value: void): void; (e: 'save', value: EventFormData): void }>()
const ngZone = { run: (fn: any) => fn(), runOutsideAngular: (fn: any) => fn() } as any
const cdr = { detectChanges: () => {}, markForCheck: () => {} } as any
const isOpen = computed(() => props.isOpen)
const selectedEvent = computed(() => props.selectedEvent)
const initialStartDate = computed(() => props.initialStartDate)
const initialEndDate = computed(() => props.initialEndDate)
const close = { emit: (...args: any[]) => (emit as any)('close', ...args) }
const save = { emit: (...args: any[]) => (emit as any)('save', ...args) }
const startDateInputEl = ref<HTMLInputElement | null>(null)
const endDateInputEl = ref<HTMLInputElement | null>(null)
const eventTitle = ref('')
const eventStartDate = ref('')
const eventEndDate = ref('')
const eventLevel = ref('Primary')
const eventColors = ref(['Primary', 'Danger', 'Success', 'Warning', 'Info'] as const)
const startPicker = ref<flatpickr.Instance | null>(null)
const endPicker = ref<flatpickr.Instance | null>(null)
function setEventLevel(color: string) {
    eventLevel.value = color;
  }
function onClose() {
    close.emit();
  }
function handleSubmit(event?: Event) {
    if (event) {
      event.preventDefault();
    }
    const titleVal =
      eventTitle.value.trim() || (selectedEvent.value ? 'Event' : 'New Event');
    const startDateVal = eventStartDate.value;
    const endDateVal = eventEndDate.value || startDateVal;
    const levelVal = eventLevel.value || 'Primary';

    save.emit({
      title: titleVal,
      start: startDateVal,
      end: endDateVal,
      level: levelVal,
    });
  }
function initStartDatePicker() {
    if (!startDateInputEl.value) return;
    if (startPicker.value) {
      startPicker.value.destroy();
    }

    const prevArrowSvg =
      '<svg class="stroke-current rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.5 15L7.5 10L12.5 5" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    const nextArrowSvg =
      '<svg class="stroke-current rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.5 15L12.5 10L7.5 5" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    const fp = flatpickr(startDateInputEl.value, {
      dateFormat: 'Y-m-d',
      defaultDate: eventStartDate.value || undefined,
      monthSelectorType: 'static',
      static: true,
      clickOpens: true,
      prevArrow: prevArrowSvg,
      nextArrow: nextArrowSvg,
      onChange: (_dates, dateStr) => {
        ngZone.run(() => {
          eventStartDate.value = dateStr;
          cdr.markForCheck();
        });
      },
    });
    startPicker.value = Array.isArray(fp) ? fp[0] : fp;
  }
function initEndDatePicker() {
    if (!endDateInputEl.value) return;
    if (endPicker.value) {
      endPicker.value.destroy();
    }

    const prevArrowSvg =
      '<svg class="stroke-current rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12.5 15L7.5 10L12.5 5" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';
    const nextArrowSvg =
      '<svg class="stroke-current rtl:rotate-180" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M7.5 15L12.5 10L7.5 5" stroke="" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>';

    const fp = flatpickr(endDateInputEl.value, {
      dateFormat: 'Y-m-d',
      defaultDate: eventEndDate.value || undefined,
      monthSelectorType: 'static',
      static: true,
      clickOpens: true,
      prevArrow: prevArrowSvg,
      nextArrow: nextArrowSvg,
      onChange: (_dates, dateStr) => {
        ngZone.run(() => {
          eventEndDate.value = dateStr;
          cdr.markForCheck();
        });
      },
    });
    endPicker.value = Array.isArray(fp) ? fp[0] : fp;
  }
function destroyPickers() {
    if (startPicker.value) {
      startPicker.value.destroy();
      startPicker.value = null;
    }
    if (endPicker.value) {
      endPicker.value.destroy();
      endPicker.value = null;
    }
  }
watch(() => [props.isOpen, props.selectedEvent, props.initialStartDate, props.initialEndDate], () => {
    if (
      true ||
      true ||
      true ||
      true
    ) {
      if (isOpen.value) {
        if (selectedEvent.value) {
          eventTitle.value = (selectedEvent.value.title as string) || '';
          const startStr =
            typeof selectedEvent.value.start === 'string'
              ? selectedEvent.value.start.split('T')[0]
              : selectedEvent.value.start instanceof Date
                ? selectedEvent.value.start.toISOString().split('T')[0]
                : '';
          const endStr =
            typeof selectedEvent.value.end === 'string'
              ? selectedEvent.value.end.split('T')[0]
              : selectedEvent.value.end instanceof Date
                ? selectedEvent.value.end.toISOString().split('T')[0]
                : '';
          eventStartDate.value = startStr;
          eventEndDate.value = endStr || startStr;
          eventLevel.value =
            selectedEvent.value.extendedProps?.calendar || 'Primary';
        } else {
          eventTitle.value = '';
          eventStartDate.value = initialStartDate.value || '';
          eventEndDate.value =
            initialEndDate.value || initialStartDate.value || '';
          eventLevel.value = 'Primary';
        }

        if (startPicker.value && eventStartDate.value) {
          startPicker.value.setDate(eventStartDate.value, false);
        }
        if (endPicker.value && eventEndDate.value) {
          endPicker.value.setDate(eventEndDate.value, false);
        }
        cdr.markForCheck();
      } else {
        destroyPickers();
      }
    }
  })
onUnmounted(() => {
    destroyPickers();
  })
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <template v-if="isOpen">
      <div class="fixed inset-0 z-99999 flex items-center justify-center p-4 overflow-y-auto">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity" @click="onClose()"></div>

        <!-- Card Container -->
        <div class="relative w-full max-w-175 rounded-3xl border border-gray-200 bg-white p-6 shadow-theme-lg sm:p-11 dark:border-gray-800 dark:bg-[#1E2635] z-10 my-auto" @click="$event.stopPropagation()">
          <!-- Top-end circular close button (Figma large design) -->
          <AppButton class="absolute end-6 top-6 hidden size-11 items-center justify-center rounded-full bg-gray-100 text-gray-500 hover:bg-gray-200 hover:text-gray-800 sm:flex dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white cursor-pointer" variant="unstyled" type="button" @click="onClose()" tag="button">
            <svg class="size-6" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 6L6 18M6 6l12 12" />
            </svg>
            <span class="sr-only">Close</span>
          </AppButton>

          <!-- Title and subtitle -->
          <div class="flex flex-col gap-2">
            <h3 class="text-title-lg leading-8 font-semibold text-gray-800 sm:text-2xl dark:text-white/90">
              Add / Edit Event
            </h3>
            <p class="text-sm leading-5 font-normal text-gray-500 dark:text-gray-400">
              Plan your next big moment: schedule or edit an event to stay on
              track
            </p>
          </div>

          <!-- Form fields -->
          <form class="mt-6 space-y-5 sm:mt-8 sm:space-y-6" @ngSubmit="handleSubmit($event)">
            <!-- Event Title -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="event-title">
                Event Title
              </label>
              <AppInput class="h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40" v-model="eventTitle" unstyled id="event-title" type="text" name="eventTitle" />
            </div>

            <!-- Event Color -->
            <div>
              <label class="mb-3 block text-sm font-medium text-gray-700 sm:mb-4 dark:text-gray-300">
                Event Color
              </label>
              <div class="flex flex-wrap items-center gap-4 sm:gap-5">
                <template v-for="color in eventColors" :key="color">
                  <div class="flex items-center gap-2 cursor-pointer" @click="setEventLevel(color)">
                    <div :class="['group/radio-group-item relative flex size-4 shrink-0 cursor-pointer items-center justify-center rounded-full border shadow-theme-xs outline-hidden transition-colors', (
                        eventLevel === color
                          ? 'border-brand-500 bg-brand-500'
                          : 'border-gray-300 bg-white hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900'
                      )]">
                      <template v-if="eventLevel === color">
                        <span class="size-2 rounded-full bg-white"></span>
                      </template>
                    </div>
                    <label class="cursor-pointer text-sm font-normal text-gray-700 dark:text-gray-400">
                      {{ color }}
                    </label>
                  </div>
                </template></div>
            </div>

            <!-- Enter Start Date -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="event-start-date">
                Enter Start Date
              </label>
              <AppInput class="h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40 cursor-pointer" ref="startDateInput" v-model="eventStartDate" unstyled id="event-start-date" type="text" placeholder="dd/mm/yyyy" name="eventStartDate" />
            </div>

            <!-- Enter End Date -->
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-300" for="event-end-date">
                Enter End Date
              </label>
              <AppInput class="h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40 cursor-pointer" ref="endDateInput" v-model="eventEndDate" unstyled id="event-end-date" type="text" placeholder="dd/mm/yyyy" name="eventEndDate" />
            </div>

            <!-- Action buttons (Small: 2 columns full-width, Large: right-aligned) -->
            <div class="grid grid-cols-2 gap-3 pt-2 sm:flex sm:justify-end sm:pt-4">
              <AppButton class="h-11 w-full rounded-[10px] border border-gray-300 bg-white px-5 py-3 text-sm font-medium text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 sm:w-auto dark:border-gray-700 dark:bg-gray-800 dark:text-gray-400 dark:hover:bg-white/3 dark:hover:text-white cursor-pointer" variant="unstyled" type="button" @click="onClose()" tag="button">
                Close
              </AppButton>
              <AppButton class="h-11 w-full rounded-[10px] bg-brand-500 px-5 py-3 text-sm font-medium text-white shadow-theme-xs hover:bg-brand-600 sm:w-auto cursor-pointer" variant="unstyled" type="submit" tag="button">
                {{ selectedEvent ? 'Save Changes' : 'Add Event' }}
              </AppButton>
            </div>
          </form>
        </div>
      </div>
    </template>
  
</template>
