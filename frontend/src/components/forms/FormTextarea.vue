<template>
  <div class="w-full">
    <label v-if="label" :for="id" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
    </label>
    <AppTextarea
      :id="id"
      :model-value="modelValue"
      :placeholder="placeholder"
      :error="error"
      :required="required"
      :disabled="disabled"
      :readonly="readonly"
      :rows="rows"
      @update:model-value="$emit('update:modelValue', $event)"
      @focus="$emit('focus')"
      @blur="$emit('blur')"
    />
    <p v-if="helper" class="mt-1 text-sm text-gray-500">{{ helper }}</p>
  </div>
</template>

<script setup lang="ts">
import AppTextarea from '../common/AppTextarea.vue';

interface Props {
  modelValue: string;
  label?: string;
  placeholder?: string;
  error?: string;
  helper?: string;
  required?: boolean;
  disabled?: boolean;
  readonly?: boolean;
  rows?: number;
  id?: string;
}

withDefaults(defineProps<Props>(), {
  placeholder: '',
  error: '',
  helper: '',
  required: false,
  disabled: false,
  readonly: false,
  rows: 4,
});

defineEmits<{
  (e: 'update:modelValue', value: string): void;
  (e: 'focus'): void;
  (e: 'blur'): void;
}>();
</script>