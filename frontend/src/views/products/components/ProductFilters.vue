<template>
  <div class="flex flex-wrap gap-2">
    <FormSelect
      v-model="localFilters.category_id"
      :options="categoryOptions"
      placeholder="Category"
      size="sm"
      class="w-36"
      @update:model-value="emitChange"
    />
    <FormSelect
      v-model="localFilters.brand_id"
      :options="brandOptions"
      placeholder="Brand"
      size="sm"
      class="w-32"
      @update:model-value="emitChange"
    />
    <FormSelect
      v-model="localFilters.status"
      :options="statusOptions"
      placeholder="Status"
      size="sm"
      class="w-28"
      @update:model-value="emitChange"
    />
    <button
      v-if="hasFilters"
      @click="clearFilters"
      class="px-2.5 py-1 text-xs text-gray-500 hover:text-gray-700 transition-colors"
    >
      Clear
    </button>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import FormSelect from '@/components/forms/FormSelect.vue';

const props = defineProps<{
  modelValue: Record<string, any>;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: Record<string, any>): void;
  (e: 'change', key: string, value: any): void;
}>();

const localFilters = ref({ ...props.modelValue });

const categoryOptions = [
  { value: '', label: 'All Categories' },
  { value: 1, label: 'Electronics' },
  { value: 2, label: 'Clothing' },
];

const brandOptions = [
  { value: '', label: 'All Brands' },
  { value: 1, label: 'Samsung' },
  { value: 2, label: 'Apple' },
];

const statusOptions = [
  { value: '', label: 'All Status' },
  { value: 'active', label: 'Active' },
  { value: 'inactive', label: 'Inactive' },
];

const hasFilters = computed(() => {
  return Object.values(localFilters.value).some(v => v !== '' && v !== null && v !== undefined);
});

const emitChange = () => {
  emit('update:modelValue', localFilters.value);
  Object.entries(localFilters.value).forEach(([key, value]) => {
    emit('change', key, value);
  });
};

const clearFilters = () => {
  localFilters.value = {};
  emitChange();
};

watch(() => props.modelValue, (newVal) => {
  localFilters.value = { ...newVal };
}, { deep: true });
</script>