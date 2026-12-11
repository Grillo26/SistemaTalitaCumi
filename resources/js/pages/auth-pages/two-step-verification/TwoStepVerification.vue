<script setup lang="ts">
import { ref, computed, watch, watchEffect, onMounted, onUnmounted, onBeforeUnmount, nextTick, reactive, defineProps, defineEmits, defineModel, useAttrs, useTemplateRef } from 'vue'
const props = defineProps<{}>()
const emit = defineEmits<{}>()
const toast = useToast()
const otpInputsEl = useTemplateRef<HTMLElement>('otpInput')
const otpInputs = { get nativeElement() { return otpInputsEl.value } } as any
const otp = ref(['', '', '', '', '', ''])
function onInput(event: Event, index: number): void {
    const input = event.target as HTMLInputElement;
    const value = input.value.replace(/\D/g, '').slice(-1);
    input.value = value;
    otp.value[index] = value;

    if (value && index < otp.value.length - 1) {
      focusInput(index + 1);
    }
  }
function onKeyDown(event: KeyboardEvent, index: number): void {
    if (event.key === 'Backspace') {
      if (!otp.value[index] && index > 0) {
        focusInput(index - 1);
      }
      otp.value[index] = '';
      return;
    }

    if (event.key === 'ArrowLeft' && index > 0) {
      event.preventDefault();
      focusInput(index - 1);
    }

    if (event.key === 'ArrowRight' && index < otp.value.length - 1) {
      event.preventDefault();
      focusInput(index + 1);
    }
  }
function onPaste(event: ClipboardEvent): void {
    event.preventDefault();
    const data = (event.clipboardData?.getData('text') ?? '')
      .replace(/\D/g, '')
      .slice(0, otp.value.length)
      .split('');

    data.forEach((char, index) => {
      otp.value[index] = char;
    });

    const lastIndex = Math.min(data.length, otp.value.length) - 1;
    if (lastIndex >= 0) {
      focusInput(lastIndex);
    }
  }
function onSubmit(event: Event): void {
    event.preventDefault();
    const code = otp.value.join('');
    toast.success('Code submitted', `Verification code: ${code || '—'}`);
  }
function resend(): void {
    toast.info('Code resent', 'A new verification code was sent.');
  }
function focusInput(index: number): void {
    const inputs = otpInputs.value?.toArray();
    inputs?.[index]?.nativeElement.focus();
  }
import AppAuthPageLayout from '@/layout/shell/auth-page-layout/AuthPageLayout.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'
import { Link } from '@inertiajs/vue3'
import { useToast } from '@/core/composables/useToast'
</script>

<template>

    <app-auth-page-layout>
      <div class="flex w-full flex-1 flex-col lg:w-1/2">
        <div class="mx-auto w-full max-w-md pt-10">
          <Link class="inline-flex items-center text-sm text-gray-500 transition-colors hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300" href="/">
            <svg class="size-5 stroke-current rtl:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
              <path d="M12.7083 5L7.5 10.2083L12.7083 15.4167" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            Back to dashboard
          </Link>
        </div>

        <div class="mx-auto flex w-full max-w-md flex-1 flex-col justify-center">
          <div class="mb-5 sm:mb-8">
            <h1 class="mb-2 text-title-sm font-semibold text-gray-800 sm:text-title-md dark:text-white/90">
              Two Step Verification
            </h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
              A verification code has been sent to your mobile. Please enter it
              in the field below.
            </p>
          </div>

          <div>
            <form @submit="onSubmit($event)">
              <div class="space-y-5">
                <div>
                  <span class="mb-1.5 block text-sm font-medium text-gray-700 dark:text-gray-400">
                    Type your 6 digits security code
                  </span>
                  <div class="flex gap-2 sm:gap-4">
                    <template v-for="(digit, index) in otp" :key="index">
                      <input class="h-11 w-full rounded-lg border border-gray-300 bg-transparent px-4 py-2.5 text-center text-xl font-semibold text-gray-800 shadow-theme-xs placeholder:text-gray-400 focus:border-brand-300 focus:outline-hidden focus:ring-3 focus:ring-brand-500/10 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-white/30 dark:focus:border-brand-800" ref="otpInput" type="text" inputmode="numeric" maxlength="1" autocomplete="one-time-code" :value="digit" @input="onInput($event, index)" @keydown="onKeyDown($event, index)" @paste="onPaste($event)" />
                    </template></div>
                </div>

                <div>
                  <app-button variant="primary" type="submit" className="w-full">
                    Verify My Account
                  </app-button>
                </div>
              </div>
            </form>

            <div class="mt-5">
              <p class="text-center text-sm font-normal text-gray-700 sm:text-start dark:text-gray-400">
                Didn’t get the code?
                <button class="text-brand-500 hover:text-brand-600 dark:text-brand-400" type="button" @click="resend()">
                  Resend
                </button>
              </p>
            </div>
          </div>
        </div>
      </div>
    </app-auth-page-layout>
  
</template>
