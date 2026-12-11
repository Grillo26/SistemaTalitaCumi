<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppAvatar from '@/shared/components/ui/avatar/Avatar.vue'
import AppAvatarImage from '@/shared/components/ui/avatar/AvatarImage.vue'
import AppAvatarFallback from '@/shared/components/ui/avatar/AvatarFallback.vue'
import AppAvatarBadge from '@/shared/components/ui/avatar/AvatarBadge.vue'
</script>

<template>
<div class="flex flex-col items-center justify-center gap-5 sm:flex-row">
  <app-avatar size="xs">
    <app-avatar-image src="/images/user/user-01.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
    <app-avatar-badge variant="offline" />
  </app-avatar>
  <app-avatar size="sm">
    <app-avatar-image src="/images/user/user-01.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
    <app-avatar-badge variant="offline" />
  </app-avatar>
  <app-avatar>
    <app-avatar-image src="/images/user/user-01.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
    <app-avatar-badge variant="offline" />
  </app-avatar>
  <app-avatar size="lg">
    <app-avatar-image src="/images/user/user-01.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
    <app-avatar-badge variant="offline" />
  </app-avatar>
  <app-avatar size="xl">
    <app-avatar-image src="/images/user/user-01.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
    <app-avatar-badge variant="offline" />
  </app-avatar>
</div>

</template>
