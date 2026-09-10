<template>
  <div class="w-full">
    <div class="relative flex items-center">
      <!-- Prefix -->
      <span v-if="prefix" class="absolute left-3 text-gray-500">{{ prefix }}</span>
      
      <!-- Input -->
      <input
        :id="id"
        type="number"
        :value="modelValue"
        :placeholder="placeholder"
        :disabled="disabled"
        :readonly="readonly"
        :required="required"
        :min="min"
        :max="max"
        :step="step"
        :name="name"
        class="number-input"
        :class="[
          { 'pl-7': prefix },
          { 'pr-7': suffix },
          { 'border-red-500 focus:ring-red-500 focus:border-red-500': hasError },
          { 'bg-gray-100 cursor-not-allowed': disabled },
          { 'bg-gray-50': readonly }
        ]"
        @input="handleInput"
        @focus="$emit('focus', $event)"
        @blur="$emit('blur', $event)"
      />
      
      <!-- Suffix -->
      <span v-if="suffix" class="absolute right-3 text-gray-500">{{ suffix }}</span>
      
      <!-- Increment/Decrement Buttons -->
      <div v-if="!readonly && !disabled" class="absolute right-1 flex flex-col">
        <button
          type="button"
          class="h-4 w-6 rounded-t hover:bg-gray-100 flex items-center justify-center text-gray-500"
          @click="increment"
        >
          <font-awesome-icon icon="fa-solid fa-chevron-up" class="text-[10px]" />
        </button>
        <button
          type="button"
          class="h-4 w-6 rounded-b hover:bg-gray-100 flex items-center justify-center text-gray-500"
          @click="decrement"
        >
          <font-awesome-icon icon="fa-solid fa-chevron-down" class="text-[10px]" />
        </button>
      </div>
    </div>
    <p v-if="error" class="mt-1 text-sm text-red-600">{{ error }}</p>
    <p v-else-if="helper" class="mt-1 text-sm text-gray-500">{{ helper }}</p>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue';

interface Props {
  modelValue: number;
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
  name?: string;
}

const props = withDefaults(defineProps<Props>(), {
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

const emit = defineEmits<{
  (e: 'update:modelValue', value: number): void;
  (e: 'focus', event: FocusEvent): void;
  (e: 'blur', event: FocusEvent): void;
}>();

const hasError = computed(() => !!props.error);

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement;
  const value = parseFloat(target.value);
  emit('update:modelValue', isNaN(value) ? 0 : value);
};

const increment = () => {
  const newValue = (props.modelValue || 0) + props.step;
  if (props.max === undefined || newValue <= props.max) {
    emit('update:modelValue', newValue);
  }
};

const decrement = () => {
  const newValue = (props.modelValue || 0) - props.step;
  if (props.min === undefined || newValue >= props.min) {
    emit('update:modelValue', newValue);
  }
};
</script>

<style>@reference "tailwindcss";
.number-input {
  @apply w-full rounded-lg border border-gray-300 px-3 py-2 text-gray-900;
  @apply focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20;
  @apply transition-colors duration-200;
  -moz-appearance: textfield;
}

.number-input::-webkit-outer-spin-button,
.number-input::-webkit-inner-spin-button {
  -webkit-appearance: none;
  margin: 0;
}
</style>

