<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = withDefaults(defineProps<{ type?: 'arc' | 'dots' | 'circle-dots' | 'button'; size?: number; colorClass?: string }>(), { type: 'arc', size: 40, colorClass: 'text-brand-500 dark:text-brand-400' })
const emit = defineEmits<{}>()
const type = computed(() => props.type)
const size = computed(() => props.size)
const colorClass = computed(() => props.colorClass)
const uid = ref(Math.random().toString(36).slice(2, 9))
const strokeWidth = computed(() => {
    return Math.max(2, Math.round(size.value / 10));
  })
const radius = computed(() => {
    return (size.value / 2) - (strokeWidth.value / 2);
  })
const dashArray = computed(() => {
    return +(2 * Math.PI * radius.value).toFixed(2);
  })
const dashOffset = computed(() => {
    return dashArray.value * 0.72;
  })
const dotCount = computed(() => {
    if (size.value <= 24) return 12;
    if (size.value <= 36) return 16;
    if (size.value <= 48) return 20;
    return 24;
  })
const baseWidth = computed(() => {
    return Math.max(2, Math.round(size.value / 12));
  })
const circleDotCount = computed(() => {
    if (size.value <= 24) return 8;
    if (size.value <= 36) return 10;
    return 14;
  })
const buttonSpinnerPath = computed(() => {
    const s = size.value;
    const scale = s / 20; // Original viewBox was 20x20
    
    return `M${18.2372*scale} ${12.9506*scale}C${18.8873*scale} ${13.1835*scale} ${19.6113*scale} ${12.846*scale} ${19.7613*scale} ${12.1719*scale}C${20.0138*scale} ${11.0369*scale} ${20.0672*scale} ${9.86319*scale} ${19.9156*scale} ${8.70384*scale}C${19.7099*scale} ${7.12996*scale} ${19.1325*scale} ${5.62766*scale} ${18.2311*scale} ${4.32117*scale}C${17.3297*scale} ${3.01467*scale} ${16.1303*scale} ${1.94151*scale} ${14.7319*scale} ${1.19042*scale}C${13.7019*scale} ${0.637155*scale} ${12.5858*scale} ${0.270357*scale} ${11.435*scale} ${0.103491*scale}C${10.7516*scale} ${0.00440265*scale} ${10.179*scale} ${0.561473*scale} ${10.1659*scale} ${1.25187*scale}C${10.1528*scale} ${1.94226*scale} ${10.7059*scale} ${2.50202*scale} ${11.3845*scale} ${2.6295*scale}C${12.1384*scale} ${2.77112*scale} ${12.8686*scale} ${3.02803*scale} ${13.5487*scale} ${3.39333*scale}C${14.5973*scale} ${3.95661*scale} ${15.4968*scale} ${4.76141*scale} ${16.1728*scale} ${5.74121*scale}C${16.8488*scale} ${6.721*scale} ${17.2819*scale} ${7.84764*scale} ${17.4361*scale} ${9.02796*scale}C${17.5362*scale} ${9.79345*scale} ${17.5172*scale} ${10.5673*scale} ${17.3819*scale} ${11.3223*scale}C${17.2602*scale} ${12.002*scale} ${17.5871*scale} ${12.7178*scale} ${18.2372*scale} ${12.9506*scale}V${12.9506*scale}Z`;
  })
function range(n: number): number[] {
    return Array.from({ length: n });
  }
function dotStyle(index: number) {
    const count = dotCount.value;
    const angle = (360 / count) * index;
    const r = (size.value / 2) - Math.max(2, Math.round(size.value / 12));
    const dotSz = Math.max(3, Math.round(size.value / 12));
    const opacity = Math.max(0.12, (index / count) * 0.95);
    
    return {
      width: dotSz + 'px',
      height: dotSz + 'px',
      marginLeft: -(dotSz / 2) + 'px',
      marginTop: -(dotSz / 2) + 'px',
      transform: `rotate(${angle}deg) translateY(-${r}px)`,
      opacity: `${opacity}`
    };
  }
function circleDotStyle(index: number) {
    const count = circleDotCount.value;
    const angle = (360 / count) * index;
    const r = (size.value / 2) - Math.max(2, Math.round(size.value / 12));
    const dotSz = Math.max(4, Math.round(size.value / 12));
    const opacity = Math.max(0.08, (index / count) * 0.95);
    
    return {
      width: dotSz + 'px',
      height: dotSz + 'px',
      marginLeft: -(dotSz / 2) + 'px',
      marginTop: -(dotSz / 2) + 'px',
      transform: `rotate(${angle}deg) translateY(-${r}px)`,
      opacity: `${opacity}`,
      borderRadius: '50%'
    };
  }

</script>

<template>

    <div class="flex items-center justify-center">
      <!-- Spinner Type 1: Arc Spinner -->
      <template v-if="type === 'arc'">
        <div :class="['flex items-center justify-center', (colorClass)]" :style="{ width: size + 'px', height: size + 'px' }">
          <svg :width="size" :height="size" :viewBox="'0 0 ' + size + ' ' + size" xmlns="http://www.w3.org/2000/svg">
            <circle :cx="size/2" :cy="size/2" :r="radius" stroke="rgba(156,163,175,0.25)" :stroke-width="strokeWidth" fill="none" />
            <circle :cx="size/2" :cy="size/2" :r="radius" stroke="currentColor" :stroke-width="strokeWidth" stroke-linecap="round" fill="none" :stroke-dasharray="dashArray" :stroke-dashoffset="dashOffset" />
          </svg>
        </div>
      </template>

      <!-- Spinner Type 2: Dots Spinner -->
      <template v-if="type === 'dots'">
        <div class="dot-container text-brand-500 dark:text-brand-400" :style="{ width: size + 'px', height: size + 'px' }">
          <template v-for="(_, index) in range(dotCount)" :key="index">
            <span class="dot" :style="(dotStyle(index))"></span>
          </template></div>
      </template>

      <!-- Spinner Type 3: Circle Dots Spinner -->
      <template v-if="type === 'circle-dots'">
        <div class="dot-container relative text-brand-500" :style="{ width: size + 'px', height: size + 'px' }">
          <div class="ring-base" :style="{ width: size + 'px', height: size + 'px', '--w': baseWidth + 'px' }" aria-hidden="true"></div>
          <template v-for="(_, index) in range(circleDotCount)" :key="index">
            <span class="dot circle" :style="(circleDotStyle(index))"></span>
          </template></div>
      </template>

      <!-- Spinner Type 4: Button Spinner -->
      <template v-if="type === 'button'">
        <span :class="['animate-spin', (colorClass)]" aria-hidden="true">
          <svg :width="size" :height="size" :viewBox="'0 0 ' + size + ' ' + size" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle opacity="0.5" :cx="size/2" :cy="size/2" :r="size*0.4375" stroke="currentColor" :stroke-width="size*0.125" />
            <mask :id="'spinner-mask-' + uid" fill="white">
              <path :d="buttonSpinnerPath" />
            </mask>
            <path :d="buttonSpinnerPath" stroke="currentColor" :stroke-width="size*0.2" :mask="'url(#spinner-mask-' + uid + ')'" />
          </svg>
        </span>
      </template>
    </div>
  
</template>

<style lang="scss">

    
    
    /* Arc spinner */
    .animate-spin {
      animation: spin 0.8s linear infinite;
    }

    /* Dots spinner */
    .dot-container { 
      position: relative; 
      display: inline-block;
      animation: spin 1s linear infinite;
    }
    
    .dot { 
      position: absolute; 
      left: 50%; 
      top: 50%; 
      transform-origin: center; 
      border-radius: 0; 
      background: currentColor; 
      display: block;
    }

    /* Circle dots spinner */
    .ring-base {
      border-radius: 50%;
      box-sizing: border-box;
      border: calc(var(--w, 4px)) solid rgba(156,163,175,0.18);
    }
    
    .dot.circle { 
      border-radius: 50%;
    }

    @keyframes spin { 
      to { transform: rotate(360deg) } 
    }
  
</style>
