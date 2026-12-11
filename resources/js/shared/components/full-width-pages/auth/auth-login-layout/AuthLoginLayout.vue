<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface FeatureCard {
  icon: string;
  title: string;
  description: string;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const title = ref('SECURITY AND ACCESS CONTROL SYSTEM')
const imgLogo = ref('/images/logo/auth-logo.svg')
const featureCards = ref<ReadonlyArray<FeatureCard>>([
    {
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3l7 3v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V6l7-3z"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>',
      title: 'Secure Access',
      description: 'Protected authentication',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3 2"/></svg>',
      title: 'Available 24/7',
      description: 'Always online',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 21V5a2 2 0 012-2h8a2 2 0 012 2v16"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 9h2a2 2 0 012 2v10"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 7h2M8 11h2M8 15h2"/></svg>',
      title: 'Multi-company',
      description: 'Centralized management',
    },
    {
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19V5"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 19h16"/><path stroke-linecap="round" stroke-linejoin="round" d="M7 15l4-4 3 2 5-6"/></svg>',
      title: 'Traceability',
      description: 'Complete audit trail',
    },
  ])
const images = ref<string[]>([
    '/images/carousel/carousel-01.png',
    '/images/carousel/carousel-02.png',
    '/images/carousel/carousel-03.png',
    '/images/carousel/carousel-04.png',
  ])
const currentIndex = ref(0)
const loaded = ref<boolean[]>([])
const requestedNext = ref<number | null>(null)
const intervalMs = ref(6000)
const fadeMs = ref(800)
const timer = ref<ReturnType<typeof setInterval>>()
function requestNext(): void {
    const next = (currentIndex.value + 1) % images.value.length;
    requestedNext.value = next;
    if (loaded.value[next]) {
      currentIndex.value = next;
      requestedNext.value = null;
    } else {
      preloadImage(next);
    }
  }
function preloadImage(index: number): void {
    const img = new Image();
    img.src = images.value[index];
    img.onload = () => {
      loaded.value[index] = true;
      if (requestedNext.value === index) {
        currentIndex.value = index;
        requestedNext.value = null;
      }
    };
  }
onMounted(() => {
    loaded.value = images.value.map(() => false);
    preloadImage(currentIndex.value);
    timer.value = setInterval(() => requestNext(), intervalMs.value);
  })
onUnmounted(() => {
    if (timer.value) clearInterval(timer.value);
  })
import AppSpeedLines from '@/shared/components/common/speed-lines/SpeedLines.vue'
import AppGridShape from '@/shared/components/common/grid-shape/GridShape.vue'
import AppThemeToggleTwo from '@/shared/components/common/theme-toggle-two/ThemeToggleTwo.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>
<div class="relative h-dvh overflow-hidden bg-white p-6 lg:p-0 dark:bg-gray-900">
  <div class="auth-inner-wrapper relative flex h-full w-full overflow-hidden dark:bg-gray-900">
    <!-- Animated speed lines: visible on narrow or short viewports -->
    <app-speed-lines class="auth-lmb-bg"></app-speed-lines>

    <!-- Mobile slideshow: hidden in responsive — clean background -->
    <div class="auth-slideshow-mobile fixed inset-0 z-0 hidden lg:hidden">
      <div class="auth-slideshow">
        <div :class="['bg-default bg-brand-950 transition-opacity duration-500 dark:bg-white/5', { 'opacity-0': loaded[currentIndex] }]"></div>
        <template v-for="(img, index) in images" :key="img">
          <img :class="['absolute inset-0 h-full w-full object-cover transition-opacity duration-700', { 'opacity-100': currentIndex === index && loaded[index], 'opacity-0': !(currentIndex === index && loaded[index]) }]" :style="{ transitionDuration: fadeMs + 'ms' }" :src="img" alt="" />
        </template></div>
    </div>

    <slot></slot>

    <div class="auth-desktop-panel relative h-full w-full items-center">
      <div class="relative h-full w-full">
        <!-- slideshow / background -->
        <div class="auth-slideshow">
          <div :class="['bg-default bg-brand-950 transition-opacity duration-500 dark:bg-white/5', { 'opacity-0': loaded[currentIndex] }]"></div>

          <template v-for="(img, index) in images" :key="img">
            <img :class="['absolute inset-0 h-full w-full object-cover transition-opacity duration-700', { 'opacity-100': currentIndex === index && loaded[index], 'opacity-0': !(currentIndex === index && loaded[index]) }]" :style="{ transitionDuration: fadeMs + 'ms' }" :src="img" alt="" />
          </template></div>

        <div :class="['content-login-layout z-10 transition-colors duration-300', (loaded[currentIndex] ? 'bg-brand-500/30' : ''), { 'content-login-layout-background': loaded[currentIndex] }]">
          <app-grid-shape />
          <div class="box-login-layout flex max-w-sm flex-col items-center">
            <Link class="filter-shadow-login mb-4 block" href="/">
              <img class="image-logo" :src="imgLogo" alt="Logo" />
            </Link>

            <div class="h-px w-full bg-gradient-to-r from-transparent via-white/40 to-transparent"></div>

            <p :class="['filter-shadow-login title-login text-center text-gray-400 dark:text-white/60', { 'text-white': loaded[currentIndex] }]">
              {{ title }}
            </p>

            <!-- Feature cards -->
            <div class="mt-5 grid w-full grid-cols-2 gap-3">
              <template v-for="card in featureCards" :key="card.title">
                <div class="rounded-2xl border border-white/20 bg-white/10 p-3.5 backdrop-blur-md">
                  <div class="mb-2 flex items-center gap-2">
                    <div class="flex size-8 shrink-0 items-center justify-center rounded-xl bg-brand-400/20 text-brand-200">
                      <span class="inline-flex size-4 items-center justify-center [&>svg]:size-4" v-html="card.icon" aria-hidden="true"></span>
                    </div>
                    <p class="text-sm font-semibold leading-tight text-white">{{ card.title }}</p>
                  </div>
                  <p class="text-xs leading-snug text-white/60">{{ card.description }}</p>
                </div>
              </template></div>
          </div>
        </div>
      </div>
    </div>

    <div class="fixed bottom-6 end-6 z-50 hidden sm:block">
      <app-theme-toggle-two />
    </div>
  </div>
</div>

</template>

<style lang="scss">

      .auth-slideshow {
        position: absolute;
        inset: 0;
        overflow: hidden;
      }
      .auth-slideshow-mobile {
        position: fixed;
        inset: 0;
        overflow: hidden;
      }
      .auth-slideshow img {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        display: block;
        object-fit: cover;
        object-position: center center;
        background-repeat: no-repeat;
        background-size: cover;
      }
      .auth-slideshow .bg-default {
        position: absolute;
        inset: 0;
      }
      .content-login-layout {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
      }
      .content-login-layout .content-card {
        pointer-events: auto;
      }

      @media (max-width: 1023px) {
        .auth-slideshow img {
          filter: opacity(0.5) contrast(0.5);
        }
      }
    
</style>
