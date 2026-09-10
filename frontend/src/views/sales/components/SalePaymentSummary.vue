<template>
  <div class="payment-summary">
    <div class="summary-row">
      <span class="summary-label">Subtotal</span>
      <span class="summary-value">Rs {{ formatPrice(subtotal) }}</span>
    </div>

    <!-- Only show as a separate line when NOT already baked into item prices -->
    <div v-if="totalExpense > 0 && !applyExpenseToPrice" class="summary-row expense-row">
      <span class="summary-label">Expenses</span>
      <span class="summary-value expense-amount">+ Rs {{ formatPrice(totalExpense) }}</span>
    </div>

    <div class="summary-row subtotal-row">
      <span class="summary-label">Total</span>
      <span class="summary-value">Rs {{ formatPrice(preDiscountTotal) }}</span>
    </div>

    <!-- Discount -->
    <div class="discount-row">
      <div class="discount-inputs">
        <select v-model="discountType" class="discount-select" @change="onChange">
          <option value="fixed">Fixed</option>
          <option value="percentage">%</option>
        </select>
        <input
          v-model.number="discountValue"
          type="number"
          class="discount-input"
          min="0"
          step="0.01"
          placeholder="0"
          @input="onChange"
        />
      </div>
      <span class="discount-amount">- Rs {{ formatPrice(discountAmount) }}</span>
    </div>

    <!-- Grand Total -->
    <div class="grand-total">
      <span class="grand-label">Grand Total</span>
      <span class="grand-value">Rs {{ formatPrice(grandTotal) }}</span>
    </div>

    <!-- Paid All -->
    <div class="paid-all-row">
      <label>
        <input type="checkbox" v-model="paidAll" @change="onPaidAllToggle" />
        Paid All
      </label>
    </div>

    <!-- Amount Paid -->
    <div class="payment-row">
      <span class="payment-label">Amount Paid</span>
      <input
        v-model.number="amountPaid"
        type="number"
        class="payment-input"
        min="0"
        step="0.01"
        :max="grandTotal"
        :disabled="paidAll"
        @input="onChange"
      />
    </div>

    <!-- Change -->
    <div v-if="change > 0" class="change-row">
      <span class="change-label">Change</span>
      <span class="change-value">Rs {{ formatPrice(change) }}</span>
    </div>

    <!-- Balance -->
    <div v-if="balance > 0" class="balance-row" :class="{ 'has-balance': balance > 0 }">
      <span class="balance-label">Balance Due</span>
      <span class="balance-value">Rs {{ formatPrice(balance) }}</span>
    </div>

    <!-- Payment Method -->
    <div class="payment-method-row">
      <span class="payment-label">Payment Method</span>
      <select v-model="paymentMethod" class="payment-select" @change="onChange">
        <option value="cash">Cash</option>
        <option value="card">Card</option>
        <option value="bank_transfer">Bank Transfer</option>
        <option value="mobile">Mobile Payment</option>
        <option value="custom">Custom</option>
      </select>
    </div>

    <div v-if="paymentMethod === 'custom'" class="custom-method-row">
      <input v-model="customPaymentMethod" class="custom-input" placeholder="Enter payment method" @input="onChange" />
    </div>

    <!-- Notes -->
    <div class="notes-row">
      <input v-model="notes" class="notes-input" placeholder="Notes (optional)" @input="onChange" />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';

const props = defineProps<{
  subtotal: number;
  totalExpense: number;
  applyExpenseToPrice: boolean;
  discountType: 'fixed' | 'percentage';
  discountValue: number | null;
  amountPaid: number | null;
  paymentMethod: string;
  customPaymentMethod: string;
  notes: string;
  isWalkIn: boolean;
}>();

const emit = defineEmits<{
  (e: 'change', data: any): void;
}>();

const discountType = ref(props.discountType || 'fixed');
const discountValue = ref<number | null>(props.discountValue || 0);
const amountPaid = ref<number | null>(props.amountPaid || 0);
const paymentMethod = ref(props.paymentMethod || 'cash');
const customPaymentMethod = ref(props.customPaymentMethod || '');
const notes = ref(props.notes || '');
const paidAll = ref(false);

// When expenses are already baked into item prices (applyExpenseToPrice),
// subtotal already includes them — adding totalExpense again would double
// count. When they're NOT baked in, subtotal is expense-free and needs it
// added once here. Exactly one of these is ever true.
const preDiscountTotal = computed(() => {
  return props.subtotal + (props.applyExpenseToPrice ? 0 : props.totalExpense);
});

const discountAmount = computed(() => {
  const val = discountValue.value || 0;
  if (discountType.value === 'percentage') {
    return (preDiscountTotal.value * val) / 100;
  }
  return val;
});

const grandTotal = computed(() => {
  return Math.max(0, preDiscountTotal.value - discountAmount.value);
});

const change = computed(() => {
  const paid = amountPaid.value || 0;
  return Math.max(0, paid - grandTotal.value);
});

const balance = computed(() => {
  const paid = amountPaid.value || 0;
  return Math.max(0, grandTotal.value - paid);
});

function formatPrice(price: number): string {
  return Math.round(price || 0).toLocaleString();
}

function onPaidAllToggle() {
  if (paidAll.value) {
    amountPaid.value = grandTotal.value;
  } else {
    amountPaid.value = 0;
  }
  onChange();
}

function onChange() {
  emit('change', {
    discountType: discountType.value,
    discountValue: discountValue.value || 0,
    discountAmount: discountAmount.value,
    preDiscountTotal: preDiscountTotal.value,
    grandTotal: grandTotal.value,
    amountPaid: amountPaid.value || 0,
    change: change.value,
    balance: balance.value,
    paymentMethod: paymentMethod.value,
    customPaymentMethod: customPaymentMethod.value,
    notes: notes.value,
  });
}

watch([discountType, discountValue], () => {
  if (paidAll.value) {
    amountPaid.value = grandTotal.value;
  }
  onChange();
});

watch(() => props.subtotal, () => {
  if (paidAll.value) {
    amountPaid.value = grandTotal.value;
  }
  onChange();
});

watch(() => props.totalExpense, () => {
  if (paidAll.value) {
    amountPaid.value = grandTotal.value;
  }
  onChange();
});

watch(() => props.applyExpenseToPrice, () => {
  if (paidAll.value) {
    amountPaid.value = grandTotal.value;
  }
  onChange();
});
</script>

<style scoped>
.payment-summary {
  background: white;
  border: 1px solid #e5e7eb;
  border-radius: 4px;
  padding: 12px;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  padding: 4px 0;
  font-size: 13px;
}

.summary-label {
  color: #6b7280;
}

.summary-value {
  font-weight: 500;
  color: #1f2937;
}

.expense-row {
  border-bottom: 1px dashed #e5e7eb;
  padding-bottom: 4px;
}

.expense-amount {
  color: #059669;
}

.subtotal-row {
  border-bottom: 1px solid #e5e7eb;
  padding-bottom: 4px;
}

.discount-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
  border-bottom: 1px solid #e5e7eb;
}

.discount-inputs {
  display: flex;
  gap: 4px;
  align-items: center;
}

.discount-select {
  padding: 2px 6px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 12px;
  height: 28px;
}

.discount-input {
  width: 70px;
  padding: 2px 6px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 12px;
  text-align: right;
  height: 28px;
}

.discount-input:focus,
.discount-select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.discount-amount {
  font-size: 13px;
  color: #dc2626;
}

.grand-total {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  border-bottom: 2px solid #059669;
}

.grand-label {
  font-weight: 600;
  font-size: 14px;
  color: #1f2937;
}

.grand-value {
  font-weight: 700;
  font-size: 16px;
  color: #059669;
}

.paid-all-row {
  padding: 6px 0;
}

.paid-all-row label {
  font-size: 13px;
  color: #4b5563;
  cursor: pointer;
  display: flex;
  align-items: center;
  gap: 6px;
}

.paid-all-row input[type="checkbox"] {
  cursor: pointer;
  accent-color: #059669;
}

.payment-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
}

.payment-label {
  font-size: 13px;
  color: #4b5563;
}

.payment-input {
  width: 120px;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 13px;
  text-align: right;
}

.payment-input:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
}

.payment-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.change-row {
  display: flex;
  justify-content: space-between;
  padding: 2px 0;
}

.change-label {
  font-size: 13px;
  color: #4b5563;
}

.change-value {
  font-weight: 600;
  color: #059669;
}

.balance-row {
  display: flex;
  justify-content: space-between;
  padding: 2px 0;
}

.balance-row.has-balance {
  background: #fee2e2;
  padding: 4px 8px;
  border-radius: 3px;
}

.balance-label {
  font-size: 13px;
  color: #4b5563;
}

.balance-value {
  font-weight: 600;
  color: #dc2626;
}

.payment-method-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
}

.payment-select {
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 13px;
}

.payment-select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.custom-method-row {
  padding: 4px 0;
}

.custom-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 13px;
}

.custom-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.notes-row {
  padding: 4px 0;
}

.notes-input {
  width: 100%;
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 3px;
  font-size: 13px;
}

.notes-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}
</style>