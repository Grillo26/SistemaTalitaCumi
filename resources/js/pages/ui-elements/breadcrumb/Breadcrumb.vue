<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import { Link } from '@inertiajs/vue3'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Breadcrumb" />

      <div class="space-y-5 sm:space-y-6">
        <app-component-card title="Default Breadcrumb">
          <div class="space-y-5">
            <nav>
              <ol class="flex flex-wrap items-center gap-1.5">
                <li>
                  <Link class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    Home
                  </Link>
                </li>
                <li class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-white/90">
                  <span>/</span><span>UI Kits</span>
                </li>
              </ol>
            </nav>

            <nav>
              <ol class="flex flex-wrap items-center gap-1.5">
                <li>
                  <Link class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    Home
                  </Link>
                </li>
                <li>
                  <Link class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    <span>/</span><span>UI Kits</span>
                  </Link>
                </li>
                <li class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-white/90">
                  <span class="text-gray-500 dark:text-gray-400">/</span><span>Avatar</span>
                </li>
              </ol>
            </nav>
          </div>
        </app-component-card>

        <app-component-card title="Breadcrumb With Icon">
          <div class="space-y-5">
            <nav>
              <ol class="flex flex-wrap items-center gap-1.5">
                <li>
                  <Link class="flex items-center gap-1 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    <svg class="size-4 fill-current" viewBox="0 0 16 16" aria-hidden="true">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M7.48994 3.61404C7.79216 3.38738 8.20771 3.38738 8.50993 3.61404L12.3433 6.48904C12.5573 6.64957 12.6833 6.9015 12.6833 7.16904V11.8333C12.6833 12.3028 12.3027 12.6833 11.8333 12.6833H8.64993V10.8333C8.64993 10.4744 8.35892 10.1833 7.99993 10.1833C7.64095 10.1833 7.34993 10.4744 7.34993 10.8333V12.6833H4.1666C3.69716 12.6833 3.3166 12.3028 3.3166 11.8333V7.16904C3.3166 6.9015 3.44257 6.64957 3.6566 6.48904L7.48994 3.61404ZM7.99478 13.9833H4.1666C2.97919 13.9833 2.0166 13.0207 2.0166 11.8333V7.16904C2.0166 6.49231 2.33522 5.85508 2.8766 5.44904L6.70994 2.57404C7.47438 2.00071 8.52549 2.00071 9.28993 2.57404L13.1233 5.44904C13.6647 5.85508 13.9833 6.49232 13.9833 7.16904V11.8333C13.9833 13.0207 13.0207 13.9833 11.8333 13.9833H8.00509C8.00337 13.9833 8.00166 13.9833 7.99993 13.9833C7.99821 13.9833 7.9965 13.9833 7.99478 13.9833Z" />
                    </svg>
                    Home
                  </Link>
                </li>
                <li class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-white/90">
                  <span>/</span><span>UI Kits</span>
                </li>
              </ol>
            </nav>

            <nav>
              <ol class="flex flex-wrap items-center gap-1.5">
                <li>
                  <Link class="flex items-center gap-1 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    <svg class="size-4 fill-current" viewBox="0 0 16 16" aria-hidden="true">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M7.48994 3.61404C7.79216 3.38738 8.20771 3.38738 8.50993 3.61404L12.3433 6.48904C12.5573 6.64957 12.6833 6.9015 12.6833 7.16904V11.8333C12.6833 12.3028 12.3027 12.6833 11.8333 12.6833H8.64993V10.8333C8.64993 10.4744 8.35892 10.1833 7.99993 10.1833C7.64095 10.1833 7.34993 10.4744 7.34993 10.8333V12.6833H4.1666C3.69716 12.6833 3.3166 12.3028 3.3166 11.8333V7.16904C3.3166 6.9015 3.44257 6.64957 3.6566 6.48904L7.48994 3.61404ZM7.99478 13.9833H4.1666C2.97919 13.9833 2.0166 13.0207 2.0166 11.8333V7.16904C2.0166 6.49231 2.33522 5.85508 2.8766 5.44904L6.70994 2.57404C7.47438 2.00071 8.52549 2.00071 9.28993 2.57404L13.1233 5.44904C13.6647 5.85508 13.9833 6.49232 13.9833 7.16904V11.8333C13.9833 13.0207 13.0207 13.9833 11.8333 13.9833H8.00509C8.00337 13.9833 8.00166 13.9833 7.99993 13.9833C7.99821 13.9833 7.9965 13.9833 7.99478 13.9833Z" />
                    </svg>
                    Home
                  </Link>
                </li>
                <li>
                  <Link class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    <span>/</span><span>UI Kits</span>
                  </Link>
                </li>
                <li class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-white/90">
                  <span class="text-gray-500 dark:text-gray-400">/</span><span>Avatar</span>
                </li>
              </ol>
            </nav>
          </div>
        </app-component-card>

        <app-component-card title="Divider Breadcrumb">
          <div class="space-y-5">
            <nav>
              <ol class="flex flex-wrap items-center gap-1.5">
                <li>
                  <Link class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    Home
                  </Link>
                </li>
                <li class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-white/90">
                  <svg class="size-4 stroke-current text-gray-500 dark:text-gray-400" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M5.83333 12.6665L10 8.49984L5.83333 4.33317" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                  <span>UI Kits</span>
                </li>
              </ol>
            </nav>

            <nav>
              <ol class="flex flex-wrap items-center gap-1.5">
                <li>
                  <Link class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    Home
                  </Link>
                </li>
                <li>
                  <Link class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    <svg class="size-4 stroke-current" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                      <path d="M5.83333 12.6665L10 8.49984L5.83333 4.33317" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span>UI Kits</span>
                  </Link>
                </li>
                <li class="flex items-center gap-1.5 text-sm text-gray-800 dark:text-white/90">
                  <svg class="size-4 stroke-current text-gray-500 dark:text-gray-400" viewBox="0 0 16 16" fill="none" aria-hidden="true">
                    <path d="M5.83333 12.6665L10 8.49984L5.83333 4.33317" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                  <span>Button</span>
                </li>
              </ol>
            </nav>
          </div>
        </app-component-card>

        <app-component-card title="Dotted Divider Breadcrumb">
          <div class="space-y-5">
            <nav>
              <ol class="flex flex-wrap items-center gap-2">
                <li>
                  <Link class="flex items-center gap-2 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    Home
                  </Link>
                </li>
                <li class="flex items-center gap-2 text-sm text-gray-800 dark:text-white/90">
                  <span class="block size-1 rounded-full bg-gray-400"></span>
                  <span>UI Kits</span>
                </li>
              </ol>
            </nav>

            <nav>
              <ol class="flex flex-wrap items-center gap-2">
                <li>
                  <Link class="flex items-center gap-2 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    Home
                  </Link>
                </li>
                <li>
                  <Link class="flex items-center gap-2 text-sm text-gray-500 hover:text-brand-500 dark:text-gray-400 dark:hover:text-brand-400" href="/">
                    <span class="block size-1 rounded-full bg-gray-400"></span>
                    <span>UI Kits</span>
                  </Link>
                </li>
                <li class="flex items-center gap-2 text-sm text-gray-800 dark:text-white/90">
                  <span class="block size-1 rounded-full bg-gray-400"></span>
                  <span>Button</span>
                </li>
              </ol>
            </nav>
          </div>
        </app-component-card>
      </div>
    </div>
  
</template>
