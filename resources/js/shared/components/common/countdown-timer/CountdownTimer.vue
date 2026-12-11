<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{ targetDate: Date }>()
const emit = defineEmits<{}>()
const targetDate = computed(() => props.targetDate)
const timeLeft = ref({
    days: 0,
    hours: 0,
    minutes: 0,
    seconds: 0,
  })
const intervalId = ref<ReturnType<typeof setInterval>>()
function startCountdown(): void {
    if (!targetDate.value) return;

    updateTimeLeft();
    intervalId.value = setInterval(() => updateTimeLeft(), 1000);
  }
function updateTimeLeft(): void {
    const difference = targetDate.value.getTime() - Date.now();

    if (difference > 0) {
      timeLeft.value.days = Math.floor(difference / (1000 * 60 * 60 * 24));
      timeLeft.value.hours = Math.floor((difference / (1000 * 60 * 60)) % 24);
      timeLeft.value.minutes = Math.floor((difference / (1000 * 60)) % 60);
      timeLeft.value.seconds = Math.floor((difference / 1000) % 60);
    } else {
      timeLeft.value = { days: 0, hours: 0, minutes: 0, seconds: 0 };
      if (intervalId.value) clearInterval(intervalId.value);
    }
  }
function formatTime(value: number): string {
    return value.toString().padStart(2, '0');
  }
onMounted(() => {
    startCountdown();
  })
onUnmounted(() => {
    if (intervalId.value) clearInterval(intervalId.value);
  })

</script>

<template>
<div class="flex flex-col items-center gap-3">
  <div class="flex flex-wrap items-center justify-center gap-2 text-title-md font-bold text-brand-500 dark:text-brand-400 xl:text-title-lg" aria-live="polite">
    <div class="rounded-lg bg-brand-50 px-3 py-1.5 dark:bg-brand-500/15">
      <span>{{ formatTime(timeLeft.days) }}</span>
    </div>
    <span class="text-brand-300 dark:text-brand-600">:</span>
    <div class="rounded-lg bg-brand-50 px-3 py-1.5 dark:bg-brand-500/15">
      <span>{{ formatTime(timeLeft.hours) }}</span>
    </div>
    <span class="text-brand-300 dark:text-brand-600">:</span>
    <div class="rounded-lg bg-brand-50 px-3 py-1.5 dark:bg-brand-500/15">
      <span>{{ formatTime(timeLeft.minutes) }}</span>
    </div>
    <span class="text-brand-300 dark:text-brand-600">:</span>
    <div class="rounded-lg bg-brand-50 px-3 py-1.5 dark:bg-brand-500/15">
      <span>{{ formatTime(timeLeft.seconds) }}</span>
    </div>
  </div>

  <div class="text-center text-base text-gray-500 dark:text-gray-400">
    {{ timeLeft.days === 1 ? 'day' : 'days' }} left
  </div>
</div>

</template>
