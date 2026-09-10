<template>
  <div class="customer-table-wrapper">
    <!-- Filters -->
    <div class="filters-wrapper">
      <FilterBar
        :filters="filters"
        :filter-fields="filterFields"
        search-placeholder="Search by name, phone, email..."
        @filter-change="applyFilters"
        @clear="clearFilters"
      />
      <div class="deleted-toggle">
        <label>
          <input type="checkbox" v-model="showDeleted" @change="loadCustomers" />
          🗑️ Show Deleted Customers
        </label>
        <span v-if="deletedCount > 0" class="deleted-count">({{ deletedCount }} deleted)</span>
      </div>
    </div>

    <!-- Data Table -->
    <DataTable
      :key="'customer-table-' + customers.length"
      :data="[...displayCustomers]"
      :columns="columns"
      :selectable="!showDeleted"
      :selected-ids="selectedIds"
      @update:selected-ids="selectedIds = $event"
      :loading="loading"
      :show-total="false"
      :show-pagination="false"
      :pagination="pagination"
      :items-per-page="perPage"
      @update:items-per-page="updatePerPage"
      empty-message="No customers found"
      class="data-table-wrapper"
      @edit="openEdit"
      @delete="confirmDelete"
    >
      <!-- Customer Name with Address -->
      <template #col-customer="{ item }">
        <div class="customer-info">
          <div class="customer-name" @dblclick="!item.deleted_at && startInlineEdit(item.id, 'name')">
            {{ item.name }}
          </div>
          <div v-if="item.address" class="customer-address">
            {{ item.address }}
          </div>
        </div>
      </template>

      <!-- Phone -->
      <template #col-phone="{ item }">
        <span
          v-if="editingId === item.id && editingField === 'phone' && !item.deleted_at"
        >
          <input
            v-model="editForm.phone"
            class="inline-input"
            @blur="saveInlineEdit(item.id, 'phone')"
            @keyup.enter="saveInlineEdit(item.id, 'phone')"
            autofocus
          />
        </span>
        <span v-else class="editable" @dblclick="!item.deleted_at && startInlineEdit(item.id, 'phone')">
          {{ item.phone || '-' }}
        </span>
      </template>

      <!-- Email -->
      <template #col-email="{ item }">
        <span
          v-if="editingId === item.id && editingField === 'email' && !item.deleted_at"
        >
          <input
            v-model="editForm.email"
            class="inline-input"
            @blur="saveInlineEdit(item.id, 'email')"
            @keyup.enter="saveInlineEdit(item.id, 'email')"
            autofocus
          />
        </span>
        <span v-else class="editable" @dblclick="!item.deleted_at && startInlineEdit(item.id, 'email')">
          {{ item.email || '-' }}
        </span>
      </template>

      <!-- Balance -->
      <template #col-balance="{ item }">
        <span class="balance-amount" :class="{ 'has-balance': (item.balance || 0) > 0 }">
          Rs {{ formatPrice(item.balance || 0) }}
        </span>
      </template>

      <!-- Status -->
      <template #col-status="{ item }">
        <span v-if="item.deleted_at" class="status-badge deleted">
          🗑️ Deleted
        </span>
        <span v-else class="status-badge" :class="item.is_active ? 'active' : 'inactive'">
          {{ item.is_active ? 'Active' : 'Inactive' }}
        </span>
      </template>

      <!-- Actions -->
      <template #actions="{ item }">
        <div class="action-buttons">
          <button v-if="item.deleted_at" class="action-btn restore" @click="restoreCustomer(item)">
            ↩️ Restore
          </button>
          <template v-else>
            <button class="action-btn view" @click="openView(item)">👁️</button>
            <button class="action-btn ledger" @click="openLedger(item)">📋</button>
            <button class="action-btn edit" @click="openEdit(item)">✏️</button>
            <button class="action-btn delete" @click="confirmDelete(item)">🗑️</button>
          </template>
        </div>
      </template>
    </DataTable>

    <!-- Sticky Total Row -->
    <StickyTotalRow
      :columns="columns"
      :totals="totalData"
      :row-count="displayCustomers.length"
      :total-items="pagination.total || 0"
      :formatters="totalFormatters"
      :per-page="perPage"
      :current-page="pagination.current_page || 1"
      :total-pages="pagination.last_page || 1"
      @update:perPage="updatePerPage"
      @pageChange="goToPage"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onActivated, computed, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useCustomerStore } from '@/stores/customer';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import FilterBar from '@/components/common/FilterBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';

const router = useRouter();
const customerStore = useCustomerStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'edit', customer: any): void;
  (e: 'add'): void;
  (e: 'export'): void;
  (e: 'delete', ids: number[]): void;
}>();

// ============================================================
// COMPUTED
// ============================================================
const customers = computed(() => customerStore.customers || []);
const pagination = computed(() => customerStore.pagination);
const loading = computed(() => customerStore.loading);
const editingId = computed(() => customerStore.editingId);
const editingField = computed(() => customerStore.editingField);

const showDeleted = ref(false);

const displayCustomers = computed(() => {
  if (showDeleted.value) {
    return customers.value.filter(c => c.deleted_at);
  }
  return customers.value.filter(c => !c.deleted_at);
});

const deletedCount = computed(() => customers.value.filter(c => c.deleted_at).length);

// ============================================================
// STATE
// ============================================================
const perPage = ref(20);

const filters = ref({
  search: '',
  active_only: null as boolean | null,
});

const editForm = ref({
  name: '',
  phone: '',
  email: '',
});

const selectedIds = ref<number[]>([]);

// ============================================================
// TABLE CONFIG
// ============================================================
const columns = computed(() => {
  const baseColumns = [
    { key: 'customer', label: 'Customer', width: '25%' },
    { key: 'phone', label: 'Phone', width: '15%' },
    { key: 'email', label: 'Email', width: '20%' },
    { key: 'balance', label: 'Balance', width: '15%', align: 'right' },
    { key: 'status', label: 'Status', width: '10%', align: 'center' },
  ];

  if (showDeleted.value) {
    baseColumns.push({ key: 'actions', label: 'Actions', width: '15%', align: 'center' });
  }

  return baseColumns;
});

// ============================================================
// FILTER FIELDS
// ============================================================
const filterFields = computed(() => {
  return [
    {
      key: 'active_only',
      label: 'Status',
      type: 'select',
      options: [
        { value: null, label: 'All Status' },
        { value: true, label: '✅ Active' },
        { value: false, label: '❌ Inactive' },
      ],
    },
  ];
});

// ============================================================
// TOTALS
// ============================================================
const totalData = computed(() => ({
  balance: totalBalance.value,
}));

const totalFormatters = {
  balance: (value: number) => 'Rs ' + Math.round(value).toLocaleString(),
};

const totalBalance = computed(() => {
  if (!displayCustomers.value || displayCustomers.value.length === 0) return 0;
  return Math.round(displayCustomers.value.reduce((sum: number, c: any) => sum + Number(c.balance || 0), 0));
});

// ============================================================
// HELPERS
// ============================================================
function formatPrice(price: any) {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

// ============================================================
// LOAD FUNCTIONS
// ============================================================
async function loadCustomers() {
  try {
    const params: any = {};
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.active_only !== null) params.active_only = filters.value.active_only;
    params.per_page = perPage.value;

    if (showDeleted.value) {
      await customerStore.fetchCustomersWithDeleted(params);
    } else {
      await customerStore.fetchCustomers(params);
    }
  } catch (error) {
    console.error('Error loading customers:', error);
    showToast('Failed to load customers', 'error');
  }
}

async function applyFilters() {
  await loadCustomers();
}

async function clearFilters() {
  filters.value = { search: '', active_only: null };
  await loadCustomers();
}

async function goToPage(page: number) {
  if (page < 1 || page > (pagination.value.last_page || 1)) return;
  await customerStore.fetchCustomers({ ...filters.value, page, per_page: perPage.value });
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadCustomers();
}

// ============================================================
// INLINE EDITING
// ============================================================
function startInlineEdit(id: number, field: string) {
  if (!displayCustomers.value) return;
  const customer = displayCustomers.value.find((c: any) => c.id === id);
  if (customer && !customer.deleted_at) {
    editForm.value = {
      name: customer.name || '',
      phone: customer.phone || '',
      email: customer.email || '',
    };
    customerStore.startInlineEdit(id, field);
  }
}

async function saveInlineEdit(id: number, field: string) {
  const value = editForm.value[field as keyof typeof editForm.value];
  if (value !== undefined) {
    try {
      await customerStore.updateCustomer(id, { [field]: value });
      showToast('Customer updated!', 'success');
      await loadCustomers();
    } catch (error: any) {
      showToast(error.message || 'Failed to update', 'error');
    }
  }
  customerStore.cancelInlineEdit();
}

// ============================================================
// ACTIONS
// ============================================================
function openEdit(customer: any) {
  if (!customer && selectedIds.value.length === 1) {
    customer = displayCustomers.value.find((c: any) => c.id === selectedIds.value[0]);
  }
  if (!customer || customer.deleted_at) {
    showToast('Cannot edit a deleted customer', 'warning');
    return;
  }
  emit('edit', customer);
}

function openView(customer: any) {
  router.push(`/dashboard/customers/${customer.id}`);
}

function openLedger(customer: any) {
  router.push(`/dashboard/customers/${customer.id}/ledger`);
}

async function restoreCustomer(customer: any) {
  try {
    await customerStore.restoreCustomer(customer.id);
    showToast('Customer restored successfully!', 'success');
    await loadCustomers();
  } catch (error: any) {
    showToast(error.message || 'Failed to restore customer', 'error');
  }
}

function confirmDelete(customer: any) {
  if (customer.deleted_at) {
    showToast('Customer is already deleted', 'warning');
    return;
  }
  emit('delete', [customer.id]);
}

// ============================================================
// LIFECYCLE
// ============================================================
watch(() => shopStore.currentShopType, () => loadCustomers());

onMounted(async () => {
  await loadCustomers();
});

onActivated(() => {
  if (!loading.value) loadCustomers();
});

// Expose methods for parent
defineExpose({
  loadCustomers,
  refresh: loadCustomers,
  selectedIds,
  displayCustomers,
});
</script>

<style scoped>
.customer-table-wrapper {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 100%;
  padding: 0;
  overflow: hidden;
}

.filters-wrapper {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 8px;
  flex-shrink: 0;
}

.filters-wrapper .filters-bar {
  flex: 1;
  min-width: 200px;
}

.deleted-toggle {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  color: #4b5563;
  white-space: nowrap;
  padding: 4px 10px;
  background: #f9fafb;
  border-radius: 4px;
  border: 1px solid #e5e7eb;
  flex-shrink: 0;
}

.deleted-toggle label {
  display: flex;
  align-items: center;
  gap: 4px;
  cursor: pointer;
}

.deleted-toggle input[type="checkbox"] {
  width: 14px;
  height: 14px;
  cursor: pointer;
  accent-color: #059669;
}

.deleted-count {
  color: #6b7280;
  font-size: 11px;
}

:deep(.data-table-wrapper) {
  flex: 1;
  display: flex;
  flex-direction: column;
  min-height: 0;
  overflow: hidden;
}

:deep(.data-table-wrapper .table-container) {
  flex: 1;
  overflow: auto;
}

.customer-info {
  display: flex;
  flex-direction: column;
}

.customer-name {
  font-weight: 500;
  color: #0f172a;
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
}

.customer-name:hover {
  background: #e2e8f0;
}

.customer-address {
  font-size: 11px;
  color: #64748b;
  margin-top: 1px;
}

.editable {
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
}

.editable:hover {
  background: #e2e8f0;
}

.balance-amount {
  font-weight: 600;
  color: #4b5563;
}

.balance-amount.has-balance {
  color: #dc2626;
}

.status-badge {
  padding: 2px 10px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 500;
  text-align: center;
  display: inline-block;
}

.status-badge.active {
  background: #dcfce7;
  color: #166534;
}

.status-badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

.status-badge.deleted {
  background: #f3f4f6;
  color: #6b7280;
}

.action-buttons {
  display: flex;
  gap: 4px;
  flex-wrap: wrap;
  justify-content: center;
}

.action-btn {
  padding: 2px 8px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 10px;
  background: transparent;
  transition: all 0.2s;
}

.action-btn.view:hover {
  background: #dbeafe;
  color: #1d4ed8;
}

.action-btn.ledger:hover {
  background: #ede9fe;
  color: #7c3aed;
}

.action-btn.edit:hover {
  background: #d1fae5;
  color: #059669;
}

.action-btn.delete:hover {
  background: #fee2e2;
  color: #dc2626;
}

.action-btn.restore {
  background: #d1fae5;
  color: #059669;
}

.action-btn.restore:hover {
  background: #a7f3d0;
}

:deep(.sticky-total-row) {
  flex-shrink: 0;
  margin: 0;
  border-top: 1px solid #e5e7eb;
  background: #ffffff;
  position: sticky;
  bottom: 0;
  z-index: 10;
}

.inline-input {
  padding: 2px 6px;
  border: 1px solid #059669;
  border-radius: 4px;
  font-size: 12px;
  width: 100%;
  min-width: 80px;
  background: white;
}

@media (max-width: 768px) {
  .data-table td {
    padding: 4px 6px;
    font-size: 11px;
  }

  .filters-wrapper {
    flex-direction: column;
    align-items: stretch;
  }

  .deleted-toggle {
    justify-content: center;
  }
}
</style>