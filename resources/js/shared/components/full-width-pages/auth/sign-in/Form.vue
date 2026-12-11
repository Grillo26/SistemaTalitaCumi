<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'

const props = withDefaults(defineProps<{ className?: string; status?: string | null }>(), {
  className: '',
  status: null,
})

const form = useForm({
  email: '',
  password: '',
  remember: false,
})

const email = computed({
  get: () => form.email,
  set: (value: string) => (form.email = value),
})
const password = computed({
  get: () => form.password,
  set: (value: string) => (form.password = value),
})
const keepLoggedIn = computed({
  get: () => form.remember,
  set: (value: boolean) => (form.remember = value),
})

const showPassword = ref(false)
const isSubmitting = computed(() => form.processing)
const touched = reactive({ email: false, password: false })

const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

function isFieldInvalid(fieldName: 'email' | 'password'): boolean {
  if (form.errors[fieldName]) return true
  if (!touched[fieldName]) return false
  if (fieldName === 'email') return !email.value || !emailRegex.test(email.value)
  return !password.value
}

function getFieldError(fieldName: 'email' | 'password'): string {
  if (form.errors[fieldName]) return form.errors[fieldName] as string
  if (!isFieldInvalid(fieldName)) return ''
  if (fieldName === 'email') {
    return !email.value ? 'El correo electrónico es obligatorio' : 'Ingresa un correo electrónico válido'
  }
  return 'La contraseña es obligatoria'
}

function togglePasswordVisibility() {
  showPassword.value = !showPassword.value
}

function onSubmit() {
  touched.email = true
  touched.password = true

  if (!email.value || !emailRegex.test(email.value) || !password.value) return

  form.post('/login', {
    onSuccess: () => form.reset('password'),
  })
}
</script>

<template>
<form :class="'space-y-5 ' + className" novalidate @submit.prevent="onSubmit">
  <div class="group/field flex w-full gap-2 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical" :data-invalid="isFieldInvalid('email') ? 'true' : null">
    <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none dark:text-gray-400 mb-1.5 block">
      Correo electrónico <span class="text-red-500">*</span>
    </label>
    <AppInput :class="['h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', { 'border-red-500': isFieldInvalid('email'), 'ring-3': isFieldInvalid('email'), 'ring-red-500/20': isFieldInvalid('email') }]" v-model="email" unstyled @blur="touched.email = true" type="email" autocomplete="email" placeholder="info@gmail.com" :aria-invalid="isFieldInvalid('email') ? 'true' : undefined" />
    <template v-if="isFieldInvalid('email')">
      <div class="text-sm font-normal text-red-500 dark:text-red-400" role="alert">
        {{ getFieldError('email') }}
      </div>
    </template>
  </div>

  <div class="group/field flex w-full gap-2 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical" :data-invalid="isFieldInvalid('password') ? 'true' : null">
    <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none dark:text-gray-400 mb-1.5 block">
      Contraseña <span class="text-red-500">*</span>
    </label>
    <div :class="['group/input-group relative flex h-11 w-full min-w-0 items-center rounded-[10px] border border-gray-300 bg-white shadow-theme-xs outline-hidden transition-colors focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:focus-within:border-brand-500/40', { 'border-red-500': isFieldInvalid('password'), 'ring-3': isFieldInvalid('password'), 'ring-red-500/20': isFieldInvalid('password') }]">
      <input class="h-full flex-1 min-w-0 rounded-none border-0 bg-transparent py-2.5 ps-4 pe-2 text-sm font-normal text-gray-800 shadow-none outline-hidden placeholder:text-gray-400 focus:outline-hidden dark:text-white/90 dark:placeholder:text-gray-500" v-model="password" @blur="touched.password = true" autocomplete="current-password" :type="showPassword ? 'text' : 'password'" placeholder="Ingresa tu contraseña" :aria-invalid="isFieldInvalid('password') ? 'true' : undefined" />
      <div class="order-last flex h-auto items-center justify-center pe-3.5 select-none">
        <AppButton class="flex size-7 items-center justify-center rounded-md p-0 text-gray-500 transition-colors hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-white" variant="unstyled" type="button" :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'" @click="togglePasswordVisibility()" tag="button">
          <template v-if="showPassword">
            <svg class="size-5 fill-current" width="20" height="20" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
              <path fill-rule="evenodd" clip-rule="evenodd" d="M10 13.862a6.519 6.519 0 01-6.077-4.16 6.519 6.519 0 0112.154 0A6.519 6.519 0 0110 13.862zm0-9.819a8.019 8.019 0 00-7.585 5.416.75.75 0 000 .487 8.019 8.019 0 0015.17 0 .75.75 0 000-.487A8.019 8.019 0 0010 4.043zm-.008 3.801a1.858 1.858 0 100 3.716h.014a1.858 1.858 0 000-3.716h-.014z" />
            </svg>
          </template><template v-else>
            <svg class="size-5 fill-current" width="20" height="20" viewBox="0 0 20 20" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
              <path fill-rule="evenodd" clip-rule="evenodd" d="M4.638 3.577a.75.75 0 00-1.06 1.06l1.275 1.277a8.03 8.03 0 00-2.437 3.545.75.75 0 000 .487 8.019 8.019 0 0011.083 4.614l1.864 1.863a.75.75 0 101.06-1.06L4.638 3.576zm7.723 9.844l-1.914-1.913c-.14.034-.289.053-.44.053h-.015a1.858 1.858 0 01-1.803-2.312l-2.27-2.27a6.532 6.532 0 00-1.996 2.723 6.518 6.518 0 008.438 3.72zm3.716-3.719a6.516 6.516 0 01-1.257 2.03l1.061 1.06a8.012 8.012 0 001.704-2.846.75.75 0 000-.487A8.019 8.019 0 007.522 4.433l1.23 1.23a6.519 6.519 0 017.326 4.04z" />
            </svg>
          </template>
        </AppButton>
      </div>
    </div>
    <template v-if="isFieldInvalid('password')">
      <div class="text-sm font-normal text-red-500 dark:text-red-400" role="alert">
        {{ getFieldError('password') }}
      </div>
    </template>
  </div>

  <div class="flex items-center justify-start">
    <div class="group/field flex w-auto items-center gap-3" role="group" data-slot="field" data-orientation="horizontal">
      <label class="flex items-center gap-3 cursor-pointer" for="keep-logged-in">
        <div class="relative flex size-4 shrink-0 items-center justify-center">
          <input class="peer size-4 cursor-pointer appearance-none rounded-md border border-gray-300 bg-white shadow-theme-xs outline-hidden transition-colors hover:border-brand-500 focus-visible:border-brand-500 focus-visible:ring-3 focus-visible:ring-brand-500/20 checked:border-brand-500 checked:bg-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400 dark:checked:border-brand-500 dark:checked:bg-brand-500" type="checkbox" id="keep-logged-in" v-model="keepLoggedIn" />
          <svg class="pointer-events-none absolute size-3 text-white hidden peer-checked:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M20 6L9 17l-5-5" />
          </svg>
        </div>
        <span class="text-theme-sm block cursor-pointer font-normal text-gray-700 dark:text-gray-400">
          Recordarme
        </span>
      </label>
    </div>
  </div>

  <div>
    <AppButton class="inline-flex items-center justify-center gap-2 rounded-[10px] transition-all h-11 px-5 py-3 text-sm bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 disabled:bg-brand-200 dark:disabled:bg-brand-800 w-full disabled:cursor-not-allowed font-medium" variant="unstyled" type="submit" :disabled="isSubmitting" tag="button">
      {{ isSubmitting ? 'Ingresando...' : 'Iniciar sesión' }}
    </AppButton>
  </div>
</form>

</template>
