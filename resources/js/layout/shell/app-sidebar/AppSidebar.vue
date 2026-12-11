<script setup lang="ts">
import { computed, ref } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'
import { useSidebar } from '@/core/composables/useSidebar'
import { navItems, othersItems, type NavItem } from './sidebarData'

const page = usePage()
const { isExpanded, isHovered, isMobileOpen, setHovered, setMobileOpen } = useSidebar()

const openSubmenu = ref<string | null>(null)

const expanded = computed(() => isExpanded.value || isHovered.value || isMobileOpen.value)
const collapsedDesktop = computed(() => !(isExpanded.value || isHovered.value))

function isActive(path?: string): boolean {
  if (!path) return false
  return page.url.split('?')[0] === path
}

function isItemActive(nav: NavItem, section: string, index: number): boolean {
  if (nav.subItems?.length) {
    return openSubmenu.value === `${section}-${index}` || nav.subItems.some((sub) => isActive(sub.path))
  }
  return isActive(nav.path)
}

function toggleSubmenu(section: string, index: number): void {
  const key = `${section}-${index}`
  openSubmenu.value = openSubmenu.value === key ? null : key
}

function onSidebarMouseEnter(): void {
  if (!isExpanded.value) setHovered(true)
}

function closeMobile(): void {
  setMobileOpen(false)
}
</script>

<template>
  <aside
    class="fixed flex flex-col top-0 px-5 start-0 bg-white dark:bg-gray-900 dark:border-gray-800 text-gray-900 h-screen transition-all duration-300 ease-in-out z-50 border-e border-gray-200 xl:translate-x-0"
    :class="{
      'w-[290px]': expanded,
      'w-[90px]': !expanded,
      'translate-x-0': isMobileOpen,
      'max-xl:-translate-x-full max-xl:rtl:translate-x-full': !isMobileOpen,
    }"
    @mouseenter="onSidebarMouseEnter"
    @mouseleave="setHovered(false)"
  >
    <div
      class="py-8 flex"
      :class="{
        'xl:justify-center': collapsedDesktop,
        'justify-start': !collapsedDesktop,
      }"
    >
      <Link href="/" @click="closeMobile">
        <template v-if="expanded">
          <img class="dark:hidden" src="/images/logo/logo.svg" alt="Logo" width="150" height="40" />
          <img class="hidden dark:block" src="/images/logo/logo-dark.svg" alt="Logo" width="150" height="40" />
        </template>
        <template v-else>
          <img src="/images/logo/logo-icon.svg" alt="Logo" width="32" height="32" />
        </template>
      </Link>
    </div>

    <div class="flex flex-col overflow-y-auto duration-300 ease-linear no-scrollbar">
      <nav class="mb-6">
        <div class="flex flex-col gap-4">
          <div>
            <h2
              class="mb-4 text-xs uppercase flex leading-[20px] text-gray-400"
              :class="{ 'xl:justify-center': collapsedDesktop, 'justify-start': !collapsedDesktop }"
            >
              <template v-if="expanded">Menu</template>
              <template v-else>
                <svg class="size-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path
                    fill-rule="evenodd"
                    clip-rule="evenodd"
                    d="M5.99915 10.2451C6.96564 10.2451 7.74915 11.0286 7.74915 11.9951V12.0051C7.74915 12.9716 6.96564 13.7551 5.99915 13.7551C5.03265 13.7551 4.24915 12.9716 4.24915 12.0051V11.9951C4.24915 11.0286 5.03265 10.2451 5.99915 10.2451ZM17.9991 10.2451C18.9656 10.2451 19.7491 11.0286 19.7491 11.9951V12.0051C19.7491 12.9716 18.9656 13.7551 17.9991 13.7551C17.0326 13.7551 16.2491 12.9716 16.2491 12.0051V11.9951C16.2491 11.0286 17.0326 10.2451 17.9991 10.2451ZM13.7491 11.9951C13.7491 11.0286 12.9656 10.2451 11.9991 10.2451C11.0326 10.2451 10.2491 11.0286 10.2491 11.9951V12.0051C10.2491 12.9716 11.0326 13.7551 11.9991 13.7551C12.9656 13.7551 13.7491 12.9716 13.7491 12.0051V11.9951Z"
                    fill="currentColor"
                  />
                </svg>
              </template>
            </h2>

            <ul class="flex flex-col gap-1">
              <li v-for="(nav, i) in navItems" :key="nav.name">
                <template v-if="nav.subItems">
                  <button
                    type="button"
                    class="menu-item group cursor-pointer"
                    :class="[
                      isItemActive(nav, 'main', i) ? 'menu-item-active' : 'menu-item-inactive',
                      collapsedDesktop ? 'xl:justify-center' : 'xl:justify-start',
                    ]"
                    @click="toggleSubmenu('main', i)"
                  >
                    <span
                      class="menu-item-icon-size"
                      :class="isItemActive(nav, 'main', i) ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                      v-html="nav.icon"
                    />
                    <span v-if="expanded" class="menu-item-text">{{ nav.name }}</span>
                    <span
                      v-if="nav.new && expanded"
                      class="ms-auto absolute end-10 menu-dropdown-badge"
                      :class="isItemActive(nav, 'main', i) ? 'menu-dropdown-badge-active' : 'menu-dropdown-badge-inactive'"
                    >
                      new
                    </span>
                    <svg
                      v-if="expanded"
                      class="ms-auto size-5 transition-transform duration-200"
                      :class="openSubmenu === 'main-' + i ? 'rotate-180 text-brand-500' : ''"
                      viewBox="0 0 20 20"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </button>

                  <div v-show="expanded" class="overflow-hidden transition-all duration-300">
                    <ul v-show="openSubmenu === 'main-' + i" class="mt-2 space-y-1 ms-9">
                      <li v-for="subItem in nav.subItems" :key="subItem.path">
                        <Link
                          :href="subItem.path"
                          :target="subItem.path.startsWith('/layout-') ? '_blank' : '_self'"
                          class="group menu-dropdown-item"
                          :class="isActive(subItem.path) ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'"
                          @click="closeMobile"
                        >
                          {{ subItem.name }}
                          <span class="flex items-center gap-1 ms-auto">
                            <span
                              v-if="subItem.new"
                              class="ms-auto menu-dropdown-badge"
                              :class="isActive(subItem.path) ? 'menu-dropdown-badge-active' : 'menu-dropdown-badge-inactive'"
                            >
                              new
                            </span>
                          </span>
                        </Link>
                      </li>
                    </ul>
                  </div>
                </template>

                <Link
                  v-else-if="nav.path"
                  :href="nav.path"
                  class="group menu-item"
                  :class="[
                    isActive(nav.path) ? 'menu-item-active' : 'menu-item-inactive',
                    collapsedDesktop ? 'xl:justify-center' : 'xl:justify-start',
                  ]"
                  @click="closeMobile"
                >
                  <span
                    class="menu-item-icon-size"
                    :class="isActive(nav.path) ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                    v-html="nav.icon"
                  />
                  <span v-if="expanded" class="menu-item-text">{{ nav.name }}</span>
                </Link>
              </li>
            </ul>
          </div>

          <div>
            <h2
              class="mb-4 text-xs uppercase flex leading-[20px] text-gray-400"
              :class="{ 'xl:justify-center': collapsedDesktop, 'justify-start': !collapsedDesktop }"
            >
              <template v-if="expanded">Others</template>
              <template v-else>
                <svg class="size-6" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                  <path
                    fill-rule="evenodd"
                    clip-rule="evenodd"
                    d="M5.99915 10.2451C6.96564 10.2451 7.74915 11.0286 7.74915 11.9951V12.0051C7.74915 12.9716 6.96564 13.7551 5.99915 13.7551C5.03265 13.7551 4.24915 12.9716 4.24915 12.0051V11.9951C4.24915 11.0286 5.03265 10.2451 5.99915 10.2451ZM17.9991 10.2451C18.9656 10.2451 19.7491 11.0286 19.7491 11.9951V12.0051C19.7491 12.9716 18.9656 13.7551 17.9991 13.7551C17.0326 13.7551 16.2491 12.9716 16.2491 12.0051V11.9951C16.2491 11.0286 17.0326 10.2451 17.9991 10.2451ZM13.7491 11.9951C13.7491 11.0286 12.9656 10.2451 11.9991 10.2451C11.0326 10.2451 10.2491 11.0286 10.2491 11.9951V12.0051C10.2491 12.9716 11.0326 13.7551 11.9991 13.7551C12.9656 13.7551 13.7491 12.9716 13.7491 12.0051V11.9951Z"
                    fill="currentColor"
                  />
                </svg>
              </template>
            </h2>

            <ul class="flex flex-col gap-1">
              <li v-for="(nav, i) in othersItems" :key="nav.name">
                <template v-if="nav.subItems">
                  <button
                    type="button"
                    class="menu-item group cursor-pointer"
                    :class="[
                      isItemActive(nav, 'others', i) ? 'menu-item-active' : 'menu-item-inactive',
                      collapsedDesktop ? 'xl:justify-center' : 'xl:justify-start',
                    ]"
                    @click="toggleSubmenu('others', i)"
                  >
                    <span
                      class="menu-item-icon-size"
                      :class="isItemActive(nav, 'others', i) ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                      v-html="nav.icon"
                    />
                    <span v-if="expanded" class="menu-item-text">{{ nav.name }}</span>
                    <svg
                      v-if="expanded"
                      class="ms-auto size-5 transition-transform duration-200"
                      :class="openSubmenu === 'others-' + i ? 'rotate-180 text-brand-500' : ''"
                      viewBox="0 0 20 20"
                      fill="none"
                      xmlns="http://www.w3.org/2000/svg"
                    >
                      <path d="M4.79175 7.396L10.0001 12.6043L15.2084 7.396" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </button>

                  <div v-show="expanded" class="overflow-hidden transition-all duration-300">
                    <ul v-show="openSubmenu === 'others-' + i" class="mt-2 space-y-1 ms-9">
                      <li v-for="subItem in nav.subItems" :key="subItem.path">
                        <Link
                          :href="subItem.path"
                          class="group menu-dropdown-item"
                          :class="isActive(subItem.path) ? 'menu-dropdown-item-active' : 'menu-dropdown-item-inactive'"
                          @click="closeMobile"
                        >
                          {{ subItem.name }}
                          <span class="flex items-center gap-1 ms-auto">
                            <span
                              v-if="subItem.new"
                              class="ms-auto menu-dropdown-badge"
                              :class="isActive(subItem.path) ? 'menu-dropdown-badge-active' : 'menu-dropdown-badge-inactive'"
                            >
                              new
                            </span>
                          </span>
                        </Link>
                      </li>
                    </ul>
                  </div>
                </template>

                <Link
                  v-else-if="nav.path"
                  :href="nav.path"
                  class="group menu-item"
                  :class="[
                    isActive(nav.path) ? 'menu-item-active' : 'menu-item-inactive',
                    collapsedDesktop ? 'xl:justify-center' : 'xl:justify-start',
                  ]"
                  @click="closeMobile"
                >
                  <span
                    class="menu-item-icon-size"
                    :class="isActive(nav.path) ? 'menu-item-icon-active' : 'menu-item-icon-inactive'"
                    v-html="nav.icon"
                  />
                  <span v-if="expanded" class="menu-item-text">{{ nav.name }}</span>
                </Link>
              </li>
            </ul>
          </div>
        </div>
      </nav>
    </div>
  </aside>
</template>
