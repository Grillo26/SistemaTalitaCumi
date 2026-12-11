<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const simpleItems = ref([
    'List item one',
    'List item two',
    'List item three',
    'List item four',
  ])
const people = ref([
    {
      name: 'Lindsey Curtis',
      email: 'lindsey@example.com',
      avatar: '/images/user/user-01.jpg',
    },
    {
      name: 'Kaiya George',
      email: 'kaiya@example.com',
      avatar: '/images/user/user-02.jpg',
    },
    {
      name: 'Zain Geidt',
      email: 'zain@example.com',
      avatar: '/images/user/user-03.jpg',
    },
    {
      name: 'Abram Schleifer',
      email: 'abram@example.com',
      avatar: '/images/user/user-04.jpg',
    },
  ])
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Lists" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Unordered List">
          <ul class="list-disc space-y-2 ps-6 text-sm text-gray-700 dark:text-gray-400">
            <template v-for="(item, index) in simpleItems" :key="index">
              <li>{{ item }}</li>
            </template></ul>
        </app-component-card>

        <app-component-card title="Ordered List">
          <ol class="list-decimal space-y-2 ps-6 text-sm text-gray-700 dark:text-gray-400">
            <template v-for="(item, index) in simpleItems" :key="index">
              <li>{{ item }}</li>
            </template></ol>
        </app-component-card>

        <app-component-card title="Horizontal List">
          <ul class="flex flex-wrap gap-4">
            <template v-for="person in people" :key="person.email">
              <li class="flex items-center gap-3 rounded-xl border border-gray-200 p-3 dark:border-gray-800">
                <img class="size-10 rounded-full object-cover" :src="person.avatar" :alt="person.name" />
                <div>
                  <p class="text-sm font-medium text-gray-800 dark:text-white/90">
                    {{ person.name }}
                  </p>
                  <p class="text-xs text-gray-500 dark:text-gray-400">{{ person.email }}</p>
                </div>
              </li>
            </template></ul>
        </app-component-card>

        <app-component-card title="List with Icon">
          <ul class="space-y-3">
            <template v-for="(item, index) in simpleItems" :key="index">
              <li class="flex items-center gap-3 text-sm text-gray-700 dark:text-gray-400">
                <svg class="size-5 shrink-0 text-success-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                  <path fill-rule="evenodd" clip-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16Zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5Z" />
                </svg>
                {{ item }}
              </li>
            </template></ul>
        </app-component-card>

        <app-component-card title="List with Button">
          <ul class="divide-y divide-gray-100 dark:divide-gray-800">
            <template v-for="person in people" :key="person.email">
              <li class="flex items-center justify-between gap-3 py-3">
                <div class="flex items-center gap-3">
                  <img class="size-9 rounded-full object-cover" :src="person.avatar" :alt="person.name" />
                  <div>
                    <p class="text-sm font-medium text-gray-800 dark:text-white/90">{{ person.name }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ person.email }}</p>
                  </div>
                </div>
                <button class="rounded-lg border border-gray-300 px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-700 dark:text-gray-300 dark:hover:bg-white/[0.03]" type="button">
                  Edit
                </button>
              </li>
            </template></ul>
        </app-component-card>

        <app-component-card title="List with Checkbox">
          <ul class="space-y-3">
            <template v-for="(item, index) in simpleItems" :key="index">
              <li class="flex items-center gap-3">
                <input class="size-5 cursor-pointer rounded border-gray-300 accent-brand-500 dark:border-gray-700" type="checkbox" :id="'list-checkbox-' + index" />
                <label class="cursor-pointer text-sm text-gray-700 dark:text-gray-400" :for="'list-checkbox-' + index">
                  {{ item }}
                </label>
              </li>
            </template></ul>
        </app-component-card>

        <app-component-card title="List with Radio">
          <ul class="space-y-3">
            <template v-for="(item, index) in simpleItems" :key="index">
              <li class="flex items-center gap-3">
                <input class="size-5 cursor-pointer border-gray-300 accent-brand-500 dark:border-gray-700" type="radio" :id="'list-radio-' + index" name="list-radio" :checked="index === 0" />
                <label class="cursor-pointer text-sm text-gray-700 dark:text-gray-400" :for="'list-radio-' + index">
                  {{ item }}
                </label>
              </li>
            </template></ul>
        </app-component-card>
      </div>
    </div>
  
</template>
