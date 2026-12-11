<script setup lang="ts">
import { computed, onMounted, onUnmounted } from 'vue'
import { Head, usePage } from '@inertiajs/vue3'
import AppSidebar from '@/layout/shell/app-sidebar/AppSidebar.vue'
import AppBackdrop from '@/layout/shell/backdrop/Backdrop.vue'
import AppHeader from '@/layout/shell/app-header/AppHeader.vue'
import ToastHost from '@/core/components/ToastHost.vue'
import { useSidebar } from '@/core/composables/useSidebar'

const { isExpanded, isHovered, isMobileOpen, setMobileOpen } = useSidebar()
const page = usePage()
const title = computed(() => (page.props.title as string | undefined) ?? 'Sistema Talita Cumi')

function onResize() {
  if (window.innerWidth >= 1280) setMobileOpen(false)
}

onMounted(() => window.addEventListener('resize', onResize))
onUnmounted(() => window.removeEventListener('resize', onResize))
</script>

<template>
  <Head :title="title" />
  <ToastHost />
  <div class="min-h-screen xl:flex">
    <div>
      <AppSidebar />
      <AppBackdrop />
    </div>
    <div
      class="flex-1 transition-all duration-300 ease-in-out"
      :class="{
        'xl:ms-[290px]': isExpanded || isHovered,
        'xl:ms-[90px]': !isExpanded && !isHovered,
        'ms-0': isMobileOpen,
      }"
    >
      <AppHeader />
      <div class="p-4 mx-auto w-full max-w-(--breakpoint-2xl) md:p-6">
        <slot />
      </div>
    </div>
  </div>
</template>
