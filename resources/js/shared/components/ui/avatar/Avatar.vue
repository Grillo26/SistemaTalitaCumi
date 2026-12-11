<script setup lang="ts">
import { computed, provide, ref, useSlots } from 'vue'

export type AvatarSize =
  | 'xs'
  | 'sm'
  | 'default'
  | 'medium'
  | 'lg'
  | 'xl'
  | 'xsmall'
  | 'small'
  | 'large'
  | 'xlarge'
  | 'xxlarge'

export type AvatarStatus = 'online' | 'offline' | 'busy' | 'none'

const props = withDefaults(
  defineProps<{
    src?: string
    alt?: string
    size?: AvatarSize
    status?: AvatarStatus
    fallback?: string
    className?: string
  }>(),
  { alt: 'user avatar', size: 'default', status: 'none', fallback: '', className: '' },
)

const slots = useSlots()
const loaded = ref(false)
const errored = ref(false)
provide('avatarState', { loaded, errored })

const normalizedSize = computed<'xs' | 'sm' | 'default' | 'lg' | 'xl'>(() => {
  switch (props.size) {
    case 'xs':
    case 'xsmall':
      return 'xs'
    case 'sm':
    case 'small':
      return 'sm'
    case 'lg':
    case 'large':
      return 'lg'
    case 'xl':
    case 'xlarge':
    case 'xxlarge':
      return 'xl'
    default:
      return 'default'
  }
})

const sizeClasses: Record<'xs' | 'sm' | 'default' | 'lg' | 'xl', string> = {
  xs: 'size-6',
  sm: 'size-8',
  default: 'size-10',
  lg: 'size-12',
  xl: 'size-14',
}

const fallbackTextSizeClasses: Record<'xs' | 'sm' | 'default' | 'lg' | 'xl', string> = {
  xs: 'text-xs',
  sm: 'text-xs',
  default: 'text-sm',
  lg: 'text-base',
  xl: 'text-lg',
}

const statusSizeClasses: Record<'xs' | 'sm' | 'default' | 'lg' | 'xl', string> = {
  xs: 'size-1.5',
  sm: 'size-2',
  default: 'size-2.5',
  lg: 'size-3',
  xl: 'size-3.5',
}

const statusColorClasses: Record<Exclude<AvatarStatus, 'none'>, string> = {
  online: 'bg-green-500',
  offline: 'bg-red-500',
  busy: 'bg-amber-500',
}

const rootClasses = computed(
  () =>
    `group/avatar relative flex shrink-0 rounded-full select-none dark:after:mix-blend-lighten ${sizeClasses[normalizedSize.value]} ${props.className}`.trim(),
)
const hasChildren = computed(() => !!slots.default)
</script>

<template>
  <span data-slot="avatar" :data-size="normalizedSize" :class="rootClasses">
    <slot />

    <template v-if="!hasChildren">
      <img
        v-if="src && !errored"
        data-slot="avatar-image"
        :src="src"
        :alt="alt"
        class="aspect-square size-full rounded-full object-cover"
        :class="{ hidden: !loaded }"
        @load="loaded = true"
        @error="errored = true"
      />
      <span
        v-if="fallback && (!src || errored || !loaded)"
        data-slot="avatar-fallback"
        class="absolute inset-0 flex size-full items-center justify-center rounded-full bg-[#F3F4F6] text-gray-700 dark:bg-[rgba(255,255,255,0.05)] dark:text-gray-400"
        :class="fallbackTextSizeClasses[normalizedSize]"
      >
        {{ fallback }}
      </span>
    </template>

    <span
      v-if="status !== 'none'"
      data-slot="avatar-badge"
      :data-variant="status"
      class="text-primary-foreground absolute top-0 end-0 z-10 inline-flex items-center justify-center rounded-full bg-blend-color ring-2 ring-white select-none dark:ring-black"
      :class="[statusSizeClasses[normalizedSize], statusColorClasses[status]]"
    />
  </span>
</template>
