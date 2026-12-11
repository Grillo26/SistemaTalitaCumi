<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import Swiper from 'swiper';
import { Autoplay, Navigation, Pagination } from 'swiper/modules';
const props = withDefaults(defineProps<{ images?: string[]; showNavigation?: boolean; showPagination?: boolean; autoplay?: boolean; autoplayDelay?: number; className?: string }>(), {images: () => [], showNavigation: false, showPagination: false, autoplay: true, autoplayDelay: 5000, className: ''})
const emit = defineEmits<{}>()
const swiperContainerEl = useTemplateRef<HTMLElement>('swiperContainerEl')
const swiperContainer = { get nativeElement() { return swiperContainerEl.value } } as any
const images = computed(() => props.images)
const showNavigation = computed(() => props.showNavigation)
const showPagination = computed(() => props.showPagination)
const autoplay = computed(() => props.autoplay)
const autoplayDelay = computed(() => props.autoplayDelay)
const className = computed(() => props.className)
const uid = ref(`carousel-${Math.random().toString(36).slice(2, 9)}`)
const swiper = ref<Swiper>()
onMounted(async () => { await nextTick(); 
    if (!swiperContainer.value?.nativeElement) return;

    swiper.value = new Swiper(swiperContainer.value.nativeElement, {
      modules: [Navigation, Pagination, Autoplay],
      loop: true,
      autoplay: autoplay.value
        ? { delay: autoplayDelay.value, disableOnInteraction: false }
        : false,
      navigation: showNavigation.value
        ? {
            prevEl: `[data-carousel-prev="${uid.value}"]`,
            nextEl: `[data-carousel-next="${uid.value}"]`,
          }
        : false,
      pagination: showPagination.value
        ? {
            el: `[data-carousel-pagination="${uid.value}"]`,
            clickable: true,
          }
        : false,
    });
  })
onUnmounted(() => {
    swiper.value?.destroy(true, true);
  })

</script>

<template>

    <div :class="['relative overflow-hidden rounded-lg border border-gray-200 dark:border-gray-800', (className)]">
      <div class="swiper" ref="swiperContainerEl">
        <div class="swiper-wrapper">
          <template v-for="image in images" :key="image">
            <div class="swiper-slide">
              <img class="w-full rounded-lg object-cover" :src="image" alt="Carousel slide" />
            </div>
          </template></div>

        <template v-if="showPagination">
          <div class="swiper-pagination carousel-pagination" :data-carousel-pagination="uid"></div>
        </template>

        <template v-if="showNavigation">
          <button class="carousel-prev absolute start-2 top-1/2 z-10 flex size-10 -translate-y-1/2 items-center justify-center rounded-full border border-gray-200 bg-white/90 text-gray-700 shadow-theme-sm transition-colors hover:bg-white dark:border-gray-700 dark:bg-gray-800/90 dark:text-gray-200 dark:hover:bg-gray-800" type="button" :data-carousel-prev="uid" aria-label="Previous slide">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <path d="M15.25 6L9 12.25L15.25 18.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>
          <button class="carousel-next absolute end-2 top-1/2 z-10 flex size-10 -translate-y-1/2 items-center justify-center rounded-full border border-gray-200 bg-white/90 text-gray-700 shadow-theme-sm transition-colors hover:bg-white dark:border-gray-700 dark:bg-gray-800/90 dark:text-gray-200 dark:hover:bg-gray-800" type="button" :data-carousel-next="uid" aria-label="Next slide">
            <svg class="size-5 rtl:rotate-180" viewBox="0 0 24 24" fill="none" aria-hidden="true">
              <path d="M8.75 19L15 12.75L8.75 6.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </button>
        </template>
      </div>
    </div>
  
</template>

<style lang="scss">

      .carousel-prev.swiper-button-disabled,
      .carousel-next.swiper-button-disabled {
        opacity: 0.35;
        pointer-events: none;
      }
    
</style>
