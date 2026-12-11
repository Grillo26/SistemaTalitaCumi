<script setup lang="ts">
import { useSidebar } from '@/core/composables/useSidebar'

const { isMobileOpen, setMobileOpen } = useSidebar()
</script>

<template>
  <div
    v-if="isMobileOpen"
    class="fixed inset-0 z-40 bg-gray-900/50 xl:hidden"
    @click="setMobileOpen(false)"
  />
</template>
