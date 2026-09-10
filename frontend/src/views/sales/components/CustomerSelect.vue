<template>
  <div class="customer-select">
    <div class="select-with-add">
      <select v-model="selectedCustomerId" class="form-input" @change="onSelect">
        <option :value="null">Walk-in Customer</option>
        <option v-for="customer in customers" :key="customer.id" :value="customer.id">
          {{ customer.name }} {{ customer.phone ? '(' + customer.phone + ')' : '' }}
          <span v-if="customer.balance > 0" class="balance-badge">(Rs {{ formatPrice(customer.balance) }})</span>
        </option>
      </select>
      <button type="button" class="btn-add-new" @click="openAddModal">+</button>
    </div>

    <!-- Balance Display -->
    <div v-if="selectedCustomerId && customerBalance > 0" class="balance-display" :class="{ 'has-balance': customerBalance > 0 }">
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
import { ref, computed, watch } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import api from '@/api';
import { useToastStore } from '@/stores/toast';

const props = defineProps<{
  modelValue: number | null;
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: number | null): void;
  (e: 'customer-added', customer: any): void;
  (e: 'customer-selected', customer: any): void;
}>();

const toastStore = useToastStore();
const { showToast } = toastStore;

const customers = ref<any[]>([]);
const showAddModal = ref(false);
const saving = ref(false);
const customerBalance = ref(0);

const newCustomer = ref({
  name: '',
  phone: '',
  address: '',
});

const selectedCustomerId = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val),
});

function formatPrice(price: any): string {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

async function loadCustomers() {
  try {
    const response = await api.get('/customers', { 
      params: { active_only: true, limit: 100 } 
    });
    
    if (response.data.success) {
      // ✅ Handle different response structures
      let customerData = response.data.data;
      if (customerData && customerData.data && Array.isArray(customerData.data)) {
        customerData = customerData.data;
      }
      customers.value = Array.isArray(customerData) ? customerData : [];
      console.log('✅ Customers loaded:', customers.value.length);
    }
  } catch (error) {
    console.error('Failed to load customers:', error);
    customers.value = [];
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

function onSelect() {
  const customer = customers.value.find(c => c.id === selectedCustomerId.value);
  emit('customer-selected', customer || null);
  if (selectedCustomerId.value) {
    fetchCustomerBalance(selectedCustomerId.value);
  } else {
    customerBalance.value = 0;
  }
}

function openAddModal() {
  showAddModal.value = true;
  newCustomer.value = { name: '', phone: '', address: '' };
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

    // ✅ Check response structure
    if (response.data.success) {
      const customer = response.data.data;
      
      // ✅ Add to customers list
      customers.value = [customer, ...customers.value];
      
      // ✅ Select the new customer
      selectedCustomerId.value = customer.id;
      emit('customer-added', customer);
      emit('customer-selected', customer);
      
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

watch(() => props.modelValue, (val) => {
  if (val) {
    fetchCustomerBalance(val);
  } else {
    customerBalance.value = 0;
  }
});

loadCustomers();
</script>

<style scoped>
.customer-select {
  flex: 1;
}

.select-with-add {
  display: flex;
  gap: 4px;
  align-items: center;
}

.select-with-add select {
  flex: 1;
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 13px;
  height: 34px;
  background: white;
}

.select-with-add select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.btn-add-new {
  padding: 0 10px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 16px;
  cursor: pointer;
  height: 34px;
  min-width: 34px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-add-new:hover {
  background: #047857;
}

.balance-display {
  font-size: 12px;
  color: #6b7280;
  margin-top: 2px;
  padding: 2px 8px;
  border-radius: 3px;
}

.balance-display.has-balance {
  color: #dc2626;
  font-weight: 600;
}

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
</style>