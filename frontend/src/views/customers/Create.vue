<template>
  <div class="customer-create">
    <div class="page-header">
      <h2>➕ Add Customer</h2>
      <div class="header-actions">
        <button class="btn-secondary" @click="goBack">← Back to Customers</button>
      </div>
    </div>

    <div class="create-content">
      <form @submit.prevent="saveCustomer">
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
            <label>Customer Type</label>
            <select v-model="form.customer_type" class="form-input">
              <option value="retail">Retail</option>
              <option value="wholesale">Wholesale</option>
              <option value="corporate">Corporate</option>
            </select>
          </div>
          <div class="form-group">
            <label>Credit Limit</label>
            <input v-model.number="form.credit_limit" class="form-input" type="number" placeholder="0" />
          </div>
        </div>

        <div class="form-check">
          <input type="checkbox" v-model="form.is_active" id="customerActive" />
          <label for="customerActive">Active</label>
        </div>

        <div class="form-actions">
          <button type="button" class="btn-cancel" @click="goBack">Cancel</button>
          <button type="submit" class="btn-save">💾 Save Customer</button>
        </div>
      </form>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useCustomerStore } from '@/stores/customer';
import { useToastStore } from '@/stores/toast';

const router = useRouter();
const customerStore = useCustomerStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const form = ref({
  name: '',
  phone: '',
  email: '',
  address: '',
  customer_type: 'retail',
  credit_limit: 0,
  is_active: true,
});

async function saveCustomer() {
  if (!form.value.name) {
    showToast('Name is required', 'warning');
    return;
  }

  try {
    await customerStore.createCustomer(form.value);
    showToast('Customer created successfully!', 'success');
    router.push('/dashboard/customers');
  } catch (error: any) {
    showToast(error.message || 'Failed to create customer', 'error');
  }
}

function goBack() {
  router.push('/dashboard/customers');
}
</script>

<style scoped>
.customer-create { padding: 0; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.page-header h2 { font-size: 18px; font-weight: 600; color: #1a2332; margin: 0; }
.header-actions { display: flex; gap: 6px; }

.btn-secondary { padding: 4px 12px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; font-size: 12px; }
.btn-secondary:hover { background: #e5e7eb; }

.create-content { max-width: 600px; }

.form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
.form-group { margin-bottom: 12px; }
.form-group label { display: block; font-size: 12px; font-weight: 500; color: #4b5563; margin-bottom: 3px; }
.form-input { width: 100%; padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 4px; font-size: 13px; }
.form-input:focus { outline: none; border-color: #059669; }
.form-input:disabled { background: #f3f4f6; }

.form-check { display: flex; align-items: center; gap: 8px; padding-top: 4px; }
.form-check input[type="checkbox"] { width: 16px; height: 16px; cursor: pointer; accent-color: #059669; }
.form-check label { cursor: pointer; font-size: 13px; color: #4b5563; }

.form-actions { display: flex; gap: 8px; justify-content: flex-end; margin-top: 16px; padding-top: 16px; border-top: 1px solid #e5e7eb; }
.btn-cancel { padding: 6px 16px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; }
.btn-cancel:hover { background: #e5e7eb; }
.btn-save { padding: 6px 16px; background: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; }
.btn-save:hover { background: #047857; }

@media (max-width: 600px) {
  .form-row { grid-template-columns: 1fr; gap: 0; }
}
</style>