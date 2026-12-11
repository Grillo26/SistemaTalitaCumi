<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const leftItems = ref([
    {
      title: 'Do I get free updates?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Praesent et nunc ut risus imperdiet lacinia.\n\nLorem ipsum dolor sit amet, consectetur adipiscing elit.',
    },
    {
      title: 'Which license type is suitable for me?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit.',
    },
    {
      title: 'What are the "Seats" mentioned on pricing plans?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Praesent et nunc ut risus imperdiet lacinia.',
    },
  ])
const rightItems = ref([
    {
      title: 'Can I customize TailAdmin to suit my needs?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Praesent et nunc ut risus imperdiet lacinia.\n\nLorem ipsum dolor sit amet, consectetur adipiscing elit.',
    },
    {
      title: 'What does "Unlimited Projects" mean?',
      content:
        'Lorem ipsum dolor sit amet, consectetur adipiscing elit. Donec quis magna ac nibh malesuada consectetur at vitae ipsum. Lorem ipsum dolor sit amet, consectetur adipiscing elit. Nam fermentum, leo et lacinia accumsan, ligula ante hendrerit nisi, eget vulputate ante justo et justo.',
    },
  ])
import AppFaqInfoItem from '@/pages/faqs/components/faq-info-item/FaqInfoItem.vue'
</script>

<template>

    <div class="grid grid-cols-1 gap-x-8 xl:grid-cols-2">
      <div class="space-y-3 sm:space-y-5">
        <template v-for="(item, index) in leftItems" :key="index">
          <app-faq-info-item :title="item.title" :content="item.content" />
          <template v-if="index < leftItems.length - 1">
            <div class="h-px w-full bg-gray-200 dark:bg-gray-800"></div>
          </template>
        </template></div>

      <div class="space-y-3 sm:space-y-5">
        <template v-for="(item, index) in rightItems" :key="index">
          <app-faq-info-item :title="item.title" :content="item.content" />
          <template v-if="index < rightItems.length - 1">
            <div class="h-px w-full bg-gray-200 dark:bg-gray-800"></div>
          </template>
        </template></div>
    </div>
  
</template>
