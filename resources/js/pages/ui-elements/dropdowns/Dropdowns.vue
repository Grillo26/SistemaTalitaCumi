<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const accountOpen = ref(false)
const dividerOpen = ref(false)
const iconOpen = ref(false)
const iconDividerOpen = ref(false)
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppDropdown from '@/shared/components/ui/dropdown/Dropdown.vue'
import AppDropdownItem from '@/shared/components/ui/dropdown/dropdown-item/DropdownItem.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Dropdowns" />

      <div class="grid grid-cols-1 gap-5 xl:grid-cols-2 xl:gap-6">
        <app-component-card title="Account Menu">
          <div class="relative inline-block">
            <button class="dropdown-toggle flex items-center gap-3 rounded-lg border border-gray-200 bg-white px-3 py-2 hover:bg-gray-50 dark:border-gray-800 dark:bg-gray-900 dark:hover:bg-white/[0.03]" type="button" @click="accountOpen = !accountOpen">
              <img class="size-9 rounded-full object-cover" src="/images/user/user-01.jpg" alt="User" />
              <span class="text-start">
                <span class="block text-sm font-medium text-gray-800 dark:text-white/90">Lindsey Curtis</span>
                <span class="block text-xs text-gray-500 dark:text-gray-400">lindsey@example.com</span>
              </span>
            </button>

            <app-dropdown :isOpen="accountOpen" className="w-56 p-2" @close="accountOpen = false">
              <app-dropdown-item @click="accountOpen = false">Edit profile</app-dropdown-item>
              <app-dropdown-item @click="accountOpen = false">Account settings</app-dropdown-item>
              <app-dropdown-item @click="accountOpen = false">Support</app-dropdown-item>
              <div class="my-1 h-px bg-gray-100 dark:bg-gray-800"></div>
              <app-dropdown-item variant="destructive" @click="accountOpen = false">
                Sign out
              </app-dropdown-item>
            </app-dropdown>
          </div>
        </app-component-card>

        <app-component-card title="Dropdown with Divider">
          <div class="relative inline-block">
            <button class="dropdown-toggle rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-medium text-white hover:bg-brand-600" type="button" @click="dividerOpen = !dividerOpen">
              Dropdown
            </button>

            <app-dropdown :isOpen="dividerOpen" className="w-56 p-2" @close="dividerOpen = false">
              <app-dropdown-item @click="dividerOpen = false">Edit</app-dropdown-item>
              <app-dropdown-item @click="dividerOpen = false">Duplicate</app-dropdown-item>
              <div class="my-1 h-px bg-gray-100 dark:bg-gray-800"></div>
              <app-dropdown-item variant="destructive" @click="dividerOpen = false">
                Delete
              </app-dropdown-item>
            </app-dropdown>
          </div>
        </app-component-card>

        <app-component-card title="Dropdown with Icon">
          <div class="relative inline-block">
            <button class="dropdown-toggle flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2.5 text-sm font-medium text-gray-700 hover:bg-gray-50 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700" type="button" @click="iconOpen = !iconOpen">
              Options
              <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                <path d="M5 7.5L10 12.5L15 7.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </button>

            <app-dropdown :isOpen="iconOpen" className="w-56 p-2" @close="iconOpen = false">
              <app-dropdown-item @click="iconOpen = false">
                <span class="inline-flex items-center gap-2">
                  <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M4 10h12M10 4v12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  </svg>
                  Edit
                </span>
              </app-dropdown-item>
              <app-dropdown-item @click="iconOpen = false">
                <span class="inline-flex items-center gap-2">
                  <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M4 5h12v10H4V5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M4 8h12" stroke="currentColor" stroke-width="1.5" />
                  </svg>
                  Duplicate
                </span>
              </app-dropdown-item>
              <app-dropdown-item @click="iconOpen = false">
                <span class="inline-flex items-center gap-2">
                  <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M10 4v8M6 8l4 4 4-4M4 16h12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                  Download
                </span>
              </app-dropdown-item>
            </app-dropdown>
          </div>
        </app-component-card>

        <app-component-card title="Dropdown with Icon and Divider">
          <div class="relative inline-block">
            <button class="dropdown-toggle rounded-lg bg-gray-800 px-4 py-2.5 text-sm font-medium text-white hover:bg-gray-700 dark:bg-white/10 dark:hover:bg-white/15" type="button" @click="iconDividerOpen = !iconDividerOpen">
              Actions
            </button>

            <app-dropdown :isOpen="iconDividerOpen" className="w-56 p-2" @close="iconDividerOpen = false">
              <app-dropdown-item @click="iconDividerOpen = false">
                <span class="inline-flex items-center gap-2">
                  <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M4 10h12M10 4v12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                  </svg>
                  Add item
                </span>
              </app-dropdown-item>
              <app-dropdown-item @click="iconDividerOpen = false">
                <span class="inline-flex items-center gap-2">
                  <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M4 5h12v10H4V5Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                    <path d="M4 8h12" stroke="currentColor" stroke-width="1.5" />
                  </svg>
                  Duplicate
                </span>
              </app-dropdown-item>
              <div class="my-1 h-px bg-gray-100 dark:bg-gray-800"></div>
              <app-dropdown-item variant="destructive" @click="iconDividerOpen = false">
                <span class="inline-flex items-center gap-2">
                  <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                    <path d="M5 6h10M8 6V4h4v2M7 6l.5 10h5L13 6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                  Delete
                </span>
              </app-dropdown-item>
            </app-dropdown>
          </div>
        </app-component-card>
      </div>
    </div>
  
</template>
