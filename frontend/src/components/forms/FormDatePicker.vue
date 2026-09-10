<template>
  <div class="w-full">
    <label v-if="label" :for="id" class="block text-sm font-medium text-gray-700 mb-1">
      {{ label }}
      <span v-if="required" class="text-red-500">*</span>
    </label>
    <input
      :id="id"
      type="date"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :required="required"
      :min="min"
      :max="max"
      class="input-field"
      :class="[
        { 'border-red-500 focus:ring-red-500 focus:border-red-500': hasError },
        { 'bg-gray-100 cursor-not-allowed': disabled },
        { 'bg-gray-50': readonly }
      ]"
      @input="handleInput"
      @focus="$emit('focus')"
      @blur="$emit('blur')"
    />
    <p v-if="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
    <p v-else-if="helper" class="mt-1 text-sm text-gray-500">{{ helper }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  modelValue: string;
  label?: string;
  placeholder?: string;
  error?: string;
  helper?: string;
  required?: boolean;
  disabled?: boolean;
  readonly?: boolean;
  min?: string;
  max?: string;
  id?: string;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: '',
  error: '',
  helper: '',
  required: false,
  disabled: false,
  readonly: false,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
  (e: 'focus'): void;
  (e: 'blur'): void;
}>();

const hasError = computed(() => !!props.error);

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement;
  emit('update:modelValue', target.value);
};
</script>

<style scoped>
.input-field {
  @apply w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900;
  @apply focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20;
  @apply transition-colors duration-200;
}
</style>