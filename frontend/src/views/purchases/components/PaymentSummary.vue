<template>
  <div class="payment-summary">
    <!-- Subtotal -->
    <div class="summary-row">
      <span class="summary-label">Subtotal</span>
      <span class="summary-value">Rs {{ formatCurrency(subtotal) }}</span>
    </div>

    <!-- Discount -->
    <div class="summary-row discount-row">
      <span class="summary-label">Discount</span>
      <div class="discount-inputs">
        <input
          v-model.number="localDiscountValue"
          type="number"
          class="discount-input"
          :class="{ 'input-blank': localDiscountValue === null || localDiscountValue === 0 }"
          min="0"
          step="0.01"
          placeholder="0"
          @input="handleDiscountChange"
        />
        <select v-model="localDiscountType" class="discount-type" @change="handleDiscountChange">
          <option value="fixed">Fixed</option>
          <option value="percentage">%</option>
        </select>
      </div>
    </div>

    <!-- Grand Total -->
    <div class="summary-row grand-total">
      <span class="summary-label">Grand Total</span>
      <span class="summary-value grand-total-amount">Rs {{ formatCurrency(grandTotal) }}</span>
    </div>

    <!-- Paid Amount -->
    <div class="summary-row paid-amount-row">
      <span class="summary-label">Amount Paid</span>
      <div class="paid-inputs">
        <input
          v-model.number="localAmountPaid"
          type="number"
          class="paid-input"
          :class="{
            'input-blank': localAmountPaid === null || localAmountPaid === 0,
            'input-disabled': paidAllChecked
          }"
          :disabled="paidAllChecked"
          min="0"
          step="0.01"
          placeholder="0"
          @input="handlePaidChange"
        />
        <label class="paid-all-label">
          <input
            type="checkbox"
            :checked="paidAllChecked"
            @change="togglePaidAll"
          />
          Paid All
        </label>
      </div>
    </div>

    <!-- Balance -->
    <div class="summary-row balance-row">
      <span class="summary-label">Balance</span>
      <span class="summary-value" :class="balanceClass">
        Rs {{ formatCurrency(balance) }}
      </span>
    </div>

    <!-- Payment Method -->
    <div class="summary-row">
      <span class="summary-label">Payment Method</span>
      <div class="payment-method-wrapper">
        <select v-model="localPaymentMethod" class="payment-method-select" @change="handlePaymentMethodChange">
          <option value="">Select Method</option>
          <option value="cash">Cash</option>
          <option value="bank">Bank Transfer</option>
          <option value="card">Card</option>
          <option value="mobile">Mobile Payment</option>
          <option value="custom">Custom</option>
        </select>
        <input
          v-if="localPaymentMethod === 'custom'"
          v-model="localCustomPaymentMethod"
          type="text"
          class="custom-payment-input"
          :class="{ 'input-blank': !localCustomPaymentMethod }"
          placeholder="Enter payment method"
          @input="handlePaymentMethodChange"
        />
      </div>
    </div>

    <!-- Notes -->
    <div class="summary-row notes-row">
      <span class="summary-label">Notes</span>
      <textarea
        v-model="localNotes"
        class="notes-input"
        rows="2"
        placeholder="Additional notes..."
        @input="handleNotesChange"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue';

// ============================================================
// PROPS
// ============================================================
interface Props {
  subtotal: number;
  discountType?: 'fixed' | 'percentage';
  discountValue?: number | null;
  amountPaid?: number | null;
  paymentMethod?: string;
  customPaymentMethod?: string;
  notes?: string;
}

const props = withDefaults(defineProps<Props>(), {
  discountType: 'fixed',
  discountValue: null,
  amountPaid: null,
  paymentMethod: '',
  customPaymentMethod: '',
  notes: '',
});

// ============================================================
// EMITS
// ============================================================
const emit = defineEmits<{
  (e: 'change', data: any): void;
}>();

// ============================================================
// STATE
// ============================================================
const localDiscountType = ref<'fixed' | 'percentage'>(props.discountType);
const localDiscountValue = ref<number | null>(props.discountValue);
const localAmountPaid = ref<number | null>(props.amountPaid);
const localPaymentMethod = ref(props.paymentMethod);
const localCustomPaymentMethod = ref(props.customPaymentMethod);
const localNotes = ref(props.notes);
const paidAllChecked = ref(false);
const isUpdating = ref(false);

// ============================================================
// COMPUTED
// ============================================================
const discountAmount = computed(() => {
  const value = localDiscountValue.value || 0;
  if (localDiscountType.value === 'percentage') {
    return (props.subtotal * value) / 100;
  }
  return value;
});

const grandTotal = computed(() => {
  return Math.max(0, props.subtotal - discountAmount.value);
});

const balance = computed(() => {
  const paid = localAmountPaid.value || 0;
  return Math.max(0, grandTotal.value - paid);
});

const balanceClass = computed(() => {
  if (balance.value === 0) return 'balance-zero';
  if (balance.value > 0 && (localAmountPaid.value || 0) > 0) return 'balance-partial';
  return 'balance-positive';
});

// ============================================================
// METHODS
// ============================================================
function formatCurrency(value: number): string {
  return Math.round(value).toLocaleString();
}

function togglePaidAll(event: Event) {
  if (isUpdating.value) return;
  
  const checked = (event.target as HTMLInputElement).checked;
  paidAllChecked.value = checked;
  
  if (checked) {
    // ✅ Set amount paid = grand total
    localAmountPaid.value = grandTotal.value;
  } else {
    // ✅ Set to null (blank) when unchecked
    localAmountPaid.value = null;
  }
  
  emitChange();
}

function handleDiscountChange() {
  if (isUpdating.value) return;
  emitChange();
}

function handlePaidChange() {
  if (isUpdating.value) return;
  
  // ✅ If user manually edits, uncheck "Paid All"
  if (paidAllChecked.value) {
    paidAllChecked.value = false;
  }
  
  emitChange();
}

function handlePaymentMethodChange() {
  if (isUpdating.value) return;
  emitChange();
}

function handleNotesChange() {
  if (isUpdating.value) return;
  emitChange();
}

function emitChange() {
  isUpdating.value = true;
  
  const data = {
    subtotal: props.subtotal,
    discountType: localDiscountType.value,
    discountValue: localDiscountValue.value || 0,
    discountAmount: discountAmount.value,
    grandTotal: grandTotal.value,
    amountPaid: localAmountPaid.value || 0,
    balance: balance.value,
    paymentMethod: localPaymentMethod.value,
    customPaymentMethod: localCustomPaymentMethod.value || '',
    notes: localNotes.value || '',
    paidAll: paidAllChecked.value,
  };
  
  emit('change', data);
  
  // ✅ Small delay to prevent loops
  setTimeout(() => {
    isUpdating.value = false;
  }, 50);
}

// ============================================================
// WATCHERS
// ============================================================
watch(
  () => props.subtotal,
  (newVal) => {
    // ✅ If paid all is checked, update amount paid to match new grand total
    if (paidAllChecked.value) {
      localAmountPaid.value = grandTotal.value;
    }
  }
);

// ✅ Sync with props
watch(() => props.discountType, (val) => { if (!isUpdating.value) localDiscountType.value = val; });
watch(() => props.discountValue, (val) => { if (!isUpdating.value) localDiscountValue.value = val; });
watch(() => props.amountPaid, (val) => { 
  if (!isUpdating.value) {
    localAmountPaid.value = val;
    // ✅ Check if amount paid equals grand total
    if (val !== null && val > 0 && val === grandTotal.value) {
      paidAllChecked.value = true;
    }
  }
});
watch(() => props.paymentMethod, (val) => { if (!isUpdating.value) localPaymentMethod.value = val; });
watch(() => props.customPaymentMethod, (val) => { if (!isUpdating.value) localCustomPaymentMethod.value = val; });
watch(() => props.notes, (val) => { if (!isUpdating.value) localNotes.value = val; });
</script>

<style scoped>
.payment-summary {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 6px;
  padding: 12px 16px;
}

.summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 4px 0;
}

.summary-label {
  font-size: 13px;
  color: #4b5563;
}

.summary-value {
  font-size: 13px;
  font-weight: 500;
  color: #1f2937;
}

/* Discount Row */
.discount-row {
  padding: 4px 0;
}

.discount-inputs {
  display: flex;
  gap: 4px;
  align-items: center;
}

.discount-input {
  width: 80px;
  padding: 2px 6px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  text-align: right;
  transition: all 0.2s;
}

.discount-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

/* ✅ Blank input style */
.input-blank {
  color: #6b7280;
}

.input-blank:not(:focus)::placeholder {
  color: #9ca3af;
}

.discount-type {
  padding: 2px 4px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 11px;
  background: white;
}

/* Grand Total */
.grand-total {
  border-top: 1px solid #e5e7eb;
  padding-top: 8px;
  margin-top: 4px;
}

.grand-total-amount {
  font-weight: 700;
  color: #059669;
  font-size: 16px;
}

/* Paid Amount */
.paid-amount-row {
  padding: 4px 0;
}

.paid-inputs {
  display: flex;
  gap: 8px;
  align-items: center;
}

.paid-input {
  width: 100px;
  padding: 2px 6px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  text-align: right;
  transition: all 0.2s;
}

.paid-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

/* ✅ Disabled input style */
.input-disabled {
  background: #f3f4f6;
  color: #6b7280;
  cursor: not-allowed;
  border-color: #e5e7eb;
}

.input-disabled:focus {
  border-color: #e5e7eb;
  box-shadow: none;
}

.paid-all-label {
  display: flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: #4b5563;
  cursor: pointer;
}

.paid-all-label input {
  width: 14px;
  height: 14px;
  cursor: pointer;
  accent-color: #059669;
}

/* Balance */
.balance-row {
  border-top: 1px solid #e5e7eb;
  padding-top: 6px;
  margin-top: 4px;
}

.balance-zero {
  color: #059669;
  font-weight: 600;
}

.balance-partial {
  color: #f59e0b;
  font-weight: 600;
}

.balance-positive {
  color: #dc2626;
  font-weight: 600;
}

/* Payment Method */
.payment-method-wrapper {
  display: flex;
  gap: 4px;
  align-items: center;
}

.payment-method-select {
  padding: 2px 6px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  background: white;
  transition: all 0.2s;
}

.payment-method-select:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

.custom-payment-input {
  width: 120px;
  padding: 2px 6px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  transition: all 0.2s;
}

.custom-payment-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

/* Notes */
.notes-row {
  align-items: flex-start;
  padding-top: 4px;
}

.notes-input {
  width: 200px;
  padding: 4px 6px;
  border: 1px solid #d1d5db;
  border-radius: 4px;
  font-size: 12px;
  resize: vertical;
  transition: all 0.2s;
}

.notes-input:focus {
  outline: none;
  border-color: #059669;
  box-shadow: 0 0 0 2px rgba(5, 150, 105, 0.1);
}

/* Responsive */
@media (max-width: 600px) {
  .summary-row {
    flex-wrap: wrap;
    gap: 4px;
  }

  .discount-inputs {
    width: 100%;
  }

  .paid-inputs {
    width: 100%;
    flex-wrap: wrap;
  }

  .payment-method-wrapper {
    width: 100%;
    flex-wrap: wrap;
  }

  .notes-input {
    width: 100%;
  }
}
</style>