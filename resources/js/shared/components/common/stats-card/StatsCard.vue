<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface StatsCard {
  key: string;
  label: string;
  value: number;
  /** Formatted text that replaces `value` on screen (e.g. "—" when there is no data). */
  displayValue?: string;
  caption: string;
  /** Inline SVG markup rendered as the card icon. */
  icon: string;
  /** Tailwind text color class for the icon (e.g. `text-brand-500`). */
  iconColor: string;
}
const props = withDefaults(defineProps<{ card: StatsCard; alert?: boolean }>(), { alert: false })
const emit = defineEmits<{}>()
const card = computed(() => props.card)
const alert = computed(() => props.alert)

</script>

<template>
<div :class="['rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-800 dark:bg-white/[0.03]', { 'stats-card__alert': alert }]">
  <div class="flex items-center justify-between gap-3">
    <span class="text-xs font-medium uppercase tracking-wide text-gray-400">
      {{ card.label }}
    </span>
    <span :class="['inline-flex size-9 shrink-0 items-center justify-center [&>svg]:size-7', (card.iconColor)]" v-html="card.icon" aria-hidden="true"></span>
  </div>
  <p class="mt-2 text-3xl font-bold text-gray-800 dark:text-white/90">
    {{ card.displayValue ?? card.value }}
  </p>
  <p class="text-xs text-gray-400">{{ card.caption }}</p>
</div>

</template>

<style lang="scss">

// ==================== STATS CARD STYLES ====================

.stats-card {
  &__alert {
    border-color: rgba(245, 158, 11, 0.4);

    .dark & {
      border-color: rgba(245, 158, 11, 0.5);
    }
  }
}
</style>
