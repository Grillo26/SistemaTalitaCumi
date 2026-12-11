<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
type TaskStatus = 'todo' | 'in-progress' | 'completed';
interface TaskItem {
  id: string;
  title: string;
  checked: boolean;
  dueDate: string;
  comments: number;
  category: string;
  avatar: string;
  status: TaskStatus;
}
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const selectedGroup = ref<'All' | 'Todo' | 'InProgress' | 'Completed'>('All')
const addOpen = ref(false)
const newTaskTitle = ref('')
const newTaskDate = ref('')
const newTaskCategory = ref('')
const newTaskDescription = ref('')
const taskGroups = ref([
    { name: 'All Tasks', key: 'All' as const },
    { name: 'To do', key: 'Todo' as const },
    { name: 'In Progress', key: 'InProgress' as const },
    { name: 'Completed', key: 'Completed' as const },
  ])
const lanes = ref<Array<{
    status: TaskStatus;
    label: string;
    badgeClass: string;
  }>>([
    {
      status: 'todo',
      label: 'To Do',
      badgeClass: 'bg-gray-100 text-gray-700 dark:bg-white/[0.03] dark:text-white/80',
    },
    {
      status: 'in-progress',
      label: 'In Progress',
      badgeClass: 'bg-warning-50 text-warning-700 dark:bg-warning-500/15 dark:text-orange-400',
    },
    {
      status: 'completed',
      label: 'Completed',
      badgeClass: 'bg-success-50 text-success-700 dark:bg-success-500/15 dark:text-success-500',
    },
  ])
const tasks = ref<TaskItem[]>([
    { id: '1', title: 'Finish user onboarding', checked: false, dueDate: 'Tomorrow', comments: 1, category: 'Marketing', avatar: '/images/user/user-01.jpg', status: 'todo' },
    { id: '2', title: 'Solve the Dribble prioritization issue with the team', checked: false, dueDate: 'Tomorrow', comments: 2, category: 'Marketing', avatar: '/images/user/user-02.jpg', status: 'todo' },
    { id: '3', title: 'Finish user onboarding', checked: true, dueDate: 'Feb 12, 2024', comments: 1, category: 'Marketing', avatar: '/images/user/user-03.jpg', status: 'todo' },
    { id: '4', title: 'Work in Progress (WIP) Dashboard', checked: false, dueDate: 'Jan 8, 2027', comments: 2, category: 'Template', avatar: '/images/user/user-04.jpg', status: 'in-progress' },
    { id: '5', title: 'Product Update - Q4 2024', checked: false, dueDate: 'Jan 8, 2027', comments: 2, category: 'Marketing', avatar: '/images/user/user-05.jpg', status: 'in-progress' },
    { id: '6', title: 'Kanban Flow Manager', checked: true, dueDate: 'Jan 8, 2027', comments: 2, category: 'Template', avatar: '/images/user/user-06.jpg', status: 'in-progress' },
    { id: '7', title: 'Make internal feedback', checked: false, dueDate: 'Jan 8, 2027', comments: 2, category: 'Marketing', avatar: '/images/user/user-07.jpg', status: 'in-progress' },
    { id: '8', title: 'Do some projects on React Native with Flutter', checked: false, dueDate: 'Feb 12, 2027', comments: 1, category: 'Marketing', avatar: '/images/user/user-08.jpg', status: 'completed' },
    { id: '9', title: 'Design marketing assets', checked: false, dueDate: 'Feb 12, 2027', comments: 1, category: 'Marketing', avatar: '/images/user/user-09.jpg', status: 'completed' },
    { id: '10', title: 'Kanban Flow Manager', checked: false, dueDate: 'Feb 12, 2027', comments: 1, category: 'Marketing', avatar: '/images/user/user-10.jpg', status: 'completed' },
    { id: '11', title: 'Change license and remove products', checked: false, dueDate: 'Feb 12, 2027', comments: 1, category: 'Marketing', avatar: '/images/user/user-11.jpg', status: 'completed' },
  ])
const visibleLanes = computed(() => {
    if (selectedGroup.value === 'All') return lanes.value;
    return lanes.value.filter((lane) => {
      if (selectedGroup.value === 'Todo') return lane.status === 'todo';
      if (selectedGroup.value === 'InProgress') return lane.status === 'in-progress';
      return lane.status === 'completed';
    });
  })
function tasksByStatus(status: TaskStatus): TaskItem[] {
    return tasks.value.filter((task) => task.status === status);
  }
function countByGroup(group: 'All' | 'Todo' | 'InProgress' | 'Completed'): number {
    if (group === 'All') return tasks.value.length;
    if (group === 'Todo') return tasksByStatus('todo').length;
    if (group === 'InProgress') return tasksByStatus('in-progress').length;
    return tasksByStatus('completed').length;
  }
function toggleTask(id: string): void {
    tasks.value = tasks.value.map((task) =>
      task.id === id ? { ...task, checked: !task.checked } : task,
    );
  }
function addTask(event: Event): void {
    event.preventDefault();
    if (!newTaskTitle.value.trim()) return;

    tasks.value = [
      ...tasks.value,
      {
        id: String(Date.now()),
        title: newTaskTitle.value.trim(),
        checked: false,
        dueDate: newTaskDate.value || 'No due date',
        comments: 0,
        category: newTaskCategory.value.trim() || 'General',
        avatar: '/images/user/user-01.jpg',
        status: 'todo',
      },
    ];

    newTaskTitle.value = '';
    newTaskDate.value = '';
    newTaskCategory.value = '';
    newTaskDescription.value = '';
    addOpen.value = false;
  }
import AppPageBreadcrumb from '@/shared/components/common/page-breadcrumb/PageBreadcrumb.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import AppModal from '@/shared/components/ui/modal/Modal.vue'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
</script>

<template>

    <div>
      <app-page-breadcrumb pageTitle="Task List" />

      <div class="rounded-2xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-white/[0.03]">
        <!-- Header -->
        <div class="flex flex-col items-center px-4 py-5 xl:px-6 xl:py-6">
          <div class="flex w-full flex-col gap-5 sm:justify-between xl:flex-row xl:items-center">
            <div class="grid grid-cols-2 items-center gap-x-1 gap-y-2 rounded-lg bg-gray-100 p-0.5 sm:grid-cols-4 dark:bg-gray-900">
              <template v-for="group in taskGroups" :key="group.key">
                <button :class="['inline-flex items-center justify-center gap-2 rounded-md px-4 py-2 text-sm font-medium transition-colors xl:justify-start', (
                    selectedGroup === group.key
                      ? 'bg-white text-gray-900 dark:bg-gray-800 dark:text-white'
                      : 'text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white'
                  )]" type="button" @click="selectedGroup = group.key">
                  {{ group.name }}
                  <span :class="['inline-flex rounded-full px-2 py-0.5 text-xs font-medium leading-normal', (
                      selectedGroup === group.key
                        ? 'bg-brand-50 text-brand-500 dark:bg-brand-500/15 dark:text-brand-400'
                        : 'bg-white text-gray-500 dark:bg-white/[0.03] dark:text-gray-400'
                    )]">
                    {{ countByGroup(group.key) }}
                  </span>
                </button>
              </template></div>

            <div class="flex flex-wrap items-center gap-3 xl:justify-end">
              <app-button variant="outline" size="sm">
                Filter & Sort
              </app-button>
              <app-button size="sm" @btnClick="addOpen = true">
                Add New Task
              </app-button>
            </div>
          </div>
        </div>

        <!-- Lanes -->
        <div class="mt-7 space-y-8 border-t border-gray-200 p-4 sm:mt-0 xl:p-6 dark:border-gray-800">
          <template v-for="lane in visibleLanes" :key="lane.status">
            <div>
              <div class="mb-2 flex items-center justify-between">
                <h3 class="flex items-center gap-3 text-base font-medium capitalize text-gray-800 dark:text-white/90">
                  {{ lane.label }}
                  <span :class="['inline-flex rounded-full px-2 py-0.5 text-theme-xs font-medium', (lane.badgeClass)]">
                    {{ tasksByStatus(lane.status).length }}
                  </span>
                </h3>

                <button class="text-gray-400 hover:text-gray-700 dark:hover:text-gray-300" type="button" aria-label="Lane options">
                  <svg class="size-6" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <circle cx="4" cy="10" r="1.5" /><circle cx="10" cy="10" r="1.5" /><circle cx="16" cy="10" r="1.5" />
                  </svg>
                </button>
              </div>

              <template v-for="task in tasksByStatus(lane.status)" :key="task.id">
                <div class="mb-4 rounded-xl border border-gray-200 bg-white p-5 shadow-theme-sm dark:border-gray-800 dark:bg-white/5">
                  <div class="flex flex-col gap-5 xl:flex-row xl:items-center xl:justify-between">
                    <div class="flex w-full items-start gap-4">
                      <span class="mt-1 text-gray-400" aria-hidden="true">
                        <svg class="size-5" viewBox="0 0 20 20" fill="currentColor">
                          <path fill-rule="evenodd" clip-rule="evenodd" d="M2.43311 5.0001C2.43311 4.50304 2.83605 4.1001 3.33311 4.1001L16.6664 4.1001C17.1635 4.1001 17.5664 4.50304 17.5664 5.0001C17.5664 5.49715 17.1635 5.9001 16.6664 5.9001L3.33311 5.9001C2.83605 5.9001 2.43311 5.49716 2.43311 5.0001ZM2.43311 15.0001C2.43311 14.503 2.83605 14.1001 3.33311 14.1001L16.6664 14.1001C17.1635 14.1001 17.5664 14.503 17.5664 15.0001C17.5664 15.4972 17.1635 15.9001 16.6664 15.9001L3.33311 15.9001C2.83605 15.9001 2.43311 15.4972 2.43311 15.0001ZM3.33311 9.1001C2.83605 9.1001 2.43311 9.50304 2.43311 10.0001C2.43311 10.4972 2.83605 10.9001 3.33311 10.9001L16.6664 10.9001C17.1635 10.9001 17.5664 10.4972 17.5664 10.0001C17.5664 9.50304 17.1635 9.1001 16.6664 9.1001L3.33311 9.1001Z" />
                        </svg>
                      </span>

                      <label class="flex w-full cursor-pointer items-start gap-3" :for="'task-' + task.id">
                        <input class="mt-0.5 size-5 cursor-pointer rounded border-gray-300 accent-brand-500 dark:border-gray-700" type="checkbox" :id="'task-' + task.id" :checked="task.checked" @change="toggleTask(task.id)" />
                        <span :class="['text-base text-gray-800 dark:text-white/90', { 'line-through': task.checked }]">
                          {{ task.title }}
                        </span>
                      </label>
                    </div>

                    <div class="flex w-full flex-col-reverse items-start justify-end gap-3 xl:w-auto xl:flex-row xl:items-center xl:gap-5">
                      <span class="inline-flex rounded-full bg-brand-50 px-2 py-0.5 text-theme-xs font-medium text-brand-500 dark:bg-brand-500/15 dark:text-brand-400">
                        {{ task.category }}
                      </span>

                      <div class="flex w-full items-center justify-between gap-5 xl:w-auto">
                        <div class="flex items-center gap-3">
                          <span class="flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400">
                            <svg class="size-4 fill-current" viewBox="0 0 16 16" aria-hidden="true">
                              <path fill-rule="evenodd" clip-rule="evenodd" d="M5.33329 1.0835C5.74751 1.0835 6.08329 1.41928 6.08329 1.8335V2.25016L9.91663 2.25016V1.8335C9.91663 1.41928 10.2524 1.0835 10.6666 1.0835C11.0808 1.0835 11.4166 1.41928 11.4166 1.8335V2.25016L12.3333 2.25016C13.2998 2.25016 14.0833 3.03366 14.0833 4.00016V6.00016L14.0833 12.6668C14.0833 13.6333 13.2998 14.4168 12.3333 14.4168L3.66663 14.4168C2.70013 14.4168 1.91663 13.6333 1.91663 12.6668L1.91663 6.00016L1.91663 4.00016C1.91663 3.03366 2.70013 2.25016 3.66663 2.25016L4.58329 2.25016V1.8335C4.58329 1.41928 4.91908 1.0835 5.33329 1.0835ZM5.33329 3.75016L3.66663 3.75016C3.52855 3.75016 3.41663 3.86209 3.41663 4.00016V5.25016L12.5833 5.25016V4.00016C12.5833 3.86209 12.4714 3.75016 12.3333 3.75016L10.6666 3.75016L5.33329 3.75016ZM12.5833 6.75016L3.41663 6.75016L3.41663 12.6668C3.41663 12.8049 3.52855 12.9168 3.66663 12.9168L12.3333 12.9168C12.4714 12.9168 12.5833 12.8049 12.5833 12.6668L12.5833 6.75016Z" />
                            </svg>
                            {{ task.dueDate }}
                          </span>
                          <span class="flex items-center gap-1 text-sm text-gray-500 dark:text-gray-400">
                            <svg class="size-4" viewBox="0 0 18 18" fill="none" aria-hidden="true">
                              <path d="M9 15.6343C12.6244 15.6343 15.5625 12.6961 15.5625 9.07178C15.5625 5.44741 12.6244 2.50928 9 2.50928C5.37563 2.50928 2.4375 5.44741 2.4375 9.07178C2.4375 10.884 3.17203 12.5246 4.35961 13.7122L2.4375 15.6343H9Z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" />
                            </svg>
                            {{ task.comments }}
                          </span>
                        </div>

                        <img class="size-6 rounded-full object-cover" :src="task.avatar" alt="User" />
                      </div>
                    </div>
                  </div>
                </div>
              </template><template v-if="tasksByStatus(lane.status).length === 0">
                <p class="rounded-xl border border-dashed border-gray-200 p-4 text-sm text-gray-500 dark:border-gray-800 dark:text-gray-400">
                  No tasks in this lane.
                </p>
              </template>
            </div>
          </template></div>
      </div>

      <!-- Add task modal -->
      <app-modal :isOpen="addOpen" className="max-w-[700px] p-5 lg:p-10" @close="addOpen = false">
        <div class="px-2">
          <h4 class="mb-2 text-2xl font-semibold text-gray-800 dark:text-white/90">Add a new task</h4>
          <p class="mb-6 text-sm text-gray-500 dark:text-gray-400">
            Effortlessly manage your to-do list: add a new task.
          </p>
        </div>

        <form class="flex flex-col px-2" @submit="addTask($event)">
          <div class="space-y-5">
            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="task-title">Task Title</label>
              <AppInput class="w-full" v-model="newTaskTitle" id="task-title" name="taskTitle" placeholder="Enter task title" />
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="task-date">Due Date</label>
                <AppInput class="w-full" v-model="newTaskDate" id="task-date" name="taskDate" type="date" />
              </div>
              <div>
                <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="task-category">Category</label>
                <AppInput class="w-full" v-model="newTaskCategory" id="task-category" name="taskCategory" placeholder="Marketing" />
              </div>
            </div>

            <div>
              <label class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400" for="task-desc">Description</label>
              <textarea class="w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-sm text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90" v-model="newTaskDescription" id="task-desc" name="taskDesc" rows="4" placeholder="Write a description..."></textarea>
            </div>
          </div>

          <div class="mt-6 flex items-center justify-end gap-3">
            <app-button size="sm" variant="outline" @btnClick="addOpen = false">Cancel</app-button>
            <app-button size="sm" type="submit">Create Task</app-button>
          </div>
        </form>
      </app-modal>
    </div>
  
</template>
