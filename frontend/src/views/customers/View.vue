<template>
  <div class="customer-view">
    <div class="page-header">
      <h2>👤 Customer Details</h2>
      <div class="header-actions">
        <button class="btn-secondary" @click="goBack">← Back to Customers</button>
        <button class="btn-primary" @click="editCustomer">✏️ Edit</button>
      </div>
    </div>

    <div v-if="loading" class="loading-text">Loading customer...</div>
    <div v-else-if="!customer" class="empty-state">Customer not found</div>

    <div v-else class="view-content">
      <!-- Customer Info -->
      <div class="info-section">
        <div class="info-grid">
          <div class="info-item">
            <span class="label">Name</span>
            <span class="value"><strong>{{ customer.name }}</strong></span>
          </div>
          <div class="info-item">
            <span class="label">Phone</span>
            <span class="value">{{ customer.phone || '-' }}</span>
          </div>
          <div class="info-item">
            <span class="label">Email</span>
            <span class="value">{{ customer.email || '-' }}</span>
          </div>
          <div class="info-item">
            <span class="label">Address</span>
            <span class="value">{{ customer.address || '-' }}</span>
          </div>
          <div class="info-item">
            <span class="label">City</span>
            <span class="value">{{ customer.city || '-' }}</span>
          </div>
          <div class="info-item">
            <span class="label">State</span>
            <span class="value">{{ customer.state || '-' }}</span>
          </div>
          <div class="info-item">
            <span class="label">ZIP Code</span>
            <span class="value">{{ customer.zip_code || '-' }}</span>
          </div>
          <div class="info-item">
            <span class="label">Tax Number</span>
            <span class="value">{{ customer.tax_number || '-' }}</span>
          </div>
          <div class="info-item">
            <span class="label">Credit Limit</span>
            <span class="value">Rs {{ formatPrice(customer.credit_limit) }}</span>
          </div>
          <div class="info-item">
            <span class="label">Status</span>
            <span class="value">
              <span class="status-badge" :class="customer.is_active ? 'active' : 'inactive'">
                {{ customer.is_active ? '✅ Active' : '❌ Inactive' }}
              </span>
            </span>
          </div>
        </div>
      </div>

      <!-- Summary Cards -->
      <div class="summary-cards">
        <div class="summary-card">
          <span class="label">Total Sales</span>
          <span class="value">Rs {{ formatPrice(customer.total_sales || 0) }}</span>
        </div>
        <div class="summary-card">
          <span class="label">Total Paid</span>
          <span class="value">Rs {{ formatPrice(customer.total_paid || 0) }}</span>
        </div>
        <div class="summary-card danger">
          <span class="label">Due Amount</span>
          <span class="value">Rs {{ formatPrice(customer.due_amount || 0) }}</span>
        </div>
      </div>

      <!-- Recent Sales -->
      <div class="recent-sales">
        <h4>Recent Sales</h4>
        <div v-if="!customer.sales || customer.sales.length === 0" class="empty-state-small">
          No sales found
        </div>
        <table v-else class="data-table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Invoice</th>
              <th style="text-align:right;">Amount</th>
              <th style="text-align:right;">Paid</th>
              <th style="text-align:right;">Balance</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="sale in customer.sales" :key="sale.id">
              <td>{{ formatDate(sale.created_at) }}</td>
              <td>{{ sale.invoice_no || '-' }}</td>
              <td style="text-align:right;">Rs {{ formatPrice(sale.grand_total) }}</td>
              <td style="text-align:right;">Rs {{ formatPrice(sale.amount_paid) }}</td>
              <td style="text-align:right; color:#dc2626;">
                Rs {{ formatPrice(sale.grand_total - sale.amount_paid) }}
              </td>
              <td>
                <span class="status-badge" :class="sale.status || 'completed'">
                  {{ sale.status || 'Completed' }}
                </span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Actions -->
      <div class="action-buttons">
        <button class="btn-ledger" @click="goToLedger">📋 View Full Ledger</button>
        <button class="btn-receipt" @click="goToReceipts">💰 View Receipts</button>
      </div>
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

function formatPrice(price: number) {
  return price?.toLocaleString() || '0';
}

function formatDate(date: string) {
  if (!date) return '-';
  return new Date(date).toLocaleDateString();
}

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
  } catch (error: any) {
    showToast(error.message || 'Failed to load customer', 'error');
    router.push('/dashboard/customers');
  } finally {
    loading.value = false;
  }
}

function goBack() {
  router.push('/dashboard/customers');
}

function editCustomer() {
  if (customer.value) {
    router.push(`/dashboard/customers/edit/${customer.value.id}`);
  }
}

function goToLedger() {
  if (customer.value) {
    router.push(`/dashboard/customers/${customer.value.id}/ledger`);
  }
}

function goToReceipts() {
  if (customer.value) {
    router.push(`/dashboard/customers/${customer.value.id}/receipts`);
  }
}

onMounted(() => {
  loadCustomer();
});
</script>

<style scoped>
.customer-view { padding: 0; }
.page-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.page-header h2 { font-size: 18px; font-weight: 600; color: #1a2332; margin: 0; }
.header-actions { display: flex; gap: 6px; flex-wrap: wrap; }

.btn-primary { padding: 4px 12px; background: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 12px; }
.btn-primary:hover { background: #047857; }
.btn-secondary { padding: 4px 12px; background: #f3f4f6; border: 1px solid #d1d5db; border-radius: 4px; cursor: pointer; font-size: 12px; }
.btn-secondary:hover { background: #e5e7eb; }

.loading-text { text-align: center; padding: 40px; color: #6b7280; }
.empty-state { text-align: center; padding: 40px; color: #6b7280; }
.empty-state-small { text-align: center; padding: 20px; color: #6b7280; font-size: 13px; }

.view-content { max-width: 900px; }

.info-section {
  background: #f9fafb; padding: 16px 20px; border-radius: 6px; margin-bottom: 16px;
}
.info-grid { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 12px; }
.info-item { display: flex; flex-direction: column; }
.info-item .label { font-size: 11px; color: #6b7280; text-transform: uppercase; }
.info-item .value { font-size: 14px; color: #1a2332; padding-top: 2px; }

.summary-cards {
  display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 12px; margin-bottom: 16px;
}
.summary-card { background: white; padding: 12px 16px; border-radius: 6px; border: 1px solid #e5e7eb; text-align: center; }
.summary-card .label { display: block; font-size: 11px; color: #6b7280; }
.summary-card .value { display: block; font-size: 18px; font-weight: 700; color: #1a2332; }
.summary-card.danger .value { color: #dc2626; }

.recent-sales { background: white; border-radius: 6px; border: 1px solid #e5e7eb; padding: 12px 16px; margin-bottom: 16px; }
.recent-sales h4 { margin: 0 0 12px 0; font-size: 15px; color: #1a2332; }

.data-table { width: 100%; border-collapse: collapse; font-size: 12px; }
.data-table th { text-align: left; padding: 6px 10px; background: #f9fafb; color: #4b5563; font-weight: 500; font-size: 10px; text-transform: uppercase; border-bottom: 2px solid #e5e7eb; }
.data-table td { padding: 6px 10px; border-bottom: 1px solid #f3f4f6; }
.data-table tr:hover { background: #f9fafb; }

.status-badge { padding: 2px 8px; border-radius: 10px; font-size: 10px; font-weight: 500; }
.status-badge.active { background: #d1fae5; color: #065f46; }
.status-badge.inactive { background: #fee2e2; color: #991b1b; }
.status-badge.completed { background: #d1fae5; color: #065f46; }

.action-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
.btn-ledger { padding: 6px 16px; background: #2563eb; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
.btn-ledger:hover { background: #1d4ed8; }
.btn-receipt { padding: 6px 16px; background: #059669; color: white; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
.btn-receipt:hover { background: #047857; }

@media (max-width: 768px) {
  .info-grid { grid-template-columns: 1fr 1fr; }
  .page-header { flex-direction: column; align-items: stretch; gap: 8px; }
  .header-actions { justify-content: flex-start; }
}
</style>