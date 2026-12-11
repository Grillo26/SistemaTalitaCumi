<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()

</script>

<template>
<div class="lmb-banner" aria-hidden="true">
  <div class="lmb-col" style="--lmb-d:0s;--lmb-h:72vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.40s;--lmb-h:55vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.18s;--lmb-h:80vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.55s;--lmb-h:60vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.10s;--lmb-h:68vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.45s;--lmb-h:50vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.28s;--lmb-h:75vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.62s;--lmb-h:62vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.08s;--lmb-h:58vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.35s;--lmb-h:70vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.22s;--lmb-h:66vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.48s;--lmb-h:78vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.05s;--lmb-h:53vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.58s;--lmb-h:74vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.32s;--lmb-h:57vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.14s;--lmb-h:82vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.52s;--lmb-h:63vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.38s;--lmb-h:71vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.68s;--lmb-h:48vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
  <div class="lmb-col" style="--lmb-d:0.02s;--lmb-h:77vh">
    <span class="lmb-line"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
    <span class="lmb-dot"></span>
  </div>
</div>

</template>
