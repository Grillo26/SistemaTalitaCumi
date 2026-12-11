<script setup lang="ts">
import Toast from '@/shared/components/ui/toast/Toast.vue'
import { useToast } from '@/core/composables/useToast'

const { toasts, removeToast } = useToast()
</script>

<template>
  <Teleport to="body">
    <div
      class="pointer-events-none fixed inset-e-4 bottom-4 z-[999999] flex flex-col items-end gap-2"
    >
      <div v-for="toast in toasts" :key="toast.id" class="pointer-events-auto w-full sm:max-w-[340px]">
        <Toast
          :variant="toast.variant"
          :title="toast.title"
          :message="toast.message"
          :show="toast.show"
          :closing="toast.closing"
          @close="removeToast(toast.id)"
        />
      </div>
    </div>
  </Teleport>
</template>
