<template>
  <div class="w-full">
    <label v-if="label" :for="id" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
    </label>
    <AppSelect
      :id="id"
      :model-value="modelValue"
      :options="options"
      :placeholder="placeholder"
      :error="error"
      :required="required"
      :disabled="disabled"
      @update:model-value="$emit('update:modelValue', $event)"
    />
    <p v-if="helper" class="mt-1 text-sm text-gray-500">{{ helper }}</p>
  </div>
</template>

<script setup lang="ts">
import AppSelect from '../common/AppSelect.vue';

interface Option {
  value: string | number;
  label: string;
}

interface Props {
  modelValue: string | number;
  options: Option[];
  label?: string;
  placeholder?: string;
  error?: string;
  helper?: string;
  required?: boolean;
  disabled?: boolean;
  id?: string;
}

withDefaults(defineProps<Props>(), {
  placeholder: 'Select an option',
  error: '',
  helper: '',
  required: false,
  disabled: false,
});

defineEmits<{
  (e: 'update:modelValue', value: string | number): void;
}>();
</script>