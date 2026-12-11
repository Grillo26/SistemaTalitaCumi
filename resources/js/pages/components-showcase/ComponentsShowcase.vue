<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
import { TaskFilterButton } from '../../shared/models/task-filter.model';
type ConfirmModalType = 'danger' | 'warning' | 'info'
type StatsCard = any
type ViewMode = 'grid' | 'list'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const toast = useToast()
const confirmOpen = ref(false)
const confirmType = ref<ConfirmModalType>('info')
const confirmTitle = ref('Confirm action')
const confirmMessage = ref('Are you sure you want to continue?')
const confirmInfoNote = ref('')
const confirmTypeToConfirm = ref('')
const drawerOpen = ref(false)
const spinnerTypes = ref<Array<'arc' | 'dots' | 'circle-dots' | 'button'>>([
    'arc',
    'dots',
    'circle-dots',
    'button',
  ])
const statsCards = ref<StatsCard[]>([
    {
      key: 'total',
      label: 'Total users',
      value: 1240,
      caption: 'All registered users',
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 00-4-4H7a4 4 0 00-4 4v1"/><circle cx="9.5" cy="7" r="3.5"/><path stroke-linecap="round" stroke-linejoin="round" d="M17 11a3 3 0 100-6M21 19v-1a4 4 0 00-3-3.87"/></svg>',
      iconColor: 'text-brand-500',
    },
    {
      key: 'active',
      label: 'Active',
      value: 986,
      caption: 'Currently active',
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>',
      iconColor: 'text-success-500',
    },
    {
      key: 'inactive',
      label: 'Inactive',
      value: 254,
      caption: 'Pending activation',
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M8 12h8"/></svg>',
      iconColor: 'text-warning-500',
    },
    {
      key: 'alerts',
      label: 'Alerts',
      value: 7,
      displayValue: '7',
      caption: 'Require attention',
      icon: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3h.008M10.29 3.86l-7.4 12.82A1.5 1.5 0 004.19 19h15.62a1.5 1.5 0 001.3-2.32l-7.4-12.82a1.5 1.5 0 00-2.6 0z"/></svg>',
      iconColor: 'text-error-500',
    },
  ])
const tabs = ref<TaskFilterButton[]>([
    { key: 'all', label: 'All', count: 24 },
    { key: 'active', label: 'Active', count: 18 },
    { key: 'pending', label: 'Pending', count: 4 },
    { key: 'archived', label: 'Archived', count: 2 },
  ])
const activeTab = ref('all')
const filterButtons = ref<TaskFilterButton[]>([
    { key: 'all', label: 'All', count: 24 },
    { key: 'active', label: 'Active', count: 18 },
    { key: 'pending', label: 'Pending', count: 4 },
    { key: 'archived', label: 'Archived', count: 2 },
  ])
const selectedFilter = ref('all')
const viewMode = ref<ViewMode>('grid')
const targetDate = ref(new Date(
    Date.now() + 7 * 24 * 60 * 60 * 1000 + 3 * 60 * 60 * 1000,
  ))
const isCompact = ref(false)
const popoverBtn = ref<HTMLElement | null>(null)
const currentPage = ref(1)
const pages = ref([1, 2, 3, 4, 5, 6, 7, 8])
const popoverOpen = ref(false)
const loading = ref(false)
function showToast(variant: 'success' | 'info' | 'warning' | 'error'): void {
    const copy = {
      success: ['Saved', 'The record was saved successfully.'],
      info: ['Information', 'This is an informational toast.'],
      warning: ['Attention', 'Please review this warning.'],
      error: ['Something went wrong', 'The operation could not be completed.'],
    } as const;

    const [title, message] = copy[variant];
    toast.show(variant, title, message, 4000);
  }
function openConfirm(type: ConfirmModalType): void {
    confirmType.value = type;
    confirmOpen.value = true;

    if (type === 'danger') {
      confirmTitle.value = 'Delete item';
      confirmMessage.value = 'This action is permanent and irreversible.';
      confirmInfoNote.value = 'All related data will be removed.';
      confirmTypeToConfirm.value = 'delete';
    } else if (type === 'warning') {
      confirmTitle.value = 'Discard changes';
      confirmMessage.value = 'Unsaved changes will be lost.';
      confirmInfoNote.value = '';
      confirmTypeToConfirm.value = '';
    } else {
      confirmTitle.value = 'Publish changes';
      confirmMessage.value = 'The changes will be visible to all users.';
      confirmInfoNote.value = '';
      confirmTypeToConfirm.value = '';
    }
  }
function onConfirm(): void {
    confirmOpen.value = false;
    toast.success('Confirmed', 'The action was confirmed.');
  }
function onCancel(): void {
    confirmOpen.value = false;
  }
function showLoadingPage(): void {
    loading.value = true;
    setTimeout(() => (loading.value = false), 2500);
  }
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppComponentCard from '@/shared/components/common/component-card/ComponentCard.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppConfirmModal from '@/shared/components/ui/confirm-modal/ConfirmModal.vue'
import AppDrawer from '@/shared/components/ui/drawer/Drawer.vue'
import AppSpinner from '@/shared/components/ui/spinner/Spinner.vue'
import AppSpinnerFour from '@/shared/components/ui/spinner/SpinnerFour.vue'
import AppSkeletonTable from '@/shared/components/common/skeleton-table/SkeletonTable.vue'
import AppStatsCard from '@/shared/components/common/stats-card/StatsCard.vue'
import AppCountTabs from '@/shared/components/ui/count-tabs/CountTabs.vue'
import AppTaskFilter from '@/shared/components/ui/task-filter/TaskFilter.vue'
import AppViewToggle from '@/shared/components/ui/view-toggle/ViewToggle.vue'
import AppCountdownTimer from '@/shared/components/common/countdown-timer/CountdownTimer.vue'
import AppChartTab from '@/shared/components/common/chart-tab/ChartTab.vue'
import AppPopover from '@/shared/components/ui/popover/Popover.vue'
import AppSpeedLines from '@/shared/components/common/speed-lines/SpeedLines.vue'
import AppLoadingPage from '@/shared/components/common/loading-page/LoadingPage.vue'
import { Link } from '@inertiajs/vue3'
import { useToast } from '@/core/composables/useToast'
</script>

<template>
<div>
  <app-page-breadcrumb pageTitle="Components" />

  <div class="space-y-6">
    <!-- Toasts -->
    <app-component-card title="Toast notifications" desc="Global toasts created programmatically with ToastService.">
      <div class="flex flex-wrap gap-3">
        <app-button variant="primary" size="sm" @btnClick="showToast('success')">
          Success toast
        </app-button>
        <app-button variant="outline" size="sm" @btnClick="showToast('info')">
          Info toast
        </app-button>
        <app-button variant="outline" size="sm" @btnClick="showToast('warning')">
          Warning toast
        </app-button>
        <app-button variant="destructive" size="sm" @btnClick="showToast('error')">
          Error toast
        </app-button>
      </div>
    </app-component-card>

    <!-- Confirm modal + drawer -->
    <div class="grid gap-6 lg:grid-cols-2">
      <app-component-card title="Confirm modal" desc="Danger, warning and info confirmations, with optional text verification.">
        <div class="flex flex-wrap gap-3">
          <app-button variant="destructive" size="sm" @btnClick="openConfirm('danger')">
            Danger
          </app-button>
          <app-button variant="outline" size="sm" @btnClick="openConfirm('warning')">
            Warning
          </app-button>
          <app-button variant="primary" size="sm" @btnClick="openConfirm('info')">
            Info
          </app-button>
        </div>

        <app-confirm-modal :isOpen="confirmOpen" :type="confirmType" :title="confirmTitle" :message="confirmMessage" :infoNote="confirmInfoNote" :typeToConfirm="confirmTypeToConfirm" confirmText="Confirm" cancelText="Cancel" @confirm="onConfirm()" @cancel="onCancel()" />
      </app-component-card>

      <app-component-card title="Drawer" desc="Slide-over panel with overlay, ESC handling and RTL support.">
        <app-button variant="primary" size="sm" @btnClick="drawerOpen = true">
          Open drawer
        </app-button>

        <app-drawer :open="drawerOpen" title="Drawer title" @openChange="drawerOpen = $event">
          <div class="space-y-4">
            <p class="text-sm text-gray-500 dark:text-gray-400">
              This drawer is placed at the inline-end side and works with both
              LTR and RTL layouts.
            </p>
            <app-button variant="outline" size="sm" @btnClick="drawerOpen = false">
              Close drawer
            </app-button>
          </div>
        </app-drawer>
      </app-component-card>
    </div>

    <!-- Spinners -->
    <app-component-card title="Spinners" desc="Arc, dots, circle-dots and button spinners.">
      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <template v-for="type in spinnerTypes" :key="type">
          <div class="flex flex-col items-center justify-center gap-3 rounded-xl border border-gray-200 p-6 dark:border-gray-800">
            <app-spinner :type="type" :size="40" />
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
              {{ type }}
            </span>
          </div>
        </template></div>

      <div class="mt-6 flex flex-wrap items-center gap-5">
        <app-spinner-four variant="primary" label="Loading..." />
        <app-spinner-four variant="default" label="Loading..." />
      </div>
    </app-component-card>

    <!-- Skeleton -->
    <app-component-card title="Skeleton table" desc="Animated placeholder that mimics a data table while loading.">
      <app-skeleton-table />
    </app-component-card>

    <!-- Stats -->
    <app-component-card title="Stats cards" desc="Summary metric cards with optional alert highlighting.">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <template v-for="card in statsCards" :key="card.key">
          <app-stats-card :card="card" :alert="card.key === 'alerts'" />
        </template></div>
    </app-component-card>

    <!-- Tabs, filters and view toggle -->
    <app-component-card title="Tabs, filters and view toggle" desc="Filter tabs with counters, pill filters and grid/list switch.">
      <div class="space-y-6">
        <app-count-tabs :tabs="tabs" :activeKey="activeTab" @tabChange="activeTab = $event" />

        <div class="flex flex-wrap items-center justify-between gap-3">
          <app-task-filter :buttons="filterButtons" :selectedKey="selectedFilter" @selectionChange="selectedFilter = $event" />

          <app-view-toggle :value="viewMode" @change="viewMode = $event" />
        </div>

        <p class="text-xs text-gray-500 dark:text-gray-400">
          Active tab: <strong>{{ activeTab }}</strong> · Active filter:
          <strong>{{ selectedFilter }}</strong> · View mode:
          <strong>{{ viewMode }}</strong>
        </p>
      </div>
    </app-component-card>

    <!-- Countdown + chart tab -->
    <div class="grid gap-6 lg:grid-cols-2">
      <app-component-card title="Countdown timer" desc="Counts down to a target date and clears the interval on destroy.">
        <app-countdown-timer :targetDate="targetDate" />
      </app-component-card>

      <app-component-card title="Chart tab" desc="Segmented control used above charts to switch time ranges.">
        <app-chart-tab />
      </app-component-card>
    </div>

    <!-- Pager -->
    <app-component-card title="Pager compact" desc="Directive that switches the paginator to a compact indicator when space is tight.">
      <div class="w-full max-w-xs">
        <div class="flex items-center justify-between gap-3 rounded-lg border border-gray-200 p-3 dark:border-gray-800">
          <span class="whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
            Page {{ currentPage }} of {{ pages.length }}
          </span>

          <template v-if="!isCompact">
            <div class="flex shrink-0 items-center gap-1">
              <template v-for="page in pages" :key="page">
                <button :class="['flex size-8 items-center justify-center rounded-md text-sm font-medium transition-colors', (
                    page === currentPage
                      ? 'bg-brand-500 text-white'
                      : 'text-gray-500 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-800'
                  )]" type="button" @click="currentPage = page">
                  {{ page }}
                </button>
              </template></div>
          </template><template v-else>
            <span class="text-xs font-medium text-gray-500 dark:text-gray-400">
              Compact mode
            </span>
          </template>
        </div>
      </div>
    </app-component-card>

    <!-- Popover -->
    <app-component-card title="Popover" desc="Positioned popover rendered in a portal attached to document.body.">
      <div class="flex flex-wrap items-center gap-3">
        <button class="inline-flex h-10 items-center justify-center rounded-lg bg-brand-500 px-4 text-sm font-medium text-white transition-colors hover:bg-brand-600" ref="popoverBtn" type="button" @click="popoverOpen = !popoverOpen">
          Toggle popover
        </button>

        <app-popover :target="popoverBtn" :show="popoverOpen" placement="bottom" align="start" :card="true" @showChange="popoverOpen = $event">
          <div class="px-4 py-3">
            <p class="text-sm font-semibold text-gray-800 dark:text-white/90">
              Popover title
            </p>
            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
              This content is rendered in a portal attached to document.body.
            </p>
          </div>
        </app-popover>
      </div>
    </app-component-card>

    <!-- Speed lines + auth layout -->
    <div class="grid gap-6 lg:grid-cols-2">
      <app-component-card title="Speed lines" desc="Decorative animated background used by the auth layout.">
        <div class="relative h-40 overflow-hidden rounded-xl bg-gray-950">
          <app-speed-lines />
        </div>
      </app-component-card>

      <app-component-card title="Auth login layout" desc="Full-page split layout with slideshow, feature cards and speed lines.">
        <p class="text-sm text-gray-500 dark:text-gray-400">
          The auth layout is a full-page component, so it has its own demo route.
        </p>
        <Link variant="primary" size="sm" href="/components/auth-layout" className="mt-4">
          Open auth layout demo
        </Link>
      </app-component-card>
    </div>

    <!-- Loading page -->
    <app-component-card title="Loading page" desc="Full-screen splash with animated rings and progress bar.">
      <app-button variant="primary" size="sm" @btnClick="showLoadingPage()">
        Show loading page (2.5s)
      </app-button>
    </app-component-card>
  </div>

  <app-loading-page :isLoading="loading" title="TailAdmin" />
</div>

</template>
