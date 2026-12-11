<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ count?: number; minHeight?: number }>(), { count: 5, minHeight: 300 })
const emit = defineEmits<{}>()
const count = computed(() => props.count)
const minHeight = computed(() => props.minHeight)
const rows = computed(() => Array.from({ length: count.value }))

</script>

<template>

    <div class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700 mb-6" :style="{ height: minHeight + 'px' }" aria-busy="true" aria-label="Loading data...">

      <!-- Fila de encabezados de columna -->
      <div class="flex items-center gap-3 px-4 py-3
                  bg-gray-50 dark:bg-gray-800/60
                  border-b border-gray-200 dark:border-gray-700">
        <!-- Acciones -->
        <div class="w-[140px] flex-shrink-0">
          <div class="h-3.5 bg-shimmer rounded w-14"></div>
        </div>
        <!-- Estado -->
        <div class="w-[110px] flex-shrink-0">
          <div class="h-3.5 bg-shimmer rounded w-10"></div>
        </div>
        <!-- Col principal -->
        <div class="w-40 flex-shrink-0">
          <div class="h-3.5 bg-shimmer rounded w-16"></div>
        </div>
        <!-- Col flexible -->
        <div class="flex-1">
          <div class="h-3.5 bg-shimmer rounded w-24"></div>
        </div>
        <!-- Fecha 1 -->
        <div class="w-32 flex-shrink-0">
          <div class="h-3.5 bg-shimmer rounded w-14"></div>
        </div>
        <!-- Fecha 2 -->
        <div class="w-32 flex-shrink-0">
          <div class="h-3.5 bg-shimmer rounded w-18"></div>
        </div>
      </div>

      <!-- Filas de datos skeleton -->
      <template v-for="(row, index) in rows" :key="index">
        <div class="flex items-center gap-3 px-4 py-[10px]
                    border-b border-gray-100 dark:border-gray-800
                    last:border-b-0">

          <!-- Placeholders de botones de acción -->
          <div class="w-[140px] flex-shrink-0 flex gap-1.5">
            <div class="h-[30px] w-[30px] bg-shimmer rounded-md flex-shrink-0"></div>
            <div class="h-[30px] w-[30px] bg-shimmer rounded-md flex-shrink-0"></div>
            <div class="h-[30px] w-[30px] bg-shimmer rounded-md flex-shrink-0"></div>
          </div>

          <!-- Badge de estado (pill) -->
          <div class="w-[110px] flex-shrink-0">
            <div class="h-[22px] bg-shimmer rounded-full w-20"></div>
          </div>

          <!-- Col principal — ancho variable para aspecto orgánico -->
          <div class="w-40 flex-shrink-0">
            <template v-if="index % 3 === 0">
              <div class="h-4 bg-shimmer rounded w-full"></div>
            </template><template v-else-if="index % 3 === 1">
              <div class="h-4 bg-shimmer rounded w-4/5"></div>
            </template><template v-else>
              <div class="h-4 bg-shimmer rounded w-2/3"></div>
            </template>
          </div>

          <!-- Col flexible (descripción / campo largo) -->
          <div class="flex-1">
            <template v-if="index % 4 === 0">
              <div class="h-4 bg-shimmer rounded w-full"></div>
            </template><template v-else-if="index % 4 === 1">
              <div class="h-4 bg-shimmer rounded w-3/4"></div>
            </template><template v-else-if="index % 4 === 2">
              <div class="h-4 bg-shimmer rounded w-5/6"></div>
            </template><template v-else>
              <div class="h-4 bg-shimmer rounded w-2/3"></div>
            </template>
          </div>

          <!-- Fecha 1 -->
          <div class="w-32 flex-shrink-0">
            <div class="h-4 bg-shimmer rounded w-28"></div>
          </div>

          <!-- Fecha 2 -->
          <div class="w-32 flex-shrink-0">
            <div class="h-4 bg-shimmer rounded w-20"></div>
          </div>
        </div>
      </template></div>
  
</template>
