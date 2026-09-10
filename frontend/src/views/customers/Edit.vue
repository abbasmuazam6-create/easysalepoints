<template>
  <div class="customer-edit">
    <div class="page-header">
      <h2>✏️ Edit Customer</h2>
      <div class="header-actions">
        <button class="btn-secondary" @click="goBack">← Back to Customers</button>
      </div>
    </div>

    <div class="edit-content">
      <div v-if="loading" class="loading-text">Loading customer...</div>
      <div v-else-if="!customer" class="empty-state">Customer not found</div>

      <form v-else @submit.prevent="updateCustomer">
        <div class="form-group">
          <label>Name *</label>
          <input v-model="form.name" class="form-input" placeholder="Enter customer name..." required />
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Phone</label>
            <input v-model="form.phone" class="form-input" placeholder="Enter phone..." />
          </div>
          <div class="form-group">
            <label>Email</label>
            <input v-model="form.email" class="form-input" type="email" placeholder="Enter email..." />
          </div>
        </div>

        <div class="form-group">
          <label>Address</label>
          <textarea v-model="form.address" class="form-input" rows="2" placeholder="Enter address..."></textarea>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>City</label>
            <input v-model="form.city" class="form-input" placeholder="Enter city..." />
          </div>
          <div class="form-group">
            <label>State</label>
            <input v-model="form.state" class="form-input" placeholder="Enter state..." />
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>ZIP Code</label>
            <input v-model="form.zip_code" class="form-input" placeholder="Enter ZIP..." />
          </div>
          <div class="form-group">
            <label>Tax Number</label>
            <input v-model="form.tax_number" class="form-input" placeholder="Enter tax number..." />
          </div>
        </div>

        <div class="form-group">
          <label>Credit Limit</label>
          <input v-model.number="form.credit_limit" class="form-input" type="number" placeholder="0" />
        </div>

        <div class="form-check">
          <input type="checkbox" v-model="form.is_active" id="customerActive" />
          <label for="customerActive">Active</label>
        </div>

        <div class="form-actions">
          <button type="button" class="btn-cancel" @click="goBack">Cancel</button>
          <button type="submit" class="btn-save">💾 Update Customer</button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useCustomerStore } from '@/stores/customer';
import { useToastStore } from '@/stores/toast';

const router = useRouter();
const route = useRoute();
const customerStore = useCustomerStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const loading = ref(false);
const customer = ref<any>(null);
const form = ref({
  name: '',
  phone: '',
  email: '',
  address: '',
  city: '',
  state: '',
  zip_code: '',
  tax_number: '',
  credit_limit: 0,
  is_active: true,
});

async function loadCustomer() {
  const id = parseInt(route.params.id as string);
  if (!id) {
    showToast('Invalid customer ID', 'error');
    router.push('/dashboard/customers');
    return;
  }

  loading.value = true;
  try {
    customer.value = await customerStore.fetchCustomer(id);
    form.value = { ...customer.value };
  } catch (error: any) {
    showToast(error.message || 'Failed to load customer', 'error');
    router.push('/dashboard/customers');
  } finally {
    loading.value = false;
  }
}

async function updateCustomer() {
  if (!form.value.name) {
    showToast('Name is required', 'warning');
    return;
  }

  try {
    await customerStore.updateCustomer(customer.value.id, form.value);
    showToast('Customer updated successfully!', 'success');
    router.push('/dashboard/customers');
  } catch (error: any) {
    showToast(error.message || 'Failed to update customer', 'error');
  }
}

function goBack() {
  router.push('/dashboard/customers');
}

onMounted(() => {
  loadCustomer();
});
</script>

<style scoped>
.customer-edit { padding: 0; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.page-header h2 { font-size: 18px; font-weight: 600; color: #1a2332; margin: 0; }
.header-actions { display: flex; gap: 6px; }

.btn-secondary { padding: 4px 12px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; font-size: 12px; }
.btn-secondary:hover { background: #e5e7eb; }

.edit-content { max-width: 600px; }
.loading-text { text-align: center; padding: 40px; color: #6b7280; }
.empty-state { text-align: center; padding: 40px; color: #6b7280; }

.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.form-group { margin-bottom: 12px; }
.form-group label { display: block; font-size: 12px; font-weight: 500; color: #4b5563; margin-bottom: 3px; }
.form-input { width: 100%; padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 13px; }
.form-input:focus { outline: none; border-color: #059669; }

.form-check { display: flex; align-items: center; gap: 8px; padding-top: 4px; }
.form-check input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; }
.form-check label { cursor: pointer; font-size: 13px; color: #4b5563; }

.form-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb; }
.btn-cancel { padding: 6px 16px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; }
.btn-save { padding: 6px 16px; background: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; }
.btn-save:hover { background: #047857; }

@media (max-width: 600px) {
  .form-row { grid-template-columns: 1fr; gap: 0; }
}
</style>