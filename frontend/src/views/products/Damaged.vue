<template>
  <div class="damaged-page">
    <div class="page-header">
      <h2>⚠️ Damaged Items</h2>
      <p class="text-muted">Manage damaged products and claims</p>
    </div>

    <!-- Summary Cards -->
    <div class="summary-cards">
      <div class="summary-card">
        <span class="label">Total Items</span>
        <span class="value">{{ summary.total }}</span>
      </div>
      <div class="summary-card">
        <span class="label">Total Quantity</span>
        <span class="value">{{ summary.total_quantity }}</span>
      </div>
      <div class="summary-card pending">
        <span class="label">📋 Pending</span>
        <span class="value">{{ summary.pending }}</span>
      </div>
      <div class="summary-card claimed">
        <span class="label">✅ Claimed</span>
        <span class="value">{{ summary.claimed }}</span>
      </div>
      <div class="summary-card refunded">
        <span class="label">💰 Refunded</span>
        <span class="value">{{ summary.refunded }}</span>
      </div>
    </div>

    <!-- Filters -->
    <div class="filters-bar">
      <SearchBar v-model="filters.search" placeholder="Search..." @search="applyFilters" />
      <AppSelect v-model="filters.status" :options="statusOptions" placeholder="All Status" @change="applyFilters" />
      <AppButton variant="outline" size="sm" @click="clearFilters">✕ Clear</AppButton>
      <AppButton variant="secondary" size="sm" @click="refresh">⟳ Refresh</AppButton>
    </div>

    <!-- Table -->
    <DataTable
      :data="items"
      :loading="loading"
      :columns="columns"
      :actions="actions"
      @claim="handleClaim"
      @refund="handleRefund"
      @delete="handleDelete"
    />

    <!-- Pagination -->
    <Pagination
      v-model="pagination.current_page"
      :total="pagination.total"
      :per-page="pagination.per_page"
      @page-change="goToPage"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { storeToRefs } from 'pinia';
import { useDamagedItemStore } from '@/stores/damagedItem';
import { useNotification } from '@/composables/useNotification';

const damagedItemStore = useDamagedItemStore();
const { showNotification } = useNotification();

const { items, pagination, summary, loading } = storeToRefs(damagedItemStore);
const { fetchItems, claimItem, refundItem, deleteItem, goToPage } = damagedItemStore;

// State
const filters = ref({ search: '', status: '' });

const statusOptions = [
  { value: '', label: 'All Status' },
  { value: 'pending', label: '📋 Pending' },
  { value: 'claimed', label: '✅ Claimed' },
  { value: 'refunded', label: '💰 Refunded' },
];

const columns = [
  { key: 'product', label: 'Product', render: (row: any) => row.product?.name || '-' },
  { key: 'quantity', label: 'Qty' },
  { key: 'location', label: 'Location', render: (row: any) => row.location?.name || '-' },
  { key: 'reason', label: 'Reason' },
  { key: 'date', label: 'Date', render: (row: any) => new Date(row.date).toLocaleDateString() },
  {
    key: 'status',
    label: 'Status',
    render: (row: any) => {
      const labels: Record<string, { label: string; color: string }> = {
        pending: { label: '📋 Pending', color: 'warning' },
        claimed: { label: '✅ Claimed', color: 'primary' },
        refunded: { label: '💰 Refunded', color: 'success' },
      };
      return labels[row.status] || { label: row.status, color: 'gray' };
    },
  },
];

const actions = [
  { label: 'Claim', icon: '📋', action: 'claim', show: (row: any) => row.status === 'pending' },
  { label: 'Refund', icon: '💰', action: 'refund', show: (row: any) => row.status === 'claimed' },
  { label: 'Delete', icon: '🗑️', action: 'delete', show: (row: any) => row.status === 'pending' },
];

async function loadData() {
  await fetchItems(filters.value);
}

async function applyFilters() {
  await loadData();
}

async function clearFilters() {
  filters.value = { search: '', status: '' };
  await loadData();
}

async function refresh() {
  await loadData();
}

async function handleClaim(row: any) {
  const ref = prompt('Enter claim reference:', 'CLAIM-' + Date.now());
  if (ref) {
    await claimItem(row.id, { claim_reference: ref });
    showNotification('Item claimed!', 'success');
    await loadData();
  }
}

async function handleRefund(row: any) {
  const amount = prompt('Enter refund amount:', '0');
  const ref = prompt('Enter refund reference:', 'REF-' + Date.now());
  if (amount && ref && !isNaN(parseFloat(amount))) {
    await refundItem(row.id, { refund_amount: parseFloat(amount), refund_reference: ref });
    showNotification('Item refunded!', 'success');
    await loadData();
  }
}

async function handleDelete(row: any) {
  if (confirm(`Delete damaged item for ${row.product?.name}?`)) {
    await deleteItem(row.id);
    showNotification('Item deleted!', 'success');
    await loadData();
  }
}

onMounted(() => {
  loadData();
});
</script>

<style scoped>
.damaged-page { padding: 0; }
.page-header { margin-bottom: 20px; }
.page-header h2 { font-size: 20px; font-weight: 600; color: #1a2332; }
.page-header .text-muted { color: #6b7280; font-size: 14px; margin-top: 4px; }

.summary-cards {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(120px, 1fr));
  gap: 12px;
  margin-bottom: 20px;
}

.summary-card {
  background: white;
  padding: 12px 16px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  text-align: center;
}

.summary-card .label { display: block; font-size: 11px; color: #6b7280; }
.summary-card .value { display: block; font-size: 20px; font-weight: 700; color: #1a2332; }
.summary-card.pending .value { color: #d97706; }
.summary-card.claimed .value { color: #2563eb; }
.summary-card.refunded .value { color: #059669; }

.filters-bar {
  display: flex;
  gap: 12px;
  padding: 12px 0;
  flex-wrap: wrap;
  border-top: 1px solid #e5e7eb;
  border-bottom: 1px solid #e5e7eb;
  margin-bottom: 16px;
}
.filters-bar .search-bar { flex: 1; min-width: 200px; }
</style>