<template>
  <div class="suppliers-page">
    <!-- Action Bar -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="refresh"
      @add="openAddModal"
      @delete="bulkDelete"
      @print-ledger="openPrintLedger"
    />

    <!-- Filters -->
    <div class="filters-wrapper">
      <FilterBar
        :filters="filters"
        :filter-fields="filterFields"
        search-placeholder="Search by name, company, phone..."
        @filter-change="applyFilters"
        @clear="clearFilters"
      />
      <div class="deleted-toggle">
        <label>
          <input type="checkbox" v-model="showDeleted" @change="loadSuppliers" />
          🗑️ Show Deleted Suppliers
        </label>
        <span v-if="deletedCount > 0" class="deleted-count">({{ deletedCount }} deleted)</span>
      </div>
    </div>

    <!-- Data Table -->
    <DataTable
      :key="suppliers.length"
      :data="displaySuppliers"
      :columns="columns"
      :selectable="!showDeleted"
      :selected-ids="selectedIds"
      @update:selected-ids="selectedIds = $event"
      :loading="loading"
      :show-total="false"
      empty-message="No suppliers found"
      class="data-table-wrapper no-action-column"
    >
      <!-- Supplier Name -->
      <template #col-supplier="{ item }">
        <div class="supplier-info">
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
            class="supplier-name editable" 
            @dblclick="!item.deleted_at && startInlineEdit(item.id, 'name')"
          >
            {{ item.name }}
          </div>
          <div v-if="item.company_name" class="supplier-company">
            {{ item.company_name }}
          </div>
        </div>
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
            @blur="saveInlineEdit(item.id, 'address')"
            @keyup.enter="saveInlineEdit(item.id, 'address')"
            @keyup.esc="cancelInlineEdit"
            autofocus
          />
        </div>
        <span 
          v-else 
          class="editable" 
          @dblclick="!item.deleted_at && startInlineEdit(item.id, 'address')"
        >
          {{ item.address || '-' }}
        </span>
      </template>

<!-- Contact Person -->
      <template #col-contact="{ item }">
        <div 
          v-if="editingId === item.id && editingField === 'contact_person' && !item.deleted_at"
          class="inline-edit-wrapper"
        >
          <input
            v-model="editForm.contact_person"
            class="inline-input"
            @blur="saveInlineEdit(item.id, 'contact_person')"
            @keyup.enter="saveInlineEdit(item.id, 'contact_person')"
            @keyup.esc="cancelInlineEdit"
            autofocus
          />
        </div>
        <div 
          v-else-if="editingId === item.id && editingField === 'phone' && !item.deleted_at"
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
        <div v-else class="contact-info">
          <span 
            class="editable" 
            @dblclick="!item.deleted_at && startInlineEdit(item.id, 'contact_person')"
          >
            {{ item.contact_person || '-' }}
          </span>
          <span 
            class="contact-phone editable" 
            @dblclick="!item.deleted_at && startInlineEdit(item.id, 'phone')"
          >
            {{ item.phone || '-' }}
          </span>
        </div>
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
          <button class="action-btn restore" @click="restoreSupplier(item)">
            ↩️ Restore
          </button>
        </div>
        <span 
          v-else 
          class="status-badge editable" 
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
      :row-count="displaySuppliers.length"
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

    <!-- Add Supplier Modal -->
    <AddSupplierModal
      v-if="showAddModal"
      :show="showAddModal"
      @close="closeAddModal"
      @save="saveAddSupplier"
    />

    <!-- Bulk Delete Confirmation Modal -->
    <ConfirmModal
      v-model="showBulkDeleteModal"
      title="Delete Selected Suppliers"
      :message="bulkDeleteMessage"
      confirm-text="Delete All"
      cancel-text="Cancel"
      variant="danger"
      icon="🗑️"
      @confirm="confirmBulkDelete"
      @cancel="showBulkDeleteModal = false"
    />

    <!-- ✅ Print Supplier Ledger Modal -->
    <PrintSupplierLedgerModal
      v-if="showPrintLedgerModal"
      :show="showPrintLedgerModal"
      :supplier="printLedgerSupplier"
      @close="closePrintLedger"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onActivated, computed, watch } from 'vue';
import { useSupplierStore } from '@/stores/supplier';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import ActionBar from '@/components/common/ActionBar.vue';
import FilterBar from '@/components/common/FilterBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import AddSupplierModal from '@/views/suppliers/components/AddSupplierModal.vue';
import PrintSupplierLedgerModal from './components/PrintSupplierLedgerModal.vue';

const supplierStore = useSupplierStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// COMPUTED
// ============================================================
const suppliers = computed(() => supplierStore.suppliers || []);
const pagination = computed(() => supplierStore.pagination);
const loading = computed(() => supplierStore.loading);
const editingId = computed(() => supplierStore.editingId);
const editingField = computed(() => supplierStore.editingField);

const showDeleted = ref(false);

const displaySuppliers = computed(() => {
  if (showDeleted.value) {
    return suppliers.value.filter(c => c.deleted_at);
  }
  return suppliers.value.filter(c => !c.deleted_at);
});

const deletedCount = computed(() => suppliers.value.filter(c => c.deleted_at).length);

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
  address: '',
  contact_person: '',
  company_name: '',
});

const selectedIds = ref<number[]>([]);

// Modals
const showAddModal = ref(false);
const showBulkDeleteModal = ref(false);
const showPrintLedgerModal = ref(false);
const bulkDeleteMessage = ref('');
const bulkDeleteCount = ref(0);
const printLedgerSupplier = ref<any>(null);

// ============================================================
// TABLE CONFIG
// ============================================================
const columns = computed(() => [
  { key: 'supplier', label: 'Supplier', width: '22%' },
  { key: 'address', label: 'Address', width: '20%' },
  { key: 'contact', label: 'Contact', width: '18%' },
  { key: 'balance', label: 'Balance', width: '15%', align: 'right' },
  { key: 'status', label: 'Status', width: '10%', align: 'center' },
]);

// ============================================================
// ACTION BAR
// ============================================================
const actions = computed(() => [
  {
    key: 'add',
    label: 'Add',
    icon: '➕',
    class: 'add',
    event: 'add',
    requiresSelection: false,
  },
  {
    key: 'print-ledger',
    label: 'Print Ledger',
    icon: '📋',
    class: 'print',
    event: 'print-ledger',
    requiresSelection: true,
  },
  {
    key: 'delete',
    label: 'Delete',
    icon: '🗑️',
    class: 'delete',
    event: 'delete',
    requiresSelection: true,
  }
]);

// ============================================================
// FILTER FIELDS
// ============================================================
const filterFields = computed(() => [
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
]);

// ============================================================
// TOTALS
// ============================================================
const totalBalance = computed(() => {
  if (!displaySuppliers.value || displaySuppliers.value.length === 0) return 0;
  return Math.round(displaySuppliers.value.reduce((sum: number, c: any) => sum + Number(c.balance || 0), 0));
});

const totalData = computed(() => ({
  balance: totalBalance.value,
}));

const totalFormatters = {
  balance: (value: number) => 'Rs ' + Math.round(value).toLocaleString(),
};

const allSelected = computed(() => {
  if (!displaySuppliers.value || displaySuppliers.value.length === 0) return false;
  return selectedIds.value.length === displaySuppliers.value.length;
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
  if (!displaySuppliers.value) return;
  selectedIds.value = checked ? displaySuppliers.value.map((c: any) => c.id) : [];
}

// ============================================================
// LOAD FUNCTIONS
// ============================================================
async function loadSuppliers() {
  console.log('[DEBUG] loadSuppliers invoked');
  try {
    const params: any = {};
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.active_only !== null) params.active_only = filters.value.active_only;
    params.per_page = perPage.value;

    if (showDeleted.value) {
      await supplierStore.fetchSuppliersWithDeleted(params);
    } else {
      await supplierStore.fetchSuppliers(params);
    }
    console.log('[DEBUG] Suppliers loaded count:', suppliers.value.length);
  } catch (error) {
    console.error('[DEBUG] Error loading suppliers:', error);
    showToast('Failed to load suppliers', 'error');
  }
}

async function applyFilters() {
  await loadSuppliers();
}

async function clearFilters() {
  filters.value = { search: '', active_only: null };
  await loadSuppliers();
}

async function goToPage(page: number) {
  if (page < 1 || page > (pagination.value.last_page || 1)) return;
  await supplierStore.fetchSuppliers({ ...filters.value, page, per_page: perPage.value });
}

async function refresh() {
  await loadSuppliers();
  showToast('Data refreshed!', 'success');
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadSuppliers();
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

async function saveAddSupplier(data: any) {
  try {
    const payload = {
      ...data,
      shop_id: data.shop_id || shopStore.currentShopId,
    };
    await supplierStore.createSupplier(payload);
    showToast('Supplier added successfully!', 'success');
    closeAddModal();
    await loadSuppliers();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to add supplier.';
    showToast(message, 'error');
  }
}

// ============================================================
// ✅ PRINT LEDGER DEBUGGED FLOW
// ============================================================
function openPrintLedger() {
  console.log('[DEBUG] openPrintLedger triggered. Selected IDs:', selectedIds.value);

  if (selectedIds.value.length === 0) {
    showToast('Please select a supplier to print ledger', 'warning');
    return;
  }
  if (selectedIds.value.length > 1) {
    showToast('Please select only one supplier to print ledger', 'warning');
    return;
  }
  
  const targetId = selectedIds.value[0];
  console.log('[DEBUG] Looking for supplier ID:', targetId);

  const supplier = displaySuppliers.value.find((c: any) => c.id === targetId);
  console.log('[DEBUG] Found Supplier:', supplier);

  if (!supplier) {
    showToast('Selected supplier record not found', 'error');
    return;
  }

  if (supplier.deleted_at) {
    showToast('Cannot print ledger for deleted supplier', 'warning');
    return;
  }
  
  // Set payload first, then toggle modal display
  printLedgerSupplier.value = { ...supplier };
  showPrintLedgerModal.value = true;
  console.log('[DEBUG] Ledger modal state activated:', {
    supplier: printLedgerSupplier.value,
    modalVisible: showPrintLedgerModal.value
  });
}

function closePrintLedger() {
  console.log('[DEBUG] Closing Print Ledger modal');
  showPrintLedgerModal.value = false;
  printLedgerSupplier.value = null;
}

// ============================================================
// INLINE EDITING
// ============================================================
function startInlineEdit(id: number, field: string) {
  if (!displaySuppliers.value) return;
  const supplier = displaySuppliers.value.find((c: any) => c.id === id);
  if (supplier && !supplier.deleted_at) {
    editForm.value = {
      name: supplier.name || '',
      phone: supplier.phone || '',
      address: supplier.address || '',
      contact_person: supplier.contact_person || '',
      company_name: supplier.company_name || '',
    };
    supplierStore.startInlineEdit(id, field);
  }
}

function cancelInlineEdit() {
  supplierStore.cancelInlineEdit();
}

async function saveInlineEdit(id: number, field: string) {
  const value = editForm.value[field as keyof typeof editForm.value];
  if (value !== undefined) {
    try {
      await supplierStore.updateSupplier(id, { [field]: value });
      showToast('Supplier updated!', 'success');
      await loadSuppliers();
    } catch (error: any) {
      showToast(error.message || 'Failed to update', 'error');
    }
  }
  supplierStore.cancelInlineEdit();
}

// ============================================================
// TOGGLE STATUS
// ============================================================
async function toggleStatus(supplier: any) {
  if (supplier.deleted_at) return;
  try {
    await supplierStore.updateSupplier(supplier.id, { is_active: !supplier.is_active });
    showToast(`Supplier status updated!`, 'success');
    await loadSuppliers();
  } catch (error: any) {
    showToast(error.message || 'Failed to update status', 'error');
  }
}

// ============================================================
// BULK DELETE
// ============================================================
function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select suppliers to delete', 'warning');
    return;
  }
  
  const hasBalance = selectedIds.value.some(id => {
    const supplier = displaySuppliers.value.find((c: any) => c.id === id);
    return supplier && Number(supplier.balance || 0) > 0;
  });
  
  if (hasBalance) {
    showToast('Cannot delete suppliers with balance. Please clear balance first.', 'warning');
    return;
  }
  
  bulkDeleteCount.value = selectedIds.value.length;
  bulkDeleteMessage.value = `Are you sure you want to delete ${bulkDeleteCount.value} selected supplier(s)?`;
  showBulkDeleteModal.value = true;
}

async function confirmBulkDelete() {
  try {
    let count = 0;
    for (const id of selectedIds.value) {
      await supplierStore.deleteSupplier(id);
      count++;
    }
    showToast(`${count} suppliers deleted successfully!`, 'success');
    selectedIds.value = [];
    await loadSuppliers();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete selected suppliers', 'error');
  } finally {
    showBulkDeleteModal.value = false;
  }
}

// ============================================================
// RESTORE
// ============================================================
async function restoreSupplier(supplier: any) {
  try {
    await supplierStore.restoreSupplier(supplier.id);
    showToast('Supplier restored successfully!', 'success');
    await loadSuppliers();
  } catch (error: any) {
    showToast(error.message || 'Failed to restore supplier', 'error');
  }
}

// ============================================================
// LIFECYCLE
// ============================================================
watch(() => shopStore.currentShopType, () => loadSuppliers());

onMounted(async () => {
  console.log('[DEBUG] Suppliers View mounted');
  await loadSuppliers();
});

onActivated(() => {
  if (!loading.value) loadSuppliers();
});
</script>

<style scoped>
.suppliers-page {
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

.supplier-info {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.supplier-name {
  font-weight: 500;
  color: #0f172a;
  padding: 2px 4px;
  border-radius: 3px;
}

.supplier-name:hover {
  background: #e2e8f0;
}

.supplier-company {
  font-size: 11px;
  color: #2563eb;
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

.contact-info {
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.contact-phone {
  font-size: 11px;
  color: #64748b;
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
}

.contact-phone:hover {
  background: #e2e8f0;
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