<template>
  <div class="w-full">
    <textarea
      :id="id"
      :value="modelValue"
      :placeholder="placeholder"
      :disabled="disabled"
      :readonly="readonly"
      :required="required"
      :rows="rows"
      :name="name"
      class="textarea-field"
      :class="[
        { 'border-red-500 focus:ring-red-500 focus:border-red-500': hasError },
        { 'bg-gray-100 cursor-not-allowed': disabled },
        { 'bg-gray-50': readonly }
      ]"
      @input="handleInput"
      @focus="$emit('focus', $event)"
      @blur="$emit('blur', $event)"
    />
    <p v-if="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
    <p v-else-if="helper" class="mt-1 text-sm text-gray-500">{{ helper }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  modelValue: string;
  placeholder?: string;
  error?: string;
  helper?: string;
  required?: boolean;
  disabled?: boolean;
  readonly?: boolean;
  rows?: number;
  id?: string;
  name?: string;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: '',
  error: '',
  helper: '',
  required: false,
  disabled: false,
  readonly: false,
  rows: 4,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
  (e: 'focus', event: FocusEvent): void;
  (e: 'blur', event: FocusEvent): void;
}>();

const hasError = computed(() => !!props.error);

const handleInput = (event: Event) => {
  const target = event.target as HTMLTextAreaElement;
  emit('update:modelValue', target.value);
};
</script>

<style>@reference "tailwindcss";
.textarea-field {
  @apply w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900;
  @apply focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20;
  @apply transition-colors duration-200 resize-y;
}
</style>

