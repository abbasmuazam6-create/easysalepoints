<template>
  <div class="expense-list">
    <div class="expense-header">
      <span>💰 Expenses</span>
      <button class="btn-add-expense" @click="addExpense">+ Add</button>
    </div>

    <!-- ✅ Apply to Price Checkbox -->
    <div class="apply-toggle">
      <label>
        <input type="checkbox" v-model="applyToPrice" @change="onApplyToggle" />
        Apply expenses to sale price (divide across items)
      </label>
      <span class="expense-total">Total: Rs {{ formatPrice(totalExpense) }}</span>
    </div>

    <!-- Expense Items -->
    <div class="expense-items">
      <div v-for="(expense, index) in localExpenses" :key="index" class="expense-item">
        <input
          v-model="expense.description"
          class="expense-input description"
          placeholder="Description"
          @input="onChange"
        />
        <input
          v-model.number="expense.amount"
          type="number"
          class="expense-input amount"
          placeholder="0"
          min="0"
          step="0.01"
          @input="onChange"
        />
        <button class="btn-remove-expense" @click="removeExpense(index)">×</button>
      </div>
    </div>

    <div v-if="localExpenses.length === 0" class="empty-expenses">
      No expenses added
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch, computed } from 'vue';

const props = defineProps<{
  modelValue: any[];
  applyToPrice: boolean;
  cartItems?: any[];
}>();

const emit = defineEmits<{
  (e: 'update:modelValue', value: any[]): void;
  (e: 'update:apply-to-price', value: boolean): void;
  (e: 'change', value: any[]): void;
}>();

const localExpenses = ref<any[]>([]);

const totalExpense = computed(() => {
  return localExpenses.value.reduce((sum, e) => sum + (Number(e.amount) || 0), 0);
});

const applyToPrice = computed({
  get: () => props.applyToPrice,
  set: (val) => emit('update:apply-to-price', val),
});

function formatPrice(value: number): string {
  return Math.round(value || 0).toLocaleString();
}

function addExpense() {
  localExpenses.value.push({ description: '', amount: 0 });
  onChange();
}

function removeExpense(index: number) {
  localExpenses.value.splice(index, 1);
  onChange();
}

function onChange() {
  emit('update:modelValue', localExpenses.value);
  emit('change', localExpenses.value);
}

function onApplyToggle() {
  emit('update:apply-to-price', applyToPrice.value);
}

watch(() => props.modelValue, (val) => {
  localExpenses.value = val || [];
}, { immediate: true });
</script>

<style scoped>
.expense-list {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  padding: 10px;
}

.expense-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-weight: 600;
  font-size: 13px;
  color: #1f2937;
  margin-bottom: 6px;
}

.btn-add-expense {
  padding: 2px 10px;
  background: #059669;
  color: white;
  border: none;
  border-radius: 3px;
  font-size: 12px;
  cursor: pointer;
}

.btn-add-expense:hover {
  background: #047857;
}

.apply-toggle {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 12px;
  color: #4b5563;
  padding: 4px 0;
  border-bottom: 1px solid #e5e7eb;
  margin-bottom: 6px;
}

.apply-toggle label {
  display: flex;
  align-items: center;
  gap: 6px;
  cursor: pointer;
}

.apply-toggle input[type="checkbox"] {
  cursor: pointer;
  accent-color: #059669;
}

.expense-total {
  font-weight: 600;
  color: #059669;
}

.expense-items {
  display: flex;
  flex-direction: column;
  gap: 4px;
  max-height: 120px;
  overflow-y: auto;
}

.expense-item {
  display: flex;
  gap: 4px;
  align-items: center;
}

.expense-input {
  padding: 4px 6px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 12px;
  background: white;
}

.expense-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.expense-input.description {
  flex: 2;
}

.expense-input.amount {
  flex: 1;
  min-width: 60px;
  text-align: right;
}

.btn-remove-expense {
  padding: 0 4px;
  background: #fee2e2;
  border: none;
  border-radius: 3px;
  color: #dc2626;
  cursor: pointer;
  font-size: 14px;
  height: 24px;
  width: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-remove-expense:hover {
  background: #fecaca;
}

.empty-expenses {
  font-size: 12px;
  color: #9ca3af;
  text-align: center;
  padding: 8px 0;
}
</style>