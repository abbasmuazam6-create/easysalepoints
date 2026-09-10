<template>
  <div class="customer-select">
    <div class="customer-select-wrapper">
      <!-- Search Input / Display -->
      <div class="customer-input-wrapper">
        <input
          ref="searchInputRef"
          type="text"
          class="form-input"
          :class="{ 'input-focus': isDropdownOpen, 'border-red-500': error }"
          :value="displayText"
          placeholder="Search customers..."
          @input="handleSearchInput"
          @focus="openDropdown"
          @blur="closeDropdown"
          @keydown.down.prevent="navigateDown"
          @keydown.up.prevent="navigateUp"
          @keydown.enter.prevent="selectHighlighted"
          @keydown.esc="closeDropdownImmediate"
          :disabled="disabled"
          autocomplete="off"
        />
        <span class="dropdown-icon" :class="{ 'rotate-180': isDropdownOpen }">▼</span>
      </div>

      <!-- + Add Customer Button -->
      <button
        type="button"
        class="btn-add-customer"
        @click="openAddModal"
        title="Add new customer"
      >
        +
      </button>

      <!-- Error Message -->
      <span v-if="error" class="error-text">{{ error }}</span>

      <!-- Dropdown -->
      <div v-if="isDropdownOpen && !disabled" class="customer-dropdown">
        <!-- Loading -->
        <div v-if="loading" class="dropdown-loading">
          <span class="spinner spin">⟳</span> Loading...
        </div>

        <!-- No Results -->
        <div v-else-if="filteredCustomers.length === 0" class="dropdown-empty">
          <span v-if="searchQuery">No customers found</span>
          <span v-else>No customers available</span>
        </div>

        <!-- Results -->
        <div v-else class="dropdown-items">
          <!-- Walk-in Option -->
          <div
            class="dropdown-item walk-in-item"
            :class="{ 'dropdown-item-active': highlightedIndex === -1 }"
            @mousedown.prevent="selectCustomer(null)"
          >
            <div class="customer-info">
              <span class="customer-name">Walk-in Customer</span>
            </div>
          </div>

          <!-- Customer List -->
          <div
            v-for="(customer, index) in filteredCustomers"
            :key="customer.id"
            class="dropdown-item"
            :class="{ 'dropdown-item-active': highlightedIndex === index }"
            @mousedown.prevent="selectCustomer(customer)"
            @mouseenter="highlightedIndex = index"
          >
            <div class="customer-info">
              <span class="customer-name">{{ customer.name }}</span>
              <span v-if="customer.phone" class="customer-phone">{{ customer.phone }}</span>
            </div>
            <div v-if="customer.balance > 0" class="customer-balance">
              Rs {{ formatPrice(customer.balance) }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Balance Display -->
    <div v-if="modelValue && customerBalance > 0" class="balance-display has-balance">
      Balance: Rs {{ formatPrice(customerBalance) }}
    </div>

    <!-- Add Customer Modal -->
    <AppModal
      v-model="showAddModal"
      title="Add New Customer"
      size="sm"
      @close="closeAddModal"
    >
      <template #body>
        <form @submit.prevent="saveCustomer" class="add-customer-form">
          <div class="form-group">
            <label>Name *</label>
            <input v-model="newCustomer.name" class="form-input" required placeholder="Enter customer name" />
          </div>
          <div class="form-group">
            <label>Phone *</label>
            <input v-model="newCustomer.phone" class="form-input" required placeholder="Enter phone number" />
          </div>
          <div class="form-group">
            <label>Address</label>
            <input v-model="newCustomer.address" class="form-input" placeholder="Enter address (optional)" />
          </div>
          <div class="form-actions">
            <button type="button" class="btn-cancel" @click="closeAddModal">Cancel</button>
            <button type="submit" class="btn-save" :disabled="saving">
              {{ saving ? 'Adding...' : 'Add Customer' }}
            </button>
          </div>
        </form>
      </template>
    </AppModal>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import api from '@/api';
import { useToastStore } from '@/stores/toast';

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

const emit = defineEmits<{
  (e: 'update:modelValue', value: number | null): void;
  (e: 'customer-added', customer: any): void;
  (e: 'customer-selected', customer: any): void;
}>();

// ============================================================
// STORES
// ============================================================
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// STATE
// ============================================================
const customers = ref<any[]>([]);
const loading = ref(false);
const isDropdownOpen = ref(false);
const searchQuery = ref('');
const highlightedIndex = ref(-1);
const searchInputRef = ref<HTMLInputElement | null>(null);
const saving = ref(false);
const customerBalance = ref(0);

const showAddModal = ref(false);
const newCustomer = ref({
  name: '',
  phone: '',
  address: '',
});

// ============================================================
// COMPUTED
// ============================================================
const selectedCustomer = computed(() => {
  if (!props.modelValue) return null;
  return customers.value.find(c => c.id === props.modelValue);
});

const displayText = computed(() => {
  if (selectedCustomer.value) {
    return selectedCustomer.value.name;
  }
  return searchQuery.value;
});

const filteredCustomers = computed(() => {
  if (!searchQuery.value.trim()) {
    return customers.value;
  }

  const query = searchQuery.value.toLowerCase().trim();
  return customers.value.filter(customer => {
    const nameMatch = customer.name?.toLowerCase().includes(query);
    const phoneMatch = customer.phone?.includes(query);
    return nameMatch || phoneMatch;
  });
});

// ============================================================
// FORMAT HELPERS
// ============================================================
function formatPrice(price: any): string {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

// ============================================================
// SEARCH & DROPDOWN METHODS
// ============================================================
function handleSearchInput(event: Event) {
  const target = event.target as HTMLInputElement;
  searchQuery.value = target.value;
  highlightedIndex.value = -1;
  isDropdownOpen.value = true;

  // Clear selection if user starts typing something different
  if (selectedCustomer.value && target.value !== selectedCustomer.value.name) {
    emit('update:modelValue', null);
    emit('customer-selected', null);
    customerBalance.value = 0;
  }
}

function openDropdown() {
  if (!props.disabled && !isDropdownOpen.value) {
    isDropdownOpen.value = true;
    highlightedIndex.value = -1;
    // If a customer is selected, prefill the search with its name
    if (selectedCustomer.value) {
      searchQuery.value = selectedCustomer.value.name;
    }
  }
}

function closeDropdown() {
  setTimeout(() => {
    isDropdownOpen.value = false;
    highlightedIndex.value = -1;
    // Reset search if nothing is selected
    if (!selectedCustomer.value) {
      searchQuery.value = '';
    }
  }, 200);
}

function closeDropdownImmediate() {
  isDropdownOpen.value = false;
  highlightedIndex.value = -1;
  if (!selectedCustomer.value) {
    searchQuery.value = '';
  }
}

function navigateDown() {
  if (filteredCustomers.value.length === 0) return;
  highlightedIndex.value = (highlightedIndex.value + 1) % filteredCustomers.value.length;
}

function navigateUp() {
  if (filteredCustomers.value.length === 0) return;
  highlightedIndex.value = (highlightedIndex.value - 1 + filteredCustomers.value.length) % filteredCustomers.value.length;
}

function selectHighlighted() {
  if (highlightedIndex.value >= 0 && highlightedIndex.value < filteredCustomers.value.length) {
    selectCustomer(filteredCustomers.value[highlightedIndex.value]);
  } else if (highlightedIndex.value === -1 && filteredCustomers.value.length > 0) {
    // Default: select first result on enter if none highlighted
    selectCustomer(filteredCustomers.value[0]);
  }
}

function selectCustomer(customer: any) {
  if (!customer) {
    // Walk-in
    emit('update:modelValue', null);
    emit('customer-selected', null);
    searchQuery.value = '';
    customerBalance.value = 0;
  } else {
    emit('update:modelValue', customer.id);
    emit('customer-selected', customer);
    searchQuery.value = customer.name;
    fetchCustomerBalance(customer.id);
  }
  isDropdownOpen.value = false;
  highlightedIndex.value = -1;
}

// ============================================================
// API METHODS
// ============================================================
async function loadCustomers() {
  loading.value = true;
  try {
    const response = await api.get('/customers', {
      params: { active_only: true, limit: 100 }
    });

    if (response.data.success) {
      let customerData = response.data.data;
      if (customerData && customerData.data && Array.isArray(customerData.data)) {
        customerData = customerData.data;
      }
      customers.value = Array.isArray(customerData) ? customerData : [];
    }
  } catch (error) {
    console.error('Failed to load customers:', error);
    customers.value = [];
  } finally {
    loading.value = false;
  }
}

async function fetchCustomerBalance(customerId: number) {
  try {
    const response = await api.get(`/sales/customer/${customerId}/balance`);
    if (response.data.success) {
      customerBalance.value = response.data.data.balance || 0;
    }
  } catch (error) {
    customerBalance.value = 0;
  }
}

// ============================================================
// ADD CUSTOMER MODAL
// ============================================================
function openAddModal() {
  showAddModal.value = true;
  newCustomer.value = { name: '', phone: '', address: '' };
  isDropdownOpen.value = false;
}

function closeAddModal() {
  showAddModal.value = false;
}

async function saveCustomer() {
  if (!newCustomer.value.name.trim() || !newCustomer.value.phone.trim()) {
    showToast('Name and phone are required', 'warning');
    return;
  }

  saving.value = true;
  try {
    const response = await api.post('/customers', {
      name: newCustomer.value.name.trim(),
      phone: newCustomer.value.phone.trim(),
      address: newCustomer.value.address.trim() || null,
      is_active: true,
    });

    if (response.data.success) {
      const customer = response.data.data;

      customers.value = [customer, ...customers.value];

      emit('customer-added', customer);
      emit('update:modelValue', customer.id);
      emit('customer-selected', customer);

      searchQuery.value = customer.name;
      fetchCustomerBalance(customer.id);

      showToast('Customer added successfully!', 'success');
      closeAddModal();
    } else {
      showToast(response.data.message || 'Failed to add customer', 'error');
    }
  } catch (error: any) {
    showToast(error.response?.data?.message || 'Failed to add customer', 'error');
  } finally {
    saving.value = false;
  }
}

// ============================================================
// CLICK OUTSIDE
// ============================================================
function handleClickOutside(event: MouseEvent) {
  const target = event.target as HTMLElement;
  const wrapper = document.querySelector('.customer-select-wrapper');
  if (wrapper && !wrapper.contains(target)) {
    closeDropdownImmediate();
  }
}

// ============================================================
// WATCHERS & LIFECYCLE
// ============================================================
import { watch } from 'vue';

watch(() => props.modelValue, (val) => {
  if (val) {
    fetchCustomerBalance(val);
  } else {
    customerBalance.value = 0;
  }
});

onMounted(() => {
  loadCustomers();
  document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener('click', handleClickOutside);
});
</script>

<style scoped>
/* ============================================================
   CUSTOMER SELECT - Wrapper
   ============================================================ */
.customer-select {
  position: relative;
  flex: 1;
  min-width: 150px;
}

.customer-select-wrapper {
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
.customer-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
  background: white;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  transition: all 0.2s;
  flex: 1;
}

.customer-input-wrapper:focus-within {
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.customer-input-wrapper .border-red-500 {
  border-color: #ef4444 !important;
}

.customer-input-wrapper .border-red-500:focus-within {
  box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.1) !important;
}

.input-focus {
  border-color: #059669 !important;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1) !important;
}

.customer-input-wrapper .form-input {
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

.customer-input-wrapper .form-input:focus {
  box-shadow: none !important;
}

.customer-input-wrapper .form-input:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
}

.customer-input-wrapper .form-input::placeholder {
  color: #9ca3af;
  font-size: 11px;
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
   + ADD CUSTOMER BUTTON
   ============================================================ */
.btn-add-customer {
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

.btn-add-customer:hover {
  background: #ecfdf5;
  border-color: #059669;
}

.btn-add-customer:active {
  transform: scale(0.95);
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

/* ============================================================
   DROPDOWN
   ============================================================ */
.customer-dropdown {
  position: absolute;
  top: calc(100% + 4px);
  left: 0;
  right: 0;
  background: white;
  border-radius: 4px;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
  border: 1px solid #e5e7eb;
  z-index: 100;
  max-height: 220px;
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
  max-height: 180px;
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

.walk-in-item {
  border-bottom: 2px solid #e5e7eb;
}

.walk-in-item .customer-name {
  font-style: italic;
  color: #6b7280;
}

.customer-info {
  display: flex;
  flex-direction: column;
  gap: 1px;
  flex: 1;
  min-width: 0;
}

.customer-name {
  font-size: 12px;
  font-weight: 500;
  color: #1f2937;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}

.customer-phone {
  font-size: 10px;
  color: #6b7280;
}

.customer-balance {
  font-size: 10px;
  font-weight: 600;
  color: #dc2626;
  padding: 2px 6px;
  background: #fef2f2;
  border-radius: 3px;
  flex-shrink: 0;
  margin-left: 6px;
}

/* ============================================================
   BALANCE DISPLAY
   ============================================================ */
.balance-display {
  font-size: 11px;
  color: #6b7280;
  margin-top: 2px;
  padding: 2px 8px;
  border-radius: 3px;
}

.balance-display.has-balance {
  color: #dc2626;
  font-weight: 600;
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
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

/* ============================================================
   MODAL FORM
   ============================================================ */
.add-customer-form {
  padding: 4px 0;
}

.add-customer-form .form-group {
  margin-bottom: 12px;
}

.add-customer-form .form-group label {
  display: block;
  font-size: 12px;
  font-weight: 500;
  color: #374151;
  margin-bottom: 4px;
}

.add-customer-form .form-input {
  width: 100%;
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
}

.add-customer-form .form-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.add-customer-form .form-actions {
  display: flex;
  justify-content: flex-end;
  gap: 8px;
  padding-top: 12px;
  border-top: 1px solid #e5e7eb;
  margin-top: 4px;
}

.add-customer-form .btn-cancel {
  padding: 6px 16px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}

.add-customer-form .btn-cancel:hover {
  background: #e5e7eb;
}

.add-customer-form .btn-save {
  padding: 6px 20px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
}

.add-customer-form .btn-save:hover:not(:disabled) {
  background: #047857;
}

.add-customer-form .btn-save:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* ============================================================
   RESPONSIVE
   ============================================================ */
@media (max-width: 600px) {
  .customer-select {
    min-width: 0;
    width: 100%;
  }
}
</style>