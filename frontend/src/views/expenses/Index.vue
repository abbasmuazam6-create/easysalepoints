<template>
  <div class="expenses-page">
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
    />

    <!-- Filters -->
    <div class="filters-wrapper">
      <FilterBar
        :filters="filters"
        :filter-fields="filterFields"
        search-placeholder="Search expenses..."
        @filter-change="applyFilters"
        @clear="clearFilters"
      />
      <div class="deleted-toggle">
        <label>
          <input type="checkbox" v-model="showDeleted" @change="loadExpenses" />
          🗑️ Show Deleted Expenses
        </label>
        <span v-if="deletedCount > 0" class="deleted-count">({{ deletedCount }} deleted)</span>
      </div>
    </div>

    <!-- Data Table -->
    <DataTable
      :key="expenses.length"
      :data="displayExpenses"
      :columns="columns"
      :selectable="!showDeleted"
      :selected-ids="selectedIds"
      @update:selected-ids="selectedIds = $event"
      :loading="loading"
      :show-total="false"
      empty-message="No expenses found"
      class="data-table-wrapper no-action-column"
    >
      <!-- Category -->
      <template #col-category="{ item }">
        <div class="category-info">
          <span 
            class="category-name editable" 
            @dblclick="!item.deleted_at && openEditModal(item)"
          >
            {{ item.category || '-' }}
          </span>
          <div class="added-by">
            <font-awesome-icon icon="fa-solid fa-user" class="text-[10px]" />
            {{ item.user?.name || 'Unknown' }}
          </div>
        </div>
      </template>

      <!-- Description -->
      <template #col-description="{ item }">
        <span 
          class="editable" 
          @dblclick="!item.deleted_at && openEditModal(item)"
        >
          {{ item.description || '-' }}
        </span>
      </template>

      <!-- Amount -->
      <template #col-amount="{ item }">
        <span 
          class="amount editable" 
          :class="{ 'has-amount': (item.amount || 0) > 0 }"
          @dblclick="!item.deleted_at && openEditModal(item)"
        >
          {{ formatPrice(item.amount || 0) }}
        </span>
      </template>

      <!-- Date -->
      <template #col-date="{ item }">
        <span 
          class="editable" 
          @dblclick="!item.deleted_at && openEditModal(item)"
        >
          {{ formatDate(item.expense_date || item.created_at) }}
        </span>
      </template>

      <!-- Payment Method -->
      <template #col-payment="{ item }">
        <span 
          class="editable" 
          @dblclick="!item.deleted_at && openEditModal(item)"
        >
          {{ item.payment_method || '-' }}
        </span>
      </template>

      <!-- Actions for Deleted -->
      <template #col-actions="{ item }">
        <div v-if="item.deleted_at" class="restore-wrapper">
          <button class="action-btn restore" @click="restoreExpense(item)">
            ↩️ Restore
          </button>
        </div>
      </template>
    </DataTable>

    <!-- Sticky Total Row -->
    <StickyTotalRow
      :columns="columns"
      :totals="totalData"
      :row-count="displayExpenses.length"
      :total-items="pagination.total || 0"
      :formatters="totalFormatters"
      :per-page="perPage"
      :current-page="pagination.current_page || 1"
      :total-pages="pagination.last_page || 1"
      @update:perPage="updatePerPage"
      @pageChange="goToPage"
    />

    <AddExpenseModal
      v-if="showAddModal"
      :show="showAddModal"
      @close="closeAddModal"
      @save="saveAddExpense"
    />

    <EditExpenseModal
      v-if="showEditModal"
      :show="showEditModal"
      :expense="editExpense"
      @close="closeEditModal"
      @save="saveEditExpense"
    />

    <ConfirmModal
      v-model="showBulkDeleteModal"
      title="Delete Selected Expenses"
      :message="bulkDeleteMessage"
      confirm-text="Delete All"
      cancel-text="Cancel"
      variant="danger"
      icon="🗑️"
      @confirm="confirmBulkDelete"
      @cancel="showBulkDeleteModal = false"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, onActivated, computed, watch } from 'vue';
import { useExpenseStore } from '@/stores/expense';
import { useToastStore } from '@/stores/toast';
import { useShopStore } from '@/stores/shop';
import ActionBar from '@/components/common/ActionBar.vue';
import FilterBar from '@/components/common/FilterBar.vue';
import DataTable from '@/components/common/DataTable.vue';
import ConfirmModal from '@/components/common/ConfirmModal.vue';
import StickyTotalRow from '@/components/common/StickyTotalRow.vue';
import AddExpenseModal from '@/views/expenses/components/AddExpenseModal.vue';
import EditExpenseModal from '@/views/expenses/components/EditExpenseModal.vue';
import dayjs from 'dayjs';

const expenseStore = useExpenseStore();
const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const expenses = computed(() => expenseStore.expenses || []);
const pagination = computed(() => expenseStore.pagination);
const loading = computed(() => expenseStore.loading);

const showDeleted = ref(false);
const perPage = ref(20);

const displayExpenses = computed(() => {
  if (showDeleted.value) {
    return expenses.value.filter(e => e.deleted_at);
  }
  return expenses.value.filter(e => !e.deleted_at);
});

const deletedCount = computed(() => expenses.value.filter(e => e.deleted_at).length);

const filters = ref({
  search: '',
  date_range: '',
  from_date: '',
  to_date: '',
});

const selectedIds = ref<number[]>([]);

const showAddModal = ref(false);
const showEditModal = ref(false);
const editExpense = ref<any>(null);
const showBulkDeleteModal = ref(false);
const bulkDeleteMessage = ref('');
const bulkDeleteCount = ref(0);
const savingAdd = ref(false);

const columns = computed(() => {
  const baseColumns = [
    { key: 'category', label: 'Category', width: '18%' },
    { key: 'description', label: 'Description', width: '22%' },
    { key: 'amount', label: 'Amount', width: '15%', align: 'right' },
    { key: 'date', label: 'Date', width: '15%', align: 'center' },
    { key: 'payment', label: 'Payment Method', width: '15%' },
  ];

  if (showDeleted.value) {
    baseColumns.push({ key: 'actions', label: 'Actions', width: '10%', align: 'center' });
  }

  return baseColumns;
});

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
    }
  ];
});

const filterFields = computed(() => {
  return [
    {
      key: 'date_range',
      label: 'Date Range',
      type: 'date_range',
      options: [
        { value: '', label: 'All Dates' },
        { value: 'today', label: 'Today' },
        { value: '3days', label: 'Last 3 Days' },
        { value: 'week', label: 'Last Week' },
        { value: 'month', label: 'Last Month' },
        { value: 'custom', label: 'Custom Range' },
      ],
    },
  ];
});

const totalData = computed(() => ({
  amount: totalAmount.value,
}));

const totalFormatters = {
  amount: (value: number) => 'Rs ' + Math.round(value).toLocaleString(),
};

const allSelected = computed(() => {
  if (!displayExpenses.value || displayExpenses.value.length === 0) return false;
  return selectedIds.value.length === displayExpenses.value.length;
});

const totalAmount = computed(() => {
  if (!displayExpenses.value || displayExpenses.value.length === 0) return 0;
  return Math.round(displayExpenses.value.reduce((sum: number, e: any) => sum + Number(e.amount || 0), 0));
});

function formatPrice(price: any) {
  const num = Number(price);
  if (isNaN(num) || num === 0) return '0';
  return Math.round(num).toLocaleString();
}

function formatDate(date: string) {
  if (!date) return '-';
  return dayjs(date).format('DD MMM YYYY');
}

function toggleAll(checked: boolean) {
  if (!displayExpenses.value) return;
  selectedIds.value = checked ? displayExpenses.value.map((e: any) => e.id) : [];
}

async function loadExpenses() {
  try {
    const params: any = {};
    if (filters.value.search) params.search = filters.value.search;
    if (filters.value.date_range) params.date_range = filters.value.date_range;
    if (filters.value.from_date) params.from_date = filters.value.from_date;
    if (filters.value.to_date) params.to_date = filters.value.to_date;
    params.per_page = perPage.value;

    if (showDeleted.value) {
      await expenseStore.fetchExpensesWithDeleted(params);
    } else {
      await expenseStore.fetchExpenses(params);
    }
  } catch (error) {
    console.error('Error loading expenses:', error);
    showToast('Failed to load expenses', 'error');
  }
}

async function applyFilters() {
  await loadExpenses();
}

async function clearFilters() {
  filters.value = { search: '', date_range: '', from_date: '', to_date: '' };
  await loadExpenses();
}

async function goToPage(page: number) {
  if (page < 1 || page > (pagination.value.last_page || 1)) return;
  await expenseStore.fetchExpenses({ ...filters.value, page, per_page: perPage.value });
}

async function refresh() {
  await loadExpenses();
  showToast('Data refreshed!', 'success');
}

function updatePerPage(newPerPage: number) {
  perPage.value = newPerPage;
  loadExpenses();
}

function openAddModal() {
  showAddModal.value = true;
}

function closeAddModal() {
  showAddModal.value = false;
}

async function saveAddExpense(expensesData: any) {
  if (savingAdd.value) return;   // ✅ block concurrent calls
  savingAdd.value = true;
  try {
    if (Array.isArray(expensesData)) {
      const payloads = expensesData.map(data => ({
        ...data,
        shop_id: data.shop_id || shopStore.currentShopId,
      }));
      await expenseStore.createMultipleExpenses(payloads);
      showToast(`${payloads.length} expenses added successfully!`, 'success');
    } else {
      const payload = {
        ...expensesData,
        shop_id: expensesData.shop_id || shopStore.currentShopId,
      };
      await expenseStore.createExpense(payload);
      showToast('Expense added successfully!', 'success');
    }
    closeAddModal();
    await loadExpenses();
  } catch (error: any) {
    showToast(error.message || 'Failed to add expense(s)', 'error');
  } finally {
    savingAdd.value = false;
  }
}
function openEditModal(expense: any) {
  if (expense.deleted_at) return;
  editExpense.value = { ...expense };
  showEditModal.value = true;
}

function closeEditModal() {
  showEditModal.value = false;
  editExpense.value = null;
}

async function saveEditExpense(data: any) {
  try {
    await expenseStore.updateExpense(editExpense.value.id, data);
    showToast('Expense updated successfully!', 'success');
    closeEditModal();
    await loadExpenses();
  } catch (error: any) {
    showToast(error.message || 'Failed to update expense', 'error');
  }
}

function bulkDelete() {
  if (selectedIds.value.length === 0) {
    showToast('Please select expenses to delete', 'warning');
    return;
  }
  
  const hasDeleted = selectedIds.value.some(id => {
    const expense = displayExpenses.value.find((e: any) => e.id === id);
    return expense?.deleted_at;
  });
  
  if (hasDeleted) {
    showToast('Cannot delete already deleted expenses', 'warning');
    return;
  }
  
  bulkDeleteCount.value = selectedIds.value.length;
  bulkDeleteMessage.value = `Are you sure you want to delete ${bulkDeleteCount.value} selected expense(s)? This action can be undone.`;
  showBulkDeleteModal.value = true;
}

async function confirmBulkDelete() {
  try {
    let deletedCount = 0;
    const idsToDelete = [...selectedIds.value];
    for (const id of idsToDelete) {
      await expenseStore.deleteExpense(id);
      deletedCount++;
    }
    showToast(`${deletedCount} expenses deleted successfully!`, 'success');
    selectedIds.value = [];
    await loadExpenses();
  } catch (error: any) {
    showToast(error.message || 'Failed to delete some expenses', 'error');
  } finally {
    showBulkDeleteModal.value = false;
  }
}

async function restoreExpense(expense: any) {
  try {
    await expenseStore.restoreExpense(expense.id);
    showToast('Expense restored successfully!', 'success');
    await loadExpenses();
  } catch (error: any) {
    showToast(error.message || 'Failed to restore expense', 'error');
  }
}

watch(() => shopStore.currentShopType, () => loadExpenses());

onMounted(async () => {
  await loadExpenses();
});

onActivated(() => {
  if (!loading.value) loadExpenses();
});
</script>

<style scoped>
.expenses-page {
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

.category-info {
  display: flex;
  flex-direction: column;
  gap: 1px;
}

.category-name {
  font-weight: 500;
  color: #0f172a;
  padding: 2px 4px;
  border-radius: 3px;
}

.category-name:hover {
  background: #e2e8f0;
}

.added-by {
  font-size: 10px;
  color: #94a3b8;
  display: flex;
  align-items: center;
  gap: 3px;
  padding: 0 4px;
}

.editable {
  cursor: pointer;
  padding: 2px 4px;
  border-radius: 3px;
  display: inline-block;
  transition: background 0.15s;
}

.editable:hover {
  background: #e2e8f0;
}

.amount {
  font-weight: 600;
  color: #4b5563;
}

.amount.has-amount {
  color: #dc2626;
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