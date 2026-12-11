<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ title?: string; content?: string; isOpen?: boolean }>(), { title: '', content: '', isOpen: false })
const emit = defineEmits<{ (e: 'toggle', value: void): void }>()
const title = computed(() => props.title)
const content = computed(() => props.content)
const isOpen = computed(() => props.isOpen)
const toggle = { emit: (...args: any[]) => (emit as any)('toggle', ...args) }

</script>

<template>

    <div :class="['overflow-hidden rounded-xl', (isOpen ? 'bg-brand-50' : '')]">
      <button :class="['flex w-full cursor-pointer items-center justify-between px-6 py-4 text-start', (isOpen ? 'bg-brand-50 dark:bg-brand-100' : 'bg-gray-100 dark:bg-white/[0.03]')]" type="button" @click="toggle.emit()">
        <h4 :class="['text-lg font-medium', (isOpen ? 'text-gray-800' : 'text-gray-800 dark:text-white/90')]">
          {{ title }}
        </h4>

        <span :class="(isOpen ? 'text-gray-800' : 'text-gray-500 dark:text-gray-400')">
          <template v-if="isOpen">
            <svg class="size-7 fill-current" viewBox="0 0 28 28" aria-hidden="true">
              <path d="M7 12.9995C6.44772 12.9995 6 13.4472 6 13.9995C6 14.5518 6.44772 14.9995 7 14.9995V12.9995ZM21.0008 14.9995C21.5531 14.9995 22.0008 14.5518 22.0008 13.9995C22.0008 13.4472 21.5531 12.9995 21.0008 12.9995V14.9995ZM7 14.9995H21.0008V12.9995H7V14.9995Z" />
            </svg>
          </template><template v-else>
            <svg class="size-7 fill-current" viewBox="0 0 28 28" aria-hidden="true">
              <path d="M7 12.9998C6.44772 12.9998 6 13.4475 6 13.9998C6 14.5521 6.44772 14.9998 7 14.9998V12.9998ZM21.0008 14.9998C21.5531 14.9998 22.0008 14.5521 22.0008 13.9998C22.0008 13.4475 21.5531 12.9998 21.0008 12.9998V14.9998ZM15.0003 6.99951C15.0003 6.44723 14.5526 5.99951 14.0003 5.99951C13.448 5.99951 13.0003 6.44723 13.0003 6.99951H15.0003ZM13.0003 21.0003C13.0003 21.5526 13.448 22.0003 14.0003 22.0003C14.5526 22.0003 15.0003 21.5526 15.0003 21.0003H13.0003ZM7 14.9998H21.0008V12.9998H7V14.9998ZM13.0003 6.99951V21.0003H15.0003V6.99951H13.0003Z" />
            </svg>
          </template>
        </span>
      </button>

      <template v-if="isOpen">
        <div class="border-t border-brand-100 p-6 dark:border-brand-200">
          <p class="text-base text-gray-800">{{ content }}</p>
        </div>
      </template>
    </div>
  
</template>
