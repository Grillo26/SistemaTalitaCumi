<script setup lang="ts">
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue'

type Placement = 'top' | 'right' | 'bottom' | 'left'
type Align = 'start' | 'center' | 'end'

const props = withDefaults(
  defineProps<{
    card?: boolean
    target?: HTMLElement | null
    placement?: Placement
    align?: Align
    show?: boolean
    offset?: number
  }>(),
  { card: false, target: null, placement: 'top', align: 'center', show: false, offset: 8 },
)

const emit = defineEmits<{ (e: 'showChange', value: boolean): void }>()

const popEl = ref<HTMLElement | null>(null)
const style = ref<Record<string, string>>({
  position: 'fixed',
  top: '-9999px',
  left: '-9999px',
  visibility: 'hidden',
})

function position() {
  const target = props.target
  const pop = popEl.value
  if (!target || !pop) return
  const r = target.getBoundingClientRect()
  const pr = pop.getBoundingClientRect()
  let top = 0
  let left = 0

  if (props.placement === 'bottom') top = r.bottom + props.offset
  else if (props.placement === 'top') top = r.top - pr.height - props.offset
  else if (props.placement === 'right') {
    top = r.top + r.height / 2 - pr.height / 2
    left = r.right + props.offset
  } else {
    top = r.top + r.height / 2 - pr.height / 2
    left = r.left - pr.width - props.offset
  }

  if (props.placement === 'bottom' || props.placement === 'top') {
    if (props.align === 'start') left = r.left
    else if (props.align === 'end') left = r.right - pr.width
    else left = r.left + r.width / 2 - pr.width / 2
  }

  const margin = 8
  left = Math.max(margin, Math.min(left, window.innerWidth - pr.width - margin))
  top = Math.max(margin, Math.min(top, window.innerHeight - pr.height - margin))

  style.value = {
    position: 'fixed',
    top: `${Math.round(top)}px`,
    left: `${Math.round(left)}px`,
    visibility: 'visible',
  }
}

function addListeners() {
  window.addEventListener('scroll', position, true)
  window.addEventListener('resize', position)
}
function removeListeners() {
  window.removeEventListener('scroll', position, true)
  window.removeEventListener('resize', position)
}

watch(
  () => [props.show, props.target, props.placement, props.align],
  async () => {
    if (props.show) {
      await nextTick()
      position()
      addListeners()
    } else {
      removeListeners()
    }
  },
  { immediate: true },
)

function onDocumentPointer(event: Event) {
  if (!props.show) return
  const targetNode = event.target as Node | null
  if (popEl.value?.contains(targetNode)) return
  if (props.target?.contains(targetNode)) return
  emit('showChange', false)
}

onMounted(() => document.addEventListener('mousedown', onDocumentPointer))
onUnmounted(() => {
  document.removeEventListener('mousedown', onDocumentPointer)
  removeListeners()
})
</script>

<template>
  <Teleport to="body">
    <div
      v-if="show"
      ref="popEl"
      :style="style"
      :class="[
        'z-50 rounded-xl transition-all duration-150',
        card ? 'ta-popover-card' : '',
      ]"
      @click.stop
    >
      <slot />
    </div>
  </Teleport>
</template>

<style>
.ta-popover-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 0.75rem;
  box-shadow: 0 6px 18px rgba(16, 24, 40, 0.08);
  overflow: visible;
  max-width: 300px;
}
.dark .ta-popover-card {
  background: #1e2634;
  border-color: #374151;
  box-shadow: 0 6px 18px rgba(2, 6, 23, 0.6);
}
</style>
