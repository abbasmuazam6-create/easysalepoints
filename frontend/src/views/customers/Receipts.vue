<template>
  <div class="receipts-page">
    <!-- Action Bar -->
    <ActionBar
      :actions="actions"
      :selected-count="selectedIds.length"
      :all-selected="allSelected"
      :loading="loading"
      @toggle-all="toggleAll"
      @refresh="refresh"
      @pay="openPayModal"
      @partial_pay="openPartialPayModal"
      @delete="bulkDelete"
      @revert="openRevertModal"
       @print-receipt="openPrintReceipt"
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
            placeholder="Search by invoice # or customer..."
            @input="debouncedApplyFilters"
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
          <input type="checkbox" v-model="showDeleted" @change="loadReceipts" />
          🗑️ Show Deleted Receipts
        </label>
        <span v-if="deletedCount > 0" class="deleted-count">
          ({{ deletedCount }} deleted)
        </span>
      </div>
    </div>

    <!-- Data Table -->
    <DataTable
      :key="receipts.length"
      :data="[...displayReceipts]"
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
      empty-message="No receipts found"
      class="data-table-wrapper"
      @delete="confirmDelete"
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
          {{ item.invoice_number || '-' }}
        </span>
      </template>

      <!-- Customer -->
      <template #col-customer="{ item }">
        <span
          v-if="editingId === item.id && editingField === 'customer_name' && !item.deleted_at"
        >
          <input
            v-model="editForm.customer_name"
            class="inline-input"
            @blur="saveInlineEdit(item.id, 'customer_name')"
            @keyup.enter="saveInlineEdit(item.id, 'customer_name')"
            autofocus
          />
        </span>
        <span
          v-else
          class="customer-name"
          @dblclick="!item.deleted_at && startInlineEdit(item.id, 'customer_name')"
        >
          {{ item.customer?.name || 'Walk-in' }}
        </span>
        <div v-if="item.customer?.address" class="customer-address">
          {{ item.customer.address }}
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

      <!-- Balance -->
      <template #col-balance="{ item }">
        <span class="balance-amount" :class="{ 'has-balance': (item.balance || 0) > 0 }">
           {{ formatPrice(item.balance || 0) }}
        </span>
      </template>

      <!-- Date -->
      <template #col-date="{ item }">
        <span>{{ formatDate(item.sale_date || item.created_at) }}</span>
      </template>

      <!-- Status - Full Cell Color (After Date) -->
      <template #col-status="{ item }">
        <div v-if="item.deleted_at" class="status-cell deleted">
          Deleted
        </div>
        <div v-else class="status-cell" :class="getStatusClass(item)">
          {{ getStatusLabel(item) }}
        </div>
      </template>

      <!-- Actions -->
      <template #actions="{ item }">
        <div class="action-buttons">
          <button v-if="item.deleted_at" class="action-btn restore" @click="restoreReceipt(item)">
            Restore
          </button>
          <template v-else>
            <button class="action-btn edit" @click="openEditModal(item)">Edit</button>
            <button class="action-btn delete" @click="confirmDelete(item)">Delete</button>
          </template>
        </div>

      </template>
    </DataTable>

    <!-- Sticky Total Row -->
    <StickyTotalRow
      :columns="columns"
      :totals="totalData"
      :row-count="displayReceipts.length"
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
      title="Delete Receipt"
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
      title="Delete Selected Receipts"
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
      :selected-items="selectedReceiptsForPayment"
      :loading="paymentLoading"
      item-label="Receipt"
      item-label-plural="Receipts"
      party-label="Customer"
      :get-item-number="(item) => item.invoice_number || '-'"
      :get-party-name="(item) => item.customer?.name || 'Walk-in'"
      @pay="executePay"
    />

    <!-- Partial Pay Modal -->
    <PartialPayModal
      v-model:show="showPartialPayModal"
      :selected-items="selectedReceiptsForPayment"
      :loading="paymentLoading"
      item-label="Receipt"
      item-label-plural="Receipts"
      party-label="Customer"
      :get-item-number="(item) => item.invoice_number || '-'"
      :get-party-name="(item) => item.customer?.name || 'Walk-in'"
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
            <!-- Print Receipt Modal -->
<SaleInvoiceModal
  v-if="showPrintModal"
  :show="showPrintModal"
  :sale="selectedReceipt"
  @close="showPrintModal = false"
/>


    <!-- Edit Sale Modal (NEW) -->
    <EditSaleModal
      v-if="editingSaleId !== null"
      :sale-id="editingSaleId"
      @close="closeEditModal"
      @saved="handleSaleSaved"
    />

  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onActivated, computed, watch } from 'vue';
import { useRouter } from 'vue-router';
import { useCustomerReceiptStore } from '@/stores/customerReceipts';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';
import ActionBar from '@/components/common/ActionBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import PayModal from '@/components/common/PayModal.vue';
import PartialPayModal from '@/components/common/PartialPayModal.vue';
import SaleInvoiceModal from '@/views/sales/components/SaleInvoiceModal.vue';
import EditSaleModal from '@/views/sales/EditSaleModal.vue';
import dayjs from 'dayjs';

const router = useRouter();
const receiptStore = useCustomerReceiptStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

// ============================================================
// COMPUTED
// ============================================================
const receipts = computed(() => receiptStore.receipts || []);
const pagination = computed(() => receiptStore.pagination);
const loading = computed(() => receiptStore.loading);
const editingId = computed(() => receiptStore.editingId);
const editingField = computed(() => receiptStore.editingField);

const showDeleted = ref(false);

const displayReceipts = computed(() => {
  if (showDeleted.value) {
    return receipts.value.filter(p => p.deleted_at);
  }
  return receipts.value.filter(p => !p.deleted_at);
});

const deletedCount = computed(() => {
  return receipts.value.filter(p => p.deleted_at).length;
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
  customer_name: '',
});

const selectedIds = ref<number[]>([]);

// Modals
const showDeleteModal = ref(false);
const showBulkDeleteModal = ref(false);
const showPayModal = ref(false);
const showPrintModal = ref(false);
const showPartialPayModal = ref(false);
const showRevertModal = ref(false);
const deleteTarget = ref<any>(null);
const deleteMessage = ref('');
const bulkDeleteMessage = ref('');
const viewData = ref<any>(null);
const paymentLoading = ref(false);
const selectedReceiptsForPayment = ref<any[]>([]);
const revertTarget = ref<any>(null);
const revertMessage = ref('');
const selectedReceipt = ref<any>(null);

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
// TABLE CONFIG - Status after Date
// ============================================================
const columns = computed(() => {
  const baseColumns = [
    { key: 'invoice', label: 'Invoice #', width: '11%' },
    { key: 'customer', label: 'Customer', width: '17%' },
    { key: 'total', label: 'Total', width: '11%', align: 'right' },
    { key: 'paid', label: 'Paid', width: '11%', align: 'right' },
    { key: 'balance', label: 'Balance', width: '11%', align: 'right' },
    { key: 'date', label: 'Date', width: '12%', align: 'center' },
    { key: 'status', label: 'Status', width: '10%', align: 'center' },
  ];

  return baseColumns;
});

// ============================================================
// ACTION BAR
// ============================================================
const actions = computed(() => {
  const baseActions = [
    {
      key: 'pay',
      label: 'Pay',
      class: 'pay',
      event: 'pay',
      requiresSelection: true,
    },
    {
      key: 'partial_pay',
      label: 'Partial Pay',
      class: 'partial_pay',
      event: 'partial_pay',
      requiresSelection: true,
    },
    {
      key: 'revert',
      label: 'Revert Payment',
      class: 'revert',
      event: 'revert',
      requiresSelection: true,
    },
    {
      key: 'print-receipt',
      label: 'Print Receipt',
      icon: '🖨️',
      class: 'print',
      event: 'print-receipt',
      requiresSelection: true,
    },
    {
      key: 'delete',
      label: 'Delete',
      class: 'delete',
      event: 'delete',
      requiresSelection: true,
    },
    
    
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
  total: (value: number) =>  Math.round(value).toLocaleString(),
  paid: (value: number) =>Math.round(value).toLocaleString(),
  balance: (value: number) => Math.round(value).toLocaleString(),
};

const allSelected = computed(() => {
  if (!displayReceipts.value || displayReceipts.value.length === 0) return false;
  const selectableItems = displayReceipts.value.filter((p: any) => !p.deleted_at);
  if (selectableItems.length === 0) return false;
  return selectedIds.value.length === selectableItems.length;
});

const totalAmount = computed(() => {
  if (!displayReceipts.value || displayReceipts.value.length === 0) return 0;
  return Math.round(displayReceipts.value.reduce((sum: number, p: any) => sum + Number(p.total || 0), 0));
});

const totalPaid = computed(() => {
  if (!displayReceipts.value || displayReceipts.value.length === 0) return 0;
  return Math.round(displayReceipts.value.reduce((sum: number, p: any) => sum + Number(p.paid || 0), 0));
});

const totalBalance = computed(() => {
  if (!displayReceipts.value || displayReceipts.value.length === 0) return 0;
  return Math.round(displayReceipts.value.reduce((sum: number, p: any) => sum + Number(p.balance || (p.total - p.paid) || 0), 0));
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

let searchTimeout: any = null;

function debouncedApplyFilters() {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    applyFilters();
  }, 300);
}

// ============================================================
// LOAD FUNCTIONS
// ============================================================
async function loadReceipts() {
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

    console.log('🔄 Loading receipts with params:', params);

    if (showDeleted.value) {
      await receiptStore.fetchReceiptsWithDeleted(params);
    } else {
      await receiptStore.fetchReceipts(params);
    }
  } catch (error) {
    console.error('Error loading receipts:', error);
    showToast('Failed to load receipts', 'error');
  }
}

async function applyFilters() {
  await loadReceipts();
}

async function clearFilters() {
  filters.value = {
    search: '',
    status: [],
    date_range: '',
    from_date: '',
    to_date: '',
  };
  await loadReceipts();
}

async function goToPage(page: number) {
  if (page < 1 || page > (pagination.value.last_page || 1)) return;
  await receiptStore.fetchReceipts({ ...filters.value, page, per_page: perPage.value });
}

async function refresh() {
  await loadReceipts();
  showToast('Data refreshed!', 'success');
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadReceipts();
}

// ============================================================
// TOGGLE ALL
// ============================================================
function toggleAll(checked: boolean) {
  if (!displayReceipts.value) return;
  selectedIds.value = checked ? displayReceipts.value.map((p: any) => p.id) : [];
}




// ============================================================
// EDIT MODAL (NEW)
// ============================================================
const editingSaleId = ref<number | null>(null);

function openEditModal(receipt: any) {
  if (receipt.deleted_at) {
    showToast('Cannot edit a deleted receipt', 'warning');
    return;
  }
  editingSaleId.value = receipt.id;
}

function closeEditModal() {
  editingSaleId.value = null;
}

function handleSaleSaved() {
  editingSaleId.value = null;
  loadReceipts();
}

// ============================================================
// PAY MODAL
// ============================================================
function openPayModal() {
  if (selectedIds.value.length === 0) {
    showToast('Please select receipts to pay', 'warning');
    return;
  }
  
  const selectedReceipts = displayReceipts.value.filter((p: any) => 
    selectedIds.value.includes(p.id) && !p.deleted_at
  );
  
  const allPaid = selectedReceipts.every((p: any) => {
    const paid = Number(p.paid || 0);
    const total = Number(p.total || 0);
    return paid >= total;
  });
  
  if (allPaid) {
    showToast('Selected receipts are already fully paid', 'warning');
    return;
  }
  
  selectedReceiptsForPayment.value = selectedReceipts;
  showPayModal.value = true;
}

function openPartialPayModal() {
  if (selectedIds.value.length === 0) {
    showToast('Please select receipts for partial payment', 'warning');
    return;
  }
  
  const selectedReceipts = displayReceipts.value.filter((p: any) => 
    selectedIds.value.includes(p.id) && !p.deleted_at
  );
  
  const allPaid = selectedReceipts.every((p: any) => {
    const paid = Number(p.paid || 0);
    const total = Number(p.total || 0);
    return paid >= total;
  });
  
  if (allPaid) {
    showToast('Selected receipts are already fully paid', 'warning');
    return;
  }
  
  selectedReceiptsForPayment.value = selectedReceipts;
  showPartialPayModal.value = true;
}

async function executePay(data: { 
  itemIds: number[]; 
  paymentMethod: string; 
  paymentDate?: string;
  payment_date?: string;
  notes: string; 
}) {
  paymentLoading.value = true;
  try {
    const selectedDate = data.payment_date || data.paymentDate;

    await receiptStore.payReceipts({
      receiptIds: data.itemIds,
      paymentMethod: data.paymentMethod,
      payment_date: selectedDate, // ✅ Fixed: Passed to store
      paymentDate: selectedDate,  // ✅ Fixed: Passed to store
      notes: data.notes,
    });
    showToast('Payment recorded successfully!', 'success');
    selectedIds.value = [];
    await loadReceipts();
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
  paymentDate?: string;
  payment_date?: string;
  notes: string;
}) {
  paymentLoading.value = true;
  try {
    if (!data.itemPayments || data.itemPayments.length === 0) {
      showToast('No payment amounts specified', 'warning');
      paymentLoading.value = false;
      return;
    }
    
    const receiptPayments = data.itemPayments.map(p => ({
      receiptId: p.itemId,
      amount: p.amount,
    }));

    const selectedDate = data.payment_date || data.paymentDate;
    
    await receiptStore.partialPayReceipts({
      receiptPayments,
      paymentMethod: data.paymentMethod,
      payment_date: selectedDate, // ✅ Fixed: Passed to store
      paymentDate: selectedDate,  // ✅ Fixed: Passed to store
      notes: data.notes,
    });
    showToast('Partial payments recorded successfully!', 'success');
    selectedIds.value = [];
    await loadReceipts();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to record payment';
    showToast(message, 'error');
  } finally {
    paymentLoading.value = false;
    showPartialPayModal.value = false;
  }
}

// ============================================================
// PRINT RECEIPT - FIXED
// ============================================================
function openPrintReceipt() {
  if (selectedIds.value.length === 0) {
    showToast('Please select a receipt to print', 'warning');
    return;
  }
  
  if (selectedIds.value.length > 1) {
    showToast('Please select only one receipt to print', 'warning');
    return;
  }
  
  // ✅ Get the selected receipt from the receipts list
  const receipt = displayReceipts.value.find((r: any) => r.id === selectedIds.value[0]);
  if (!receipt) {
    showToast('Receipt not found', 'error');
    return;
  }
  
  if (receipt.deleted_at) {
    showToast('Cannot print a deleted receipt', 'warning');
    return;
  }
  
  // ✅ Format as sale data for the modal
  selectedReceipt.value = {
    invoice_number: receipt.invoice_number || `REC-${receipt.id}`,
    customer: receipt.customer || { name: 'Walk-in Customer' },
    items: receipt.items || receipt.receipt_items || [],
    subtotal: receipt.subtotal || receipt.total || 0,
    grand_total: receipt.total || receipt.grand_total || 0,
    amount_paid: receipt.paid || receipt.amount_paid || 0,
    balance: receipt.balance || (receipt.total - receipt.paid) || 0,
    payment_method: receipt.payment_method || 'Cash',
    created_at: receipt.sale_date || receipt.created_at,
    notes: receipt.notes || '',
    discount_value: receipt.discount_value || 0,
    discount_type: receipt.discount_type || 'fixed',
    expense_total: receipt.expense_total || 0,
    sale_items: receipt.items || receipt.receipt_items || [],
  };
  
  showPrintModal.value = true;
}
// ============================================================
// REVERT PAYMENT - FIXED
// ============================================================
function openRevertModal() {
  if (selectedIds.value.length === 0) {
    showToast('Please select a receipt to revert payment', 'warning');
    return;
  }
  
  if (selectedIds.value.length > 1) {
    showToast('Please select only one receipt to revert payment', 'warning');
    return;
  }
  
  const receipt = displayReceipts.value.find((p: any) => p.id === selectedIds.value[0]);
  if (!receipt) {
    showToast('Receipt not found', 'error');
    return;
  }
  
  if (receipt.deleted_at) {
    showToast('Cannot revert payment for deleted receipt', 'warning');
    return;
  }
  
  const paidAmount = Number(receipt.paid || 0);
  if (paidAmount <= 0) {
    showToast('No payment to revert for this receipt', 'warning');
    return;
  }
  
  // ✅ Store receipt data for revert
  revertTarget.value = receipt;
  revertMessage.value = `Are you sure you want to revert the payment of Rs ${formatPrice(paidAmount)} for receipt #${receipt.invoice_number}? This action cannot be undone.`;
  showRevertModal.value = true;
}

async function executeRevert() {
  if (!revertTarget.value) return;
  
  try {
    // ✅ Get shop ID from shop store
    let shopId = shopStore.currentShopId;
    
    if (!shopId) {
      shopId = localStorage.getItem('shop_id');
    }
    
    if (!shopId) {
      showToast('No shop selected. Please select a shop first.', 'error');
      showRevertModal.value = false;
      revertTarget.value = null;
      return;
    }
    
    // ✅ Get auth token from localStorage
    const token = localStorage.getItem('token') || localStorage.getItem('auth_token');
    
    if (!token) {
      showToast('Please login again', 'error');
      return;
    }
    
    const response = await fetch(`/api/customer-receipts/${revertTarget.value.id}/revert`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Shop-Id': shopId.toString(),
        'Accept': 'application/json',
        'Authorization': `Bearer ${token}`, // ✅ Add authentication token
      },
    });
    
    const data = await response.json();
    
    if (data.success) {
      showToast(data.message || 'Payment reverted successfully!', 'success');
      selectedIds.value = [];
      await loadReceipts();
    } else {
      showToast(data.message || 'Failed to revert payment', 'error');
    }
  } catch (error: any) {
    console.error('Revert error:', error);
    showToast(error.message || 'Failed to revert payment', 'error');
  } finally {
    showRevertModal.value = false;
    revertTarget.value = null;
  }
}
// ============================================================
// RESTORE
// ============================================================
async function restoreReceipt(receipt: any) {
  try {
    await receiptStore.restoreReceipt(receipt.id);
    showToast('Receipt restored successfully!', 'success');
    await loadReceipts();
  } catch (error: any) {
    showToast(error.message || 'Failed to restore receipt', 'error');
  }
}

// ============================================================
// INLINE EDITING
// ============================================================
function startInlineEdit(id: number, field: string) {
  if (!displayReceipts.value) return;
  const receipt = displayReceipts.value.find((p: any) => p.id === id);
  if (receipt && !receipt.deleted_at) {
    editForm.value = {
      invoice_number: receipt.invoice_number || '',
      customer_name: receipt.customer?.name || '',
    };
    receiptStore.startInlineEdit(id, field);
  }
}

async function saveInlineEdit(id: number, field: string) {
  let value: any = editForm.value[field as keyof typeof editForm.value];

  if (field === 'invoice_number' && !value) {
    showToast('Invoice number is required', 'warning');
    return;
  }

  try {
    const updateData: any = {};
    if (field === 'invoice_number') {
      updateData.invoice_number = value;
    } else if (field === 'customer_name') {
      showToast('Use the customer module to change customer name', 'info');
      receiptStore.cancelInlineEdit();
      return;
    }
    showToast('Edit receipt details from the sale module', 'info');
  } catch (error: any) {
    showToast(error.message || 'Failed to update', 'error');
  }
  receiptStore.cancelInlineEdit();
}

// ============================================================
// SINGLE DELETE
// ============================================================
function confirmDelete(receipt: any) {
  if (receipt.deleted_at) {
    showToast('Receipt is already deleted', 'warning');
    return;
  }
  deleteTarget.value = receipt;
  deleteMessage.value = `Are you sure you want to delete receipt #${receipt.invoice_number}?`;
  showDeleteModal.value = true;
}

function cancelDelete() {
  deleteTarget.value = null;
}

async function executeDelete() {
  if (!deleteTarget.value) return;
  try {
    await receiptStore.deleteReceipt(deleteTarget.value.id);
    showToast('Receipt deleted!', 'success');
    await loadReceipts();
  } catch (error: any) {
    const message = error.response?.data?.message || error.message || 'Failed to delete';
    showToast(message, 'error');
  } finally {
    showDeleteModal.value = false;
    deleteTarget.value = null;
  }
}

// ============================================================
// BULK DELETE
// ============================================================
function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select receipts to delete', 'warning');
    return;
  }
  bulkDeleteMessage.value = `Are you sure you want to delete ${selectedIds.value.length} selected receipt(s)?`;
  showBulkDeleteModal.value = true;
}

async function confirmBulkDelete() {
  try {
    await receiptStore.bulkDeleteReceipts(selectedIds.value);
    showToast(`${selectedIds.value.length} receipts deleted successfully!`, 'success');
    selectedIds.value = [];
    await loadReceipts();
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

// ✅ Watch for shop changes
watch(() => shopStore.currentShopId, () => {
  loadReceipts();
});

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
  loadReceipts();
});

onActivated(() => {
  if (!loading.value) loadReceipts();
});
</script>

<style scoped>
.receipts-page {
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


.action-btn.edit {
  color: #059669;
}
.action-btn.edit:hover {
  background: #d1fae5;
}

.action-btn.delete {
  color: #dc2626;
}
.action-btn.delete:hover {
  background: #fee2e2;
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

.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0, 0, 0, 0.35);
  z-index: 99999;
  display: flex;
  justify-content: center;
  align-items: center;
}

.modal-content.modal-md {
  background: #ffffff;
  border-radius: 8px;
  padding: 20px 24px;
  max-width: 720px;
  width: 95%;
  max-height: 90vh;
  overflow-y: auto;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-bottom: 12px;
  border-bottom: 2px solid #e5e7eb;
  margin-bottom: 16px;
}

.modal-header h4 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #1f2937;
}

.modal-close {
  background: none;
  border: none;
  border-radius: 4px;
  width: 28px;
  height: 28px;
  font-size: 18px;
  cursor: pointer;
  color: #6b7280;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.modal-close:hover {
  background: #f3f4f6;
  color: #1f2937;
}

.view-body {
  margin-bottom: 12px;
}

.view-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 6px 16px;
  padding: 12px 14px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  margin-bottom: 16px;
}

.view-field {
  display: flex;
  flex-direction: column;
}

.view-field label {
  font-size: 9px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.view-field .field-value {
  font-size: 13px;
  font-weight: 500;
  color: #1f2937;
  margin-top: 1px;
}

.section-title {
  margin: 14px 0 6px 0;
}

.section-title h5 {
  margin: 0;
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
}

.bordered-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 12px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  overflow: hidden;
}

.bordered-table thead {
  background: #f9fafb;
}

.bordered-table th {
  padding: 6px 10px;
  font-weight: 600;
  color: #4b5563;
  border-bottom: 1px solid #d1d5db;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.3px;
}

.bordered-table td {
  padding: 5px 10px;
  border-bottom: 1px solid #e5e7eb;
}

.bordered-table tbody tr:last-child td {
  border-bottom: none;
}

.bordered-table tfoot td {
  padding: 5px 10px;
  border-top: 1px solid #d1d5db;
  background: #f9fafb;
}

.bordered-table .total-row td {
  font-weight: 700;
  border-top: 2px solid #4b5563;
}

.text-left { text-align: left; }
.text-center { text-align: center; }
.text-right { text-align: right; }
.text-muted { color: #9ca3af; }

.payment-grid {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 8px 16px;
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  margin: 14px 0;
}

.payment-field {
  display: flex;
  flex-direction: column;
}

.payment-field label {
  font-size: 9px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.payment-field .field-value {
  font-size: 14px;
  font-weight: 600;
  color: #1f2937;
  margin-top: 1px;
}

.notes-section {
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
}

.notes-section h5 {
  margin: 0 0 2px 0;
  font-size: 11px;
  font-weight: 600;
  color: #6b7280;
}

.notes-section p {
  margin: 0;
  font-size: 13px;
  color: #1f2937;
}

.modal-actions {
  display: flex;
  justify-content: flex-end;
  padding-top: 12px;
  border-top: 1px solid #e5e7eb;
  margin-top: 12px;
}

.btn-close {
  padding: 6px 20px;
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  cursor: pointer;
  font-size: 13px;
  color: #4b5563;
  transition: all 0.2s;
}

.btn-close:hover {
  background: #e5e7eb;
}

@media (max-width: 768px) {
  .modal-content.modal-md {
    padding: 14px 16px;
    width: 98%;
  }

  .view-grid {
    grid-template-columns: 1fr 1fr;
    gap: 4px 12px;
    padding: 10px 12px;
  }

  .payment-grid {
    grid-template-columns: 1fr;
  }

  .bordered-table {
    font-size: 11px;
  }

  .bordered-table th,
  .bordered-table td {
    padding: 4px 6px;
  }
}
</style>