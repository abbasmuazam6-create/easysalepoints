<template>
  <div class="w-full">
    <label v-if="label" :for="id" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
    </label>
    <AppNumberInput
      :id="id"
      :model-value="modelValue"
      :placeholder="placeholder"
      :error="error"
      :required="required"
      :disabled="disabled"
      :readonly="readonly"
      :min="min"
      :max="max"
      :step="step"
      :prefix="prefix"
      :suffix="suffix"
      @update:model-value="$emit('update:modelValue', $event)"
      @focus="$emit('focus')"
      @blur="$emit('blur')"
    />
    <p v-if="helper" class="mt-1 text-sm text-gray-500">{{ helper }}</p>
  </div>
</template>

<script setup lang="ts">
import AppNumberInput from '../common/AppNumberInput.vue';

interface Props {
  modelValue: number;
  label?: string;
  placeholder?: string;
  error?: string;
  helper?: string;
  required?: boolean;
  disabled?: boolean;
  readonly?: boolean;
  min?: number;
  max?: number;
  step?: number;
  prefix?: string;
  suffix?: string;
  id?: string;
}

withDefaults(defineProps<Props>(), {
  placeholder: '',
  error: '',
  helper: '',
  required: false,
  disabled: false,
  readonly: false,
  min: 0,
  max: undefined,
  step: 1,
});

defineEmits<{
  (e: 'update:modelValue', value: number): void;
  (e: 'focus'): void;
  (e: 'blur'): void;
}>();
</script>