<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppAvatarGroup from '@/shared/components/ui/avatar/AvatarGroup.vue'
import AppAvatar from '@/shared/components/ui/avatar/Avatar.vue'
import AppAvatarImage from '@/shared/components/ui/avatar/AvatarImage.vue'
import AppAvatarFallback from '@/shared/components/ui/avatar/AvatarFallback.vue'
import AppAvatarGroupCount from '@/shared/components/ui/avatar/AvatarGroupCount.vue'
</script>

<template>
<app-avatar-group className="mx-auto w-fit">
  <app-avatar>
    <app-avatar-image src="/images/user/user-01.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
  </app-avatar>
  <app-avatar>
    <app-avatar-image src="/images/user/user-02.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
  </app-avatar>
  <app-avatar>
    <app-avatar-image src="/images/user/user-03.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
  </app-avatar>
  <app-avatar>
    <app-avatar-image src="/images/user/user-04.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
  </app-avatar>
  <app-avatar>
    <app-avatar-image src="/images/user/user-05.jpg" alt="user one" />
    <app-avatar-fallback>U1</app-avatar-fallback>
  </app-avatar>
  <app-avatar-group-count>2+</app-avatar-group-count>
</app-avatar-group>

</template>
