<template>
  <div class="relative w-full max-w-md">
    <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
      <font-awesome-icon icon="fa-solid fa-magnifying-glass" class="text-gray-400" />
    </div>
    <input
      :value="modelValue"
      type="text"
      :placeholder="placeholder"
      class="block w-full rounded-lg border border-gray-300 bg-white pl-10 pr-10 py-2 text-sm text-gray-900 placeholder-gray-500 focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-500/20"
      @input="handleInput"
      @keydown.enter="$emit('search', modelValue)"
    />
    <button
      v-if="modelValue"
      class="absolute inset-y-0 right-0 flex items-center pr-3 text-gray-400 hover:text-gray-600"
      @click="clear"
    >
      <font-awesome-icon icon="fa-solid fa-xmark" />
    </button>
  </div>
</template>

<script setup lang="ts">
import { useDebounce } from '@/composables/useDebounce';
import { ref, watch } from 'vue';

interface Props {
  modelValue: string;
  placeholder?: string;
  debounce?: number;
}

const props = withDefaults(defineProps<Props>(), {
  placeholder: 'Search...',
  debounce: 500,
});

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void;
  (e: 'search', value: string): void;
}>();

const searchValue = ref(props.modelValue);

// Watch for external changes
watch(() => props.modelValue, (newVal) => {
  searchValue.value = newVal;
});

// Debounce the search
const debouncedSearch = useDebounce(searchValue, props.debounce);

// Watch debounced value
watch(debouncedSearch, (newValue) => {
  emit('update:modelValue', newValue);
  emit('search', newValue);
});

const handleInput = (event: Event) => {
  const target = event.target as HTMLInputElement;
  searchValue.value = target.value;
};

const clear = () => {
  searchValue.value = '';
  emit('update:modelValue', '');
  emit('search', '');
};
</script>

