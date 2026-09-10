<template>
  <div class="supplier-select">
    <div class="supplier-select-wrapper">
      <!-- Search Input / Display -->
      <div class="supplier-input-wrapper">
        <input
          ref="searchInputRef"
          type="text"
          class="form-input"
          :class="{ 'input-focus': isDropdownOpen, 'border-red-500': error }"
          :value="displayText"
          placeholder="Search suppliers..."
          @input="handleSearchInput"
          @focus="openDropdown"
          @blur="closeDropdown"
          @keydown.down.prevent="navigateDown"
          @keydown.up.prevent="navigateUp"
          @keydown.enter.prevent="selectHighlighted"
          :disabled="disabled"
          autocomplete="off"
        />
        <span class="dropdown-icon" :class="{ 'rotate-180': isDropdownOpen }">▼</span>
      </div>

      <!-- + Add Supplier Button -->
      <button
        type="button"
        class="btn-add-supplier"
        @click="openNewSupplierModal"
        title="Add new supplier"
      >
        +
      </button>

      <!-- Error Message -->
      <span v-if="error" class="error-text">{{ error }}</span>

      <!-- Dropdown -->
      <div v-if="isDropdownOpen && !disabled" class="supplier-dropdown">
        <!-- Loading -->
        <div v-if="loading" class="dropdown-loading">
          <span class="spinner spin">⟳</span> Loading...
        </div>

        <!-- No Results -->
        <div v-else-if="filteredSuppliers.length === 0" class="dropdown-empty">
          <span v-if="searchQuery">No suppliers found</span>
          <span v-else>No suppliers available</span>
        </div>

        <!-- Results -->
        <div v-else class="dropdown-items">
          <div
            v-for="(supplier, index) in filteredSuppliers"
            :key="supplier.id"
            class="dropdown-item"
            :class="{ 'dropdown-item-active': highlightedIndex === index }"
            @mousedown.prevent="selectSupplier(supplier)"
            @mouseenter="highlightedIndex = index"
          >
            <div class="supplier-info">
              <span class="supplier-name">{{ supplier.name }}</span>
              <span v-if="supplier.phone" class="supplier-phone">{{ supplier.phone }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- New Supplier Modal - With proper validation -->
    <AppModal
      v-model="showModal"
      title="Add New Supplier"
      size="sm"
      :persistent="true"
      @close="closeModal"
    >
      <template #body>
        <form @submit.prevent="saveSupplier" class="space-y-2">
          <!-- Name - Required -->
          <div class="form-group">
            <label class="form-label">Supplier Name <span class="text-red-500">*</span></label>
            <input
              v-model="newSupplier.name"
              type="text"
              class="form-input"
              :class="{ 'border-red-500': errors.name }"
              placeholder="Enter supplier name"
              @focus="errors.name = ''"
              autofocus
            />
            <span v-if="errors.name" class="error-text">{{ errors.name }}</span>
          </div>

          <!-- Contact Person -->
          <div class="form-group">
            <label class="form-label">Contact Person</label>
            <input
              v-model="newSupplier.contact_person"
              type="text"
              class="form-input"
              placeholder="Enter contact person"
            />
          </div>

          <!-- Phone -->
          <div class="form-group">
            <label class="form-label">Phone</label>
            <input
              v-model="newSupplier.phone"
              type="text"
              class="form-input"
              placeholder="Enter phone number"
            />
          </div>

          <!-- Address -->
          <div class="form-group">
            <label class="form-label">Address</label>
            <input
              v-model="newSupplier.address"
              type="text"
              class="form-input"
              placeholder="Enter address"
            />
          </div>

          <!-- Global Error -->
          <div v-if="modalError" class="error-message">
            {{ modalError }}
          </div>
        </form>
      </template>

      <template #footer>
        <div class="flex justify-end gap-2 pt-2 border-t border-gray-200">
          <button type="button" class="btn-cancel" @click="closeModal">
            Cancel
          </button>
          <button type="submit" class="btn-save" :disabled="saving" @click="saveSupplier">
            {{ saving ? 'Saving...' : 'Add Supplier' }}
          </button>
        </div>
      </template>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import api from '@/api';

// ============================================================
// PROPS
// ============================================================
interface Props {
  modelValue: number | null;
  disabled?: boolean;
  required?: boolean;
  error?: string;
}

const props = withDefaults(defineProps<Props>(), {
  disabled: false,
  required: false,
  error: '',
});

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'update:modelValue', value: number | null): void;
  (e: 'supplier-added', supplier: any): void;
}>();

// ============================================================
// STORES
// ============================================================
const toastStore = useToastStore();
const shopStore = useShopStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const suppliers = ref<any[]>([]);
const loading = ref(false);
const isDropdownOpen = ref(false);
const searchQuery = ref('');
const highlightedIndex = ref(-1);
const searchInputRef = ref<HTMLInputElement | null>(null);
const saving = ref(false);
const modalError = ref('');

const showModal = ref(false);
const newSupplier = ref({
  name: '',
  contact_person: '',
  phone: '',
  address: '',
});

const errors = ref({
  name: '',
  phone: '',
  address: '',
});

// ============================================================
// COMPUTED
// ============================================================
const selectedSupplier = computed(() => {
  if (!props.modelValue) return null;
  return suppliers.value.find(s => s.id === props.modelValue);
});

const displayText = computed(() => {
  if (selectedSupplier.value) {
    return selectedSupplier.value.name;
  }
  return searchQuery.value;
});

const filteredSuppliers = computed(() => {
  if (!searchQuery.value.trim()) {
    return suppliers.value;
  }

  const query = searchQuery.value.toLowerCase().trim();
  return suppliers.value.filter(supplier =>
    supplier.name.toLowerCase().includes(query) ||
    (supplier.phone && supplier.phone.includes(query)) ||
    (supplier.contact_person && supplier.contact_person.toLowerCase().includes(query))
  );
});

// ============================================================
// METHODS
// ============================================================
function handleSearchInput(event: Event) {
  const target = event.target as HTMLInputElement;
  searchQuery.value = target.value;
  highlightedIndex.value = -1;
  isDropdownOpen.value = true;
  
  if (selectedSupplier.value) {
    emit('update:modelValue', null);
  }
}

function openDropdown() {
  if (!props.disabled && !isDropdownOpen.value) {
    isDropdownOpen.value = true;
    highlightedIndex.value = -1;
  }
}

function closeDropdown() {
  setTimeout(() => {
    isDropdownOpen.value = false;
    highlightedIndex.value = -1;
  }, 200);
}

function navigateDown() {
  if (filteredSuppliers.value.length === 0) return;
  highlightedIndex.value = (highlightedIndex.value + 1) % filteredSuppliers.value.length;
}

function navigateUp() {
  if (filteredSuppliers.value.length === 0) return;
  highlightedIndex.value = (highlightedIndex.value - 1 + filteredSuppliers.value.length) % filteredSuppliers.value.length;
}

function selectHighlighted() {
  if (highlightedIndex.value >= 0 && highlightedIndex.value < filteredSuppliers.value.length) {
    selectSupplier(filteredSuppliers.value[highlightedIndex.value]);
  }
}

function selectSupplier(supplier: any) {
  emit('update:modelValue', supplier.id);
  searchQuery.value = supplier.name;
  isDropdownOpen.value = false;
  highlightedIndex.value = -1;
}

function openNewSupplierModal() {
  resetForm();
  modalError.value = '';
  showModal.value = true;
  isDropdownOpen.value = false;
}

function closeModal() {
  showModal.value = false;
  resetForm();
  modalError.value = '';
}

function resetForm() {
  newSupplier.value = {
    name: '',
    contact_person: '',
    phone: '',
    address: '',
  };
  errors.value = {
    name: '',
    phone: '',
    address: '',
  };
}

// ============================================================
// ✅ VALIDATE WITH FRIENDLY MESSAGES
// ============================================================
function validateForm(): boolean {
  let isValid = true;
  errors.value = { name: '', phone: '', address: '' };
  modalError.value = '';

  // ✅ Validate Name
  if (!newSupplier.value.name.trim()) {
    errors.value.name = 'Please enter the supplier name';
    isValid = false;
  }

  return isValid;
}

async function loadSuppliers() {
  loading.value = true;
  try {
    const shopId = shopStore.currentShopId;
    const response = await api.get('/suppliers', {
      params: { 
        shop_id: shopId,
        active_only: true, 
        limit: 100 
      },
    });
    if (response.data.success) {
      suppliers.value = response.data.data.data || response.data.data || [];
    }
  } catch (error) {
    console.error('Failed to load suppliers:', error);
  } finally {
    loading.value = false;
  }
}

async function saveSupplier() {
  // ✅ Clear previous errors
  modalError.value = '';
  
  // ✅ Validate with friendly messages
  if (!validateForm()) {
    const firstError = errors.value.name || errors.value.phone || errors.value.address;
    showToast(firstError, 'error');
    return;
  }

  saving.value = true;

  try {
    const shopId = shopStore.currentShopId;
    if (!shopId) {
      showToast('No shop selected', 'error');
      saving.value = false;
      return;
    }

    const payload = {
      shop_id: shopId,
      name: newSupplier.value.name.trim(),
      contact_person: newSupplier.value.contact_person.trim() || '',
      phone: newSupplier.value.phone.trim() || '',
      address: newSupplier.value.address.trim() || '',
    };

    const response = await api.post('/suppliers', payload);
    
    if (response.data.success) {
      const supplier = response.data.data;
      suppliers.value = [supplier, ...suppliers.value];
      emit('supplier-added', supplier);
      emit('update:modelValue', supplier.id);
      searchQuery.value = supplier.name;
      showToast('Supplier added successfully!', 'success');
      closeModal();
    } else {
      modalError.value = response.data.message || 'Failed to add supplier';
      showToast(modalError.value, 'error');
    }
  } catch (error: any) {
    console.error('❌ Supplier save error:', error);
    
    const response = error.response;
    const status = response?.status;
    const data = response?.data;
    
    // ✅ Handle database null constraint errors
    if (data?.message?.includes('null value in column "phone"')) {
      showToast('Please enter the phone number', 'error');
    }
    // ✅ Handle other database null constraint errors
    else if (data?.message?.includes('null value in column')) {
      const match = data.message.match(/column "([^"]+)"/);
      if (match) {
        const column = match[1];
        const friendlyNames: Record<string, string> = {
          phone: 'phone number',
          email: 'email address',
          contact_person: 'contact person',
          tax_number: 'tax number',
          name: 'supplier name',
          address: 'address',
        };
        const friendlyName = friendlyNames[column] || column;
        const msg = `Please enter the ${friendlyName}`;
        showToast(msg, 'error');
        modalError.value = msg;
      } else {
        showToast('Please fill in all required fields', 'error');
      }
    }
    // ✅ Handle duplicate entry
    else if (data?.message?.includes('Duplicate entry') || data?.message?.includes('already exists')) {
      const msg = 'A supplier with this name already exists. Please use a different name.';
      showToast(msg, 'error');
      modalError.value = msg;
    }
    // ✅ Handle validation errors (422)
    else if (status === 422 && data?.errors) {
      const fieldErrors = data.errors;
      const firstField = Object.keys(fieldErrors)[0];
      const fieldNames: Record<string, string> = {
        name: 'supplier name',
        contact_person: 'contact person',
        phone: 'phone number',
        address: 'address',
        email: 'email',
      };
      const fieldName = fieldNames[firstField] || firstField;
      const errorMsg = fieldErrors[firstField][0];
      let friendlyMsg = errorMsg
        .replace(/^The /, 'Please enter the ')
        .replace(/ field is required\.?$/, '')
        .replace(/ is required\.?$/, '');
      showToast(friendlyMsg, 'error');
      modalError.value = friendlyMsg;
    }
    // ✅ Handle other errors
    else if (data?.message) {
      let msg = data.message;
      if (msg.includes('SQL') || msg.includes('DB::') || msg.includes('null value')) {
        msg = 'Please fill in all required fields.';
      }
      showToast(msg, 'error');
      modalError.value = msg;
    } else {
      showToast('Failed to add supplier. Please try again.', 'error');
      modalError.value = 'Failed to add supplier. Please try again.';
    }
  } finally {
    saving.value = false;
  }
}

function refresh() {
  loadSuppliers();
}

// ============================================================
// HANDLE CLICK OUTSIDE
// ============================================================
function handleClickOutside(event: MouseEvent) {
  const target = event.target as HTMLElement;
  const wrapper = document.querySelector('.supplier-select-wrapper');
  if (wrapper && !wrapper.contains(target)) {
    isDropdownOpen.value = false;
  }
}

// ============================================================
// LIFECYCLE
// ============================================================
onMounted(() => {
  loadSuppliers();
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});

defineExpose({
  refresh,
});
</script>

<style scoped>
/* ============================================================
   SUPPLIER SELECT - Wrapper
   ============================================================ */
.supplier-select {
  position: relative;
  flex: 1;
  min-width: 150px;
}

.supplier-select-wrapper {
  position: relative;
  display: flex;
  gap: 4px;
  align-items: flex-start;
  width: 100%;
  flex-wrap: wrap;
}

/* ============================================================
   INPUT WRAPPER
   ============================================================ */
.supplier-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  background: white;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  transition: all 0.2s;
  flex: 1;
}

.supplier-input-wrapper:focus-within {
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.supplier-input-wrapper .border-red-500 {
  border-color: #ef4444 !important;
}

.supplier-input-wrapper .border-red-500:focus-within {
  box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.1) !important;
}

.input-focus {
  border-color: #059669 !important;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1) !important;
}

.supplier-input-wrapper .form-input {
  flex: 1;
  border: none !important;
  padding: 4px 8px;
  font-size: 11px;
  background: transparent;
  outline: none;
  min-height: 28px;
  width: 100%;
  border-radius: 4px;
}

.supplier-input-wrapper .form-input:focus {
  box-shadow: none !important;
}

.supplier-input-wrapper .form-input:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
}

.supplier-input-wrapper .form-input::placeholder {
  color: #9ca3af;
  font-size: 11px;
}

/* ============================================================
   ERROR TEXT
   ============================================================ */
.error-text {
  display: block;
  color: #ef4444;
  font-size: 10px;
  margin-top: 2px;
  width: 100%;
}

.error-message {
  color: #dc2626;
  font-size: 11px;
  background: #fef2f2;
  padding: 6px 10px;
  border-radius: 4px;
  border: 1px solid #fecaca;
  margin-top: 4px;
  width: 100%;
}

/* ============================================================
   DROPDOWN ICON
   ============================================================ */
.dropdown-icon {
  padding: 0 8px;
  color: #9ca3af;
  font-size: 10px;
  transition: transform 0.2s;
  user-select: none;
}

.rotate-180 {
  transform: rotate(180deg);
}

/* ============================================================
   + ADD SUPPLIER BUTTON
   ============================================================ */
.btn-add-supplier {
  padding: 0;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 14px;
  font-weight: 600;
  color: #059669;
  cursor: pointer;
  transition: all 0.2s;
  height: 28px;
  width: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  min-width: 28px;
}

.btn-add-supplier:hover {
  background: #ecfdf5;
  border-color: #059669;
}

.btn-add-supplier:active {
  transform: scale(0.95);
}

/* ============================================================
   DROPDOWN
   ============================================================ */
.supplier-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  background: white;
  border-radius: 4px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
  border: 1px solid #e5e7eb;
  z-index: 100;
  max-height: 200px;
  overflow: hidden;
  animation: dropdownSlide 0.15s ease;
}

@keyframes dropdownSlide {
  from {
    opacity: 0;
    transform: translateY(-6px);
  }
  to {
    opacity: 1;
    transform: translateY(0);
  }
}

.dropdown-loading {
  padding: 12px;
  text-align: center;
  color: #6b7280;
  font-size: 11px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
}

.dropdown-empty {
  padding: 12px;
  text-align: center;
  color: #9ca3af;
  font-size: 11px;
}

.dropdown-items {
  max-height: 160px;
  overflow-y: auto;
  padding: 2px 0;
}

.dropdown-items::-webkit-scrollbar {
  width: 4px;
}

.dropdown-items::-webkit-scrollbar-track {
  background: #f3f4f6;
}

.dropdown-items::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 2px;
}

.dropdown-item {
  padding: 6px 10px;
  cursor: pointer;
  transition: all 0.15s;
  display: flex;
  justify-content: space-between;
  align-items: center;
  border-bottom: 1px solid #f3f4f6;
}

.dropdown-item:last-child {
  border-bottom: none;
}

.dropdown-item:hover,
.dropdown-item-active {
  background: #f0fdf4;
}

.supplier-info {
  display: flex;
  flex-direction: column;
  gap: 1px;
  flex: 1;
  min-width: 0;
}

.supplier-name {
  font-size: 12px;
  font-weight: 500;
  color: #1f2937;
}

.supplier-phone {
  font-size: 10px;
  color: #6b7280;
}

/* ============================================================
   SPINNER
   ============================================================ */
.spinner {
  display: inline-block;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

/* ============================================================
   MODAL
   ============================================================ */
.space-y-2 > * + * {
  margin-top: 6px;
}

.form-group {
  margin-bottom: 0;
}

.form-label {
  display: block;
  font-size: 10px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 2px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.text-red-500 {
  color: #ef4444;
}

.form-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 11px;
  transition: all 0.2s;
  background: #ffffff;
  height: 28px;
}

.form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.form-input::placeholder {
  color: #9ca3af;
  font-size: 11px;
}

.form-input.border-red-500 {
  border-color: #ef4444;
}

.form-input.border-red-500:focus {
  box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.1);
}

.btn-cancel {
  padding: 4px 14px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  color: #374151;
  transition: all 0.2s;
  height: 30px;
}

.btn-cancel:hover {
  background: #e5e7eb;
}

.btn-save {
  padding: 4px 16px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  transition: all 0.2s;
  height: 30px;
}

.btn-save:hover:not(:disabled) {
  background: #047857;
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.flex {
  display: flex;
}

.justify-end {
  justify-content: flex-end;
}

.gap-2 {
  gap: 6px;
}

.pt-2 {
  padding-top: 6px;
}

.border-t {
  border-top: 1px solid #e5e7eb;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 600px) {
  .supplier-select {
    min-width: 0;
    width: 100%;
  }

  .dropdown-item {
    flex-direction: column;
    align-items: flex-start;
    gap: 2px;
  }
}
</style>