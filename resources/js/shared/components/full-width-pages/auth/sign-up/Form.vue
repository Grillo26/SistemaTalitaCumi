<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useForm } from '@inertiajs/vue3'
import AppInput from '@/shared/components/ui/input/AppInput.vue'
import AppButton from '@/shared/components/ui/button/Button.vue'

const props = withDefaults(defineProps<{ className?: string }>(), { className: '' })

const form = useForm({
  first_name: '',
  last_name: '',
  email: '',
  password: '',
  password_confirmation: '',
  terms: false,
})

const fname = computed({
  get: () => form.first_name,
  set: (value: string) => (form.first_name = value),
})
const lname = computed({
  get: () => form.last_name,
  set: (value: string) => (form.last_name = value),
})
const email = computed({
  get: () => form.email,
  set: (value: string) => (form.email = value),
})
const password = computed({
  get: () => form.password,
  set: (value: string) => (form.password = value),
})
const confirmPassword = computed({
  get: () => form.password_confirmation,
  set: (value: string) => (form.password_confirmation = value),
})
const terms = computed({
  get: () => form.terms,
  set: (value: boolean) => (form.terms = value),
})

const showPassword = ref(false)
const showConfirmPassword = ref(false)
const isSubmitting = computed(() => form.processing)
const touched = reactive({
  fname: false,
  lname: false,
  email: false,
  password: false,
  confirmPassword: false,
  terms: false,
})

const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

const serverErrorKeys: Record<string, string> = {
  fname: 'first_name',
  lname: 'last_name',
  email: 'email',
  password: 'password',
  confirmPassword: 'password',
  terms: 'terms',
}

function serverError(fieldName: string): string | undefined {
  const key = serverErrorKeys[fieldName]
  return key ? (form.errors as Record<string, string>)[key] : undefined
}

function isFieldInvalid(fieldName: string): boolean {
  if (serverError(fieldName)) return true
  const key = fieldName as keyof typeof touched
  if (!touched[key]) return false
  if (fieldName === 'fname') return !fname.value
  if (fieldName === 'lname') return !lname.value
  if (fieldName === 'email') return !email.value || !emailRegex.test(email.value)
  if (fieldName === 'password') return !password.value || password.value.length < 8
  if (fieldName === 'confirmPassword') {
    return !confirmPassword.value || confirmPassword.value !== password.value
  }
  if (fieldName === 'terms') return !terms.value
  return false
}

function getFieldError(fieldName: string): string {
  const server = serverError(fieldName)
  if (server) return server
  if (!isFieldInvalid(fieldName)) return ''
  if (fieldName === 'fname') return 'El nombre es obligatorio'
  if (fieldName === 'lname') return 'El apellido es obligatorio'
  if (fieldName === 'email') {
    return !email.value ? 'El correo electrónico es obligatorio' : 'Ingresa un correo electrónico válido'
  }
  if (fieldName === 'password') {
    return !password.value ? 'La contraseña es obligatoria' : 'La contraseña debe tener al menos 8 caracteres'
  }
  if (fieldName === 'confirmPassword') {
    return !confirmPassword.value ? 'Confirma tu contraseña' : 'Las contraseñas no coinciden'
  }
  if (fieldName === 'terms') return 'Debes aceptar los términos y condiciones'
  return ''
}

function togglePasswordVisibility() {
  showPassword.value = !showPassword.value
}

function toggleConfirmPasswordVisibility() {
  showConfirmPassword.value = !showConfirmPassword.value
}

function onSubmit() {
  Object.keys(touched).forEach((key) => {
    ;(touched as any)[key] = true
  })

  const invalid = ['fname', 'lname', 'email', 'password', 'confirmPassword', 'terms'].some((f) =>
    isFieldInvalid(f),
  )

  if (invalid) return

  form.post('/register', {
    onSuccess: () => form.reset('password', 'password_confirmation'),
  })
}
</script>

<template>
<form :class="'space-y-5 ' + className" novalidate @submit.prevent="onSubmit">
  <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <div class="group/field flex w-full gap-2 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical" :data-invalid="isFieldInvalid('fname') ? 'true' : null">
      <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none dark:text-gray-400 mb-1.5 block">
        Nombre <span class="text-red-500">*</span>
      </label>
      <AppInput :class="['h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', { 'border-red-500': isFieldInvalid('fname'), 'ring-3': isFieldInvalid('fname'), 'ring-red-500/20': isFieldInvalid('fname') }]" unstyled v-model="fname" @blur="touched.fname = true" type="text" autocomplete="given-name" placeholder="Ingresa tu nombre" :aria-invalid="isFieldInvalid('fname') ? 'true' : undefined" />
      <template v-if="isFieldInvalid('fname')">
        <div class="text-sm font-normal text-red-500 dark:text-red-400" role="alert">
          {{ getFieldError('fname') }}
        </div>
      </template>
    </div>

    <div class="group/field flex w-full gap-2 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical" :data-invalid="isFieldInvalid('lname') ? 'true' : null">
      <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none dark:text-gray-400 mb-1.5 block">
        Apellido <span class="text-red-500">*</span>
      </label>
      <AppInput :class="['h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', { 'border-red-500': isFieldInvalid('lname'), 'ring-3': isFieldInvalid('lname'), 'ring-red-500/20': isFieldInvalid('lname') }]" unstyled v-model="lname" @blur="touched.lname = true" type="text" autocomplete="family-name" placeholder="Ingresa tu apellido" :aria-invalid="isFieldInvalid('lname') ? 'true' : undefined" />
      <template v-if="isFieldInvalid('lname')">
        <div class="text-sm font-normal text-red-500 dark:text-red-400" role="alert">
          {{ getFieldError('lname') }}
        </div>
      </template>
    </div>
  </div>

  <div class="group/field flex w-full gap-2 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical" :data-invalid="isFieldInvalid('email') ? 'true' : null">
    <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none dark:text-gray-400 mb-1.5 block">
      Correo electrónico <span class="text-red-500">*</span>
    </label>
    <AppInput :class="['h-11 w-full min-w-0 rounded-[10px] border border-gray-300 bg-white py-2.5 ps-4 pe-4 text-sm font-normal text-gray-800 shadow-theme-xs outline-hidden transition-colors placeholder:text-gray-400 focus:border-brand-300 focus:ring-3 focus:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:placeholder:text-gray-500 dark:focus:border-brand-500/40', { 'border-red-500': isFieldInvalid('email'), 'ring-3': isFieldInvalid('email'), 'ring-red-500/20': isFieldInvalid('email') }]" unstyled v-model="email" @blur="touched.email = true" type="email" autocomplete="email" placeholder="Ingresa tu correo electrónico" :aria-invalid="isFieldInvalid('email') ? 'true' : undefined" />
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
      <input class="h-full flex-1 min-w-0 rounded-none border-0 bg-transparent py-2.5 ps-4 pe-2 text-sm font-normal text-gray-800 shadow-none outline-hidden placeholder:text-gray-400 focus:outline-hidden dark:text-white/90 dark:placeholder:text-gray-500" v-model="password" @blur="touched.password = true" autocomplete="new-password" :type="showPassword ? 'text' : 'password'" placeholder="Ingresa tu contraseña" :aria-invalid="isFieldInvalid('password') ? 'true' : undefined" />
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

  <div class="group/field flex w-full gap-2 flex-col *:w-full [&>.sr-only]:w-auto" role="group" data-slot="field" data-orientation="vertical" :data-invalid="isFieldInvalid('confirmPassword') ? 'true' : null">
    <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none dark:text-gray-400 mb-1.5 block">
      Confirmar contraseña <span class="text-red-500">*</span>
    </label>
    <div :class="['group/input-group relative flex h-11 w-full min-w-0 items-center rounded-[10px] border border-gray-300 bg-white shadow-theme-xs outline-hidden transition-colors focus-within:border-brand-300 focus-within:ring-3 focus-within:ring-brand-500/20 dark:border-gray-700 dark:bg-gray-900 dark:focus-within:border-brand-500/40', { 'border-red-500': isFieldInvalid('confirmPassword'), 'ring-3': isFieldInvalid('confirmPassword'), 'ring-red-500/20': isFieldInvalid('confirmPassword') }]">
      <input class="h-full flex-1 min-w-0 rounded-none border-0 bg-transparent py-2.5 ps-4 pe-2 text-sm font-normal text-gray-800 shadow-none outline-hidden placeholder:text-gray-400 focus:outline-hidden dark:text-white/90 dark:placeholder:text-gray-500" v-model="confirmPassword" @blur="touched.confirmPassword = true" autocomplete="new-password" :type="showConfirmPassword ? 'text' : 'password'" placeholder="Repite tu contraseña" :aria-invalid="isFieldInvalid('confirmPassword') ? 'true' : undefined" />
      <div class="order-last flex h-auto items-center justify-center pe-3.5 select-none">
        <AppButton class="flex size-7 items-center justify-center rounded-md p-0 text-gray-500 transition-colors hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:bg-gray-700/50 dark:hover:text-white" variant="unstyled" type="button" :aria-label="showConfirmPassword ? 'Ocultar confirmación' : 'Mostrar confirmación'" @click="toggleConfirmPasswordVisibility()" tag="button">
          <template v-if="showConfirmPassword">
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
    <template v-if="isFieldInvalid('confirmPassword')">
      <div class="text-sm font-normal text-red-500 dark:text-red-400" role="alert">
        {{ getFieldError('confirmPassword') }}
      </div>
    </template>
  </div>

  <div class="group/field flex items-start gap-3" role="group" data-slot="field" data-orientation="horizontal">
    <label class="flex items-start gap-3 cursor-pointer" for="terms">
      <div class="relative mt-0.5 flex size-4 shrink-0 items-center justify-center">
        <input :class="['peer size-4 cursor-pointer appearance-none rounded-md border border-gray-300 bg-white shadow-theme-xs outline-hidden transition-colors hover:border-brand-500 focus-visible:border-brand-500 focus-visible:ring-3 focus-visible:ring-brand-500/20 checked:border-brand-500 checked:bg-brand-500 dark:border-gray-700 dark:bg-gray-900 dark:hover:border-brand-400 dark:checked:border-brand-500 dark:checked:bg-brand-500', { 'border-red-500': isFieldInvalid('terms'), 'ring-3': isFieldInvalid('terms'), 'ring-red-500/20': isFieldInvalid('terms') }]" type="checkbox" id="terms" v-model="terms" @blur="touched.terms = true" />
        <svg class="pointer-events-none absolute size-3 text-white hidden peer-checked:block" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M20 6L9 17l-5-5" />
        </svg>
      </div>
      <div class="flex flex-col gap-1">
        <span class="inline-block cursor-pointer text-sm font-normal text-gray-500 dark:text-gray-400">
          Al crear una cuenta aceptas nuestros{{' '}}
          <span class="text-gray-800 dark:text-white/90">
            Términos y condiciones
          </span>{{' '}}
          y la{{' '}}
          <span class="text-gray-800 dark:text-white">
            Política de privacidad
          </span>
        </span>
        <template v-if="isFieldInvalid('terms')">
          <div class="text-sm font-normal text-red-500 dark:text-red-400" role="alert">
            {{ getFieldError('terms') }}
          </div>
        </template>
      </div>
    </label>
  </div>

  <div>
    <AppButton class="inline-flex items-center justify-center gap-2 rounded-[10px] transition-all h-11 px-5 py-3 text-sm bg-brand-500 text-white shadow-theme-xs hover:bg-brand-600 disabled:bg-brand-200 dark:disabled:bg-brand-800 w-full disabled:cursor-not-allowed font-medium" variant="unstyled" type="submit" :disabled="isSubmitting" tag="button">
      {{ isSubmitting ? 'Creando cuenta...' : 'Crear cuenta' }}
    </AppButton>
  </div>
</form>

</template>
