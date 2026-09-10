<template>
  <div class="expense-list">
    <!-- Header -->
    <div class="expense-header">
      <h5> Expenses</h5>
      <button type="button" class="btn-add-expense" @click="addExpense">
        + Add Expense
      </button>
    </div>

    <!-- Apply to Cost Checkbox -->
    <div class="apply-expense-toggle">
      <label class="toggle-label">
        <input
          type="checkbox"
          :checked="applyToCost"
          @change="handleApplyToggle"
        />
        <span class="toggle-text">Apply expenses to product cost</span>
        <span class="toggle-hint">
          {{ applyToCost ? 'Expenses will be allocated to product costs' : 'Expenses will be added to bill only' }}
        </span>
      </label>
    </div>

    <!-- Empty State -->
    <div v-if="localExpenses.length === 0" class="empty-expenses">
      <span>No expenses added</span>
      <p class="empty-hint">Click "Add Expense" to add delivery, admin fees, etc.</p>
    </div>

    <!-- Expense Items -->
    <div v-else class="expense-items">
      <div
        v-for="(expense, index) in localExpenses"
        :key="index"
        class="expense-row"
      >
        <input
          v-model="expense.category"
          type="text"
          class="expense-category"
          placeholder="e.g. Delivery, Admin Fee"
          @input="emitChange"
        />
        <input
          v-model.number="expense.amount"
          type="number"
          class="expense-amount"
          placeholder="Amount"
          min="0"
          step="0.01"
          @input="emitChange"
        />
        <button
          type="button"
          class="btn-remove-expense"
          @click="removeExpense(index)"
          title="Remove expense"
        >
          ✕
        </button>
      </div>
    </div>

    <!-- Total Expenses -->
    <div v-if="localExpenses.length > 0" class="expense-total">
      <span class="expense-total-label">Total Expenses:</span>
      <span class="expense-total-amount">Rs {{ totalExpense.toLocaleString() }}</span>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, computed } from 'vue';

// ============================================================
// TYPES
// ============================================================
interface Expense {
  category: string;
  amount: number;
}

// ============================================================
// PROPS
// ============================================================
const props = defineProps<{
  modelValue: Expense[];
  applyToCost?: boolean;
}>();

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'update:modelValue', value: Expense[]): void;
  (e: 'change', expenses: Expense[], total: number): void;
  (e: 'update:apply-to-cost', value: boolean): void;
}>();

// ============================================================
// STATE
// ============================================================
const localExpenses = ref<Expense[]>([]);
const applyToCost = ref(props.applyToCost ?? false);

// ============================================================
// COMPUTED
// ============================================================
const totalExpense = computed(() => {
  return localExpenses.value.reduce((sum, e) => sum + (e.amount || 0), 0);
});

// ============================================================
// METHODS
// ============================================================
function addExpense() {
  localExpenses.value.push({ category: '', amount: 0 });
  emitChange();
}

function removeExpense(index: number) {
  localExpenses.value.splice(index, 1);
  emitChange();
}

function handleApplyToggle(event: Event) {
  const target = event.target as HTMLInputElement;
  applyToCost.value = target.checked;
  emit('update:apply-to-cost', applyToCost.value);
  emitChange();
}

function emitChange() {
  emit('update:modelValue', localExpenses.value);
  emit('change', localExpenses.value, totalExpense.value);
}

// ============================================================
// WATCHERS
// ============================================================
watch(
  () => props.modelValue,
  (newVal) => {
    if (newVal && Array.isArray(newVal)) {
      localExpenses.value = JSON.parse(JSON.stringify(newVal));
    } else {
      localExpenses.value = [];
    }
  },
  { immediate: true, deep: true }
);

watch(
  () => props.applyToCost,
  (newVal) => {
    if (newVal !== undefined && newVal !== applyToCost.value) {
      applyToCost.value = newVal;
    }
  }
);
</script>

<style scoped>
.expense-list {
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  padding: 12px;
  background: #f9fafb;
}

.expense-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
}

.expense-header h5 {
  font-size: 13px;
  font-weight: 600;
  color: #1f2937;
  margin: 0;
}

.btn-add-expense {
  padding: 2px 12px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 4px;
  font-size: 12px;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-add-expense:hover {
  background: #047857;
}

.apply-expense-toggle {
  background: #f0fdf4;
  border: 1px solid #d1fae5;
  border-radius: 6px;
  padding: 6px 12px;
  margin-bottom: 10px;
}

.toggle-label {
  display: flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
  flex-wrap: wrap;
}

.toggle-label input[type="checkbox"] {
  width: 16px;
  height: 16px;
  accent-color: #059669;
  cursor: pointer;
  flex-shrink: 0;
}

.toggle-text {
  font-size: 12px;
  font-weight: 500;
  color: #1f2937;
}

.toggle-hint {
  font-size: 11px;
  color: #6b7280;
  margin-left: 4px;
}

.empty-expenses {
  text-align: center;
  padding: 12px;
  color: #9ca3af;
  font-size: 13px;
}

.empty-hint {
  font-size: 11px;
  margin-top: 4px;
  color: #d1d5db;
}

.expense-items {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.expense-row {
  display: flex;
  gap: 6px;
  align-items: center;
}

.expense-category {
  flex: 1;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  min-width: 60px;
  transition: all 0.2s;
}

.expense-amount {
  width: 100px;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  text-align: right;
  transition: all 0.2s;
}

.expense-category:focus,
.expense-amount:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.btn-remove-expense {
  padding: 2px 6px;
  background: #fee2e2;
  border: none;
  border-radius: 4px;
  color: #dc2626;
  cursor: pointer;
  font-size: 12px;
  transition: all 0.2s;
  flex-shrink: 0;
}

.btn-remove-expense:hover {
  background: #fecaca;
}

.expense-total {
  display: flex;
  justify-content: space-between;
  padding-top: 8px;
  margin-top: 8px;
  border-top: 1px solid #e5e7eb;
  font-size: 13px;
}

.expense-total-label {
  font-weight: 500;
  color: #4b5563;
}

.expense-total-amount {
  font-weight: 700;
  color: #059669;
}

@media (max-width: 600px) {
  .expense-row {
    flex-wrap: wrap;
  }

  .expense-category {
    flex: 1 1 100%;
  }

  .expense-amount {
    flex: 1;
    width: auto;
  }

  .toggle-label {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>