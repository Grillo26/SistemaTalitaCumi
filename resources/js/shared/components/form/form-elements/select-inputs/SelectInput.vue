<script setup lang="ts">
import { ref } from 'vue'
import SelectField from '@/shared/components/ui/select/SelectField.vue'

const selectedOption = ref<string | undefined>()
const options = ['Option 1', 'Option 2', 'Option 3', 'Option 4', 'Option 5']
</script>

<template>
  <div
    class="group/field flex w-full gap-2 data-[invalid=true]:text-red-500 dark:data-[invalid=true]:text-red-400 flex-col *:w-full [&>.sr-only]:w-auto"
    role="group"
    data-slot="field"
    data-orientation="vertical"
  >
    <label class="group/field-label peer/field-label flex w-fit gap-2 text-sm leading-snug font-medium text-gray-700 select-none group-data-[disabled=true]/field:opacity-50 dark:text-gray-400" data-slot="field-label">
      Select Input
    </label>
    <SelectField
      ariaLabel="Select Input"
      :options="options"
      :value="selectedOption"
      @valueChange="selectedOption = $event"
    />
  </div>
</template>
