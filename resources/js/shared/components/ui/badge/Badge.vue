<script setup lang="ts">
import { computed, normalizeClass, useAttrs } from 'vue'

export type BadgeVariant = 'light' | 'solid' | 'ghost'
export type BadgeSize = 'sm' | 'default' | 'md' | 'lg'
export type BadgeColor = 'primary' | 'success' | 'error' | 'warning' | 'info' | 'gray' | 'light' | 'dark'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    variant?: BadgeVariant
    size?: BadgeSize
    color?: BadgeColor
    className?: string
    startIcon?: string
    endIcon?: string
    tag?: string
  }>(),
  {
    variant: 'light',
    size: 'default',
    color: 'primary',
    className: '',
    startIcon: '',
    endIcon: '',
    tag: 'span',
  },
)

const attrs = useAttrs()
const normalizedSize = computed(() => (props.size === 'sm' ? 'sm' : props.size === 'lg' ? 'lg' : 'default'))

const badgeClasses = computed(() => {
  const baseClasses =
    'group/badge inline-flex w-fit shrink-0 items-center justify-center gap-1 font-medium whitespace-nowrap transition-colors select-none [&>svg]:pointer-events-none [&>svg]:shrink-0'

  const classes = [props.className, normalizeClass(attrs.class)].join(' ').split(/\s+/).filter(Boolean)
  const hasCustomRadius = classes.some((c) => /\brounded(-[\w[\]]+)?\b/.test(c))
  const radiusClass = hasCustomRadius ? '' : normalizedSize.value === 'lg' ? 'rounded-[10px]' : 'rounded-lg'

  let sizeClass = ''
  if (props.variant === 'ghost') {
    sizeClass = 'px-0 py-0 [&:has(>svg:first-child)]:ps-0 [&:has(>svg:last-child)]:pe-0'
    if (normalizedSize.value === 'sm') sizeClass += ' h-5.5 text-xs [&>svg]:size-3'
    else if (normalizedSize.value === 'lg') sizeClass += ' h-7 text-sm [&>svg]:size-3.5'
    else sizeClass += ' h-6 text-sm [&>svg]:size-3.5'
  } else if (normalizedSize.value === 'sm') {
    sizeClass = `h-5.5 ${radiusClass} px-2 py-0.5 text-xs [&:has(>svg:first-child)]:ps-1.5 [&:has(>svg:last-child)]:pe-1.5 [&>svg]:size-3`
  } else if (normalizedSize.value === 'lg') {
    sizeClass = `h-7 ${radiusClass} px-3 py-1 text-sm [&:has(>svg:first-child)]:ps-2.5 [&:has(>svg:last-child)]:pe-2.5 [&>svg]:size-3.5`
  } else {
    sizeClass = `h-6 ${radiusClass} px-2.5 py-0.5 text-sm [&:has(>svg:first-child)]:ps-2 [&:has(>svg:last-child)]:pe-2 [&>svg]:size-3.5`
  }

  const variants: Record<BadgeVariant, Record<BadgeColor, string>> = {
    light: {
      primary:
        'bg-brand-50 text-brand-500 [text-shadow:0_4px_4px_var(--color-brand-200)] dark:bg-brand-500/15 dark:text-brand-400 dark:[text-shadow:0_4px_4px_rgba(70,95,255,0.20)]',
      success:
        'bg-green-50 text-green-600 [text-shadow:0_4px_4px_var(--color-green-200)] dark:bg-green-500/15 dark:text-green-500 dark:[text-shadow:0_4px_4px_rgba(18,183,106,0.20)]',
      error:
        'bg-red-50 text-red-600 [text-shadow:0_4px_4px_var(--color-red-200)] dark:bg-red-500/15 dark:text-red-500 dark:[text-shadow:0_4px_4px_rgba(240,68,56,0.20)]',
      warning:
        'bg-amber-50 text-amber-600 [text-shadow:0_4px_4px_rgba(254,223,137,0.60)] dark:bg-amber-500/15 dark:text-orange-400 dark:[text-shadow:0_4px_4px_rgba(247,144,9,0.20)]',
      info: 'bg-sky-50 text-sky-500 [text-shadow:0_4px_4px_var(--color-sky-200)] dark:bg-sky-500/15 dark:text-sky-500 dark:[text-shadow:0_4px_4px_rgba(11,165,236,0.20)]',
      gray: 'bg-gray-100 text-gray-700 [text-shadow:0_4px_4px_var(--color-gray-300)] dark:bg-white/5 dark:text-white/80 dark:[text-shadow:0_4px_4px_rgba(255,255,255,0.10)]',
      light: 'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-white/80',
      dark: 'bg-gray-500/15 text-gray-800 dark:bg-white/5 dark:text-white',
    },
    solid: {
      primary:
        'bg-brand-500 text-white shadow-[0_4px_8px_0_var(--color-brand-200)] dark:shadow-[0_4px_8px_0_rgba(70,95,255,0.20)]',
      success:
        'bg-green-500 text-white shadow-[0_4px_8px_0_var(--color-green-200)] dark:shadow-[0_4px_8px_0_rgba(18,183,106,0.20)]',
      error:
        'bg-red-500 text-white shadow-[0_4px_8px_0_var(--color-red-200)] dark:shadow-[0_4px_8px_0_rgba(240,68,56,0.20)]',
      warning:
        'bg-amber-500 text-white shadow-[0_4px_8px_0_rgba(254,223,137,0.60)] dark:shadow-[0_4px_8px_0_rgba(247,144,9,0.20)]',
      info: 'bg-sky-500 text-white shadow-[0_4px_8px_0_rgba(184,230,254,1)] dark:shadow-[0_4px_8px_0_rgba(11,165,236,0.20)]',
      gray: 'bg-gray-700 text-white shadow-[0_4px_8px_0_rgba(209,213,220,1)] dark:bg-gray-700 dark:text-white dark:shadow-[0_4px_8px_0_rgba(255,255,255,0.10)]',
      light: 'bg-gray-400 text-white dark:bg-white/5 dark:text-white/80',
      dark: 'bg-gray-800 text-white dark:bg-gray-700 dark:text-white',
    },
    ghost: {
      primary: 'text-brand-500 dark:text-brand-400 bg-transparent',
      success: 'text-green-600 dark:text-green-500 bg-transparent',
      error: 'text-red-600 dark:text-red-500 bg-transparent',
      warning: 'text-amber-600 dark:text-orange-400 bg-transparent',
      info: 'text-sky-500 bg-transparent',
      gray: 'text-gray-700 dark:text-gray-300 bg-transparent',
      light: 'text-gray-700 dark:text-gray-300 bg-transparent',
      dark: 'text-gray-800 dark:text-white bg-transparent',
    },
  }

  const colorClass = variants[props.variant]?.[props.color] || variants.light.primary
  return `${baseClasses} ${sizeClass.replace(/\s+/g, ' ')} ${colorClass} ${props.className}`.trim()
})
</script>

<template>
  <component :is="tag" v-bind="attrs" :class="badgeClasses">
    <span v-if="startIcon" class="inline-flex shrink-0" v-html="startIcon" />
    <slot />
    <span v-if="endIcon" class="inline-flex shrink-0" v-html="endIcon" />
  </component>
</template>
