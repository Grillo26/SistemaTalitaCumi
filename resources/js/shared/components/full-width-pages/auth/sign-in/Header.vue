<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ title?: string; description?: string; className?: string }>(), { title: 'Iniciar sesión', description: 'Ingresa tu correo electrónico y contraseña para continuar.', className: '' })
const emit = defineEmits<{}>()
const title = computed(() => props.title)
const description = computed(() => props.description)
const className = computed(() => props.className)

</script>

<template>
<div :class="('mb-5 sm:mb-8 ' + className)">
  <h1 class="mb-2 text-title-sm font-semibold text-gray-800 sm:text-title-md dark:text-white/90">
    {{ title }}
  </h1>
  <p class="text-sm text-gray-500 dark:text-gray-400">
    {{ description }}
  </p>
</div>

</template>
