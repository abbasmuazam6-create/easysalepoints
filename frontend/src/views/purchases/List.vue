<template>
  <div class="purchases-page">
    <!-- Action Bar - ADD button added back -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="refresh"
      @add="openCreatePurchase"
      @edit="openEditPurchase"
      @delete="bulkDelete"
      @pay="openPayModal"
      @partial_pay="openPartialPayModal"
       @revert="openRevertModal"
       @print="openPrintBillFromAction"
    />

    <!-- Filters -->
    <div class="filters-wrapper">
      <div class="filters-bar">
        <!-- Search -->
        <div class="filter-group">
          <input
            v-model="filters.search"
            type="text"
            class="filter-input"
            placeholder="Search by invoice # or supplier..."
            @input="applyFilters"
          />
        </div>

        <!-- Status Multi-Select -->
        <div class="filter-group" ref="statusDropdownRef">
          <button class="filter-dropdown-toggle" @click="toggleStatusDropdown">
            <span class="filter-label">
              Status
              <span v-if="filters.status.length > 0" class="filter-count">
                ({{ filters.status.length }})
              </span>
            </span>
            <span class="dropdown-arrow">▼</span>
          </button>
          <div v-if="showStatusDropdown" class="filter-dropdown-menu">
            <label
              v-for="option in statusOptions"
              :key="option.value"
              class="filter-option"
            >
              <input
                type="checkbox"
                :value="option.value"
                v-model="filters.status"
                @change="applyFilters"
              />
              <span>{{ option.label }}</span>
            </label>
            <div class="dropdown-actions">
              <button class="btn-select-all" @click="selectAllStatuses">Select All</button>
              <button class="btn-clear" @click="clearAllStatuses">Clear</button>
            </div>
          </div>
        </div>

        <!-- Date Range -->
        <div class="filter-group">
          <select v-model="filters.date_range" class="filter-select" @change="applyFilters">
            <option v-for="opt in dateRangeOptions" :key="opt.value" :value="opt.value">
              {{ opt.label }}
            </option>
          </select>
        </div>

        <!-- Custom Date Range -->
        <div v-if="filters.date_range === 'custom'" class="filter-group date-range">
          <input
            type="date"
            v-model="filters.from_date"
            class="filter-input"
            @change="applyFilters"
          />
          <span class="date-separator">to</span>
          <input
            type="date"
            v-model="filters.to_date"
            class="filter-input"
            @change="applyFilters"
          />
        </div>

        <button class="btn-clear-filters" @click="clearFilters">Clear Filters</button>
      </div>

      <div class="deleted-toggle">
        <label>
          <input type="checkbox" v-model="showDeleted" @change="loadPurchases" />
          🗑️ Show Deleted Purchases
        </label>
        <span v-if="deletedCount > 0" class="deleted-count">
          ({{ deletedCount }} deleted)
        </span>
      </div>
    </div>

    <!-- Data Table -->
    <DataTable
      :key="purchases.length"
      :data="[...displayPurchases]"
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
      empty-message="No purchases found"
      class="data-table-wrapper"
      @edit="openEditPurchase"
    >
      <!-- Invoice Number -->
      <template #col-invoice="{ item }">
        <span
          v-if="editingId === item.id && editingField === 'invoice_number' && !item.deleted_at"
        >
          <input
            v-model="editForm.invoice_number"
            class="inline-input"
            @blur="saveInlineEdit(item.id, 'invoice_number')"
            @keyup.enter="saveInlineEdit(item.id, 'invoice_number')"
            autofocus
          />
        </span>
        <span
          v-else
          class="invoice-number"
          @dblclick="!item.deleted_at && startInlineEdit(item.id, 'invoice_number')"
        >
          {{ item.purchase_order_number || item.invoice_number || '-' }}
        </span>

<PrintBillModal
  v-if="showPrintModal"
  :show="showPrintModal"
  :purchase="selectedPurchase"
  :shop="shopStore.currentShop"
  @close="showPrintModal = false"
/>

      </template>

      <!-- Supplier -->
      <template #col-supplier="{ item }">
        <span
          v-if="editingId === item.id && editingField === 'supplier_name' && !item.deleted_at"
        >
          <input
            v-model="editForm.supplier_name"
            class="inline-input"
            @blur="saveInlineEdit(item.id, 'supplier_name')"
            @keyup.enter="saveInlineEdit(item.id, 'supplier_name')"
            autofocus
          />
        </span>
        <span
          v-else
          class="supplier-name"
          @dblclick="!item.deleted_at && startInlineEdit(item.id, 'supplier_name')"
        >
          {{ item.supplier?.name || '-' }}
        </span>
        <div v-if="item.supplier?.address" class="supplier-address">
          {{ item.supplier.address }}
        </div>
      </template>

      <!-- Total Amount -->
      <template #col-total="{ item }">
        <span class="total-amount" :class="{ 'unpaid-amount': (item.paid || 0) <= 0 }">
          {{ formatPrice(item.total || 0) }}
        </span>
      </template>

      <!-- Paid Amount -->
      <template #col-paid="{ item }">
        <span class="paid-amount">
           {{ formatPrice(item.paid || 0) }}
        </span>
      </template>

      <!-- Balance Amount -->
      <template #col-balance="{ item }">
        <span class="balance-amount" :class="{ 'has-balance': (item.balance || 0) > 0 }">
          {{ formatPrice(item.balance || 0) }}
        </span>
      </template>

      <!-- Date -->
      <template #col-date="{ item }">
        <span>{{ formatDate(item.purchase_date || item.created_at) }}</span>
      </template>

      <!-- Status - Full Cell Color -->
      <template #col-status="{ item }">
        <div v-if="item.deleted_at" class="status-cell deleted">
          Deleted
        </div>
        <div v-else class="status-cell" :class="getStatusClass(item)">
          {{ getStatusLabel(item) }}
        </div>
      </template>

      <!-- Actions - View, Edit, and Restore -->
      <template #actions="{ item }">
        <div class="action-buttons">
          <button v-if="item.deleted_at" class="action-btn restore" @click="restorePurchase(item)">
            Restore
          </button>
          <template v-else>
            <button class="action-btn view" @click="openViewModal(item)">View</button>
            <button class="action-btn edit" @click="openEditPurchase(item)">Edit</button>
          </template>
        </div>
      </template>
    </DataTable>

    <!-- Sticky Total Row -->
    <StickyTotalRow
      :columns="columns"
      :totals="totalData"
      :row-count="displayPurchases.length"
      :total-items="pagination.total || 0"
      :formatters="totalFormatters"
      :per-page="perPage"
      :current-page="pagination.current_page || 1"
      :total-pages="pagination.last_page || 1"
      @update:perPage="updatePerPage"
      @pageChange="goToPage"
    />

    <!-- ============================================================
         MODALS
         ============================================================ -->

    <!-- Delete Confirmation -->
    <ConfirmModal
      v-model="showDeleteModal"
      title="Delete Purchase"
      :message="deleteMessage"
      confirm-text="Delete"
      cancel-text="Cancel"
      variant="danger"
      icon="🗑️"
      @confirm="executeDelete"
      @cancel="cancelDelete"
    />

    <!-- Bulk Delete Confirmation -->
    <ConfirmModal
      v-model="showBulkDeleteModal"
      title="Delete Selected Purchases"
      :message="bulkDeleteMessage"
      confirm-text="Delete All"
      cancel-text="Cancel"
      variant="danger"
      icon="🗑️"
      @confirm="confirmBulkDelete"
      @cancel="showBulkDeleteModal = false"
    />

    <!-- Pay Modal -->
    <PayModal
      v-model:show="showPayModal"
      :selected-bills="selectedBillsForPayment"
      :loading="paymentLoading"
      @pay="executePay"
    />

    <!-- Partial Pay Modal -->
    <PartialPayModal
      v-model:show="showPartialPayModal"
      :selected-bills="selectedBillsForPayment"
      :loading="paymentLoading"
      @pay="executePartialPay"
    />

    <!-- Revert Payment Confirmation -->
<ConfirmModal
  v-model="showRevertModal"
  title="Revert Payment"
  :message="revertMessage"
  confirm-text="Yes, Revert Payment"
  cancel-text="Cancel"
  variant="warning"
  icon="⚠️"
  @confirm="executeRevert"
  @cancel="showRevertModal = false"
/>

    <!-- View Purchase Modal -->
    <div v-if="showViewModal" class="modal-overlay" @click.self="closeViewModal">
      <div class="modal-content modal-md">
        <div class="modal-header">
          <h4>Purchase Order #{{ viewData?.purchase_order_number || viewData?.invoice_number || '' }}</h4>
          <button class="modal-close" @click="closeViewModal">×</button>
        </div>

        <div v-if="viewData" class="view-body">
          <!-- Header Details Grid -->
          <div class="view-grid">
            <div class="view-field">
              <label>Purchase #</label>
              <span class="field-value">{{ viewData.purchase_order_number || viewData.invoice_number }}</span>
            </div>
            <div class="view-field">
              <label>Date</label>
              <span class="field-value">{{ formatDate(viewData.purchase_date || viewData.created_at) }}</span>
            </div>
            <div class="view-field">
              <label>Supplier</label>
              <span class="field-value">{{ viewData.supplier?.name || '-' }}</span>
            </div>
            <div class="view-field">
              <label>Status</label>
              <span class="status-cell" :class="getStatusClass(viewData)">{{ getStatusLabel(viewData) }}</span>
            </div>
            <div class="view-field">
              <label>Payment Method</label>
              <span class="field-value">{{ viewData.payment_method || '-' }}</span>
            </div>
            <div class="view-field">
              <label>Created By</label>
              <span class="field-value">{{ viewData.created_by?.name || viewData.user?.name || '-' }}</span>
            </div>
          </div>

<!-- Items Table -->
<div class="section-title">
  <h5>Items</h5>
</div>
<table class="bordered-table">
  <thead>
    <tr>
      <th style="width:40px;">#</th>
      <th class="text-left">Product</th>
      <th v-if="!isFodderView" class="text-center" style="width:70px;">Qty</th>
      <th v-if="isFodderView" class="text-center" style="width:70px;">UNITS</th>
      <th v-if="isFodderView" class="text-center" style="width:70px;">(KG)</th>
      <th class="text-right" style="width:100px;">Cost</th>
      <th class="text-right" style="width:100px;">Price</th>
      <th class="text-right" style="width:120px;">Total</th>
    </tr>
  </thead>
  <tbody>
    <tr v-if="viewData.items && viewData.items.length > 0" 
        v-for="(item, index) in viewData.items" :key="item.id">
      <td>{{ index + 1 }}</td>
      <td class="text-left">{{ item.product?.name || '-' }}</td>
      <td v-if="!isFodderView" class="text-center">{{ formatNumber(item.quantity) }}</td>
      <td v-if="isFodderView" class="text-center">{{ formatNumber(item.quantity_1 || item.quantity || 0) }}</td>
      <td v-if="isFodderView" class="text-center">{{ formatNumber(item.quantity_2 || 0) }}</td>
      <td class="text-right">Rs {{ formatPrice(item.cost_price) }}</td>
      <td class="text-right">Rs {{ formatPrice(item.unit_price) }}</td>
      <td class="text-right">Rs {{ formatPrice(item.total || item.line_total) }}</td>
    </tr>
    <tr v-else>
      <td :colspan="isFodderView ? 7 : 6" class="text-center text-muted">No items found</td>
    </tr>
  </tbody>
</table>
          <!-- Location Summary - Only for Auto Parts -->
          <div v-if="shopType === 'auto-parts'" class="section-title">
            <h5>Location Summary</h5>
          </div>
          <table v-if="shopType === 'auto-parts'" class="bordered-table">
            <thead>
              <tr>
                <th style="width:40px;">#</th>
                <th class="text-left">Location</th>
                <th class="text-center" style="width:80px;">Qty</th>
                <th class="text-right" style="width:120px;">Value</th>
              </tr>
            </thead>
            <tbody>
              <tr v-if="locationSummary && locationSummary.length > 0" 
                  v-for="(loc, index) in locationSummary" :key="loc.location_id">
                <td>{{ index + 1 }}</td>
                <td class="text-left">{{ loc.location_name }}</td>
                <td class="text-center">{{ formatNumber(loc.total_qty) }}</td>
                <td class="text-right">Rs {{ formatPrice(loc.total_value) }}</td>
              </tr>
              <tr v-else>
                <td colspan="4" class="text-center text-muted">No locations found</td>
              </tr>
            </tbody>
          </table>

<!-- Payment Summary Bar -->
<div class="summary-bar">
  <div class="summary-item">
    <span class="summary-label">Subtotal</span>
    <span class="summary-value">Rs {{ formatPrice(viewData.subtotal) }}</span>
  </div>
  <div v-if="viewData.discount_value > 0" class="summary-item">
    <span class="summary-label">Discount</span>
    <span class="summary-value text-discount">- Rs {{ formatPrice(viewData.discount_value) }}</span>
  </div>
  <div v-if="viewData.expense_total > 0" class="summary-item">
    <span class="summary-label">Expenses</span>
    <span class="summary-value">Rs {{ formatPrice(viewData.expense_total) }}</span>
  </div>
  <div class="summary-item grand-total">
    <span class="summary-label">Grand Total</span>
    <span class="summary-value">Rs {{ formatPrice(viewData.total || viewData.grand_total) }}</span>
  </div>
  <div class="summary-item">
    <span class="summary-label">Paid</span>
    <span class="summary-value">Rs {{ formatPrice(viewData.paid || viewData.amount_paid) }}</span>
  </div>
  <div class="summary-item">
    <span class="summary-label">Balance</span>
    <span class="summary-value" :class="{ 'balance-zero': (viewData.balance || (viewData.total - viewData.paid)) === 0 }">
      Rs {{ formatPrice(viewData.balance || (viewData.total - viewData.paid)) }}
    </span>
  </div>
</div>
          <!-- Notes -->
          <div v-if="viewData.notes" class="notes-section">
            <h5>Notes</h5>
            <p>{{ viewData.notes }}</p>
          </div>
        </div>

        <div class="modal-actions">
          <button class="btn-close" @click="closeViewModal">Close</button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onActivated, computed, watch } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import { usePurchaseStore } from '@/stores/purchase';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import { useTabStore } from '@/stores/tabs';
import api from '@/api';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import PayModal from '@/components/common/PayModal.vue';
import PartialPayModal from '@/components/common/PartialPayModal.vue';
import CreatePurchase from '@/views/purchases/Create.vue';
import PrintBillModal from './components/PrintBillModal.vue';
import dayjs from 'dayjs';

const router = useRouter();
const route = useRoute();
const purchaseStore = usePurchaseStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const tabStore = useTabStore();
const { showToast } = toastStore;

// ============================================================
// COMPUTED
// ============================================================
const purchases = computed(() => purchaseStore.purchases || []);
const pagination = computed(() => purchaseStore.pagination);
const loading = computed(() => purchaseStore.loading);
const editingId = computed(() => purchaseStore.editingId);
const editingField = computed(() => purchaseStore.editingField);

const shopType = computed(() => shopStore.currentShopType || 'auto-parts');

const showDeleted = ref(false);
const showPrintModal = ref(false);
const selectedPurchase = ref(null);

const displayPurchases = computed(() => {
  if (showDeleted.value) {
    return purchases.value.filter(p => p.deleted_at);
  }
  return purchases.value.filter(p => !p.deleted_at);
});

const deletedCount = computed(() => {
  return purchases.value.filter(p => p.deleted_at).length;
});

const isFodderView = computed(() => {
  // Check shop_type from viewData
  if (viewData.value?.shop_type === 'feed-fodder') return true;
  
  // Check from current shop store
  if (shopStore.currentShopType === 'feed-fodder') return true;
  
  // Check from viewData purchase items (if any item has quantity_2)
  if (viewData.value?.items?.some((item: any) => item.quantity_2 > 0)) return true;
  
  return false;
});

// ============================================================
// STATE
// ============================================================
const perPage = ref(20);
const showStatusDropdown = ref(false);
const statusDropdownRef = ref<HTMLElement | null>(null);

const filters = ref({
  search: '',
  status: [] as string[],
  date_range: '',
  from_date: '',
  to_date: '',
});

const editForm = ref({
  invoice_number: '',
  supplier_name: '',
});

const selectedIds = ref<number[]>([]);

// Modals
const showDeleteModal = ref(false);
const showBulkDeleteModal = ref(false);
const showViewModal = ref(false);
const showPayModal = ref(false);
const showPartialPayModal = ref(false);
const deleteTarget = ref<any>(null);
const deleteMessage = ref('');
const bulkDeleteMessage = ref('');
const viewData = ref<any>(null);
const paymentLoading = ref(false);
const selectedBillsForPayment = ref<any[]>([]);
// Modals - Add showRevertModal
const showRevertModal = ref(false);
const revertTarget = ref<any>(null);
const revertMessage = ref('');

// ============================================================
// OPTIONS
// ============================================================
const dateRangeOptions = [
  { value: '', label: 'All Dates' },
  { value: 'today', label: 'Today' },
  { value: '3days', label: 'Last 3 Days' },
  { value: 'week', label: 'Last Week' },
  { value: 'month', label: 'Last Month' },
  { value: 'custom', label: 'Custom Range' },
];

const statusOptions = [
  { value: 'paid', label: 'Paid' },
  { value: 'unpaid', label: 'Unpaid' },
  { value: 'partial', label: 'Partial' },
];

// ============================================================
// TABLE CONFIG
// ============================================================
const columns = computed(() => {
  const baseColumns = [
    { key: 'invoice', label: 'Invoice #', width: '12%' },
    { key: 'supplier', label: 'Supplier', width: '16%' },
    { key: 'total', label: 'Total', width: '11%', align: 'right' },
    { key: 'paid', label: 'Paid', width: '11%', align: 'right' },
    { key: 'balance', label: 'Balance', width: '11%', align: 'right' },
    { key: 'date', label: 'Date', width: '12%', align: 'center' },
    { key: 'status', label: 'Status', width: '10%', align: 'center' },
  ];

  if (showDeleted.value) {
    baseColumns.push({ key: 'actions', label: 'Actions', width: '12%', align: 'center' });
  }

  return baseColumns;
});

// ============================================================
// ACTION BAR - ADD button added back
// ============================================================
const actions = computed(() => {
  const baseActions = [
    {
      key: 'add',
      label: 'Add',
      icon: '➕',
      class: 'add',
      event: 'add',
      requiresSelection: false,
    },
    {
      key: 'pay',
      label: 'Pay',
      icon: '💰',
      class: 'pay',
      event: 'pay',
      requiresSelection: true,
    },
    {
      key: 'partial_pay',
      label: 'Partial Pay',
      icon: '🔄',
      class: 'partial-pay',
      event: 'partial_pay',
      requiresSelection: true,
    },
    {
      key: 'revert',  
      label: 'Revert Payment',
      icon: '↩️',
      class: 'revert',
      event: 'revert',
      requiresSelection: true,
    },
    {
      key: 'print',
      label: 'Print Bill',
      icon: '🖨️',
      class: 'print',
      event: 'print',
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
  ];

  return baseActions;
});

// ============================================================
// TOTAL DATA
// ============================================================
const totalData = computed(() => ({
  total: totalAmount.value,
  paid: totalPaid.value,
  balance: totalBalance.value,
}));

const totalFormatters = {
  total: (value: number) =>Math.round(value).toLocaleString(),
  paid: (value: number) =>Math.round(value).toLocaleString(),
  balance: (value: number) =>Math.round(value).toLocaleString(),
};

const allSelected = computed(() => {
  if (!displayPurchases.value || displayPurchases.value.length === 0) return false;
  const selectableItems = displayPurchases.value.filter((p: any) => !p.deleted_at);
  if (selectableItems.length === 0) return false;
  return selectedIds.value.length === selectableItems.length;
});

const totalAmount = computed(() => {
  if (!displayPurchases.value || displayPurchases.value.length === 0) return 0;
  return Math.round(displayPurchases.value.reduce((sum: number, p: any) => sum + Number(p.total || 0), 0));
});

const totalPaid = computed(() => {
  if (!displayPurchases.value || displayPurchases.value.length === 0) return 0;
  return Math.round(displayPurchases.value.reduce((sum: number, p: any) => sum + Number(p.paid || 0), 0));
});

const totalBalance = computed(() => {
  if (!displayPurchases.value || displayPurchases.value.length === 0) return 0;
  return Math.round(displayPurchases.value.reduce((sum: number, p: any) => sum + Number(p.balance || (p.total - p.paid) || 0), 0));
});

// ============================================================
// LOCATION SUMMARY
// ============================================================
const locationSummary = computed(() => {
  if (!viewData.value?.items || !Array.isArray(viewData.value.items) || viewData.value.items.length === 0) {
    return [];
  }
  
  const locationMap = new Map();
  
  viewData.value.items.forEach((item: any) => {
    const locId = item.location_id || 'unknown';
    const locName = item.location?.name || 'Unknown';
    
    if (!locationMap.has(locId)) {
      locationMap.set(locId, {
        location_id: locId,
        location_name: locName,
        total_qty: 0,
        total_value: 0,
      });
    }
    
    const loc = locationMap.get(locId);
    loc.total_qty += Number(item.quantity || 0);
    loc.total_value += Number(item.total || item.line_total || 0);
  });
  
  return Array.from(locationMap.values());
});

// ============================================================
// HELPERS
// ============================================================
function formatPrice(price: any) {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

function formatNumber(value: any) {
  const num = Number(value);
  if (isNaN(num)) return '0';
  return Math.round(num).toString();
}

function formatDate(date: string) {
  if (!date) return '-';
  return dayjs(date).format('DD MMM YYYY');
}

function getStatusLabel(item: any) {
  if (item.deleted_at) return 'Deleted';
  const paid = Number(item.paid || item.amount_paid || 0);
  const total = Number(item.total || item.grand_total || 0);
  if (paid <= 0) return 'Unpaid';
  if (paid >= total) return 'Paid';
  return 'Partial';
}

function getStatusClass(item: any) {
  if (item.deleted_at) return 'deleted';
  const paid = Number(item.paid || item.amount_paid || 0);
  const total = Number(item.total || item.grand_total || 0);
  if (paid <= 0) return 'unpaid';
  if (paid >= total) return 'paid';
  return 'partial';
}

// ============================================================
// FILTER FUNCTIONS
// ============================================================
function toggleStatusDropdown() {
  showStatusDropdown.value = !showStatusDropdown.value;
}

function selectAllStatuses() {
  filters.value.status = statusOptions.map(opt => opt.value);
  applyFilters();
}

function clearAllStatuses() {
  filters.value.status = [];
  applyFilters();
}

function handleClickOutside(event: MouseEvent) {
  if (statusDropdownRef.value && !statusDropdownRef.value.contains(event.target as Node)) {
    showStatusDropdown.value = false;
  }
}

// ============================================================
// LOAD FUNCTIONS
// ============================================================
async function loadPurchases() {
  try {
    const params: any = {};
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.status && filters.value.status.length > 0) {
      params.status = filters.value.status.join(',');
    }
    if (filters.value.date_range) params.date_range = filters.value.date_range;
    if (filters.value.from_date) params.from_date = filters.value.from_date;
    if (filters.value.to_date) params.to_date = filters.value.to_date;
    params.per_page = perPage.value;

    if (showDeleted.value) {
      await purchaseStore.fetchPurchasesWithDeleted(params);
    } else {
      await purchaseStore.fetchPurchases(params);
    }
  } catch (error) {
    console.error('Error loading purchases:', error);
    showToast('Failed to load purchases', 'error');
  }
}

async function applyFilters() {
  await loadPurchases();
}

async function clearFilters() {
  filters.value = {
    search: '',
    status: [],
    date_range: '',
    from_date: '',
    to_date: '',
  };
  await loadPurchases();
}

async function goToPage(page: number) {
  if (page < 1 || page > (pagination.value.last_page || 1)) return;
  await purchaseStore.fetchPurchases({ ...filters.value, page, per_page: perPage.value });
}

async function refresh() {
  await loadPurchases();
  showToast('Data refreshed!', 'success');
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadPurchases();
}

// ============================================================
// CREATE / EDIT
// ============================================================
function openCreatePurchase() {
  const tabId = 'purchase-create';
  const tabPath = '/dashboard/purchases/create';
  
  const existingTab = tabStore.tabs.find(t => t.id === tabId);
  if (existingTab) {
    tabStore.setActiveTab(existingTab.id);
  } else {
    tabStore.addTab({
      id: tabId,
      label: 'New Purchase',
      component: CreatePurchase,
      path: tabPath,
    });
    router.push(tabPath);
  }
}

function openEditPurchase(purchase: any) {
  if (!purchase) {
    if (selectedIds.value.length === 1) {
      purchase = displayPurchases.value.find((p: any) => p.id === selectedIds.value[0]);
    }
  }
  if (!purchase || purchase.deleted_at) {
    showToast('Cannot edit a deleted purchase', 'warning');
    return;
  }
  
  const tabId = `purchase-edit-${purchase.id}`;
  const tabPath = `/dashboard/purchases/edit/${purchase.id}`;
  
  const existingTab = tabStore.tabs.find(t => t.id === tabId);
  if (existingTab) {
    tabStore.setActiveTab(existingTab.id);
  } else {
    tabStore.addTab({
      id: tabId,
      label: `Edit Purchase #${purchase.purchase_order_number || purchase.invoice_number || purchase.id}`,
      icon: '✏️',
      component: CreatePurchase,
      path: tabPath,
      props: { editMode: true, purchaseId: purchase.id },
    });
    router.push(tabPath);
  }
}

// ============================================================
// REVERT PAYMENT
// ============================================================
function openRevertModal() {
  if (selectedIds.value.length === 0) {
    showToast('Please select a purchase to revert payment', 'warning');
    return;
  }
  
  if (selectedIds.value.length > 1) {
    showToast('Please select only one purchase to revert payment', 'warning');
    return;
  }
  
  const purchase = displayPurchases.value.find((p: any) => p.id === selectedIds.value[0]);
  if (!purchase) {
    showToast('Purchase not found', 'error');
    return;
  }
  
  if (purchase.deleted_at) {
    showToast('Cannot revert payment for deleted purchase', 'warning');
    return;
  }
  
  const paidAmount = Number(purchase.paid || 0);
  if (paidAmount <= 0) {
    showToast('No payment to revert for this purchase', 'warning');
    return;
  }
  
  revertTarget.value = purchase;
  revertMessage.value = `Are you sure you want to revert the payment of Rs ${formatPrice(paidAmount)} for purchase #${purchase.purchase_order_number || purchase.invoice_number}? This action cannot be undone.`;
  showRevertModal.value = true;
}

async function executeRevert() {
  if (!revertTarget.value) return;
  
  try {
    const shopId = shopStore.currentShopId || localStorage.getItem('shop_id');
    
    if (!shopId) {
      showToast('No shop selected', 'error');
      showRevertModal.value = false;
      revertTarget.value = null;
      return;
    }
    
    const response = await api.post(`/purchases/${revertTarget.value.id}/revert`, {}, {
      headers: {
        'X-Shop-Id': shopId.toString(),
      },
    });
    
    const data = response.data;
    
    if (data.success) {
      showToast(data.message || 'Payment reverted successfully!', 'success');
      selectedIds.value = [];
      await loadPurchases();
    } else {
      showToast(data.message || 'Failed to revert payment', 'error');
    }
  } catch (error: any) {
    console.error('Revert error:', error);
    const message = error.response?.data?.message || error.message || 'Failed to revert payment';
    showToast(message, 'error');
  } finally {
    showRevertModal.value = false;
    revertTarget.value = null;
  }
}
// ============================================================
// VIEW MODAL
// ============================================================
async function openViewModal(purchase: any) {
  try {
    const freshData = await purchaseStore.fetchPurchase(purchase.id);
    if (freshData) {
      viewData.value = freshData;
      if (!viewData.value.items) {
        viewData.value.items = [];
      }
    } else {
      viewData.value = purchase;
      if (!viewData.value.items) {
        viewData.value.items = [];
      }
    }
    showViewModal.value = true;
  } catch (error) {
    console.error('Error fetching purchase details:', error);
    viewData.value = purchase;
    if (!viewData.value.items) {
      viewData.value.items = [];
    }
    showViewModal.value = true;
  }
}

function closeViewModal() {
  showViewModal.value = false;
  viewData.value = null;
}

// ============================================================
// PAY MODAL
// ============================================================
function openPayModal() {
  if (selectedIds.value.length === 0) {
    showToast('Please select purchases to pay', 'warning');
    return;
  }
  selectedBillsForPayment.value = displayPurchases.value.filter((p: any) => 
    selectedIds.value.includes(p.id) && !p.deleted_at
  );
  showPayModal.value = true;
}

function openPartialPayModal() {
  if (selectedIds.value.length === 0) {
    showToast('Please select purchases for partial payment', 'warning');
    return;
  }
  selectedBillsForPayment.value = displayPurchases.value.filter((p: any) => 
    selectedIds.value.includes(p.id) && !p.deleted_at
  );
  showPartialPayModal.value = true;
}

async function executePay(data: { itemIds: number[]; paymentMethod: string; notes: string; date?: string; paymentDate?: string }) {
  paymentLoading.value = true;
  try {
    const selectedDate = data.date || data.paymentDate || dayjs().format('YYYY-MM-DD');

    await purchaseStore.payPurchases({
      billIds: data.itemIds,
      paymentMethod: data.paymentMethod,
      notes: data.notes,
      payment_date: selectedDate,
      paymentDate: selectedDate,
    });
    showToast('Payment recorded successfully!', 'success');
    selectedIds.value = [];
    await loadPurchases();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to record payment';
    showToast(message, 'error');
  } finally {
    paymentLoading.value = false;
    showPayModal.value = false;
  }
}

async function executePartialPay(data: { 
  itemPayments: { itemId: number; amount: number }[]; 
  paymentMethod: string; 
  notes: string;
  date?: string;
  paymentDate?: string;
}) {
  paymentLoading.value = true;
  try {
    if (!data.itemPayments || data.itemPayments.length === 0) {
      showToast('No payment amounts specified', 'warning');
      paymentLoading.value = false;
      return;
    }
    
    const billPayments = data.itemPayments.map(p => ({
      billId: p.itemId,
      amount: p.amount,
    }));

    const selectedDate = data.date || data.paymentDate || dayjs().format('YYYY-MM-DD');
    
    await purchaseStore.partialPayPurchases({
      billPayments: billPayments,
      paymentMethod: data.paymentMethod,
      notes: data.notes,
      payment_date: selectedDate,
      paymentDate: selectedDate,
    });
    showToast('Partial payments recorded successfully!', 'success');
    selectedIds.value = [];
    await loadPurchases();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to record payment';
    showToast(message, 'error');
  } finally {
    paymentLoading.value = false;
    showPartialPayModal.value = false;
  }
}

// ============================================================
// RESTORE
// ============================================================
async function restorePurchase(purchase: any) {
  try {
    await purchaseStore.restorePurchase(purchase.id);
    showToast('Purchase restored successfully!', 'success');
    await loadPurchases();
  } catch (error: any) {
    showToast(error.message || 'Failed to restore purchase', 'error');
  }
}

// ============================================================
// INLINE EDITING
// ============================================================
function startInlineEdit(id: number, field: string) {
  if (!displayPurchases.value) return;
  const purchase = displayPurchases.value.find((p: any) => p.id === id);
  if (purchase && !purchase.deleted_at) {
    editForm.value = {
      invoice_number: purchase.purchase_order_number || purchase.invoice_number || '',
      supplier_name: purchase.supplier?.name || '',
    };
    purchaseStore.startInlineEdit(id, field);
  }
}

async function saveInlineEdit(id: number, field: string) {
  let value: any = editForm.value[field as keyof typeof editForm.value];

  if (field === 'invoice_number' && !value) {
    showToast('Invoice number is required', 'warning');
    return;
  }

  if (field === 'supplier_name' && !value) {
    showToast('Supplier name is required', 'warning');
    return;
  }

  try {
    const updateData: any = {};
    if (field === 'invoice_number') {
      updateData.purchase_order_number = value;
    } else if (field === 'supplier_name') {
      showToast('Use the edit page to change supplier', 'info');
      purchaseStore.cancelInlineEdit();
      return;
    }
    await purchaseStore.updatePurchase(id, updateData);
    showToast(`${field === 'invoice_number' ? 'Invoice number' : 'Supplier'} updated!`, 'success');
    await loadPurchases();
  } catch (error: any) {
    showToast(error.message || 'Failed to update', 'error');
  }
  purchaseStore.cancelInlineEdit();
}

// ============================================================
// SINGLE DELETE
// ============================================================
function confirmDelete(purchase: any) {
  if (purchase.deleted_at) {
    showToast('Purchase is already deleted', 'warning');
    return;
  }
  deleteTarget.value = purchase;
  deleteMessage.value = `Are you sure you want to delete purchase #${purchase.purchase_order_number || purchase.invoice_number}? Stock will be restored.`;
  showDeleteModal.value = true;
}

function cancelDelete() {
  deleteTarget.value = null;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await purchaseStore.deletePurchase(deleteTarget.value.id);
    showToast('Purchase deleted! Stock restored.', 'success');
    await loadPurchases();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to delete';
    showToast(message, 'error');
  } finally {
    showDeleteModal.value = false;
    deleteTarget.value = null;
  }
}
// ============================================================
// PRINT BILL
// ============================================================
async function openPrintBillFromAction() {
  if (selectedIds.value.length === 0) {
    showToast('Please select a purchase to print', 'warning');
    return;
  }
  
  if (selectedIds.value.length > 1) {
    showToast('Please select only one purchase to print', 'warning');
    return;
  }
  
  const purchaseId = selectedIds.value[0];
  const purchase = displayPurchases.value.find((p: any) => p.id === purchaseId);
  
  if (!purchase || purchase.deleted_at) {
    showToast('Cannot print a deleted or missing purchase', 'warning');
    return;
  }
  
  try {
    // Fetch complete data including relations if the list view lacks them
    const freshData = await purchaseStore.fetchPurchase(purchaseId);
    selectedPurchase.value = freshData || purchase;
    showPrintModal.value = true;
  } catch (error) {
    selectedPurchase.value = purchase;
    showPrintModal.value = true;
  }
}
// ============================================================
// BULK DELETE
// ============================================================
function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select purchases to delete', 'warning');
    return;
  }
  bulkDeleteMessage.value = `Are you sure you want to delete ${selectedIds.value.length} selected purchase(s)? Stock will be restored.`;
  showBulkDeleteModal.value = true;
}

async function confirmBulkDelete() {
  try {
    await purchaseStore.bulkDeletePurchases(selectedIds.value);
    showToast(`${selectedIds.value.length} purchases deleted successfully!`, 'success');
    selectedIds.value = [];
    await loadPurchases();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to delete';
    showToast(message, 'error');
  } finally {
    showBulkDeleteModal.value = false;
  }
}



// ============================================================
// LIFECYCLE
// ============================================================
watch(() => filters.value.date_range, (newVal) => {
  if (newVal !== 'custom') {
    filters.value.from_date = '';
    filters.value.to_date = '';
  }
});

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
  loadPurchases();
});

onActivated(() => {
  if (!loading.value) loadPurchases();
});
</script>

<style scoped>
.purchases-page {
  display: flex;
  flex-direction: column;
  height: 100%;
  min-height: 100%;
  padding: 0;
  overflow: hidden;
}

/* ============================================================
   FILTERS
   ============================================================ */
.filters-wrapper {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
  margin-bottom: 8px;
  flex-shrink: 0;
}

.filters-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 8px;
  flex: 1;
}

.filter-group {
  position: relative;
  display: flex;
  align-items: center;
}

.filter-input {
  padding: 6px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  background: white;
  min-width: 180px;
}

.filter-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.filter-select {
  padding: 6px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  background: white;
  min-width: 140px;
}

.filter-select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.1);
}

.filter-dropdown-toggle {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  background: white;
  cursor: pointer;
  min-width: 120px;
}

.filter-dropdown-toggle:hover {
  border-color: #9ca3af;
}

.filter-label {
  flex: 1;
  text-align: left;
  color: #1f2937;
}

.filter-count {
  background: #059669;
  color: white;
  padding: 0 6px;
  border-radius: 10px;
  font-size: 10px;
}

.dropdown-arrow {
  font-size: 10px;
  color: #6b7280;
}

.filter-dropdown-menu {
  position: absolute;
  top: 100%;
  left: 0;
  margin-top: 4px;
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
  z-index: 100;
  min-width: 160px;
  padding: 4px 0;
}

.filter-option {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  cursor: pointer;
  font-size: 13px;
}

.filter-option:hover {
  background: #f3f4f6;
}

.filter-option input[type="checkbox"] {
  cursor: pointer;
  accent-color: #059669;
}

.dropdown-actions {
  display: flex;
  justify-content: space-between;
  padding: 6px 12px;
  border-top: 1px solid #e5e7eb;
}

.btn-select-all,
.btn-clear {
  padding: 2px 12px;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  background: transparent;
  color: #4b5563;
}

.btn-select-all:hover {
  background: #e5e7eb;
}

.btn-clear:hover {
  background: #fee2e2;
  color: #dc2626;
}

.btn-clear-filters {
  padding: 6px 16px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 12px;
  background: white;
  cursor: pointer;
  color: #6b7280;
}

.btn-clear-filters:hover {
  background: #f3f4f6;
}

.date-range {
  display: flex;
  align-items: center;
  gap: 6px;
}

.date-separator {
  color: #6b7280;
  font-size: 12px;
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

/* ============================================================
   DATA TABLE
   ============================================================ */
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

.data-table td {
  padding: 4px 6px;
  vertical-align: middle;
  font-size: 12px;
}

.invoice-number {
  font-weight: 500;
  color: #0f172a;
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
}

.invoice-number:hover {
  background: #e2e8f0;
}

.supplier-name {
  font-weight: 500;
  color: #0f172a;
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
}

.supplier-name:hover {
  background: #e2e8f0;
}

.supplier-address {
  font-size: 11px;
  color: #64748b;
  margin-top: 1px;
}

.total-amount {
  font-weight: 600;
  color: #059669;
}

.total-amount.unpaid-amount {
  color: #dc2626;
}

.paid-amount {
  font-weight: 500;
  color: #2563eb;
}

.balance-amount {
  font-weight: 600;
  color: #4b5563;
}

.balance-amount.has-balance {
  color: #dc2626;
}

/* Status - Full Cell Color */
.status-cell {
  padding: 4px 8px;
  border-radius: 4px;
  font-size: 11px;
  font-weight: 600;
  text-align: center;
  display: inline-block;
  width: 100%;
}

.status-cell.paid {
  background: #dcfce7;
  color: #166534;
}

.status-cell.unpaid {
  background: #fee2e2;
  color: #991b1b;
}

.status-cell.partial {
  background: #fef3c7;
  color: #92400e;
}

.status-cell.deleted {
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
  padding: 4px 12px;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 11px;
  font-weight: 500;
  background: transparent;
  transition: all 0.2s;
}

.action-btn.view {
  color: #2563eb;
}
.action-btn.view:hover {
  background: #dbeafe;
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

/* ============================================================
   VIEW MODAL - IMPROVED
   ============================================================ */

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.45);
  backdrop-filter: blur(2px);
  z-index: 99999;
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 20px;
}

.modal-content.modal-md {
  background: #ffffff;
  border-radius: 12px;
  padding: 24px 28px;
  max-width: 820px;
  width: 100%;
  max-height: 92vh;
  overflow-y: auto;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.2);
  animation: modalSlideIn 0.25s ease-out;
}

@keyframes modalSlideIn {
  from {
    opacity: 0;
    transform: translateY(-20px) scale(0.97);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

/* Scrollbar Styling */
.modal-content.modal-md::-webkit-scrollbar {
  width: 6px;
}

.modal-content.modal-md::-webkit-scrollbar-track {
  background: #f1f1f1;
  border-radius: 4px;
}

.modal-content.modal-md::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 4px;
}

.modal-content.modal-md::-webkit-scrollbar-thumb:hover {
  background: #9ca3af;
}

/* ===== HEADER ===== */
.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-bottom: 14px;
  border-bottom: 2px solid #e5e7eb;
  margin-bottom: 18px;
}

.modal-header h4 {
  margin: 0;
  font-size: 17px;
  font-weight: 700;
  color: #1f2937;
  letter-spacing: -0.2px;
}

.modal-close {
  background: none;
  border: none;
  border-radius: 6px;
  width: 32px;
  height: 32px;
  font-size: 20px;
  cursor: pointer;
  color: #9ca3af;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.modal-close:hover {
  background: #f3f4f6;
  color: #1f2937;
}

/* ===== BODY ===== */
.view-body {
  margin-bottom: 12px;
}

/* ===== INFO GRID ===== */
.view-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px 20px;
  padding: 14px 18px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  margin-bottom: 18px;
}

.view-field {
  display: flex;
  flex-direction: column;
}

.view-field label {
  font-size: 9px;
  font-weight: 700;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.6px;
  margin-bottom: 1px;
}

.view-field .field-value {
  font-size: 14px;
  font-weight: 500;
  color: #1f2937;
}

.view-field .status-cell {
  display: inline-block;
  font-size: 11px;
  font-weight: 600;
  padding: 2px 12px;
  border-radius: 20px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.status-paid {
  background: #d1fae5;
  color: #065f46;
}

.status-unpaid {
  background: #fee2e2;
  color: #991b1b;
}

.status-partial {
  background: #fef3c7;
  color: #92400e;
}

/* ===== SECTION TITLE ===== */
.section-title {
  margin: 16px 0 8px 0;
}

.section-title h5 {
  margin: 0;
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  letter-spacing: 0.3px;
}

/* ===== TABLE ===== */
.bordered-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 13px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
}

.bordered-table thead {
  background: #f3f4f6;
}

.bordered-table th {
  padding: 8px 12px;
  font-weight: 600;
  font-size: 11px;
  color: #4b5563;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border-bottom: 2px solid #e5e7eb;
  text-align: left;
}

.bordered-table td {
  padding: 8px 12px;
  border-bottom: 1px solid #f3f4f6;
  vertical-align: middle;
}

.bordered-table tbody tr {
  transition: background 0.15s;
}

.bordered-table tbody tr:hover {
  background: #f9fafb;
}

.bordered-table tbody tr:last-child td {
  border-bottom: none;
}

.bordered-table tfoot td {
  padding: 8px 12px;
  border-top: 2px solid #e5e7eb;
  background: #f9fafb;
  font-weight: 500;
}

.bordered-table .total-row td {
  font-weight: 700;
  border-top: 3px solid #d1d5db;
  background: #f3f4f6;
}

/* ===== TEXT ALIGNMENT ===== */
.text-left {
  text-align: left !important;
}

.text-center {
  text-align: center !important;
}

.text-right {
  text-align: right !important;
}

.text-muted {
  color: #9ca3af !important;
}

.summary-bar {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: flex-end;
  gap: 8px 24px;
  padding: 10px 16px;
  background: #f9fafb;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  margin: 14px 0;
}

.summary-item {
  display: flex;
  align-items: center;
  gap: 6px;
}

.summary-label {
  font-size: 10px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.summary-value {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
}

.summary-item.grand-total .summary-value {
  font-size: 17px;
  font-weight: 800;
  color: #1f2937;
}

.text-discount {
  color: #dc2626;
}

.balance-zero {
  color: #059669;
}
/* ===== NOTES ===== */
.notes-section {
  padding: 12px 16px;
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  margin-top: 4px;
}

.notes-section h5 {
  margin: 0 0 2px 0;
  font-size: 10px;
  font-weight: 700;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.notes-section p {
  margin: 0;
  font-size: 13px;
  color: #1f2937;
}

/* ===== ACTIONS ===== */
.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  padding-top: 14px;
  border-top: 1px solid #e5e7eb;
  margin-top: 14px;
}

.btn-close {
  padding: 8px 24px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  color: #4b5563;
  transition: all 0.2s;
}

.btn-close:hover {
  background: #e5e7eb;
  border-color: #9ca3af;
}

/* ===== RESPONSIVE ===== */
@media (max-width: 768px) {
  .modal-content.modal-md {
    padding: 16px 14px;
    width: 98%;
    max-height: 95vh;
    border-radius: 8px;
  }

  .view-grid {
    grid-template-columns: 1fr 1fr;
    gap: 4px 14px;
    padding: 10px 12px;
  }

  .payment-grid {
    grid-template-columns: 1fr;
    gap: 4px;
    padding: 10px 12px;
  }

  .bordered-table {
    font-size: 11px;
  }

  .bordered-table th,
  .bordered-table td {
    padding: 4px 6px;
  }

  .modal-header h4 {
    font-size: 14px;
  }
}

@media (max-width: 480px) {
  .view-grid {
    grid-template-columns: 1fr;
    gap: 2px;
  }

  .modal-content.modal-md {
    padding: 12px 10px;
  }
}
</style>