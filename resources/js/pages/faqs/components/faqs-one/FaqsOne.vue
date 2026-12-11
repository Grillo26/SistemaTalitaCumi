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
      title: 'Do I get free updates?',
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
        'We have a 30-day refund policy. If you are not satisfied with the product, you can request a full refund within the first 30 days.',
    },
  ])
const openIndex = ref<number | null>(0)
function toggle(index: number): void {
    openIndex.value = openIndex.value === index ? null : index;
  }
import AppFaqOne from '@/pages/faqs/components/faq-one/FaqOne.vue'
</script>

<template>

    <div class="space-y-4">
      <template v-for="(item, index) in items" :key="index">
        <app-faq-one :title="item.title" :content="item.content" :isOpen="openIndex === index" @toggle="toggle(index)" />
      </template></div>
  
</template>
