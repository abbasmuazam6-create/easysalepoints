<template>
  <div class="w-full">
    <label v-if="label" :for="id" class="block font-medium text-gray-700 mb-0.5" :class="labelSizeClasses">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
    </label>
    <AppInput
      :id="id"
      :model-value="modelValue"
      :type="type"
      :placeholder="placeholder"
      :error="error"
      :required="required"
      :disabled="disabled"
      :readonly="readonly"
      :size="size"
      @update:model-value="$emit('update:modelValue', $event)"
      @focus="$emit('focus')"
      @blur="$emit('blur')"
    />
    <p v-if="helper" class="mt-0.5 text-gray-500" :class="helperSizeClasses">{{ helper }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';
import AppInput from '../common/AppInput.vue';

type InputSize = 'xs' | 'sm' | 'md' | 'lg';

interface Props {
  modelValue: string | number;
  label?: string;
  type?: 'text' | 'email' | 'password' | 'number' | 'tel' | 'url' | 'search' | 'date';
  placeholder?: string;
  error?: string;
  helper?: string;
  required?: boolean;
  disabled?: boolean;
  readonly?: boolean;
  size?: InputSize;
  id?: string;
}

const props = withDefaults(defineProps<Props>(), {
  type: 'text',
  placeholder: '',
  error: '',
  helper: '',
  required: false,
  disabled: false,
  readonly: false,
  size: 'md',
});

defineEmits<{
  (e: 'update:modelValue', value: string | number): void;
  (e: 'focus'): void;
  (e: 'blur'): void;
}>();

const labelSizeClasses = computed(() => {
  switch (props.size) {
    case 'xs': return 'text-[10px]';
    case 'sm': return 'text-xs';
    case 'md': return 'text-sm';
    default: return 'text-sm';
  }
});

const helperSizeClasses = computed(() => {
  switch (props.size) {
    case 'xs': return 'text-[8px]';
    case 'sm': return 'text-[10px]';
    default: return 'text-xs';
  }
});
</script>