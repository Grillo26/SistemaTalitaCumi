<script setup lang="ts">
import { computed, normalizeClass, useAttrs } from 'vue'

export type ButtonVariant =
  | 'default'
  | 'primary'
  | 'outline'
  | 'ghost'
  | 'destructive'
  | 'link'
  | 'unstyled'

export type ButtonSize = 'default' | 'xs' | 'sm' | 'md' | 'lg' | 'icon' | 'icon-xs' | 'icon-sm' | 'icon-lg'

defineOptions({ inheritAttrs: false })

const props = withDefaults(
  defineProps<{
    variant?: ButtonVariant
    size?: ButtonSize
    type?: 'button' | 'submit' | 'reset'
    disabled?: boolean
    ariaLabel?: string
    className?: string
    startIcon?: string
    endIcon?: string
    tag?: string
  }>(),
  {
    variant: 'default',
    size: 'default',
    type: 'button',
    disabled: false,
    ariaLabel: '',
    className: '',
    startIcon: '',
    endIcon: '',
    tag: 'button',
  },
)

const emit = defineEmits<{ (e: 'btnClick', value: Event): void }>()
const attrs = useAttrs()

const normalizedVariant = computed(() =>
  props.variant === 'primary' ? 'default' : props.variant,
)
const normalizedSize = computed(() => (props.size === 'md' ? 'default' : props.size))

const userClasses = computed(() =>
  [props.className, normalizeClass(attrs.class)].join(' ').split(/\s+/).filter(Boolean),
)

const buttonClasses = computed(() => {
  if (props.variant === 'unstyled') {
    return [props.className, normalizeClass(attrs.class)].join(' ').trim()
  }

  const baseClasses =
    "group/button inline-flex shrink-0 items-center justify-center border bg-clip-padding text-sm font-medium whitespace-nowrap transition-all outline-none select-none focus-visible:outline-hidden active:not-aria-[haspopup]:translate-y-px disabled:pointer-events-none aria-invalid:border-red-500 aria-invalid:ring-3 aria-invalid:ring-red-500/20 dark:aria-invalid:border-red-500/50 dark:aria-invalid:ring-red-500/40 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-5 cursor-pointer"

  const classes = userClasses.value
  const hasCustomTextColor = classes.some(
    (c) =>
      !c.includes(':') &&
      c.startsWith('text-') &&
      !/^(text-(xs|sm|base|lg|xl|2xl|3xl|4xl|5xl|title|heading|left|right|center|justify|start|end))/.test(c),
  )
  const hasCustomDarkTextColor = classes.some(
    (c) =>
      c.startsWith('dark:text-') &&
      !/^(dark:text-(xs|sm|base|lg|xl|2xl|3xl|4xl|5xl|title|heading|left|right|center|justify|start|end))/.test(c),
  )
  const defaultLinkColors = [
    hasCustomTextColor ? '' : 'text-brand-500',
    hasCustomDarkTextColor ? '' : 'dark:text-brand-400',
  ]
    .filter(Boolean)
    .join(' ')

  const variantClasses: Record<string, string> = {
    default:
      'border-transparent bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 focus-visible:ring-3 focus-visible:ring-brand-500/20 disabled:bg-brand-200 disabled:text-white dark:bg-brand-500 dark:hover:bg-brand-600 dark:disabled:bg-brand-800 dark:disabled:text-brand-400',
    outline:
      'border-gray-300 bg-transparent text-gray-700 shadow-theme-xs hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 disabled:border-gray-200 disabled:bg-white disabled:text-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white dark:disabled:border-gray-800 dark:disabled:bg-gray-900 dark:disabled:text-gray-600',
    ghost:
      'border-none bg-transparent text-gray-700 hover:bg-gray-50 hover:text-gray-800 focus-visible:ring-3 focus-visible:ring-gray-300/50 disabled:border-gray-200 disabled:bg-white disabled:text-gray-300 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-gray-700/50 dark:hover:text-white dark:disabled:border-gray-800 dark:disabled:bg-gray-900 dark:disabled:text-gray-600',
    destructive:
      'border-transparent bg-red-500 text-white shadow-theme-xs hover:bg-red-600 focus-visible:ring-3 focus-visible:ring-red-500/20 disabled:bg-red-200 disabled:text-white dark:bg-red-500 dark:hover:bg-red-600 dark:disabled:bg-red-950 dark:disabled:text-red-400',
    link: `border-transparent h-auto! p-0! font-normal underline-offset-4 hover:underline ${defaultLinkColors}`.trim(),
  }

  const sizeClasses: Record<string, string> = {
    default: 'h-10 gap-2 rounded-[10px] px-4 py-2.5 [&:has(>svg:first-child)]:ps-3 [&:has(>svg:last-child)]:pe-3',
    xs: 'h-8 gap-1.5 rounded-lg px-3 py-1.5 in-data-[slot=button-group]:rounded-lg [&:has(>svg:first-child)]:ps-2.5 [&:has(>svg:last-child)]:pe-2.5',
    sm: 'h-9 gap-1.5 rounded-lg px-4 py-2 in-data-[slot=button-group]:rounded-lg [&:has(>svg:first-child)]:ps-3 [&:has(>svg:last-child)]:pe-3',
    lg: 'h-11 gap-2 rounded-[10px] px-5 py-3 [&:has(>svg:first-child)]:ps-4 [&:has(>svg:last-child)]:pe-4',
    icon: 'size-10 rounded-[10px]',
    'icon-xs': 'size-8 rounded-lg in-data-[slot=button-group]:rounded-lg',
    'icon-sm': 'size-9 rounded-lg in-data-[slot=button-group]:rounded-lg',
    'icon-lg': 'size-11 rounded-[10px]',
  }

  const hasCustomGap = classes.some((c) => /^gap-[\d.]+$/.test(c))
  const hasCustomRadius = classes.some((c) => /\brounded(-[\w[\]]+)?\b/.test(c))
  const hasCustomHeight = classes.some((c) => /^(h-[\w[\]]+|size-[\w[\]]+)/.test(c))
  const hasCustomPadding = classes.some((c) => /^p[xyse-]?-[\w[\]]+/.test(c))
  const hasCustomSize = classes.some((c) => /^size-[\w[\]]+/.test(c))

  let sizeClass = sizeClasses[normalizedSize.value] || sizeClasses.default
  if (hasCustomGap) sizeClass = sizeClass.replace(/\bgap-[\d.]+\b/g, '')
  if (hasCustomRadius) sizeClass = sizeClass.replace(/\brounded(-[\w[\]]+)?\b/g, '')
  if (hasCustomHeight) sizeClass = sizeClass.replace(/\b(h-[\w[\]]+|size-[\w[\]]+)\b/g, '')
  if (hasCustomPadding || hasCustomSize) {
    sizeClass = sizeClass.replace(/\bp[xyse-]?-[\w[\]]+\b/g, '')
    sizeClass = sizeClass.replace(/\[&:has\(>svg:[^\]]+\)\]:p[se]-[\w[\]]+/g, '')
  }

  return `${baseClasses} ${variantClasses[normalizedVariant.value] || variantClasses.default} ${sizeClass} ${props.className}`
    .replace(/\s+/g, ' ')
    .trim()
})

const isAnchor = computed(() => props.tag === 'a')

function onClick(event: MouseEvent) {
  if (props.disabled) {
    event.preventDefault()
    event.stopPropagation()
    return
  }
  emit('btnClick', event)
}
</script>

<template>
  <component
    :is="tag"
    v-bind="attrs"
    :class="buttonClasses"
    :type="isAnchor ? undefined : type"
    :role="isAnchor ? 'link' : undefined"
    :aria-label="ariaLabel || undefined"
    :aria-disabled="disabled ? 'true' : undefined"
    :disabled="!isAnchor ? disabled : undefined"
    @click="onClick"
  >
    <span v-if="startIcon" class="inline-flex shrink-0" v-html="startIcon" />
    <slot />
    <span v-if="endIcon" class="inline-flex shrink-0" v-html="endIcon" />
  </component>
</template>
