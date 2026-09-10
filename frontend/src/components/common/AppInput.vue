<template>
  <div class="w-full">
    <input
      :id="id"
      :type="type"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :readonly="readonly"
      :required="required"
      :autofocus="autofocus"
      :name="name"
      class="input-field"
      :class="[
        sizeClasses[size],
        { 'border-red-500 focus:ring-red-500 focus:border-red-500': hasError },
        { 'bg-gray-100 cursor-not-allowed': disabled },
        { 'bg-gray-50': readonly }
      ]"
      @input="handleInput"
      @focus="$emit('focus', $event)"
      @blur="$emit('blur', $event)"
      @keydown="$emit('keydown', $event)"
    />
    <p v-if="error" class="mt-0.5 text-red-600" :class="errorSizeClasses">{{ error }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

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
  autofocus?: boolean;
  size?: InputSize;
  id?: string;
  name?: string;
}

const props = withDefaults(defineProps<Props>(), {
  type: 'text',
  placeholder: '',
  error: '',
  helper: '',
  required: false,
  disabled: false,
  readonly: false,
  autofocus: false,
  size: 'md',
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: string | number): void;
  (e: 'focus', event: FocusEvent): void;
  (e: 'blur', event: FocusEvent): void;
  (e: 'keydown', event: KeyboardEvent): void;
}>();

const hasError = computed(() => !!props.error);

const sizeClasses: Record<InputSize, string> = {
  xs: 'px-1.5 py-0.5 text-[10px] rounded',
  sm: 'px-2 py-1 text-xs rounded',
  md: 'px-3 py-1.5 text-sm rounded-lg',
  lg: 'px-4 py-2 text-base rounded-xl',
};

const errorSizeClasses = computed(() => {
  switch (props.size) {
    case 'xs': return 'text-[8px]';
    case 'sm': return 'text-[10px]';
    default: return 'text-xs';
  }
});

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement;
  const value = props.type === 'number' ? parseFloat(target.value) || 0 : target.value;
  emit('update:modelValue', value);
};
</script>

<style scoped>
@reference "tailwindcss";

.input-field {
  @apply w-full border border-gray-300 text-gray-900;
  @apply focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20;
  @apply transition-colors duration-200;
}
</style>