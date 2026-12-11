<script setup lang="ts">
import SocialButton from './SocialButton.vue'
import { computed } from 'vue'
import { socialProviders } from './data'
import type { SocialAuthProvider } from './types'

const props = withDefaults(
  defineProps<{ providers?: SocialAuthProvider[]; className?: string }>(),
  { providers: () => socialProviders, className: '' },
)
const emit = defineEmits<{ (e: 'selectProvider', value: string): void }>()

const providersList = computed(() => props.providers)
</script>

<template>
  <div :class="'grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-5 ' + className">
    <SocialButton
      v-for="provider in providersList"
      :key="provider.id"
      :provider="provider"
      @btnClick="emit('selectProvider', provider.id)"
    />
  </div>
</template>
