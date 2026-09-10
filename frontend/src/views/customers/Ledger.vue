<template>
  <div class="ledger-page">
    <!-- Header -->
    <div class="ledger-header">
      <div class="header-left">
        <button class="btn-back" @click="goBack">← Back</button>
        <h2>📋 Customer Ledger</h2>
        <span v-if="customer" class="customer-name">{{ customer.name }}</span>
      </div>
      <div class="header-right">
        <button class="btn-print" @click="printLedger">🖨️ Print</button>
        <button class="btn-export" @click="exportLedger">📄 Export PDF</button>
      </div>
    </div>

    <!-- Customer Summary -->
    <div v-if="customer" class="customer-summary">
      <div class="summary-item">
        <span class="label">Phone</span>
        <span class="value">{{ customer.phone || '-' }}</span>
      </div>
      <div class="summary-item">
        <span class="label">Email</span>
        <span class="value">{{ customer.email || '-' }}</span>
      </div>
      <div class="summary-item">
        <span class="label">Total Sales</span>
        <span class="value">Rs {{ formatPrice(summary?.total_sales || 0) }}</span>
      </div>
      <div class="summary-item">
        <span class="label">Total Payments</span>
        <span class="value">Rs {{ formatPrice(summary?.total_payments || 0) }}</span>
      </div>
      <div class="summary-item highlight">
        <span class="label">Current Balance</span>
        <span class="value" :class="{ 'positive': (summary?.current_balance || 0) > 0 }">
          Rs {{ formatPrice(summary?.current_balance || 0) }}
        </span>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="loading-text">Loading ledger...</div>

    <!-- Empty State -->
    <div v-else-if="!ledger || ledger.length === 0" class="empty-state">
      <div class="empty-icon">📋</div>
      <h4>No transactions found</h4>
      <p>This customer has no sales or payments yet.</p>
    </div>

    <!-- Ledger Table -->
    <table v-else class="ledger-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Type</th>
          <th>Reference</th>
          <th class="text-right">Debit (Sales)</th>
          <th class="text-right">Credit (Payments)</th>
          <th class="text-right">Balance</th>
          <th>Notes</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(entry, index) in ledger" :key="index">
          <td>{{ formatDate(entry.date) }}</td>
          <td>
            <span class="type-badge" :class="entry.type === 'Sale' ? 'sale' : 'payment'">
              {{ entry.type }}
            </span>
          </td>
          <td>{{ entry.reference || '-' }}</td>
          <td class="text-right">{{ entry.debit > 0 ? 'Rs ' + formatPrice(entry.debit) : '-' }}</td>
          <td class="text-right">{{ entry.credit > 0 ? 'Rs ' + formatPrice(entry.credit) : '-' }}</td>
          <td class="text-right balance-cell">
            Rs {{ formatPrice(entry.balance) }}
          </td>
          <td>{{ entry.notes || '-' }}</td>
        </tr>
      </tbody>
      <tfoot>
        <tr class="total-row">
          <td colspan="6" class="text-right"><strong>Opening Balance</strong></td>
          <td><strong>Rs {{ formatPrice(summary?.opening_balance || 0) }}</strong></td>
        </tr>
        <tr class="total-row">
          <td colspan="6" class="text-right"><strong>Total Sales</strong></td>
          <td><strong>Rs {{ formatPrice(summary?.total_sales || 0) }}</strong></td>
        </tr>
        <tr class="total-row">
          <td colspan="6" class="text-right"><strong>Total Payments</strong></td>
          <td><strong>Rs {{ formatPrice(summary?.total_payments || 0) }}</strong></td>
        </tr>
        <tr class="total-row grand-total">
          <td colspan="6" class="text-right"><strong>Current Balance</strong></td>
          <td>
            <strong :class="{ 'positive': (summary?.current_balance || 0) > 0 }">
              Rs {{ formatPrice(summary?.current_balance || 0) }}
            </strong>
          </td>
        </tr>
      </tfoot>
    </table>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useCustomerStore } from '@/stores/customer';
import { useToastStore } from '@/stores/toast';
import dayjs from 'dayjs';

const router = useRouter();
const route = useRoute();
const customerStore = useCustomerStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const loading = ref(false);
const customer = ref<any>(null);
const ledger = ref<any[]>([]);
const summary = ref<any>(null);

const customerId = computed(() => Number(route.params.id));

function formatPrice(price: any) {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

function formatDate(date: string) {
  if (!date) return '-';
  return dayjs(date).format('DD MMM YYYY');
}

async function loadLedger() {
  if (!customerId.value) return;
  loading.value = true;
  try {
    const data = await customerStore.fetchLedger(customerId.value);
    if (data) {
      customer.value = data.customer;
      ledger.value = data.ledger || [];
      summary.value = data.summary;
    }
  } catch (error: any) {
    showToast(error.message || 'Failed to load ledger', 'error');
  } finally {
    loading.value = false;
  }
}

async function exportLedger() {
  try {
    await customerStore.exportLedger(customerId.value);
    showToast('Ledger exported successfully!', 'success');
  } catch (error: any) {
    showToast(error.message || 'Failed to export ledger', 'error');
  }
}

function printLedger() {
  window.print();
}

function goBack() {
  router.push('/dashboard/customers');
}

onMounted(() => {
  loadLedger();
});
</script>

<style scoped>
.ledger-page {
  padding: 0;
}

.ledger-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
  flex-wrap: wrap;
  gap: 8px;
}

.header-left {
  display: flex;
  align-items: center;
  gap: 12px;
}

.header-left h2 {
  font-size: 18px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.header-left .customer-name {
  font-size: 14px;
  color: #059669;
  font-weight: 500;
}

.btn-back {
  padding: 4px 12px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
}
.btn-back:hover {
  background: #e5e7eb;
}

.header-right {
  display: flex;
  gap: 6px;
}

.btn-print,
.btn-export {
  padding: 4px 12px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
}

.btn-print {
  background: #f3f4f6;
  border: 1px solid #d1d5db;
}
.btn-print:hover {
  background: #e5e7eb;
}

.btn-export {
  background: #059669;
  color: white;
}
.btn-export:hover {
  background: #047857;
}

.customer-summary {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 12px;
  padding: 12px 16px;
  background: #f9fafb;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  margin-bottom: 16px;
}

.summary-item {
  display: flex;
  flex-direction: column;
}

.summary-item .label {
  font-size: 10px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.summary-item .value {
  font-size: 14px;
  font-weight: 500;
  color: #1f2937;
  margin-top: 2px;
}

.summary-item.highlight {
  background: #f0fdf4;
  padding: 4px 8px;
  border-radius: 4px;
  border: 1px solid #bbf7d0;
}

.summary-item .value.positive {
  color: #dc2626;
}

.loading-text {
  padding: 20px;
  text-align: center;
  color: #6b7280;
  font-size: 13px;
}

.empty-state {
  text-align: center;
  padding: 40px 20px;
}

.empty-icon {
  font-size: 40px;
  margin-bottom: 8px;
}

.empty-state h4 {
  margin-bottom: 4px;
  color: #1a2332;
  font-size: 16px;
}

.empty-state p {
  color: #6b7280;
  font-size: 13px;
}

.ledger-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
}

.ledger-table th {
  padding: 8px 12px;
  background: #f9fafb;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 2px solid #e5e7eb;
  text-align: left;
}

.ledger-table td {
  padding: 8px 12px;
  border-bottom: 1px solid #f3f4f6;
  vertical-align: middle;
}

.ledger-table tr:hover {
  background: #f9fafb;
}

.text-right {
  text-align: right;
}

.type-badge {
  padding: 2px 10px;
  border-radius: 10px;
  font-size: 10px;
  font-weight: 500;
}

.type-badge.sale {
  background: #dbeafe;
  color: #1d4ed8;
}

.type-badge.payment {
  background: #d1fae5;
  color: #059669;
}

.balance-cell {
  font-weight: 500;
}

.ledger-table tfoot td {
  padding: 6px 12px;
  border-top: 1px solid #e5e7eb;
}

.total-row td {
  font-weight: 500;
}

.grand-total td {
  font-weight: 700;
  font-size: 14px;
  border-top: 2px solid #1f2937;
}

.grand-total .positive {
  color: #dc2626;
}

@media (max-width: 768px) {
  .ledger-header {
    flex-direction: column;
    align-items: flex-start;
  }
  .ledger-table {
    font-size: 11px;
  }
  .ledger-table th,
  .ledger-table td {
    padding: 4px 6px;
  }
  .customer-summary {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media print {
  .btn-back,
  .btn-print,
  .btn-export,
  .header-right {
    display: none !important;
  }
  .ledger-page {
    padding: 0;
  }
  .ledger-table {
    font-size: 11px;
  }
}
</style>