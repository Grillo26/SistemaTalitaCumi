<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const items = ref([
    {
      title: 'Do I get free updates?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum orem ipsum dolor sit amet, consectetur adipiscing elit nam fermentum, leo et lacinia accumsan.',
    },
    {
      title: 'Which license type is suitable for me?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum orem ipsum dolor sit amet, consectetur adipiscing elit nam fermentum, leo et lacinia accumsan.',
    },
    {
      title: 'What are the Seats mentioned on pricing plans?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum orem ipsum dolor sit amet, consectetur adipiscing elit nam fermentum, leo et lacinia accumsan.',
    },
    {
      title: 'Can I customize TailAdmin to suit my needs?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum orem ipsum dolor sit amet, consectetur adipiscing elit nam fermentum, leo et lacinia accumsan.',
    },
    {
      title: 'What does Unlimited Projects mean?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum orem ipsum dolor sit amet, consectetur adipiscing elit nam fermentum, leo et lacinia accumsan.',
    },
    {
      title: 'Can I upgrade to a higher plan?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum orem ipsum dolor sit amet, consectetur adipiscing elit nam fermentum, leo et lacinia accumsan.',
    },
    {
      title: 'Are there dark and light mode options?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum orem ipsum dolor sit amet, consectetur adipiscing elit nam fermentum, leo et lacinia accumsan.',
    },
  ])
const openFirst = ref<number | null>(0)
const openSecond = ref<number | null>(0)
function toggleFirst(index: number): void {
    openFirst.value = openFirst.value === index ? null : index;
  }
function toggleSecond(index: number): void {
    openSecond.value = openSecond.value === index ? null : index;
  }
import AppFaqTwo from '@/pages/faqs/components/faq-two/FaqTwo.vue'
</script>

<template>

    <div class="grid grid-cols-1 gap-x-8 gap-y-5 xl:grid-cols-2">
      <div class="space-y-3">
        <template v-for="(item, index) in items.slice(0, 3)" :key="index">
          <app-faq-two :title="item.title" :content="item.content" :isOpen="openFirst === index" @toggle="toggleFirst(index)" />
        </template></div>

      <div class="space-y-3">
        <template v-for="(item, index) in items.slice(3, 7)" :key="index">
          <app-faq-two :title="item.title" :content="item.content" :isOpen="openSecond === index" @toggle="toggleSecond(index)" />
        </template></div>
    </div>
  
</template>
