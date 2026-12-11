<script setup lang="ts">
import { setDirection } from '@/core/composables/useDirection'
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface Language {
  id: string;
  name: string;
  shortName: string;
  flag: string;
  badge?: string;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const page = usePage()
const user = computed(() => (page.props.auth as any)?.user ?? null)
const elementRef = { get nativeElement() { return __rootEl.value } } as any
const cdr = { detectChanges: () => {}, markForCheck: () => {} } as any
const __rootEl = useTemplateRef<HTMLElement>('__root')
const dropdownId = ref('user-dropdown')
const isOpen = ref(false)
const subDropdownOpen = ref(false)
const currentLocale = ref('en')
const languages = ref<Language[]>([
    {
      id: 'en',
      name: 'English',
      shortName: 'English',
      flag: 'flag-us.svg',
    },
    {
      id: 'ar',
      name: 'Arabic (Saudi)',
      shortName: 'Arabic',
      flag: 'flag-sa.svg',
      badge: 'RTL',
    },
    {
      id: 'es',
      name: 'Español',
      shortName: 'Español',
      flag: 'flag-es.svg',
    },
    {
      id: 'de',
      name: 'Deutsch',
      shortName: 'Deutsch',
      flag: 'flag-de.svg',
    },
  ])
const currentLang = computed(() => {
    return languages.value.find((l) => l.id === currentLocale.value) || languages.value[0];
  })
const subCloseTimer = ref<ReturnType<typeof setTimeout>>()
function toggleDropdown(event?: Event): void {
    event?.stopPropagation();
    isOpen.value = !isOpen.value;
  }
function closeDropdown(): void {
    isOpen.value = false;
  }
function toggleSubDropdown(event: Event): void {
    event.stopPropagation();
    clearSubCloseTimer();
    subDropdownOpen.value = !subDropdownOpen.value;
  }
function openSubDropdown(): void {
    clearSubCloseTimer();
    subDropdownOpen.value = true;
  }
function closeSubDropdown(): void {
    clearSubCloseTimer();
    if (subDropdownOpen.value) {
      subDropdownOpen.value = false;
      cdr.detectChanges();
    }
  }
function scheduleCloseSubDropdown(): void {
    clearSubCloseTimer();
    subCloseTimer.value = setTimeout(() => {
      subDropdownOpen.value = false;
      cdr.detectChanges();
    }, 120);
  }
function clearSubCloseTimer(): void {
    if (subCloseTimer.value) {
      clearTimeout(subCloseTimer.value);
      subCloseTimer.value = undefined;
    }
  }
function selectLanguage(id: string, event?: Event): void {
    event?.stopPropagation();
    currentLocale.value = id;
    const dir = id === 'ar' ? 'rtl' : 'ltr';
    setDirection(dir as 'ltr' | 'rtl');
    closeDropdown();
  }
function onDocumentClick(event: MouseEvent): void {
    if (isOpen.value && !elementRef.nativeElement.contains(event.target)) {
      closeDropdown();
    }
  }
onMounted(() => {
    const savedDir = localStorage.getItem('dir');
    const isRtl = savedDir === 'rtl' || document.documentElement.getAttribute('dir') === 'rtl';
    currentLocale.value = isRtl ? 'ar' : 'en';
    document.documentElement.setAttribute('dir', isRtl ? 'rtl' : 'ltr');

  })
onUnmounted(() => {
    clearSubCloseTimer();
  })
onMounted(() => document.addEventListener('click', onDocumentClick as any))
onUnmounted(() => document.removeEventListener('click', onDocumentClick as any))
import AppButton from '@/shared/components/ui/button/Button.vue'
import { Link, usePage } from '@inertiajs/vue3'
</script>

<template>
<div class="relative" ref="__root">
  <!-- User Button -->
  <AppButton class="dropdown-toggle flex items-center text-gray-700 dark:text-gray-400" variant="unstyled" type="button" @click="toggleDropdown($event)" tag="button">
    <span class="me-3 size-11 overflow-hidden rounded-lg shrink-0">
      <img class="size-full object-cover rounded-lg" src="/images/user/owner.png" alt="User" width="44" height="44" />
    </span>

    <span class="me-1 block max-w-[180px] truncate text-sm font-medium">{{ user?.name || 'Usuario' }}</span>

    <!-- Chevron Icon -->
    <svg :class="['size-5 text-gray-500 duration-200 dark:text-gray-400', (isOpen ? 'rotate-180' : 'rotate-0')]" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
    </svg>
  </AppButton>

  <!-- Dropdown Start -->
  <template v-if="isOpen">
    <div class="absolute end-0 mt-3 z-50 flex w-65 flex-col gap-1 rounded-2xl border border-gray-200 bg-white p-3 shadow-theme-lg outline-none dark:border-gray-800 dark:bg-[#1E2635]" @mouseleave="scheduleCloseSubDropdown()">
      <!-- User Info -->
      <div class="px-3 py-2">
        <span class="block text-sm font-medium text-gray-700 dark:text-gray-400">
          {{ user?.name || 'Usuario' }}
        </span>
        <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">
          {{ user?.email || '' }}
        </span>
      </div>

      <!-- Separator -->
      <div class="-mx-3 my-1.5 h-px bg-gray-100 dark:bg-gray-700"></div>

      <!-- Edit Profile -->
      <Link class="group/dropdown-menu-item relative flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-700 outline-hidden transition-colors duration-200 select-none hover:bg-gray-100 hover:text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-gray-300" href="/profile" @mouseenter="closeSubDropdown()" @click="closeDropdown()">
        <svg class="size-6 shrink-0 text-gray-500 group-hover/dropdown-menu-item:text-gray-700 dark:text-gray-400 dark:group-hover/dropdown-menu-item:text-gray-300" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M17.775 19.107v-.261a4.5 4.5 0 00-4.5-4.5h-2.55a4.5 4.5 0 00-4.5 4.5v.261M21.25 12a9.25 9.25 0 11-18.5 0 9.25 9.25 0 0118.5 0zm-6.483-2.732a2.768 2.768 0 11-5.536 0 2.768 2.768 0 015.536 0z" />
        </svg>
        Edit profile
      </Link>

      <!-- Account Settings -->
      <Link class="group/dropdown-menu-item relative flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-700 outline-hidden transition-colors duration-200 select-none hover:bg-gray-100 hover:text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-gray-300" href="/profile" @mouseenter="closeSubDropdown()" @click="closeDropdown()">
        <svg class="size-6 shrink-0 text-gray-500 group-hover/dropdown-menu-item:text-gray-700 dark:text-gray-400 dark:group-hover/dropdown-menu-item:text-gray-300" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M6.775 5.52a1.484 1.484 0 00-2.028.542L3.231 8.688c-.41.71-.166 1.617.543 2.027.99.571.99 1.999 0 2.57a1.484 1.484 0 00-.543 2.027l1.516 2.626c.41.71 1.318.953 2.028.543A1.484 1.484 0 019 19.766c0 .82.664 1.484 1.484 1.484h3.032c.82 0 1.484-.664 1.484-1.484a1.484 1.484 0 012.225-1.285c.71.41 1.617.167 2.027-.543l1.516-2.626c.41-.71.167-1.617-.543-2.027a1.484 1.484 0 010-2.57c.71-.41.953-1.317.543-2.027l-1.516-2.626a1.484 1.484 0 00-2.027-.543 1.483 1.483 0 01-2.225-1.285c0-.82-.664-1.484-1.484-1.484h-3.032c-.82 0-1.484.664-1.484 1.484a1.484 1.484 0 01-2.226 1.285z" />
          <path d="M15.085 12a3.085 3.085 0 11-6.17 0 3.085 3.085 0 016.17 0z" />
        </svg>
        Account settings
      </Link>

      <!-- Support -->
      <Link class="group/dropdown-menu-item relative flex cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-700 outline-hidden transition-colors duration-200 select-none hover:bg-gray-100 hover:text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-gray-300" href="/profile" @mouseenter="closeSubDropdown()" @click="closeDropdown()">
        <svg class="size-6 shrink-0 text-gray-500 group-hover/dropdown-menu-item:text-gray-700 dark:text-gray-400 dark:group-hover/dropdown-menu-item:text-gray-300" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
          <path d="M12 8.67h0" stroke-width="1.8" />
          <path d="M12 11.215v4.224M21.25 12a9.25 9.25 0 11-18.5 0 9.25 9.25 0 0118.5 0z" stroke-width="1.5" />
        </svg>
        Support
      </Link>

      <!-- Language Submenu Item -->
      <div class="relative" @mouseenter="openSubDropdown()" @mouseleave="scheduleCloseSubDropdown()">
        <AppButton :class="['group/dropdown-menu-sub-trigger relative flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-700 outline-hidden transition-colors duration-200 select-none hover:bg-gray-100 hover:text-gray-700 focus:bg-gray-100 focus:text-gray-700 dark:text-gray-300 dark:hover:bg-white/5 dark:hover:text-gray-300', ({
            'bg-gray-100 text-gray-700 dark:bg-white/5 dark:text-gray-300': subDropdownOpen
          })]" variant="unstyled" type="button" :aria-haspopup="'menu'" :aria-expanded="subDropdownOpen" @click="toggleSubDropdown($event)" tag="button">
          <svg class="size-6 shrink-0 text-gray-500 group-hover/dropdown-menu-sub-trigger:text-gray-700 dark:text-gray-400 dark:group-hover/dropdown-menu-sub-trigger:text-gray-300" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12.001 2.75a9.25 9.25 0 019.25 9.25A9.25 9.25 0 0112 21.25m0-18.5A9.25 9.25 0 002.751 12a9.25 9.25 0 009.25 9.25m0-18.5c2.209 0 4 4.141 4 9.25 0 5.107-1.791 9.25-4 9.25m0-18.5c-2.209 0-3.999 4.141-3.999 9.25 0 5.107 1.79 9.25 3.999 9.25M3.246 9h17.508M3.246 15h17.508" />
          </svg>

          <span>Language</span>

          <span class="ms-auto me-1 inline-flex h-auto items-center gap-1.5 rounded-lg border border-gray-200 bg-gray-50 px-2 py-1 text-xs font-medium text-gray-700 dark:border-gray-800 dark:bg-white/3 dark:text-gray-300">
            <span>{{ currentLang.shortName }}</span>
            <img class="size-3.5 shrink-0 overflow-hidden rounded-full object-cover" :src="'/images/icons/' + currentLang.flag" :alt="currentLang.shortName" />
          </span>

        </AppButton>

        <!-- Submenu Flyout -->
        <template v-if="subDropdownOpen">
          <div class="absolute top-11 start-[-8px] z-50 flex w-56 flex-col gap-1 rounded-2xl border border-gray-200 bg-white p-2 shadow-theme-lg md:top-0 md:end-[calc(100%+14px)] md:start-auto dark:border-gray-800 dark:bg-[#1E2635]">
            <template v-for="language in languages" :key="language.id">
              <AppButton :class="['relative flex cursor-pointer items-center justify-between gap-2 rounded-lg px-3 py-2.5 text-start text-sm font-medium transition-colors duration-200 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-white/5 dark:hover:text-gray-300', (
                  currentLocale === language.id
                    ? 'bg-brand-50 text-brand-600 dark:bg-brand-500/15 dark:text-brand-400'
                    : 'text-gray-700 dark:text-gray-300'
                )]" variant="unstyled" type="button" @click="selectLanguage(language.id, $event)" tag="button">
                <span class="flex items-center gap-2">
                  <span :class="['size-1.5 shrink-0 rounded-full transition-opacity', (
                      currentLocale === language.id
                        ? 'bg-brand-500 opacity-100 dark:bg-brand-400'
                        : 'opacity-0'
                    )]"></span>
                  <img class="size-5 shrink-0 overflow-hidden rounded-full object-cover" :src="'/images/icons/' + language.flag" :alt="language.name" />
                  <span class="truncate">{{ language.name }}</span>
                </span>

                <template v-if="language.badge">
                  <span class="rounded bg-warning-50 px-1.5 py-0.5 text-xs font-semibold text-warning-600 dark:bg-warning-500/15 dark:text-warning-400">
                    {{ language.badge }}
                  </span>
                </template>
              </AppButton>
            </template>
          </div>
        </template>
      </div>

      <!-- Separator -->
      <div class="-mx-3 my-1.5 h-px bg-gray-100 dark:bg-gray-700"></div>

      <!-- Sign Out -->
      <Link class="group/dropdown-menu-item relative flex w-full cursor-pointer items-center gap-3 rounded-lg px-3 py-2.5 text-start text-sm font-medium text-red-500 outline-hidden transition-colors duration-200 select-none hover:bg-red-50 hover:text-red-600 focus:bg-red-50 focus:text-red-600 dark:text-red-400 dark:hover:bg-red-500/10 dark:hover:text-red-400" href="/logout" method="post" as="button" @mouseenter="closeSubDropdown()" @click="closeDropdown()">
        <svg class="size-5 shrink-0 text-red-500 pointer-events-none dark:text-red-400" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M4 12h7.75M8 8l-3.998 4 3.997 4M9.75 4.996V4.25a1.5 1.5 0 011.5-1.5h6a1.5 1.5 0 011.5 1.5v15.5a1.5 1.5 0 01-1.5 1.5h-6a1.5 1.5 0 01-1.5-1.5V19" />
        </svg>
        Cerrar sesión
      </Link>
    </div>
  </template>
</div>
</template>
