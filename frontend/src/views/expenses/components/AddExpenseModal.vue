<template>
  <AppModal
    :model-value="show"
    title="Add Expenses"
    size="xl"
    @close="close"
    @update:model-value="close"
  >
    <template #body>
      <form @submit.prevent="handleSubmit" class="add-expense-form">
        <!-- Date -->
        <div class="date-row">
          <label class="form-label-sm">Date *</label>
          <input
            v-model="expenseDate"
            type="date"
            class="form-control-sm"
            required
          />
        </div>

        <!-- Expenses List -->
        <div class="expenses-list">
          <div 
            v-for="(expense, index) in expenses"
            :key="index"
            class="expense-item"
          >
            <div class="expense-row">
              <!-- Category -->
              <div class="field-category">
                <select
                  v-model="expense.category"
                  class="form-control-sm"
                >
                  <option value="">Category</option>
                  <option v-for="cat in categories" :key="cat.id" :value="cat.name">
                    {{ cat.name }}
                  </option>
                </select>
              </div>

              <!-- Description -->
              <div class="field-description">
                <input
                  v-model="expense.description"
                  type="text"
                  class="form-control-sm"
                  placeholder="Description"
                />
              </div>

              <!-- Amount -->
              <div class="field-amount">
                <input
                  v-model.number="expense.amount"
                  type="number"
                  step="0.01"
                  min="0"
                  class="form-control-sm text-right"
                  placeholder="0.00"
                />
              </div>

              <!-- Payment Method -->
              <div class="field-payment">
                <select
                  v-model="expense.payment_method"
                  class="form-control-sm"
                >
                  <option value="">Payment</option>
                  <option value="cash">Cash</option>
                  <option value="drawer_cash">Drawer cash (from till)</option>
                  <option value="card">Card</option>
                  <option value="bank_transfer">Bank Transfer</option>
                  <option value="mobile">Mobile</option>
                  <option value="cheque">Cheque</option>
                </select>
              </div>

              <!-- Remove -->
              <div class="field-remove">
                <button
                  v-if="expenses.length > 1"
                  type="button"
                  @click="removeExpense(index)"
                  class="remove-btn"
                  title="Remove expense"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Add More -->
        <button
          type="button"
          @click="addExpense"
          class="add-more-btn"
        >
          + Add Another Expense
        </button>

        <!-- Error -->
        <div v-if="error" class="error-msg">
          {{ error }}
        </div>

        <!-- Footer Summary -->
        <div class="summary-row">
          <div class="total-label">Total:</div>
          <div class="total-value">Rs {{ formatTotal }}</div>
        </div>

        <!-- Actions -->
        <div class="actions-row">
          <button type="button" class="btn-cancel" @click="close">
            Cancel
          </button>
          <button type="submit" class="btn-submit" :disabled="loading">
            <span v-if="loading">Adding...</span>
            <span v-else>Add {{ expenses.length }} Expense{{ expenses.length > 1 ? 's' : '' }}</span>
          </button>
        </div>
      </form>
    </template>

    <!-- Quick Add Category Modal -->
    <AppModal
      v-model="showCategoryModal"
      title="Add Expense Category"
      size="sm"
      @close="closeCategoryModal"
    >
      <template #body>
        <form @submit.prevent="saveCategory" class="quick-category-form">
          <div>
            <label class="form-label-sm">Category Name *</label>
            <input
              v-model="newCategoryName"
              type="text"
              class="form-control-sm"
              placeholder="Enter category name"
              required
              autofocus
            />
          </div>
          <div v-if="categoryError" class="error-msg">{{ categoryError }}</div>
          <div class="actions-row">
            <button type="button" class="btn-cancel" @click="closeCategoryModal">Cancel</button>
            <button type="submit" class="btn-submit" :disabled="categoryLoading">
              {{ categoryLoading ? 'Adding...' : 'Add Category' }}
            </button>
          </div>
        </form>
      </template>
    </AppModal>
  </AppModal>
</template>

<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import AppModal from '@/components/common/AppModal.vue';
import api from '@/api';
import { useShopStore } from '@/stores/shop';
import { useToastStore } from '@/stores/toast';

const props = defineProps<{
  show: boolean;
}>();

const emit = defineEmits<{
  (e: 'close'): void;
  (e: 'save', data: any): void;
}>();

const shopStore = useShopStore();
const toastStore = useToastStore();
const { showToast } = toastStore;

const loading = ref(false);
const error = ref('');
const expenseDate = ref(new Date().toISOString().split('T')[0]);
const categories = ref<any[]>([]);

const showCategoryModal = ref(false);
const categoryLoading = ref(false);
const categoryError = ref('');
const newCategoryName = ref('');
const currentCategoryIndex = ref<number | null>(null);

interface ExpenseItem {
  category: string;
  description: string;
  amount: number | null;
  payment_method: string;
}

const expenses = ref<ExpenseItem[]>([
  {
    category: '',
    description: '',
    amount: null,
    payment_method: '',
  },
]);

async function loadCategories() {
  try {
    const shopType = shopStore.currentShopType || 'auto-parts';
    const response = await api.get('/expense-categories', {
      params: {
        shop_id: shopStore.currentShopId,
        shop_type: shopType,
        active_only: true,
      }
    });
    
    if (response.data.success) {
      categories.value = Array.isArray(response.data.data) 
        ? response.data.data 
        : (response.data.data?.data || []);
    } else {
      categories.value = [];
    }
  } catch (error) {
    console.error('Error loading expense categories:', error);
    categories.value = [];
  }
}

function openQuickAddCategory(index: number) {
  currentCategoryIndex.value = index;
  newCategoryName.value = '';
  categoryError.value = '';
  showCategoryModal.value = true;
}

function closeCategoryModal() {
  showCategoryModal.value = false;
  newCategoryName.value = '';
  categoryError.value = '';
  currentCategoryIndex.value = null;
}

async function saveCategory() {
  if (!newCategoryName.value.trim()) {
    categoryError.value = 'Category name is required';
    return;
  }

  categoryLoading.value = true;
  categoryError.value = '';

  try {
    const shopType = shopStore.currentShopType || 'auto-parts';
    const response = await api.post('/expense-categories', {
      name: newCategoryName.value.trim(),
      shop_id: shopStore.currentShopId,
      shop_type: shopType,
      is_active: true,
    });

    if (response.data.success) {
      const newCategory = response.data.data;
      categories.value.push(newCategory);
      
      if (currentCategoryIndex.value !== null) {
        expenses.value[currentCategoryIndex.value].category = newCategory.name;
      }
      
      showToast('Category added successfully!', 'success');
      closeCategoryModal();
    } else {
      categoryError.value = response.data.message || 'Failed to add category';
    }
  } catch (err: any) {
    categoryError.value = err.response?.data?.message || 'Failed to add category';
  } finally {
    categoryLoading.value = false;
  }
}

function addExpense() {
  expenses.value.push({
    category: '',
    description: '',
    amount: null,
    payment_method: '',
  });
}

function removeExpense(index: number) {
  expenses.value.splice(index, 1);
}

const formatTotal = computed(() => {
  const total = expenses.value.reduce((sum, exp) => sum + (exp.amount || 0), 0);
  return total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
});

function close() {
  error.value = '';
  resetForm();
  emit('close');
}

function resetForm() {
  expenses.value = [
    {
      category: '',
      description: '',
      amount: null,
      payment_method: '',
    },
  ];
  expenseDate.value = new Date().toISOString().split('T')[0];
}

async function handleSubmit() {
  if (loading.value) return;   // ✅ extra guard

  const hasError = expenses.value.some((exp, index) => {
    if (!exp.category.trim()) {
      error.value = `Expense ${index + 1}: Category is required`;
      return true;
    }
    if (!exp.amount || exp.amount <= 0) {
      error.value = `Expense ${index + 1}: Please enter a valid amount`;
      return true;
    }
    return false;
  });

  if (hasError) return;

  if (!expenseDate.value) {
    error.value = 'Expense date is required';
    return;
  }

  loading.value = true;
  error.value = '';

  const expensesData = expenses.value.map(exp => ({
    category: exp.category.trim(),
    description: exp.description.trim() || '',
    amount: exp.amount,
    expense_date: expenseDate.value,
    payment_method: exp.payment_method || 'cash',
    shop_id: shopStore.currentShopId,
  }));

  emit('save', expensesData);
  // ✅ NO finally — loading stays true until parent closes the modal
}

onMounted(() => {
  loadCategories();
});
</script>

<style scoped>
/* ============================================================
   ADD EXPENSE MODAL - PROFESSIONAL STYLES
   ============================================================ */

.add-expense-form {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

/* Date Row */
.date-row {
  display: flex;
  align-items: center;
  gap: 8px;
}

.date-row .form-label-sm {
  font-size: 10px;
  font-weight: 500;
  color: #4b5563;
  margin: 0;
  white-space: nowrap;
}

.date-row .form-control-sm {
  width: 140px;
}

/* Expenses List */
.expenses-list {
  max-height: 280px;
  overflow-y: auto;
  display: flex;
  flex-direction: column;
  gap: 4px;
  padding-right: 2px;
}

.expenses-list::-webkit-scrollbar {
  width: 3px;
}

.expenses-list::-webkit-scrollbar-thumb {
  background: #d1d5db;
  border-radius: 2px;
}

.expenses-list::-webkit-scrollbar-track {
  background: transparent;
}

/* Expense Item Row */
.expense-item {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  padding: 4px 6px;
  transition: all 0.15s ease;
}

.expense-item:hover {
  border-color: #a7f3d0;
  background: #f0fdf4;
}

.expense-row {
  display: flex;
  align-items: center;
  gap: 4px;
}

/* Field Sizes */
.field-category {
  flex: 3;
  display: flex;
  align-items: center;
  gap: 3px;
}

.field-category select {
  flex: 1;
}

.field-description {
  flex: 3;
}

.field-amount {
  flex: 1.5;
}

.field-payment {
  flex: 2;
}

.field-remove {
  flex: 0.3;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Form Controls - Smaller */
.form-label-sm {
  font-size: 10px;
  font-weight: 500;
  color: #4b5563;
  margin-bottom: 1px;
  display: block;
}

.form-control-sm {
  width: 100%;
  padding: 3px 6px;
  font-size: 11px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  background: #ffffff;
  outline: none;
  transition: all 0.2s;
  min-height: 26px;
}

.form-control-sm:focus {
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.form-control-sm::placeholder {
  color: #9ca3af;
  font-size: 10px;
}

.form-control-sm.text-right {
  text-align: right;
}

/* Remove Button */
.remove-btn {
  padding: 1px 5px;
  background: transparent;
  border: none;
  color: #9ca3af;
  cursor: pointer;
  border-radius: 3px;
  font-size: 11px;
  transition: all 0.2s;
}

.remove-btn:hover {
  color: #dc2626;
  background: #fee2e2;
}

/* Add More Button */
.add-more-btn {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  padding: 3px 8px;
  background: transparent;
  border: 1px dashed #d1d5db;
  border-radius: 3px;
  color: #6b7280;
  font-size: 10px;
  cursor: pointer;
  transition: all 0.2s;
  width: fit-content;
}

.add-more-btn:hover {
  border-color: #059669;
  color: #059669;
  background: #ecfdf5;
}

/* Error Message */
.error-msg {
  color: #dc2626;
  font-size: 10px;
  background: #fee2e2;
  padding: 4px 8px;
  border-radius: 3px;
}

/* Summary Row */
.summary-row {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 6px;
  padding-top: 4px;
  border-top: 1px solid #e5e7eb;
}

.total-label {
  font-size: 11px;
  font-weight: 500;
  color: #4b5563;
}

.total-value {
  font-size: 13px;
  font-weight: 700;
  color: #059669;
}

/* Actions Row */
.actions-row {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 4px;
  padding-top: 4px;
  border-top: 1px solid #e5e7eb;
}

.btn-cancel {
  padding: 3px 12px;
  font-size: 10px;
  font-weight: 500;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  background: #ffffff;
  color: #4b5563;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-cancel:hover {
  background: #f3f4f6;
}

.btn-submit {
  padding: 3px 14px;
  font-size: 10px;
  font-weight: 500;
  border: 1px solid #059669;
  border-radius: 3px;
  background: #059669;
  color: #ffffff;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-submit:hover {
  background: #047857;
  border-color: #047857;
}

.btn-submit:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Quick Category Modal */
.quick-category-form {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

/* Responsive */
@media (max-width: 768px) {
  .expense-row {
    flex-wrap: wrap;
  }
  
  .field-category {
    flex: 2 1 40%;
  }
  
  .field-description {
    flex: 2 1 40%;
  }
  
  .field-amount {
    flex: 1 1 20%;
  }
  
  .field-payment {
    flex: 2 1 40%;
  }
  
  .field-remove {
    flex: 0.3 1 auto;
  }
}
</style>