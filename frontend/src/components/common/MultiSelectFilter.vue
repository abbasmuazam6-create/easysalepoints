<template>
  <div class="multi-select-filter">
    <div class="dropdown" ref="dropdownRef">
      <button class="dropdown-toggle" @click="toggleDropdown">
        <span class="selected-label">{{ selectedLabel || placeholder }}</span>
        <span class="dropdown-arrow">▼</span>
      </button>

      <div v-if="isOpen" class="dropdown-menu">
        <div class="dropdown-search" v-if="searchable">
          <input
            v-model="search"
            class="search-input"
            placeholder="Search..."
            @click.stop
          />
        </div>
        <div class="dropdown-options">
          <label
            v-for="option in filteredOptions"
            :key="option.value"
            class="dropdown-option"
          >
            <input
              type="checkbox"
              :value="option.value"
              v-model="selectedValues"
              @change="updateValue"
            />
            <span>{{ option.label }}</span>
          </label>
          <div v-if="filteredOptions.length === 0" class="no-options">
            No options found
          </div>
        </div>
        <div class="dropdown-actions">
          <button class="btn-select-all" @click="selectAll">Select All</button>
          <button class="btn-clear" @click="clearAll">Clear</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps<{
  modelValue: (string | number)[];
  options: { value: string | number; label: string }[];
  placeholder?: string;
  searchable?: boolean;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: (string | number)[]): void;
}>();

const isOpen = ref(false);
const search = ref('');
const dropdownRef = ref<HTMLElement | null>(null);

const selectedValues = ref<(string | number)[]>([...props.modelValue]);

const selectedLabel = computed(() => {
  if (selectedValues.value.length === 0) return '';
  if (selectedValues.value.length === 1) {
    const option = props.options.find(o => o.value === selectedValues.value[0]);
    return option?.label || '';
  }
  return `${selectedValues.value.length} selected`;
});

const filteredOptions = computed(() => {
  if (!search.value) return props.options;
  return props.options.filter(opt =>
    opt.label.toLowerCase().includes(search.value.toLowerCase())
  );
});

function toggleDropdown() {
  isOpen.value = !isOpen.value;
  if (!isOpen.value) {
    search.value = '';
  }
}

function updateValue() {
  emit('update:modelValue', selectedValues.value);
}

function selectAll() {
  selectedValues.value = props.options.map(o => o.value);
  updateValue();
}

function clearAll() {
  selectedValues.value = [];
  updateValue();
}

function handleClickOutside(event: MouseEvent) {
  if (dropdownRef.value && !dropdownRef.value.contains(event.target as Node)) {
    isOpen.value = false;
    search.value = '';
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});

watch(() => props.modelValue, (newVal) => {
  selectedValues.value = [...newVal];
}, { deep: true });
</script>

<style scoped>
.multi-select-filter {
  position: relative;
  display: inline-block;
  min-width: 150px;
}

.dropdown-toggle {
  display: flex;
  justify-content: space-between;
  align-items: center;
  width: 100%;
  padding: 6px 12px;
  background: white;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  color: #1f2937;
  gap: 8px;
}

.dropdown-toggle:hover {
  border-color: #9ca3af;
}

.selected-label {
  flex: 1;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #6b7280;
}

.selected-label:not(:empty) {
  color: #1f2937;
}

.dropdown-arrow {
  font-size: 10px;
  color: #6b7280;
}

.dropdown-menu {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  margin-top: 4px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  z-index: 100;
  min-width: 200px;
  max-width: 300px;
}

.dropdown-search {
  padding: 8px 10px;
  border-bottom: 1px solid #e5e7eb;
}

.search-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
}

.search-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.dropdown-options {
  max-height: 200px;
  overflow-y: auto;
  padding: 4px 0;
}

.dropdown-option {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  cursor: pointer;
  font-size: 13px;
}

.dropdown-option:hover {
  background: #f3f4f6;
}

.dropdown-option input[type="checkbox"] {
  cursor: pointer;
  accent-color: #059669;
}

.no-options {
  padding: 12px;
  text-align: center;
  color: #6b7280;
  font-size: 13px;
}

.dropdown-actions {
  display: flex;
  justify-content: space-between;
  padding: 6px 12px;
  border-top: 1px solid #e5e7eb;
}

.btn-select-all,
.btn-clear {
  padding: 4px 12px;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  background: transparent;
  color: #4b5563;
}

.btn-select-all:hover {
  background: #e5e7eb;
}

.btn-clear:hover {
  background: #fee2e2;
  color: #dc2626;
}
</style>