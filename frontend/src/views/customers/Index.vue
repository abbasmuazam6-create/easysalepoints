<template>
  <div class="customers-page">
    <!-- Action Bar -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="refresh"
      @add="openAddModal"
      @edit="openEditModal"
      @delete="bulkDelete"
      @print-ledger="printLedger"
    />

    <!-- Filters -->
    <div class="filters-wrapper">
      <FilterBar
        :filters="filters"
        :filter-fields="filterFields"
        search-placeholder="Search by name, phone, address..."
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
      :key="customers.length"
      :data="displayCustomers"
      :columns="columns"
      :selectable="!showDeleted"
      :selected-ids="selectedIds"
      @update:selected-ids="selectedIds = $event"
      :loading="loading"
      :show-total="false"
      empty-message="No customers found"
      class="data-table-wrapper no-action-column"
    >
      <!-- Customer Name with Inline Edit -->
      <template #col-customer="{ item }">
        <div class="customer-info">
          <div 
            v-if="editingId === item.id && editingField === 'name' && !item.deleted_at"
            class="inline-edit-wrapper"
          >
            <input
              v-model="editForm.name"
              class="inline-input"
              @blur="saveInlineEdit(item.id, 'name')"
              @keyup.enter="saveInlineEdit(item.id, 'name')"
              @keyup.esc="cancelInlineEdit"
              autofocus
            />
          </div>
          <div 
            v-else 
            class="customer-name editable" 
            @dblclick="!item.deleted_at && startInlineEdit(item.id, 'name')"
          >
            {{ item.name }}
          </div>
        </div>
      </template>

      <!-- Phone -->
      <template #col-phone="{ item }">
        <div 
          v-if="editingId === item.id && editingField === 'phone' && !item.deleted_at"
          class="inline-edit-wrapper"
        >
          <input
            v-model="editForm.phone"
            class="inline-input"
            @blur="saveInlineEdit(item.id, 'phone')"
            @keyup.enter="saveInlineEdit(item.id, 'phone')"
            @keyup.esc="cancelInlineEdit"
            autofocus
          />
        </div>
        <span 
          v-else 
          class="editable" 
          @dblclick="!item.deleted_at && startInlineEdit(item.id, 'phone')"
        >
          {{ item.phone || '-' }}
        </span>
      </template>

      <!-- Address -->
      <template #col-address="{ item }">
        <div 
          v-if="editingId === item.id && editingField === 'address' && !item.deleted_at"
          class="inline-edit-wrapper"
        >
          <input
            v-model="editForm.address"
            class="inline-input"
            placeholder="Enter address..."
            @blur="saveInlineEdit(item.id, 'address')"
            @keyup.enter="saveInlineEdit(item.id, 'address')"
            @keyup.esc="cancelInlineEdit"
            autofocus
          />
        </div>
        <span 
          v-else 
          class="editable address-text" 
          @dblclick="!item.deleted_at && startInlineEdit(item.id, 'address')"
        >
          {{ item.address || '-' }}
        </span>
      </template>

      <!-- Balance -->
      <template #col-balance="{ item }">
        <span 
          class="balance-amount" 
          :class="{ 
            'has-balance': (item.balance || 0) > 0,
            'zero-balance': (item.balance || 0) === 0
          }"
        >
          Rs {{ formatPrice(item.balance || 0) }}
        </span>
      </template>

      <!-- Status with Restore Button for Deleted -->
      <template #col-status="{ item }">
        <div v-if="item.deleted_at" class="restore-wrapper">
          <button class="action-btn restore" @click="restoreCustomer(item)">
            ↩️ Restore
          </button>
        </div>
        <span 
          v-else 
          class="status-badge" 
          :class="item.is_active ? 'active' : 'inactive'"
          @dblclick="toggleStatus(item)"
          title="Double-click to toggle status"
        >
          {{ item.is_active ? 'Active' : 'Inactive' }}
        </span>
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

    <!-- ==========================================================
         MODALS
         ========================================================== -->

    <AddCustomerModal
      v-if="showAddModal"
      :show="showAddModal"
      @close="closeAddModal"
      @save="saveAddCustomer"
    />

    <EditCustomerModal
      v-if="showEditModal"
      :show="showEditModal"
      :customer="editCustomerData"
      @close="closeEditModal"
      @save="saveEditCustomer"
    />

    <!-- Bulk Delete Confirmation Modal -->
    <ConfirmModal
      v-model="showBulkDeleteModal"
      title="Delete Selected Customers"
      :message="bulkDeleteMessage"
      confirm-text="Delete All"
      cancel-text="Cancel"
      variant="danger"
      icon="🗑️"
      @confirm="confirmBulkDelete"
      @cancel="showBulkDeleteModal = false"
    />

    <!-- ✅ Print Ledger Modal - MOVED TO BOTTOM WITH OTHER MODALS -->
    <PrintLedgerModal
      v-if="showPrintLedgerModal"
      :show="showPrintLedgerModal"
      :customer="printLedgerCustomer"
      @close="showPrintLedgerModal = false"
    />

  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onActivated, computed, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { useCustomerStore } from '@/stores/customer';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import ActionBar from '@/components/common/ActionBar.vue';
import FilterBar from '@/components/common/FilterBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import AddCustomerModal from '@/views/customers/components/AddCustomerModal.vue';
import EditCustomerModal from '@/views/customers/components/EditCustomerModal.vue';
import PrintLedgerModal from './components/PrintLedgerModal.vue';

const router = useRouter();
const route = useRoute();
const customerStore = useCustomerStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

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
  address: '',
});

const selectedIds = ref<number[]>([]);

// Modals
const showAddModal = ref(false);
const showEditModal = ref(false);
const showBulkDeleteModal = ref(false);
const showPrintLedgerModal = ref(false);
const bulkDeleteMessage = ref('');
const editCustomerData = ref<any>(null);
const bulkDeleteCount = ref(0);
const printLedgerCustomer = ref<any>(null);
const printLedgerMessage = ref('');

// ============================================================
// TABLE CONFIG
// ============================================================
const columns = computed(() => {
  return [
    { key: 'customer', label: 'Customer', width: '25%' },
    { key: 'phone', label: 'Phone', width: '15%' },
    { key: 'address', label: 'Address', width: '25%' },
    { key: 'balance', label: 'Balance', width: '15%', align: 'right' },
    { key: 'status', label: 'Status', width: '10%', align: 'center' },
  ];
});

// ============================================================
// ACTION BAR
// ============================================================
const actions = computed(() => {
  return [
    {
      key: 'add',
      label: 'Add',
      icon: '➕',
      class: 'add',
      event: 'add',
      requiresSelection: false,
    },
    {
      key: 'delete',
      label: 'Delete',
      icon: '🗑️',
      class: 'delete',
      event: 'delete',
      requiresSelection: true,
    },
    {
      key: 'print-ledger',
      label: 'Print Ledger',
      icon: '📋',
      class: 'print',
      event: 'print-ledger',
      requiresSelection: true,
    }
  ];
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

const allSelected = computed(() => {
  if (!displayCustomers.value || displayCustomers.value.length === 0) return false;
  return selectedIds.value.length === displayCustomers.value.length;
});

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

function toggleAll(checked: boolean) {
  if (!displayCustomers.value) return;
  selectedIds.value = checked ? displayCustomers.value.map((c: any) => c.id) : [];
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

async function refresh() {
  await loadCustomers();
  showToast('Data refreshed!', 'success');
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadCustomers();
}

// ============================================================
// ADD MODAL
// ============================================================
function openAddModal() {
  showAddModal.value = true;
}

function closeAddModal() {
  showAddModal.value = false;
}

async function saveAddCustomer(data: any) {
  try {
    const payload = {
      ...data,
      shop_id: data.shop_id || shopStore.currentShopId,
    };
    await customerStore.createCustomer(payload);
    showToast('Customer added successfully!', 'success');
    closeAddModal();
    await loadCustomers();
  } catch (error: any) {
    showToast(error.message || 'Failed to add customer', 'error');
  }
}

// ============================================================
// EDIT MODAL
// ============================================================
function openEditModal(customer: any) {
  if (!customer && selectedIds.value.length === 1) {
    customer = displayCustomers.value.find((c: any) => c.id === selectedIds.value[0]);
  }
  if (!customer || customer.deleted_at) {
    showToast('Cannot edit a deleted customer', 'warning');
    return;
  }
  editCustomerData.value = customer;
  showEditModal.value = true;
}

function closeEditModal() {
  showEditModal.value = false;
}

async function saveEditCustomer(data: any) {
  try {
    const payload = {
      ...data,
      shop_id: data.shop_id || shopStore.currentShopId,
    };
    await customerStore.updateCustomer(data.id, payload);
    showToast('Customer updated successfully!', 'success');
    closeEditModal();
    await loadCustomers();
  } catch (error: any) {
    showToast(error.message || 'Failed to update customer', 'error');
  }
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
      address: customer.address || '',
    };
    customerStore.startInlineEdit(id, field);
  }
}

function cancelInlineEdit() {
  customerStore.cancelInlineEdit();
}

async function saveInlineEdit(id: number, field: string) {
  const value = editForm.value[field as keyof typeof editForm.value];
  if (value !== undefined) {
    try {
      await customerStore.updateCustomer(id, { [field]: value });
      showToast(`${field.charAt(0).toUpperCase() + field.slice(1)} updated!`, 'success');
      await loadCustomers();
    } catch (error: any) {
      showToast(error.message || 'Failed to update', 'error');
    }
  }
  customerStore.cancelInlineEdit();
}

// ============================================================
// TOGGLE STATUS
// ============================================================
async function toggleStatus(customer: any) {
  if (customer.deleted_at) return;
  try {
    await customerStore.updateCustomer(customer.id, { is_active: !customer.is_active });
    showToast(`Customer ${!customer.is_active ? 'activated' : 'deactivated'}!`, 'success');
    await loadCustomers();
  } catch (error: any) {
    showToast(error.message || 'Failed to update status', 'error');
  }
}

// ============================================================
// PRINT LEDGER
// ============================================================
function printLedger() {
  if (selectedIds.value.length === 0) {
    showToast('Please select a customer to print ledger', 'warning');
    return;
  }
  if (selectedIds.value.length > 1) {
    showToast('Please select only one customer to print ledger', 'warning');
    return;
  }
  
  const customer = displayCustomers.value.find((c: any) => c.id === selectedIds.value[0]);
  if (!customer || customer.deleted_at) {
    showToast('Cannot print ledger for deleted customer', 'warning');
    return;
  }
  
  printLedgerCustomer.value = customer;
  showPrintLedgerModal.value = true;
}

// ============================================================
// BULK DELETE
// ============================================================
function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select customers to delete', 'warning');
    return;
  }
  
  const hasBalance = selectedIds.value.some(id => {
    const customer = displayCustomers.value.find((c: any) => c.id === id);
    return customer && Number(customer.balance || 0) > 0;
  });
  
  if (hasBalance) {
    showToast('Cannot delete customers with balance. Please clear balance first.', 'warning');
    return;
  }
  
  const hasDeleted = selectedIds.value.some(id => {
    const customer = displayCustomers.value.find((c: any) => c.id === id);
    return customer?.deleted_at;
  });
  
  if (hasDeleted) {
    showToast('Cannot delete already deleted customers', 'warning');
    return;
  }
  
  bulkDeleteCount.value = selectedIds.value.length;
  bulkDeleteMessage.value = `Are you sure you want to delete ${bulkDeleteCount.value} selected customer(s)? This action can be undone.`;
  showBulkDeleteModal.value = true;
}

async function confirmBulkDelete() {
  try {
    let deletedCount = 0;
    const idsToDelete = [...selectedIds.value];
    for (const id of idsToDelete) {
      await customerStore.deleteCustomer(id);
      deletedCount++;
    }
showToast(`${deletedCount} customers deleted successfully!`, 'success');
//                                                           ↑ Fixed
    selectedIds.value = [];
    await loadCustomers();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete some customers', 'error');
  } finally {
    showBulkDeleteModal.value = false;
  }
}

// ============================================================
// RESTORE
// ============================================================
async function restoreCustomer(customer: any) {
  try {
    await customerStore.restoreCustomer(customer.id);
    showToast('Customer restored successfully!', 'success');
    await loadCustomers();
  } catch (error: any) {
    showToast(error.message || 'Failed to restore customer', 'error');
  }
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
</script>

<style scoped>
.customers-page {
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

:deep(.no-action-column thead th:last-child),
:deep(.no-action-column tbody td:last-child) {
  display: none !important;
}

.customer-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.customer-name {
  font-weight: 500;
  color: #0f172a;
  padding: 2px 4px;
  border-radius: 3px;
}

.customer-name:hover {
  background: #e2e8f0;
}

.address-text {
  font-size: 12px;
  color: #64748b;
  padding: 2px 4px;
  border-radius: 3px;
  display: block;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.address-text:hover {
  background: #e2e8f0;
}

.editable {
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
  display: inline-block;
}

.editable:hover {
  background: #e2e8f0;
}

.inline-edit-wrapper {
  display: inline-block;
  width: 100%;
}

.inline-input {
  padding: 4px 6px;
  border: 1px solid #059669;
  border-radius: 4px;
  font-size: 12px;
  width: 100%;
  min-width: 80px;
  background: white;
}

.inline-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.2);
}

.balance-amount {
  font-weight: 600;
  color: #4b5563;
}

.balance-amount.has-balance {
  color: #dc2626;
}

.balance-amount.zero-balance {
  color: #22c55e;
}

.status-badge {
  padding: 2px 10px;
  border-radius: 12px;
  font-size: 10px;
  font-weight: 500;
  text-align: center;
  display: inline-block;
  cursor: pointer;
}

.status-badge.active {
  background: #dcfce7;
  color: #166534;
}

.status-badge.inactive {
  background: #fee2e2;
  color: #991b1b;
}

.restore-wrapper {
  display: flex;
  justify-content: center;
  align-items: center;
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

.action-btn.restore {
  background: #d1fae5;
  color: #059669;
  padding: 2px 12px;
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