<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface KanbanTask {
  id: string;
  title: string;
  description?: string;
  dueDate: string;
  comments: number;
  assignee: string;
  category: string;
  categoryClass: string;
}
interface KanbanColumn {
  id: string;
  title: string;
  badgeClass: string;
  tasks: KanbanTask[];
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const columns = ref<KanbanColumn[]>([
    {
      id: 'todo',
      title: 'To Do',
      badgeClass: 'bg-gray-100 text-gray-700 dark:bg-white/[0.03] dark:text-white/80',
      tasks: [
        {
          id: 'TASK-001',
          title: 'Finish user onboarding',
          description: 'Review the onboarding flow and fix the remaining edge cases.',
          dueDate: 'Tomorrow',
          comments: 2,
          assignee: '/images/user/user-01.jpg',
          category: 'Marketing',
          categoryClass: 'bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400',
        },
        {
          id: 'TASK-002',
          title: 'Solve the Dribble prioritization issue',
          description: 'Align priorities with the product team before the next sprint.',
          dueDate: 'Tomorrow',
          comments: 1,
          assignee: '/images/user/user-02.jpg',
          category: 'Product',
          categoryClass: 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400',
        },
        {
          id: 'TASK-003',
          title: 'Finish user onboarding',
          dueDate: 'Feb 12, 2027',
          comments: 1,
          assignee: '/images/user/user-03.jpg',
          category: 'Design',
          categoryClass: 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400',
        },
      ],
    },
    {
      id: 'in-progress',
      title: 'In Progress',
      badgeClass: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-orange-400',
      tasks: [
        {
          id: 'TASK-004',
          title: 'Work in Progress Dashboard',
          description: 'Build the new metrics panel and connect the data.',
          dueDate: 'Jan 8, 2027',
          comments: 3,
          assignee: '/images/user/user-04.jpg',
          category: 'Template',
          categoryClass: 'bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400',
        },
        {
          id: 'TASK-005',
          title: 'Product Update - Q4 2026',
          description: 'Prepare release notes and coordinate the launch.',
          dueDate: 'Jan 12, 2027',
          comments: 2,
          assignee: '/images/user/user-05.jpg',
          category: 'Marketing',
          categoryClass: 'bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400',
        },
        {
          id: 'TASK-006',
          title: 'Kanban Flow Manager',
          dueDate: 'Jan 20, 2027',
          comments: 1,
          assignee: '/images/user/user-06.jpg',
          category: 'Template',
          categoryClass: 'bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400',
        },
      ],
    },
    {
      id: 'completed',
      title: 'Completed',
      badgeClass: 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
      tasks: [
        {
          id: 'TASK-007',
          title: 'Do some projects on React Native with Flutter',
          dueDate: 'Feb 12, 2027',
          comments: 1,
          assignee: '/images/user/user-08.jpg',
          category: 'Marketing',
          categoryClass: 'bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400',
        },
        {
          id: 'TASK-008',
          title: 'Design marketing assets',
          dueDate: 'Feb 12, 2027',
          comments: 1,
          assignee: '/images/user/user-09.jpg',
          category: 'Design',
          categoryClass: 'bg-warning-50 text-warning-600 dark:bg-warning-500/15 dark:text-warning-400',
        },
        {
          id: 'TASK-009',
          title: 'Change license and remove products',
          dueDate: 'Feb 20, 2027',
          comments: 1,
          assignee: '/images/user/user-10.jpg',
          category: 'Product',
          categoryClass: 'bg-success-50 text-success-600 dark:bg-success-500/15 dark:text-success-400',
        },
      ],
    },
  ])
type CdkDragDrop<T> = {
  previousContainer: { data: T }
  container: { data: T }
  previousIndex: number
  currentIndex: number
}
function moveItemInArray<T>(array: T[], from: number, to: number) {
  const item = array.splice(from, 1)[0]
  array.splice(to, 0, item)
}
function transferArrayItem<T>(prev: T[], curr: T[], prevIndex: number, currIndex: number) {
  const item = prev.splice(prevIndex, 1)[0]
  curr.splice(currIndex, 0, item)
}
function drop(event: CdkDragDrop<KanbanTask[]>): void {
    if (event.previousContainer === event.container) {
      moveItemInArray(
        event.container.data,
        event.previousIndex,
        event.currentIndex,
      );
      return;
    }

    transferArrayItem(
      event.previousContainer.data,
      event.container.data,
      event.previousIndex,
      event.currentIndex,
    );
  }
import { VueDraggable } from 'vue-draggable-plus'
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Task Kanban" />

      <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <template v-for="column in columns" :key="column.id">
          <div class="rounded-2xl border border-gray-200 bg-gray-50 p-4 dark:border-gray-800 dark:bg-white/[0.03]">
            <div class="mb-4 flex items-center justify-between">
              <h3 class="flex items-center gap-2 text-base font-semibold text-gray-800 dark:text-white/90">
                {{ column.title }}
                <span :class="['inline-flex rounded-full px-2 py-0.5 text-theme-xs font-medium', (column.badgeClass)]">
                  {{ column.tasks.length }}
                </span>
              </h3>

              <button class="text-gray-400 hover:text-brand-500" type="button" aria-label="Add task">
                <svg class="size-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                  <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                </svg>
              </button>
            </div>

            <VueDraggable v-model="column.tasks" group="kanban" item-key="id" class="min-h-[120px] space-y-3">
              <div v-for="task in column.tasks" :key="task.id">
                <div class="cursor-grab rounded-xl border border-gray-200 bg-white p-4 shadow-theme-sm active:cursor-grabbing dark:border-gray-800 dark:bg-gray-900">
                  <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="flex items-center gap-2 text-gray-400">
                      <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M7 4h2v12H7V4Zm4 0h2v12h-2V4Z" />
                      </svg>
                      <span class="text-theme-xs font-medium uppercase tracking-wide text-gray-400">
                        {{ task.id }}
                      </span>
                    </div>

                    <span :class="['rounded-full px-2 py-0.5 text-theme-xs font-medium', (task.categoryClass)]">
                      {{ task.category }}
                    </span>
                  </div>

                  <h4 class="mb-2 text-sm font-semibold text-gray-800 dark:text-white/90">
                    {{ task.title }}
                  </h4>

                  <template v-if="task.description">
                    <p class="mb-4 text-xs leading-relaxed text-gray-500 dark:text-gray-400">
                      {{ task.description }}
                    </p>
                  </template>

                  <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-3 dark:border-gray-800">
                    <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400">
                      <span class="flex items-center gap-1">
                        <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                          <rect x="3" y="4" width="14" height="13" rx="2" stroke="currentColor" stroke-width="1.5" />
                          <path d="M3 8h14M7 2v4M13 2v4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                        </svg>
                        {{ task.dueDate }}
                      </span>
                      <span class="flex items-center gap-1">
                        <svg class="size-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                          <path d="M10 17c3.9 0 7-3.1 7-7s-3.1-7-7-7-7 3.1-7 7c0 1.8.7 3.4 1.9 4.6L3 17h7Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                        </svg>
                        {{ task.comments }}
                      </span>
                    </div>

                    <img class="size-7 rounded-full object-cover" :src="task.assignee" alt="Assignee" />
                  </div>
                </div>
              </div></VueDraggable>
          </div>
        </template></div>
    </div>
  
</template>

<style lang="scss">

      .cdk-drag-preview {
        box-shadow: 0 12px 24px rgba(15, 23, 42, 0.18);
        border-radius: 12px;
      }
      .cdk-drag-placeholder {
        opacity: 0.3;
      }
      .cdk-drop-list-dragging .cdk-drag {
        transition: transform 180ms ease;
      }
    
</style>
