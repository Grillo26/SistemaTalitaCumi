<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
interface FileWithPreview {
  file: File;
  name: string;
  size: number;
  lastModified: number;
  preview?: string;
}
const fileInput = ref<HTMLInputElement | null>(null)
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const files = ref<FileWithPreview[]>([])
const previewImage = ref<FileWithPreview | null>(null)
const isModalOpen = ref(false)
const isDragActive = ref(false)
const isDragAccept = ref(false)
const isDragReject = ref(false)
const isFocused = ref(false)
const acceptedMimeTypes = ref([
    'image/png',
    'image/jpeg',
    'image/webp',
    'image/svg+xml',
  ])
const maxFileSize = ref(5 * 1024 * 1024)
function onDragOver(event: DragEvent) {
    event.preventDefault();
    event.stopPropagation();
    isDragActive.value = true;

    if (event.dataTransfer?.items) {
      const items = Array.from(event.dataTransfer.items);
      const allValid = items.every(
        (item) => item.kind === 'file' && acceptedMimeTypes.value.includes(item.type)
      );
      isDragAccept.value = allValid;
      isDragReject.value = !allValid;
    }
  }
function onDragLeave(event: DragEvent) {
    event.preventDefault();
    event.stopPropagation();
    isDragActive.value = false;
    isDragAccept.value = false;
    isDragReject.value = false;
  }
function onDrop(event: DragEvent) {
    event.preventDefault();
    event.stopPropagation();
    isDragActive.value = false;
    isDragAccept.value = false;
    isDragReject.value = false;

    if (event.dataTransfer?.files) {
      handleFiles(Array.from(event.dataTransfer.files));
    }
  }
function onFileSelected(event: Event) {
    const input = event.target as HTMLInputElement;
    if (input.files && input.files.length) {
      handleFiles(Array.from(input.files));
      input.value = '';
    }
  }
function handleFiles(incomingFiles: File[]) {
    const newFiles: FileWithPreview[] = incomingFiles
      .filter((file) => acceptedMimeTypes.value.includes(file.type) && file.size <= maxFileSize.value)
      .map((file) => ({
        file,
        name: file.name,
        size: file.size,
        lastModified: file.lastModified,
        preview: file.type.startsWith('image/')
          ? URL.createObjectURL(file)
          : undefined,
      }));

    files.value = [...files.value, ...newFiles];
  }
function removeFile(fileName: string) {
    const target = files.value.find((f) => f.name === fileName);
    if (target?.preview) {
      URL.revokeObjectURL(target.preview);
    }
    files.value = files.value.filter((f) => f.name !== fileName);
  }
function clearAllFiles() {
    files.value.forEach((f) => {
      if (f.preview) {
        URL.revokeObjectURL(f.preview);
      }
    });
    files.value = [];
  }
function handleOpenPreview(file: FileWithPreview) {
    previewImage.value = file;
    isModalOpen.value = true;
  }
function handleClosePreview() {
    isModalOpen.value = false;
    previewImage.value = null;
  }
function getBorderColor(): string {
    if (isDragReject.value) return 'border-error-500 bg-error-50/60 dark:bg-error-950/20';
    if (isDragAccept.value) return 'border-brand-500 bg-brand-50/60 dark:bg-brand-950/20';
    if (isFocused.value) return 'border-brand-500 ring-2 ring-brand-500/20 bg-gray-50 dark:bg-gray-900';
    return 'border-gray-300 bg-gray-50 hover:border-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-500';
  }
function formatFileSize(bytes: number): string {
    if (bytes < 1024) return `${bytes} B`;
    if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
  }
onUnmounted(() => {
    files.value.forEach((f) => {
      if (f.preview) {
        URL.revokeObjectURL(f.preview);
      }
    });
  })
import AppButton from '@/shared/components/ui/button/Button.vue'
</script>

<template>
<div class="w-full">
  <div :class="['relative flex cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed p-7 text-center transition-all duration-200 outline-hidden lg:p-10', (getBorderColor())]" @dragover="onDragOver($event)" @dragleave="onDragLeave($event)" @drop="onDrop($event)" @click="fileInput?.click()">
    <!-- Hidden file input -->
    <input class="hidden" ref="fileInput" type="file" multiple accept="image/png, image/jpeg, image/webp, image/svg+xml" @change="onFileSelected($event)" />

    <div class="flex flex-col items-center">
      <!-- Circular Upload Icon -->
      <div class="mb-4 flex size-17 items-center justify-center rounded-full bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300">
        <svg class="size-7 text-current" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none">
          <path d="M15 11.25a.75.75 0 01.75.75v1.5a2.25 2.25 0 01-2.25 2.25h-9a2.25 2.25 0 01-2.25-2.25V12a.75.75 0 011.5 0v1.5c0 .414.335.75.75.75h9a.75.75 0 00.75-.75V12a.75.75 0 01.75-.75zm-5.998-9a.744.744 0 01.547.241L13 5.937A.75.75 0 0111.938 7L9.752 4.813V12a.75.75 0 01-1.5 0V4.809l-2.19 2.19A.75.75 0 015 5.938l3.468-3.466a.745.745 0 01.532-.222z" fill="currentColor" />
        </svg>
      </div>

      <!-- Heading -->
      <h4 class="mb-2 text-xl font-semibold text-gray-800 dark:text-white/90">
        <template v-if="isDragReject">
          File type not supported
        </template><template v-else-if="isDragAccept">
          Drop images here
        </template><template v-else-if="isDragActive">
          Drop files here
        </template><template v-else>
          Drop File Here
        </template>
      </h4>

      <!-- Subtitle -->
      <p class="mb-4 max-w-72.5 text-sm text-gray-700 dark:text-gray-400">
        <template v-if="isDragReject">
          Only PNG, JPG, WebP, and SVG images up to 5MB are allowed
        </template><template v-else>
          Drag and drop your PNG, JPG, WebP, SVG images here or browse
        </template>
      </p>

      <!-- Browse Action -->
      <span class="text-sm font-medium text-brand-500 underline hover:text-brand-600">
        Browse File
      </span>
    </div>
  </div>

  <!-- Uploaded Images Preview Gallery -->
  <template v-if="files.length > 0">
    <div class="mt-6 space-y-4">
      <div class="flex items-center justify-between">
        <h5 class="text-sm font-medium text-gray-700 dark:text-gray-300">
          Uploaded Images ({{ files.length }})
        </h5>
        <AppButton class="text-xs font-medium text-error-500 hover:text-error-600 dark:text-error-400 cursor-pointer" variant="unstyled" type="button" @click="clearAllFiles()" tag="button">
          Clear all
        </AppButton>
      </div>

      <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
        <template v-for="file in files" :key="file.name + '-' + file.lastModified">
          <div class="group relative overflow-hidden rounded-xl border border-gray-200 bg-white shadow-theme-xs transition hover:shadow-theme-sm dark:border-gray-800 dark:bg-gray-900">
            <!-- Image Preview Container -->
            <div class="relative aspect-4/3 w-full overflow-hidden bg-gray-100 dark:bg-gray-800">
              <template v-if="file.preview">
                <img class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105" :src="file.preview" :alt="file.name" />
              </template><template v-else>
                <div class="flex h-full w-full items-center justify-center text-gray-400">
                  <svg class="size-8" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 18 18" fill="none">
                    <path d="M15 11.25a.75.75 0 01.75.75v1.5a2.25 2.25 0 01-2.25 2.25h-9a2.25 2.25 0 01-2.25-2.25V12a.75.75 0 011.5 0v1.5c0 .414.335.75.75.75h9a.75.75 0 00.75-.75V12a.75.75 0 01.75-.75zm-5.998-9a.744.744 0 01.547.241L13 5.937A.75.75 0 0111.938 7L9.752 4.813V12a.75.75 0 01-1.5 0V4.809l-2.19 2.19A.75.75 0 015 5.938l3.468-3.466a.745.745 0 01.532-.222z" fill="currentColor" />
                  </svg>
                </div>
              </template>

              <!-- Hover Action Overlay -->
              <div class="absolute inset-0 flex items-center justify-center gap-2 bg-gray-900/60 opacity-0 transition-opacity duration-200 group-hover:opacity-100">
                <template v-if="file.preview">
                  <AppButton class="flex size-8 items-center justify-center rounded-full bg-white/90 text-gray-800 backdrop-blur-xs transition hover:bg-white dark:bg-gray-800/90 dark:text-white dark:hover:bg-gray-800 cursor-pointer" variant="unstyled" type="button" title="Preview image" :aria-label="'Preview ' + file.name" @click="handleOpenPreview(file)" tag="button">
                    <svg class="size-4" width="20" height="20" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                      <path fill-rule="evenodd" clip-rule="evenodd" d="M10 13.862a6.519 6.519 0 01-6.077-4.16 6.519 6.519 0 0112.154 0A6.519 6.519 0 0110 13.862zm0-9.819a8.019 8.019 0 00-7.585 5.416.75.75 0 000 .487 8.019 8.019 0 0015.17 0 .75.75 0 000-.487A8.019 8.019 0 0010 4.043zm-.008 3.801a1.858 1.858 0 100 3.716h.014a1.858 1.858 0 000-3.716h-.014z" />
                    </svg>
                  </AppButton>
                </template>
                <AppButton class="flex size-8 items-center justify-center rounded-full bg-white/90 text-error-500 backdrop-blur-xs transition hover:bg-white dark:bg-gray-800/90 dark:text-error-400 dark:hover:bg-gray-800 cursor-pointer" variant="unstyled" type="button" title="Remove image" :aria-label="'Remove ' + file.name" @click="removeFile(file.name)" tag="button">
                  <svg class="size-4" width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M6.541 3.792a2.25 2.25 0 012.25-2.25h2.417a2.25 2.25 0 012.25 2.25v.25H16.666a.75.75 0 010 1.5h-.29v10.666a2.25 2.25 0 01-2.25 2.25h-8.25a2.25 2.25 0 01-2.25-2.25V5.541h-.292a.75.75 0 110-1.5H6.54v-.25zm8.334 9.454V5.541h-9.75v10.667c0 .414.336.75.75.75h8.25a.75.75 0 00.75-.75v-2.962zM8.041 4.041h3.917v-.25a.75.75 0 00-.75-.75H8.791a.75.75 0 00-.75.75v.25zM8.334 8a.75.75 0 01.75.75v5a.75.75 0 11-1.5 0v-5a.75.75 0 01.75-.75zm4.083.75a.75.75 0 00-1.5 0v5a.75.75 0 101.5 0v-5z" fill="currentColor" />
                  </svg>
                </AppButton>
              </div>
            </div>

            <!-- File Metadata -->
            <div class="p-3">
              <p class="truncate text-xs font-medium text-gray-800 dark:text-white/90" :title="file.name">
                {{ file.name }}
              </p>
              <p class="mt-0.5 text-[11px] text-gray-500 dark:text-gray-400">
                {{ formatFileSize(file.size) }}
              </p>
            </div>
          </div>
        </template></div>
    </div>
  </template>

  <!-- Image Preview Dialog / Modal -->
  <template v-if="isModalOpen && previewImage">
    <div class="fixed inset-0 z-99999 flex items-center justify-center p-4 bg-gray-900/60 backdrop-blur-xs" @click="handleClosePreview()">
      <div class="relative w-full max-w-2xl rounded-2xl border border-gray-200 bg-white p-6 shadow-theme-lg dark:border-gray-800 dark:bg-gray-900 sm:p-8" @click="$event.stopPropagation()">
        <div class="mb-4 flex items-start justify-between">
          <div>
            <h3 class="text-lg font-semibold text-gray-800 dark:text-white/90">
              Image Preview
            </h3>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
              {{ previewImage.name }} • {{ formatFileSize(previewImage.size) }}
            </p>
          </div>
          <AppButton class="text-gray-400 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 cursor-pointer" variant="unstyled" type="button" @click="handleClosePreview()" tag="button">
            <svg class="size-5" xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M18 6L6 18M6 6l12 12" />
            </svg>
          </AppButton>
        </div>

        <div class="relative aspect-video w-full overflow-hidden rounded-xl border border-gray-200 bg-gray-100 dark:border-gray-800 dark:bg-gray-800 flex items-center justify-center">
          <template v-if="previewImage.preview">
            <img class="max-h-full max-w-full object-contain" :src="previewImage.preview" :alt="previewImage.name" />
          </template>
        </div>
      </div>
    </div>
  </template>
</div>

</template>
